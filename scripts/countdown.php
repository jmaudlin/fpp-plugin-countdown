#!/usr/bin/php
<?php
declare(strict_types=1);

use function PlaylistCountdown\{loadConfig, dataDir, prepareDataDir, logPath, logEntry, api, checkModel, writeState, status, requestStop, target, message, nextScheduledPlaylist};

// No worker action, including uninstall, is an HTTP endpoint. Reject HTTP
// request context explicitly even if this file is invoked through a CLI wrapper.
if (isset($_SERVER['REQUEST_METHOD']) || PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$skipJSsettings = 1;
require_once (getenv('FPPDIR') ?: '/opt/fpp') . '/www/common.php';
require_once __DIR__ . '/../lib/fpp.php';
umask(0002);
ini_set('error_log', logPath());
ini_set('display_errors', '0');

$action = $argv[1] ?? 'run';
$lock = null;
$ownsLock = false;
$shutdownRegistered = false;
try {
    if ($action === 'stop') { requestStop(); exit(0); }
    if ($action === 'uninstall') {
        requestStop();
        $deadline = microtime(true) + 12;
        while (status()['running'] && microtime(true) < $deadline) usleep(100000);
        if (status()['running']) throw new RuntimeException('Countdown has not stopped; retry uninstall after it stops.');
        foreach (['stop', 'status.json', 'run.lock'] as $file) {
            $path = dataDir() . '/' . $file;
            if (is_file($path)) unlink($path);
        }
        if (is_dir(dataDir()) && !rmdir(dataDir())) throw new RuntimeException('Countdown data directory is not empty.');
        // FPP sets FPP_PLUGIN_REINSTALL=1 for the uninstall half of a Reinstall:
        // keep the settings then, so a Reinstall does not lose them.
        $configPath = $settings['configDirectory'] . '/plugin.' . PlaylistCountdown\PLUGIN;
        if (getenv('FPP_PLUGIN_REINSTALL') !== '1' && is_file($configPath)) unlink($configPath);
        exit(0);
    }
    if ($action === 'status') { echo json_encode(status(), JSON_PRETTY_PRINT) . "\n"; exit(0); }
    if (!in_array($action, ['run', 'start', 'check'], true)) throw new RuntimeException('Unknown countdown action.');
    if ($action === 'check') { echo json_encode(checkModel(loadConfig())) . "\n"; exit(0); }
    prepareDataDir();
    $lock = fopen(dataDir() . '/run.lock', 'c+');
    if (!$lock) throw new RuntimeException('Run the plugin installer to prepare its data directory.');
    if (!flock($lock, LOCK_EX | LOCK_NB)) { logEntry('SKIP countdown already running'); exit(0); }
    $ownsLock = true;
    $c = loadConfig();
    if (!$c['enabled']) throw new RuntimeException('Enable the plugin and save its settings first.');
    $playlist = null;
    $end = null;
    if ($c['mode'] !== 'playlist') {
        $end = target($c, new DateTimeImmutable(), in_array('--force', $argv, true));
        if (!$end) {
            writeState(['phase' => 'skipped', 'reason' => 'Outside configured countdown window.']);
            logEntry('SKIP outside configured countdown window');
            exit(0);
        }
    }
    if (is_file(dataDir() . '/stop')) unlink(dataDir() . '/stop');
    writeState(['phase' => 'starting', 'target' => $end?->format(DATE_ATOM), 'model' => $c['model']]);
    if ($action === 'start') {
        $pid = pcntl_fork();
        if ($pid === -1) throw new RuntimeException('Could not start countdown worker.');
        if ($pid > 0) exit(0); // Child keeps the inherited flock; parent must not unlock it.
        posix_setsid();
        fclose(STDIN); fclose(STDOUT); fclose(STDERR);
        $stdin = fopen('/dev/null', 'r');
        $stdout = fopen(logPath(), 'a');
        $stderr = fopen(logPath(), 'a');
    }
    // Look up the playlist only after the fork. A scheduler or Start-now
    // command runs start.sh from fppd, and fppd waits for it to exit; asking
    // fppd for its status before then timed out on a player.
    if ($c['mode'] === 'playlist') {
        for ($attempt = 1; ; $attempt++) {
            try { $playlist = nextScheduledPlaylist(new DateTimeImmutable()); break; }
            catch (PlaylistCountdown\NoPlaylistScheduled $e) {
                writeState(['phase' => 'skipped', 'reason' => $e->getMessage()]);
                logEntry('SKIP ' . $e->getMessage());
                exit(0);
            } catch (RuntimeException $e) {
                if ($attempt >= 3) throw $e;
                logEntry('WARN could not read FPP schedule (attempt ' . $attempt . '): ' . $e->getMessage());
                sleep(2);
            }
        }
        $end = $playlist['start'];
        writeState(['phase' => 'starting', 'target' => $end->format(DATE_ATOM), 'model' => $c['model'], 'playlist' => $playlist['name']]);
    }
    $stop = false;
    $overlay = false;
    $phase = 'stopped';
    $error = null;
    $reason = null;
    $url = 'overlays/model/' . rawurlencode($c['model']);
    pcntl_async_signals(true);
    foreach ([SIGINT, SIGTERM, SIGHUP] as $signal) pcntl_signal($signal, function () use (&$stop) { $stop = true; });
    $shouldStop = function () use (&$stop): bool {
        clearstatcache(true, dataDir() . '/stop');
        return $stop || is_file(dataDir() . '/stop');
    };
    $pause = function (float $seconds) use ($shouldStop): void {
        $until = microtime(true) + $seconds;
        while (!$shouldStop() && microtime(true) < $until) usleep(100000);
    };
    register_shutdown_function(function () use (&$overlay, &$phase, &$error, &$reason, &$end, &$playlist, $url, $c, $lock) {
        $fatal = error_get_last();
        if ($fatal && in_array($fatal['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            $error = $fatal['message'];
        }
        if ($overlay) {
            try { api($url . '/fill', ['RGB' => [0, 0, 0]]); usleep(300000); }
            catch (Throwable $e) { $error = $e->getMessage(); logEntry('ERROR cleanup: ' . $error); }
            try { api($url . '/state', ['State' => 0]); }
            catch (Throwable $e) { $error = $e->getMessage(); logEntry('ERROR cleanup: ' . $error); }
        }
        writeState(['phase' => $error ? 'error' : $phase, 'error' => $error, 'reason' => $reason, 'target' => $end->format(DATE_ATOM),
            'model' => $c['model'], 'playlist' => $playlist['name'] ?? null]);
        logEntry('STOP ' . ($error ?? $reason ?? $phase));
        flock($lock, LOCK_UN);
    });
    $shutdownRegistered = true;
    $dimensions = checkModel($c);
    $render = function (string $text) use ($c, $url, $dimensions): void {
        if (str_contains($text, "\n") && $c['headingColor'] !== $c['timerColor']) {
            $frame = PlaylistCountdown\colorFrame($text, $c, $dimensions);
            api($url . '/data?w=' . $dimensions['width'] . '&h=' . $dimensions['height'] . '&fmt=rgb', $frame);
            return;
        }
        api($url . '/text', ['Message' => $text, 'Color' => $c['timerColor'], 'Font' => $c['font'],
            'FontSize' => $c['fontSize'], 'AntiAlias' => true, 'Position' => 'Center', 'PixelsPerSecond' => 0]);
    };
    if ($shouldStop()) exit(0);
    // Take the model over: whatever is on it stops. FPP's fill evicts a running
    // effect; the model is set Disabled again when the countdown ends.
    $model = api($url);
    if ((int)($model['isActive'] ?? $model['State'] ?? 0) !== 0 || !empty($model['effectRunning']) || !empty($model['isLocked'])) {
        logEntry('TAKEOVER model was active (state=' . (int)($model['isActive'] ?? $model['State'] ?? 0)
            . ($model['effectName'] ?? '' ? ', effect=' . $model['effectName'] : '') . '); stopping it');
    }
    $overlay = true;
    api($url . '/fill', ['RGB' => [0, 0, 0]]);
    api($url . '/state', ['State' => PlaylistCountdown\OVERLAY_STATES[$c['overlayMode']]]);
    logEntry('START target=' . $end->format(DATE_ATOM) . ' model=' . $c['model'] . ' overlay=' . $c['overlayMode'] . ($playlist ? ' playlist=' . $playlist['name'] : ''));
    writeState(['phase' => 'running', 'target' => $end->format(DATE_ATOM), 'model' => $c['model'], 'playlist' => $playlist['name'] ?? null]);
    $lastMessage = null;
    $nextLog = 0;
    $nextPoll = time() + 10;
    while (!$shouldStop()) {
        $remaining = $end->getTimestamp() - time();
        // Follow schedule edits. Stop polling near the start: once FPP starts
        // the playlist it reports the following one, which must not retarget.
        if ($playlist !== null && $remaining > 30 && time() >= $nextPoll) {
            $nextPoll = time() + 10;
            try {
                $latest = nextScheduledPlaylist(new DateTimeImmutable());
                if ($latest['start'] != $end || $latest['name'] !== $playlist['name']) {
                    $playlist = $latest;
                    $end = $latest['start'];
                    logEntry('RETARGET target=' . $end->format(DATE_ATOM) . ' playlist=' . $playlist['name']);
                    writeState(['phase' => 'running', 'target' => $end->format(DATE_ATOM), 'model' => $c['model'], 'playlist' => $playlist['name']]);
                    continue;
                }
            } catch (PlaylistCountdown\NoPlaylistScheduled $e) {
                $reason = $e->getMessage();
                break;
            } catch (Throwable $e) {
                logEntry('WARN keeping current target; could not read FPP schedule: ' . $e->getMessage());
            }
        }
        if ($remaining <= 0) {
            $phase = 'complete';
            if ($c['holdSeconds'] > 0) {
                $render($c['completionMessage'] ?: message(0, $c));
                $pause($c['holdSeconds']);
            }
            break;
        }
        $text = message($remaining, $c);
        if ($text !== $lastMessage) { $render($text); $lastMessage = $text; }
        if (time() >= $nextLog) { logEntry('PROGRESS remaining=' . $remaining); $nextLog = time() + 60; }
        $pause(0.2);
    }
} catch (Throwable $e) {
    $error = $e->getMessage();
    logEntry('ERROR ' . $error);
    // Failures before the background worker exists must reach the UI too.
    // Never overwrite another worker's status without owning the run lock.
    if (!$shutdownRegistered && $ownsLock) {
        try { writeState(['phase' => 'error', 'error' => $error]); }
        catch (Throwable $stateError) { logEntry('ERROR status: ' . $stateError->getMessage()); }
    }
    exit(1);
}

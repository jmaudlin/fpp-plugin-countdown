<?php
require_once __DIR__ . '/lib/fpp.php';

function getEndpointsFppPluginCountdown() {
    return [
        ['method' => 'GET', 'endpoint' => 'countdown/config', 'callback' => 'playlistCountdownSettings'],
        ['method' => 'POST', 'endpoint' => 'countdown/config', 'callback' => 'playlistCountdownSave'],
        ['method' => 'GET', 'endpoint' => 'countdown/status', 'callback' => 'playlistCountdownStatus'],
        ['method' => 'POST', 'endpoint' => 'countdown/preview', 'callback' => 'playlistCountdownPreview'],
    ];
}

function playlistCountdownResponse(callable $fn) {
    try { return json(['ok' => true, 'data' => $fn()]); }
    catch (Throwable $e) { http_response_code(400); return json(['ok' => false, 'error' => $e->getMessage()]); }
}

function playlistCountdownInput(): array {
    if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) {
        throw new InvalidArgumentException('Send application/json.');
    }
    // Reject cross-origin browser writes, while retaining ordinary local API use.
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin !== '' && parse_url($origin, PHP_URL_HOST) !== parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)) {
        throw new InvalidArgumentException('Cross-origin writes are not allowed.');
    }
    $body = file_get_contents('php://input', false, null, 0, 8193);
    if (strlen($body) > 8192) throw new InvalidArgumentException('Settings request is too large.');
    $input = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
    if (!is_array($input)) throw new InvalidArgumentException('Expected a settings object.');
    return $input;
}

function playlistCountdownSettings() {
    return playlistCountdownResponse(function () {
        return ['config' => PlaylistCountdown\loadConfig(), 'status' => PlaylistCountdown\status()];
    });
}
function playlistCountdownSave() {
    return playlistCountdownResponse(function () {
        $config = PlaylistCountdown\validate(playlistCountdownInput());
        PlaylistCountdown\checkFont($config['font']);
        if ($config['enabled']) {
            PlaylistCountdown\checkModel($config);
            if ($config['mode'] === 'event') PlaylistCountdown\target($config, new DateTimeImmutable());
        }
        return PlaylistCountdown\saveConfig($config);
    });
}
function playlistCountdownStatus() {
    return playlistCountdownResponse(fn() => PlaylistCountdown\status());
}
function playlistCountdownPreview() {
    return playlistCountdownResponse(function () {
        $config = PlaylistCountdown\validate(playlistCountdownInput());
        $now = new DateTimeImmutable();
        $playlist = null;
        if ($config['mode'] === 'playlist') {
            $playlist = PlaylistCountdown\nextScheduledPlaylist($now);
            $end = $playlist['start'];
            $inWindow = true;
        } else {
            $end = PlaylistCountdown\target($config, $now, true);
            $inWindow = PlaylistCountdown\target($config, $now) !== null;
        }
        $remaining = $end->getTimestamp() - $now->getTimestamp();
        return ['text' => PlaylistCountdown\message($remaining, $config), 'target' => $end->format(DATE_ATOM),
            'timezone' => $now->getTimezone()->getName(), 'playlist' => $playlist['name'] ?? null,
            'inWindow' => $inWindow];
    });
}

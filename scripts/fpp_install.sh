#!/usr/bin/bash
set -eo pipefail
: "${FPPDIR:=/opt/fpp}"
. "${FPPDIR}/scripts/common"
set -u
# Read the application version; common's FPPVERSION is the OS image version.
php -d short_open_tag=On -r '
    $versionFile = $argv[1] . "/www/fppversion.php";
    if (!is_readable($versionFile)) {
        fwrite(STDERR, "Playlist Countdown requires FPP 10.0 or newer; unable to read the installed FPP version.\n");
        exit(1);
    }
    require $versionFile;
    $major = function_exists("getFPPMajorVersion") ? (string) getFPPMajorVersion() : "";
    if (!preg_match("/^[0-9]+$/D", $major)) {
        fwrite(STDERR, "Playlist Countdown requires FPP 10.0 or newer; unable to determine the installed FPP version.\n");
        exit(1);
    }
    if ((int) $major < 10) {
        $version = function_exists("getFPPVersion") ? getFPPVersion() : $major;
        fwrite(STDERR, "Playlist Countdown requires FPP 10.0 or newer (installed: $version). Upgrade FPP before installing this plugin.\n");
        exit(1);
    }
' "$FPPDIR"
PLUGIN_DIR=$(cd -- "$(dirname -- "$0")/.." && pwd)
php -r 'foreach (["curl_init", "pcntl_fork", "pcntl_async_signals", "pcntl_signal", "posix_setsid", "proc_open"] as $f) { if (!function_exists($f)) { fwrite(STDERR, "Missing PHP capability: $f\n"); exit(1); } }'
python3 -c 'from PIL import Image, ImageFont'
command -v timeout >/dev/null
install -d -o fpp -g fpp -m 2775 "${MEDIADIR}/plugindata/fpp-plugin-countdown"
touch "${LOGDIR}/plugin-fpp-plugin-countdown.log"
chown fpp:fpp "${LOGDIR}/plugin-fpp-plugin-countdown.log"
chmod 664 "${LOGDIR}/plugin-fpp-plugin-countdown.log"
chmod 755 "$PLUGIN_DIR/callbacks.sh" "$PLUGIN_DIR"/commands/*.sh "$PLUGIN_DIR"/scripts/*.sh
# FPP live-registers commands through callbacks.sh; no FPPD restart is requested.

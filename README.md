# Playlist Countdown — FPP plugin

Display a countdown on your matrix to the next playlist in FPP's scheduler,
a daily show time, or a one-time event. Configure and control it from the FPP UI.

Based on [Daily Show Countdown](https://github.com/colinedwards308/FPP-Plugin-DailyShowCountdown)
by colinedwards308 (MIT). This plugin adds the next-scheduled-playlist mode and
uses its own name, so both plugins can be installed side by side.

## Features

- Count down to the next scheduled FPP playlist, a daily time, or a one-time event,
  using FPP's timezone.
- Choose which time units to display: hours, minutes, and seconds.
- Custom heading, font size, and separate heading and timer colors.
- Model and font selectors using what's available in FPP.
- Text preview, start/stop controls, and scheduler commands.
- Optional daily time window and completion message.

## Requirements

- FPP 10.x on a platform supported by the plugin's `pluginInfo.json`.
- A configured pixel-overlay model for your matrix or other suitable display.
- Internet access during installation to download the plugin and dependencies.

FPP installs the required `python3-pil` package automatically. No separate
matrix-tools plugin is required.

The installer checks the FPP application version before checking dependencies
or creating plugin data. FPP versions below 10.0 are rejected with an upgrade
message; an unreadable or unknown version also stops installation.

The compatibility review covers stable FPP 10.0, 10.1, 10.1.1, 10.1.2, 10.2,
10.3, 10.4, and 10.5. See [validation notes](docs/VALIDATION.md), carried over from the original
plugin, for the tested interfaces and the limits of that coverage. Future releases require revalidation.

## Installation

Playlist Countdown is not in FPP's plugin list, so install it from its
`pluginInfo.json` URL:

1. Open your player's FPP web interface and go to **Content Setup → Plugins**.
2. Paste this into the plugin search box:
   `https://raw.githubusercontent.com/jmaudlin/fpp-plugin-countdown/main/pluginInfo.json`
3. Select **Install**, review the privacy disclosure when shown, and confirm.
   FPP warns that installing from a URL is meant for plugin developers; that
   warning appears for any plugin not installed from the plugin list.
4. When installation finishes, open the **Installed** tab and select **Open**
   on the Playlist Countdown card.

## Configuration and first countdown

1. Open **Playlist Countdown** from the plugin's **Open** button or
   **Input/Output Setup → Playlist Countdown**.
2. Choose your display model and the time or event date to count down to.
3. Set the heading, font, colors, and time units. Enable the countdown and save.
4. Check the preview, then select **Start now** to test it on your matrix.
5. Use **Stop countdown** to end the test.

The preview shows the text and colors, not the exact pixel layout. Check that
the text fits your matrix. Saving settings does not start the countdown.

## Updates

Use FPP's Plugin Manager to check for and install updates. This plugin tracks
the repository's `main` branch, so updates are not limited to tagged releases.
Updating keeps your settings, and so does Reinstall; only Uninstall removes
them. Stop an active countdown before updating, then check your settings
before starting it again.

## Schedule automatic starts

1. Enable the countdown and save your settings.
2. In FPP's scheduler, add a command entry using **Playlist Countdown Start**.
3. Choose the days and time to begin displaying the countdown. If you enabled
   a daily time window, choose a start time inside it.
4. To stop early, schedule **Playlist Countdown Stop** or use the Stop button.

For a one-time event, schedule the Start command before the event.
The time window limits when a scheduled Start is allowed; it does not start
the countdown automatically. **Playlist Countdown Start Now** bypasses the
window and uses the next daily target time.

## Count down to the next scheduled playlist

Choose **The next scheduled FPP playlist** under **Count down to**. The target
comes from FPP's scheduler (`/api/fppd/status`, `scheduler.nextPlaylist`), so
there is no time to enter and the time window does not apply.

- While running, the worker re-reads the schedule every 10 seconds and follows
  changes. It stops re-reading in the last 30 seconds, because once FPP starts
  the playlist it reports the one after it.
- The countdown ends when the playlist is due to start, then clears the display.
- If no playlist is scheduled, or FPP's scheduler is disabled, Start is skipped
  and the status badge says why. If the playlist is removed from the schedule
  mid-countdown, the countdown stops.
- FPP must be in Player mode; Remote mode does not report a scheduler.

## Important notes

- Stop other effects using the same display model before starting the countdown.
- Stopping a playlist does not stop the countdown. Use its Stop command or button.
- Settings changes apply to the next start. Stop and restart to apply them.
- The countdown does not start a playlist when it finishes.
- Hiding hours displays total minutes, for example `90:00` instead of `01:30:00`.
- For troubleshooting, check `plugin-fpp-plugin-countdown.log` in FPP's logs.
- Starting recreates a missing countdown runtime directory. If the directory
  exists but is not writable, rerun the plugin installer to repair permissions.
- The status badge reports failed starts and starts skipped outside the time window.

## Privacy and device changes

The countdown uses local FPP APIs and FPP's existing web server. It sends no
runtime data to external services and uses no sensors, separate network
listeners, tunnels, or remote-access software. Its source and the source of
its dependencies are public.

FPP installs the `python3-pil` package. Separate-color rendering reads installed
font files directly and does not require `fontconfig` or `fc-list`.
Starting the countdown
launches a background worker that exits at completion or when stopped; no boot
service is installed. The selected overlay is activated in the overlay mode chosen in settings (Transparent RGB by default:
black pixels show the channel data underneath), drawn on, and cleared.

Operator settings are saved in `config/plugin.fpp-plugin-countdown`.
Runtime status, lock and stop files are in
`plugindata/fpp-plugin-countdown/`. Diagnostic logs record run times,
target dates, model names, remaining time and errors in
`logs/plugin-fpp-plugin-countdown.log` under FPP's media directory.
Status is overwritten each run. The plugin provides no log age limit or delete
button; logs remain until removed manually or managed by FPP's logging tools.
Uninstall removes the settings and runtime data after stopping the worker,
but leaves the log. Reinstall and Update keep the settings. Package removal is managed separately by FPP.

The eight-key disclosure in `pluginInfo.json` is used by FPP's install dialog.

## Support and validation

Report problems through
[GitHub Issues](https://github.com/jmaudlin/fpp-plugin-countdown/issues).
Include your FPP version, hardware, model dimensions, steps to reproduce, and
relevant log messages. Remove private information before sharing logs.

Development test harnesses and fixtures are not included in the plugin tree.
The production start/stop commands remain available for FPP scheduling and use.
Release/nightly installation and
physical-display acceptance testing remain outstanding. See
[validation notes](docs/VALIDATION.md) for details.

## License

Licensed under the [MIT License](LICENSE).

> **Note:** This validation record comes from the original Daily Show Countdown
> plugin (colinedwards308/FPP-Plugin-DailyShowCountdown), which this plugin is
> based on. It has not been repeated for Playlist Countdown or its
> next-scheduled-playlist mode.

# FPP 10 compatibility review — 2026-12-07

Reviewed every stable FPP 10 tag available at the time of this review in the
[official source repository](https://github.com/FalconChristmas/fpp/releases).
This establishes compatibility with the inspected interfaces and isolated
behavior below. It does not certify every hardware/image combination or future
FPP 10 releases. Beta and nightly builds are outside this review.

| FPP tag | Source commit | Interface review | Isolated settings / worker checks |
| --- | --- | --- | --- |
| 10.0 | `370e62ed` | Passed | Passed |
| 10.1 | `a482cff8` | Passed | Passed |
| 10.1.1 | `698a864a` | Passed | Passed |
| 10.1.2 | `0fc2559a` | Passed | Passed |
| 10.2 | `4d38391b` | Passed | Passed |
| 10.3 | `da997bd6` | Passed | Passed |
| 10.4 | `123b8ca0` | Passed | Passed |
| 10.5 | `bb086629` | Passed | Passed |

Reviewed the install/upgrade shell hooks, declared package dependency ordering,
command descriptions and lifecycle callbacks, PHP plugin endpoint registration,
settings readers/writers, generated application-version helpers, and overlay
model/font discovery and state/fill/text/raw RGB APIs. The fields and routes used
by this plugin remain available across those tags. Relevant source paths are
`scripts/{common,install_plugin,upgrade_plugin}`, `src/Plugins.cpp`,
`src/overlays/PixelOverlay.cpp`, `src/fppversion.sh`, `www/common.php`, and
`www/api/controllers/plugin.php` in each tag.

Changes made during this review:

- The CLI start path recreates missing runtime directories before locking.
  HTTP status reports missing/unwritable runtime storage with a recovery message.
- The worker takes its lock before configuration/target validation so failed
  starts can publish their error. Starts outside a configured window publish
  their reason. Duplicate starts preserve the active worker's status.
- Fatal worker errors detected by the shutdown handler are recorded as errors.
- Separate-color rendering resolves installed fonts by filename, matching FPP's
  font identifiers, and prefers loadable TrueType/OpenType files over Type 1.
  It no longer invokes or requires `fc-list`. FPP 10.2 also fixed recursive font
  discovery upstream, so the larger font list on newer releases is significant.
- The installer checks every PHP process/signal capability the worker uses.
  Preserved the application-version guard already present in the working tree;
  it reads FPP's generated helper with short PHP tags enabled, rather than using
  the OS image version in shell `FPPVERSION`.

The live 10.5 player was missing `fc-list`. The previous installer's required
`command -v fc-list` check would therefore exit before runtime-directory
creation. Removing that requirement fixes this installation failure without
adding a system package that FPP might remove during plugin uninstallation.
This explains a possible path to the earlier missing-directory failure;
installation history was not reconstructed.

Validation performed:

- 328 isolated assertions on local PHP 8.5.11, repeated successfully on the
  player's PHP 8.4.28. Each tag's actual `ReadSettingFromFile`,
  `WriteSettingToFile`, and parsing/validation helper functions were extracted
  into temporary fixtures. Overlay responses were mocked; full FPP installations
  for the older tags were not booted.
- The above checks cover configuration round trips (quotes, equals signs and
  Unicode), missing-directory recovery, duplicate starts, disabled/past-event
  failures, active-overlay refusal, rendering failure and cleanup, restart,
  scheduled-window skips, completion, SIGTERM, cooperative stop, HTTP-context
  rejection, and repeated uninstall of fixture data.
- 22 additional time/validation assertions cover all seven unit selections,
  rounding, daily/overnight boundaries, forced next-day starts, both DST changes,
  invalid dates, colors, model selection and input types.
- 23 additional checks on the Raspberry Pi/aarch64 FPP 10.5 player cover actual
  Pillow/font rendering, both text colors, timer-only completion rendering,
  filename aliases, the PHP-to-Python RGB path, a separate-color worker lifecycle
  using mocked overlays, installer version acceptance/rejection, repeated
  installation and runtime-directory mode. `fc-list` remained absent.
- PHP, shell, Python, JavaScript and JSON syntax checks and `git diff --check`
  passed. Test harnesses remain outside the plugin tree, following the earlier
  decision not to ship development harnesses.

Tests on the player used a review copy under `/tmp`, synthetic FPP configuration,
and mocked overlay requests. The installed plugin, saved settings and physical
matrix output were not changed by this review. At review completion, these fixes
had not been pushed or deployed. Real Plugin Manager fresh-install/upgrade/uninstall
tests on each supported image and physical-display checks remain unverified for
this revision.

Deployment following the review: on 2026-12-07, copied the reviewed changes
directly to the FPP 10.5 player at `192.168.1.157` and successfully ran its plugin
installer and configured-model check. Verified the deployed files against the
staged copies and the saved settings against their original SHA-256 digest.
The countdown was stopped before deployment and left stopped. Previous source
files and settings are backed up under
`/home/fpp/media/backups/daily-countdown-deploy.Rv7D5O/` on the player.
This direct deployment does not publish the changes to GitHub.

The earlier audit records below are historical and describe older revisions.

# Listing review follow-up — 2026-09-20

- Removed `fontconfig` from declared packages; retained the installer's `fc-list`
  availability check. Only `python3-pil` is declared, avoiding the FPP 10.x
  package-ownership uninstall issue reported by the maintainer.
- Updated the privacy disclosure and README to match. FPP manages package
  removal separately from the plugin's uninstall hook.
- Removed the entire development `tests/` tree at the owner's request, including
  the CLI test runner, HTTP router, fake FPP adapter, and button-state tests.
  No development test harness is shipped. Production start/stop commands remain.
- Before removing the test suite, passed 100 isolated assertions on PHP 8.4.24
  on the FPP device, including GET
  and POST inclusion of each shipped test file returning an empty HTTP 404.
  Used a temporary repository copy and mocked settings/overlay APIs; did not
  modify the installed plugin, real configuration, or physical matrix output.
- Start Now button tests, metadata schema/URI validation, and whitespace checks
  passed. The locally available official listing linter reported no findings.
- Owner approved publishing these changes. `/recheck` is deferred pending
  separate owner approval.

The original audit below is historical; its dependency list, assertion count,
and test commands describe an earlier revision. Those test files are no longer
included in the current tree.

# Submission audit — 2026-09-10

Reviewed the current [plugin guidelines](https://github.com/FalconChristmas/fpp-plugin-Template/blob/master/PLUGIN_GUIDELINES.md),
[metadata format](https://github.com/FalconChristmas/fpp-plugin-Template/blob/master/PLUGININFO_FORMAT.md),
and [submission rules](https://github.com/FalconChristmas/fpp-data/blob/master/PLUGINS.md).
This is a local audit, not a passing result from FPP's automated submission reviewer.

## Passed

- 92 automated assertions on the FPP device's PHP 8.4 runtime, using an isolated
  temporary directory and mocked overlay requests.
- Time formats, rounding, daily windows, overnight windows, DST day rollover,
  past event rejection, settings validation and encoding.
- Real HTTP requests to the isolated settings/preview API: successful save,
  invalid-save preservation, checkbox persistence, and preview without output.
- Duplicate starts, background/foreground operation, stop, SIGTERM, FPP's
  `--type lifecycle shutdown` callback, render-error cleanup, active-overlay
  refusal, completion, and repeated uninstall.
- PHP, shell, JavaScript, and JSON syntax; whitespace checks.
- Page structure: one Stop button inside Controls, outside the disabled settings
  fieldset so it remains available during loading or a settings-load failure.
- Development installation on FPP at 192.168.1.71. The real FPP page serves the
  form and menu entry. Configuration save/load and preview work through the real
  API. FPP reports all three commands registered after its plugin load API.
- Live API integration exposed a reserved `/settings` route collision; plugin
  routes now live under `/api/plugin/FPP-Plugin-DailyShowCountdown/countdown/`.
- Live model inspection confirmed `isActive`, `effectRunning`, and `isLocked`
  fields; the runtime checks these before taking over a model.
- Metadata validated against the current official Draft 2020-12 JSON Schema,
  including URI format checks. Repository name, URLs and `main` branch agree.
- Declared apt dependencies (`python3-pil`, `fontconfig`) are restricted to
  Debian-family platforms; minimum FPP version is 10.0, which supports them.
- Start Now button tests cover enabled/disabled saves, failed saves, edits,
  and editing while a save is pending (`node tests/start-button.cjs`).
- Menu now declares one documented `output` entry and escapes generated links.
- Status writes reject a missing/unwritable plugin data directory before
  `tempnam` can fall back to a system temporary directory.
- Runtime logging uses one append-only FPP-managed log; no custom rotation.
  Test-only mock request logs are confined to disposable test fixtures.
- Stop hooks request cooperative shutdown without polling. Uninstall waits
  up to 12 seconds for cleanup and is tested twice against fixtures.
- Source audit found no telemetry, advertising, payment links, tunneling,
  direct FPP restarts, remote shell execution, or service/config reconfiguration.
- Root icon is 256 × 256 PNG. MIT license, README and issue URL are present.

The repository is public and published as `FPP-Plugin-DailyShowCountdown`.
Repository metadata allows normal updates. The device API reports FPP 10.0
on branch `v10.0`; GitHub's latest-release endpoint also reports 10.0 (released
2026-08-21). This confirms the test runtime is the latest release, not nightly.
The audit did not reinstall/uninstall the live plugin, change saved settings,
start physical output, or upgrade FPP.

## Open code/design review items

### Submission-check follow-up

- Ran the current public `fpp-data/.github/scripts/lint_plugin.py` locally
  after the cleanup/worker-guard changes: zero blockers and zero best-practice
  findings; only the live-registration reminder remains (verified below).
  This standalone run covers source checks; schema validation was performed
  separately as recorded above. The hosted submission workflow must still rerun.
- Temporary status cleanup uses best-effort `@unlink` with explicit failure
  logging to retain diagnostics without masking the original write failure.
  Encoding-failure tests verify cleanup and preservation of previous status.
- The CLI entry point explicitly rejects HTTP method context as well as
  non-CLI execution. GET and POST uninstall attempts return 404 and preserve
  settings/runtime files; real CLI uninstall remains covered by lifecycle tests.

- Committed executable permissions for install/uninstall/preStop hooks and
  the callback/command shell entry points (Git mode 100755).
- The flagged `unlink($tmp)` is internal cleanup of the temporary file created
  by that same `writeState()` invocation. Added an explicit CLI-only guard;
  web execution is rejected before file creation or deletion. Isolated HTTP
  tests verify both GET and POST are rejected and leave status unchanged.
- These changes still need the submission reviewer's `/recheck`; passing local
  tests does not establish that the automated review has accepted the fix.

- Guideline 8.1 recommends `PrintSetting*`/toggle helpers. The current form uses
  Bootstrap controls and an explicit Save action with atomic JSON validation;
  persistence uses FPP's `ReadSettingFromFile`/`WriteSettingToFile` helpers.
  This is not a claim of literal compliance with the UI-helper requirement.
  Assess helper integration without losing validation/save behavior, or raise
  the design with maintainers before submission.
- Preview colors intentionally represent the user's matrix colors, not UI
  theme colors. All surrounding UI uses semantic Bootstrap classes. Verify
  preview readability in both themes; custom content colors are not proof of
  theme compliance.
- Separate-color rendering has a 1,048,576-pixel cap and process timeout, but
  low-end hardware CPU/RAM performance has not been measured. Do not infer
  tested hardware coverage from the platform compatibility list or invent
  resource hints without measurements.

## Still required before registry submission

- Rendered UI validation on desktop/mobile and light/dark themes. No browser
  was connected during this session, so markup/HTTP checks do not establish
  visual layout quality.
- Physical matrix validation of font fit, seconds updates, completion and stop.
- Physical comparison of native single-color and separate-color text layout.
- Fresh installation, upgrade and uninstall acceptance tests on both the latest
  release and a current nightly; isolated tests do not replace these checks.
- Exercise repeated installation and upgrade through Plugin Manager on a test
  controller; source review of idempotency is not an acceptance test.
- Resolve the UI-helper review item and measure representative low-end use.
- Publish these audit fixes after review, then submit the registry request.

## Acceptance test record to complete

### Completed: live command registration lifecycle, FPP 10.0

On 2026-09-10, tested through the same Plugin Manager endpoints used by the UI:
`DELETE /api/plugin/FPP-Plugin-DailyShowCountdown?stream=true`, followed by
`POST /api/plugin?stream=true` using the public repository metadata and `main`.
Reinstalled commit `7258c56`.

- Backed up the installed plugin, runtime files and saved configuration before
  testing. Countdown was already stopped; issued Stop and verified stopped state.
- Before uninstall: all three Daily Show Countdown commands present in
  `GET /api/commands`.
- After uninstall: zero countdown commands, and the plugin directory, own
  configuration and runtime directory were removed. Declared package dependencies
  were removed by FPP's package ownership workflow.
- After reinstall: all three commands returned automatically; dependencies were
  installed and the installer completed with exit code 0. Fresh defaults were
  disabled before restoring configuration.
- FPP's MainPID stayed `1069`, with ExecMainStartTimestampMonotonic `9960504`
  before uninstall, after uninstall and after reinstall. No FPP restart or
  direct manual load/unload calls were used.
- Restored configuration through the validated settings API and compared every
  setting with the backup. Countdown was left stopped, matching its initial state.

This verifies live command registration/withdrawal on this FPP 10.0 build; it
does not establish nightly, physical-display, or repeated-upgrade coverage.

For both latest release and nightly, record the exact FPP version, platform,
model dimensions, and results for: fresh install; repeated install; upgrade
with saved settings preserved; enabled/disabled saves; missing-font rejection;
daily/event and overnight scheduling; all time-unit combinations; both color
paths; completion; manual/scheduled Stop; FPP shutdown; and uninstall cleanup.
Record screenshots at approximately 320px and desktop widths in both themes.
Use spare hardware or a separate test image for nightly testing, not an
unapproved upgrade of the active show controller.

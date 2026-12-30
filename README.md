# Logs Viewer for Unraid

Real-time system, Docker, VM and User Scripts log viewer with dashboard widget and dedicated Tools page. Log backups and system alerts.
Live auto-refresh, severity badges, search, filtering, syntax highlighting and export.

<p align="center">
  <img src="https://img.shields.io/github/v/release/Lazaros-Chalkidis/unraid-logsviewer?label=Latest%20Version&color=blue" style="margin: 4px;" />&nbsp;
  <img src="https://img.shields.io/github/last-commit/Lazaros-Chalkidis/unraid-logsviewer?label=Last%20Update" style="margin: 4px;" />&nbsp;
  <img src="https://img.shields.io/github/issues/Lazaros-Chalkidis/unraid-logsviewer?label=Issues" style="margin: 4px;" />&nbsp;
  <img src="https://img.shields.io/github/downloads/Lazaros-Chalkidis/unraid-logsviewer/total?label=Downloads&color=brightgreen" style="margin: 4px;" />&nbsp
  <img src="https://img.shields.io/github/license/Lazaros-Chalkidis/unraid-logsviewer?label=License" style="margin: 4px;" />
</p>

## Features

- **Dashboard Widget** with live auto-refresh and severity proportion strip
- **Tools Page** for full-screen, focused log viewing
- **System Logs**: Syslog, Syslog Previous, Dmesg, GraphQL API, Nginx Errors, PHP Log, Libvirt
- **Docker Logs** with real-time running/stopped status indicators
- **VM Logs** with real-time running/stopped status indicators
- **User Scripts Logs**: finds the scripts in the User Scripts plugin and shows their output, no paths to type in
- **Custom Logs**: point the plugin at any log file under `/var/log`, `/mnt/user` or `/mnt/cache` and it shows up everywhere. A path can carry the date, for folders that change every day
- **Log Backups**: scheduled snapshots of every source you enable, daily or every 2 to 4 days, compressed to a path you choose, with retention control and calendar download
- **Alerts**: pattern-based rules that scan logs every 1/2/5 minutes and push notifications through Unraid's notification system when a match is found. Includes one-click presets for failed logins, disk errors, OOM, kernel panics, array errors and Docker crashes
- **Search**: match highlighting with next/prev navigation
- **Filtering**: by severity level (Info, Warnings, Errors, Critical) or login events
- **Severity Badges**: clickable counters that double as quick filters
- **Proportion Strip**: color bar in the footer showing the error/warning/info ratio at a glance
- **Syntax Highlighting**: Highlight.js and Prism.js bundled locally, no CDN calls
- **Fonts**: system monospace by default. The four named fonts are optional and load from Google Fonts, falling back to your system monospace if the server has no internet access
- **Autoscroll**: follows new entries as they arrive, with pause-on-hover option
- **Export**: `.log`, `.txt` or `.json` from the widget, `.log`, `.json` or `.csv` from the Tool page, with the level of each line in the structured formats
- **Responsive**: works from wide monitors down to phones
- **Theme Support**: Black, Gray, Azure and White
- **Languages**: English, Greek, German, French, Italian, Spanish, Portuguese (Portugal and Brazil), Russian, Swedish and Chinese (simplified and traditional), following the language chosen in Unraid
- **Independent Settings**: Dashboard widget and Tool page configured separately, each with its own Automatic refresh, Autoscroll and Pause on hover
- **Performance Friendly**: single-source polling, content hash detection, pre-compiled regex, smart tail limits

### Dashboard Widget PC Screen

The server in the pictures, its containers and its logs are invented.

<table>
  <tr>
    <td align="center" width="50%"><img src="screenshots/pc-dashboard-full-settings-syntax-on.png" width="400" alt="The System menu, with syntax highlighting on"><br><sub>The System menu, with syntax highlighting on</sub></td>
    <td align="center" width="50%"><img src="screenshots/pc-dashboard-full-settings-syntax-on-docker.png" width="400" alt="The Docker menu, green for a running container and red for a stopped one"><br><sub>The Docker menu, green for a running container and red for a stopped one</sub></td>
  </tr>
  <tr>
    <td align="center" width="50%"><img src="screenshots/widget-vms.png" width="400" alt="The log of a virtual machine"><br><sub>The log of a virtual machine</sub></td>
    <td align="center" width="50%"><img src="screenshots/widget-scripts.png" width="400" alt="The log of a user script, green while it runs"><br><sub>The log of a user script, green while it runs</sub></td>
  </tr>
  <tr>
    <td align="center" width="50%"><img src="screenshots/widget-container.png" width="400" alt="The log of a container"><br><sub>The log of a container</sub></td>
    <td align="center" width="50%"><img src="screenshots/widget-custom.png" width="400" alt="A custom log, here one with the date in its path"><br><sub>A custom log, here one with the date in its path</sub></td>
  </tr>
  <tr>
    <td align="center" width="50%"><img src="screenshots/widget-filter.png" width="400" alt="The Filter menu. A click on a counter under the log does the same"><br><sub>The Filter menu. A click on a counter under the log does the same</sub></td>
    <td align="center" width="50%"><img src="screenshots/widget-search.png" width="400" alt="Search marks the matches, Enter goes from one to the next"><br><sub>Search marks the matches, Enter goes from one to the next</sub></td>
  </tr>
  <tr>
    <td align="center" width="50%"><img src="screenshots/widget-syntax.png" width="400" alt="The Syntax menu, here for a log in JSON"><br><sub>The Syntax menu, here for a log in JSON</sub></td>
    <td align="center" width="50%"><img src="screenshots/widget-login.png" width="400" alt="Logins, successful or not, are announced in the bottom line"><br><sub>Logins, successful or not, are announced in the bottom line</sub></td>
  </tr>
  <tr>
    <td align="center" width="50%"><img src="screenshots/widget-new-lines.png" width="400" alt="What the last refresh brought"><br><sub>What the last refresh brought</sub></td>
    <td align="center" width="50%"><img src="screenshots/widget-no-answer.png" width="400" alt="When a refresh fails, the log stays with the reason and its time"><br><sub>When a refresh fails, the log stays with the reason and its time</sub></td>
  </tr>
  <tr>
    <td align="center" width="50%"><img src="screenshots/widget-taller.png" width="400" alt="Taller, by dragging the corner of the log"><br><sub>Taller, by dragging the corner of the log</sub></td>
    <td align="center" width="50%"><img src="screenshots/widget-trimmed.png" width="400" alt="The counters, the clock, the menus and the bottom line can be hidden"><br><sub>The counters, the clock, the menus and the bottom line can be hidden</sub></td>
  </tr>
</table>

### Tool Page PC Screen

<p align="center">
  <img src="screenshots/pc-tool-page-full-settings-syntax-on.png" alt="Every source in the sidebar, with its state and its size"><br>
  <sub>Every source in the sidebar, with its state and its size</sub>
</p>

<p align="center">
  <img src="screenshots/tool-merge.png" alt="Merge, three logs in one list in the order things happened"><br>
  <sub>Merge, three logs in one list in the order things happened</sub>
</p>

<table>
  <tr>
    <td align="center" width="50%"><img src="screenshots/tool-level.png" width="400" alt="One level, with a click on its counter"><br><sub>One level, with a click on its counter</sub></td>
    <td align="center" width="50%"><img src="screenshots/tool-filter.png" width="400" alt="The Filter menu, by threshold"><br><sub>The Filter menu, by threshold</sub></td>
  </tr>
  <tr>
    <td align="center" width="50%"><img src="screenshots/tool-menu.png" width="400" alt="Select a few characters and right-click"><br><sub>Select a few characters and right-click</sub></td>
    <td align="center" width="50%"><img src="screenshots/tool-filter-on.png" width="400" alt="Only the lines that contain them are left"><br><sub>Only the lines that contain them are left</sub></td>
  </tr>
  <tr>
    <td align="center" width="50%"><img src="screenshots/tool-search.png" width="400" alt="Search keeps the lines that contain the text"><br><sub>Search keeps the lines that contain the text</sub></td>
    <td align="center" width="50%"><img src="screenshots/tool-paused.png" width="400" alt="The pointer over the log holds it still"><br><sub>The pointer over the log holds it still</sub></td>
  </tr>
  <tr>
    <td align="center" width="50%"><img src="screenshots/tool-refresh-off.png" width="400" alt="With Automatic refresh off there is a Refresh now button"><br><sub>With Automatic refresh off there is a Refresh now button</sub></td>
    <td align="center" width="50%"><img src="screenshots/tool-vm.png" width="400" alt="A virtual machine on the Tool page"><br><sub>A virtual machine on the Tool page</sub></td>
  </tr>
</table>

## Installation

### Community Applications (recommended)
1. Open **Community Applications** in Unraid
2. Search for **Logs Viewer**
3. Click **Install**

### Manual
1. Go to **Plugins** in Unraid
2. Click **Install Plugin**
3. Paste the URL:
```
https://raw.githubusercontent.com/Lazaros-Chalkidis/unraid-logsviewer/main/logsviewer.plg
```
4. Click **Install**

## Configuration

Go to **Settings → Logs Viewer Settings** after installing. Four tabs: Dashboard Widget, Tool Page, Backup Logs and Alerts, each with their own settings.
The full-screen viewer lives under **Tools → Viewers Suite → Logs Viewer**.

The [guide](GUIDE.md) walks through the parts that are not obvious the first time.

| Setting | What it does |
|---------|-------------|
| Auto Refresh | Enable/disable live polling. With it off, the Tool page gets a Refresh now button |
| Refresh Interval | Poll frequency in seconds |
| Tail Lines | Cap the number of lines shown |
| Font Size & Family | Adjust log readability |
| Theme Preset | Color scheme for the log panel (Default, Terminal, Dim, High Contrast, Midnight, Ocean, Monokai) |
| Syntax Highlighting | Pick Highlight.js or Prism.js |
| Search | Enable in-log search with highlighting |
| Filter Dropdown | Quick severity filter in the tabs rail |
| Badges / Timestamp / Toast | Toggle individual footer elements |
| Export Format | Default format for downloads (.log / .txt / .json on the widget, .log / .json / .csv on the Tool page) |
| Log Sources | Choose which System logs, Docker containers, VMs, user scripts and custom logs to show |
| Custom Log Paths | Add your own log files, shared across all four tabs |
| Backup Enabled | Turn scheduled backups on/off |
| Backup Schedule | Time of day the backup runs |
| Backup Frequency | Every day, or every 2, 3 or 4 days |
| Backup Storage | Path where backup archives are stored |
| Backup Retention | How many months of backups to keep (1 to 6) |
| Alerts Enabled | Turn log scanning on/off |
| Alerts Interval | How often the scanner runs (1, 2 or 5 minutes) |
| Alert Rules | Add, edit or remove pattern-based rules with severity, sources and cooldown |

## Log Sources

<table>
  <tr>
    <td align="center" width="50%"><img src="screenshots/settings-sources.png" width="400" alt="System logs and containers. A container that is gone keeps its tick"><br><sub>System logs and containers. A container that is gone keeps its tick</sub></td>
    <td align="center" width="50%"><img src="screenshots/settings-sources-more.png" width="400" alt="Virtual machines, user scripts and custom logs"><br><sub>Virtual machines, user scripts and custom logs</sub></td>
  </tr>
</table>

### System Logs
Syslog, Syslog Previous, Dmesg, Nginx Errors, GraphQL API, PHP Log, Libvirt. Selectable per page.

### Docker Logs
Automatically discovers all containers. Each entry shows a green or red dot for running/stopped state. Select which ones to monitor.

### VM Logs
Automatically discovers all VMs. Same status dots. Select which ones to monitor.

### User Scripts Logs
Reads the scripts installed in the User Scripts plugin and lists them with a checkbox. The log is the one User Scripts itself keeps, so it appears after a script has run in the background or on a schedule. A run started with **Run Script** streams to the browser and leaves no file behind. The section is hidden when User Scripts is not installed.

### Custom Logs
Add any log file under `/var/log`, `/mnt/user` or `/mnt/cache`. Paths are defined once and are then available on the Tool page, the widget, Alerts and Backup.

A path can carry the date. `{YYYY}`, `{MM}` and `{DD}` are replaced with today's year, month and day, so `/var/log/hosts/{YYYY}/{MM}/{DD}/nginx/access.log` always points at today's file. Alerts pick up the new file on their own, and a backup takes the file of the day it runs.

<table>
  <tr>
    <td align="center" width="50%"><img src="screenshots/settings-custom-paths.png" width="400" alt="One list of custom logs for all four tabs"><br><sub>One list of custom logs for all four tabs</sub></td>
    <td align="center" width="50%"><img src="screenshots/settings-custom-refused.png" width="400" alt="A path outside the allowed folders is refused"><br><sub>A path outside the allowed folders is refused</sub></td>
  </tr>
</table>

## Log Backups

Compressed backups of the log sources you enable (system, Docker, VMs, user scripts, custom) to a storage path of your choice.

Settings include:
- Backup time (configurable hour)
- Backup frequency: every day, or every 2, 3 or 4 days
- Storage path (defaults to `/mnt/user/appdata/Logs-Viewer-Backup`)
- Retention from 1 to 6 months, with automatic cleanup of older backups
- Calendar view in the Settings page showing available dates
- One-click ZIP download for any backup date

A backup folder the plugin creates is restricted to root (700) and every backup file is saved readable by root only (600), so backups are not exposed through Samba shares. A folder that already exists keeps its permissions.

Backups are put together inside the backup folder, not in RAM, so a large log cannot use up the server's memory. Nothing is backed up while the array is stopped.

<table>
  <tr>
    <td align="center" width="50%"><img src="screenshots/settings-backup.png" width="400" alt="Where the backups go, how often and for how long"><br><sub>Where the backups go, how often and for how long</sub></td>
    <td align="center" width="50%"><img src="screenshots/settings-calendar.png" width="400" alt="The calendar, with a download for each backup"><br><sub>The calendar, with a download for each backup</sub></td>
  </tr>
</table>

## Alerts

The alert system scans log sources at regular intervals and sends notifications through Unraid's built-in notification system when a pattern match is found.

**How it works:**
- Define rules with a name, text or regex pattern, target sources and severity level. Any source can be targeted, including user script and custom logs
- A rule for Docker watches every container, except the ones you name in it
- Set a cooldown per rule to avoid repeated notifications for the same event
- The scanner runs as a cron job every 1, 2 or 5 minutes depending on your setting
- Matches are logged in the alert history (visible in the Settings page) and pushed as Unraid notifications

**Built-in presets (one click):**
- Failed Login (syslog)
- Disk Error (syslog, dmesg)
- Out of Memory (syslog, dmesg)
- Kernel Panic (syslog, dmesg)
- Array Error (syslog)
- Docker Crash (docker logs)

You can add your own rules on top of these.

<table>
  <tr>
    <td align="center" width="50%"><img src="screenshots/settings-rule.png" width="400" alt="A rule, with its pattern, severity, cooldown, tags and sources, and a container it leaves out"><br><sub>A rule, with its pattern, severity, cooldown, tags and sources, and a container it leaves out</sub></td>
    <td align="center" width="50%"><img src="screenshots/settings-history.png" width="400" alt="The alert history, where any rule can be muted"><br><sub>The alert history, where any rule can be muted</sub></td>
  </tr>
  <tr>
    <td align="center" width="50%"><img src="screenshots/settings-mitre.png" width="400" alt="MITRE ATT&amp;CK techniques, ready to add as tags"><br><sub>MITRE ATT&amp;CK techniques, ready to add as tags</sub></td>
    <td align="center" width="50%"><img src="screenshots/settings-not-saved.png" width="400" alt="A pattern that cannot work is not saved"><br><sub>A pattern that cannot work is not saved</sub></td>
  </tr>
</table>

## Export Formats

| Format | Where | What is in the file |
|--------|-------|---------------------|
| `.log` | Widget and Tool page | The log as plain text. From Merge, each line starts with its source, such as `[Syslog]` |
| `.txt` | Widget | The log as plain text |
| `.json` | Widget | `timestamp`, `level` and `message` for each line, with `hostname` and `service` when the line has them |
| `.json` | Tool page | `severity` and `line` for each line, and `source` when it comes from Merge |
| `.csv` | Tool page | The same columns. A line starting with `=`, `+`, `-` or `@` gets an apostrophe in front, so a spreadsheet does not run it as a formula |

### Settings Page PC Screen

<p align="center">
  <img src="screenshots/pc-settings-page.png" alt="The Dashboard Widget tab, with two of its sections open"><br>
  <sub>The Dashboard Widget tab, with two of its sections open</sub>
</p>

<table>
  <tr>
    <td align="center" width="50%"><img src="screenshots/settings-tool.png" width="400" alt="The Tool page has its own settings"><br><sub>The Tool page has its own settings</sub></td>
    <td align="center" width="50%"><img src="screenshots/settings-layout.png" width="400" alt="The search, the export, the layout and the autoscroll of the widget"><br><sub>The search, the export, the layout and the autoscroll of the widget</sub></td>
  </tr>
</table>

### Themes

<table>
  <tr>
    <td align="center" width="50%"><img src="screenshots/widget-black.png" width="400" alt="Black"><br><sub>Black</sub></td>
    <td align="center" width="50%"><img src="screenshots/widget-white.png" width="400" alt="White"><br><sub>White</sub></td>
  </tr>
  <tr>
    <td align="center" width="50%"><img src="screenshots/widget-azure.png" width="400" alt="Azure"><br><sub>Azure</sub></td>
    <td align="center" width="50%"><img src="screenshots/widget-gray.png" width="400" alt="Gray"><br><sub>Gray</sub></td>
  </tr>
  <tr>
    <td align="center" width="50%"><img src="screenshots/tool-white.png" width="400" alt="The Tool page in White"><br><sub>The Tool page in White</sub></td>
    <td align="center" width="50%"><img src="screenshots/tool-azure.png" width="400" alt="The Tool page in Azure"><br><sub>The Tool page in Azure</sub></td>
  </tr>
</table>

### Log Colors and Text Size

<table>
  <tr>
    <td align="center" width="50%"><img src="screenshots/preset-terminal.png" width="400" alt="Terminal"><br><sub>Terminal</sub></td>
    <td align="center" width="50%"><img src="screenshots/preset-dim.png" width="400" alt="Dim"><br><sub>Dim</sub></td>
  </tr>
  <tr>
    <td align="center" width="50%"><img src="screenshots/preset-contrast.png" width="400" alt="High Contrast"><br><sub>High Contrast</sub></td>
    <td align="center" width="50%"><img src="screenshots/preset-midnight.png" width="400" alt="Midnight"><br><sub>Midnight</sub></td>
  </tr>
  <tr>
    <td align="center" width="50%"><img src="screenshots/preset-ocean.png" width="400" alt="Ocean"><br><sub>Ocean</sub></td>
    <td align="center" width="50%"><img src="screenshots/preset-monokai.png" width="400" alt="Monokai"><br><sub>Monokai</sub></td>
  </tr>
  <tr>
    <td align="center" width="50%"><img src="screenshots/widget-own-color.png" width="400" alt="A background color of your own, the letters follow it"><br><sub>A background color of your own, the letters follow it</sub></td>
    <td align="center" width="50%"><img src="screenshots/widget-large-text.png" width="400" alt="Large text"><br><sub>Large text</sub></td>
  </tr>
</table>

### Languages

<table>
  <tr>
    <td align="center" width="50%"><img src="screenshots/lang-greek.png" width="400" alt="Greek"><br><sub>Greek</sub></td>
    <td align="center" width="50%"><img src="screenshots/lang-german.png" width="400" alt="German"><br><sub>German</sub></td>
  </tr>
  <tr>
    <td align="center" width="50%"><img src="screenshots/lang-french.png" width="400" alt="French"><br><sub>French</sub></td>
    <td align="center" width="50%"><img src="screenshots/lang-italian.png" width="400" alt="Italian"><br><sub>Italian</sub></td>
  </tr>
  <tr>
    <td align="center" width="50%"><img src="screenshots/lang-spanish.png" width="400" alt="Spanish"><br><sub>Spanish</sub></td>
    <td align="center" width="50%"><img src="screenshots/lang-portuguese.png" width="400" alt="Portuguese (Portugal)"><br><sub>Portuguese (Portugal)</sub></td>
  </tr>
  <tr>
    <td align="center" width="50%"><img src="screenshots/lang-portuguese-brazil.png" width="400" alt="Portuguese (Brazil)"><br><sub>Portuguese (Brazil)</sub></td>
    <td align="center" width="50%"><img src="screenshots/lang-russian.png" width="400" alt="Russian"><br><sub>Russian</sub></td>
  </tr>
  <tr>
    <td align="center" width="50%"><img src="screenshots/lang-swedish.png" width="400" alt="Swedish"><br><sub>Swedish</sub></td>
    <td align="center" width="50%"><img src="screenshots/lang-chinese.png" width="400" alt="Chinese (simplified)"><br><sub>Chinese (simplified)</sub></td>
  </tr>
  <tr>
    <td align="center" width="50%"><img src="screenshots/lang-chinese-traditional.png" width="400" alt="Chinese (traditional)"><br><sub>Chinese (traditional)</sub></td>
    <td align="center" width="50%"><img src="screenshots/lang-settings.png" width="400" alt="The settings in Greek"><br><sub>The settings in Greek</sub></td>
  </tr>
</table>

### Phone

<table>
  <tr>
    <td align="center" width="50%"><img src="screenshots/phone-widget.png" width="300" alt="The widget"><br><sub>The widget</sub></td>
    <td align="center" width="50%"><img src="screenshots/phone-history.png" width="300" alt="The alert history"><br><sub>The alert history</sub></td>
  </tr>
  <tr>
    <td align="center" width="50%"><img src="screenshots/phone-tool.png" width="300" alt="The Tool page"><br><sub>The Tool page</sub></td>
    <td align="center" width="50%"><img src="screenshots/phone-merge.png" width="300" alt="Merge"><br><sub>Merge</sub></td>
  </tr>
</table>

## Development

### Requirements
- Unraid 7.2.0 or later
- Bash (for the build script)

### Build
```bash
./build.sh                  # release
./build.sh "" dev           # dev build
./build.sh "" "" local      # local build (embedded package, no internet)
```

### Project Structure
```
unraid-logsviewer/
├── source/
│   ├── css/                        # widget.css, tool.css, tool-logs.css, settings.css
│   ├── js/                         # widget and tool page scripts
│   ├── include/                    # api endpoint, alert scanner, translation helper, tool page partials
│   ├── languages/                  # one file per language, named with Unraid's code for it
│   ├── event/                      # cron reload at boot, alert history saved at array stop
│   ├── vendor/                     # hljs + prism (local bundles)
│   ├── Logsviewer.page             # Dashboard widget
│   ├── LogsviewerTool.page         # Tools page
│   ├── LogsviewerSettings.page     # Settings page
│   ├── logsviewer-alerts.sh        # Alert scanner cron wrapper
│   └── logsviewer-backup.sh        # Backup cron wrapper
├── screenshots/
├── mockups/                        # drawings used by the guide
├── tools/                          # make_mockups.py redraws them
├── build.sh
├── CHANGELOG.md
├── GUIDE.md
├── logsviewer.plg
└── logsviewer.xml
```

### Translations

The pages follow the language chosen in Unraid. Every language is one file in `source/languages/`, named with Unraid's own code for it, and holds the English text on the left and the translation on the right:

```js
window.lvI18nMessages = {
    "Add Rule": "Regel toevoegen",
    "Every 2 days": "Om de 2 dagen",
    "{count} sources merged": "{count} bronnen samengevoegd"
};
```

To add one, Dutch for example, copy any of the files to `source/languages/nl_NL.js` and translate the right side. The names in braces are filled in by the code: keep them as they are and put them where the sentence needs them. Markup is shown as text. The build packs every file in the folder and nothing else has to change. A language without a file, and a text that a file does not have, show in English.

In the code the English text is the key. PHP prints it with `lv_e('Text')`, `lv_t` returns it without escaping, and `lv_h` is for a text with markup in its placeholders. In JavaScript they are `LVI18n.e`, `LVI18n.t` and `LVI18n.h`.

## Changelog

See [CHANGELOG.md](CHANGELOG.md)

## Support

Bug reports, feature requests or general feedback:
- [GitHub Issues](https://github.com/Lazaros-Chalkidis/unraid-logsviewer/issues)

## Author

**Lazaros Chalkidis** - [@Lazaros-Chalkidis](https://github.com/Lazaros-Chalkidis)

## License

Copyright (C) 2026-27 Logs Viewer Unraid Plugin - Lazaros Chalkidis

Licensed under the GNU General Public License v3.0 or later (GPL-3.0-or-later).
See the `LICENSE` file for the full text.

<?php
/* ============================================================================
   LOGS VIEWER
   Copyright (C) 2026-27 Lazaros Chalkidis
   License: GPLv3
   ========================================================================= */

declare(strict_types=1);

require_once '/usr/local/emhttp/plugins/dynamix/include/Helpers.php';
require_once __DIR__ . '/logsviewer-datepath.php';
require_once __DIR__ . '/logsviewer-shell.php';

final class LogsViewerEndpoint
{

    private const HARD_MAX_LINES          = 5000;
    private const BACKREAD_CAP_BYTES      = 1048576;
    private const DOCKER_CAP_BYTES        = 4194304;
    private const FORWARD_FALLBACK_CAP_BYTES = 1048576;
    private const COUNT_READ_BUF          = 1048576;
    private const COUNT_BUDGET_S          = 0.2;
    private const MICRO_CACHE_MIN_MS      = 500;
    private const MICRO_CACHE_MAX_MS      = 2000;
    private const CACHE_DIR               = '/tmp/logsviewer_cache';
    private const NONCE_FILE              = '/tmp/logsviewer_cache/nonce';
    private const NONCE_TTL               = 3600;
    private const RATE_LIMIT_FILE         = '/tmp/logsviewer_cache/rl';
    private const RATE_LIMIT_MAX          = 60;

    private const FONT_SIZES          = ['1.125rem' => 'Default', '1.25rem' => 'Large'];
    private const LINE_LIMITS         = ['0' => 'Full log - Default', '200' => '200', '500' => '500', '800' => '800', '1500' => '1500'];
    private const DEFAULT_SYSTEM_LOGS = 'syslog,dmesg,graphql-api.log,nginx-error';

    private const NOTES = [
        'Log is empty.',
        'VM log is empty.',
        'No log for today yet.',
        'Log file not found or not readable.',
        'Log exists but could not be read.',
        'Docker did not answer in time.',
        'Started. Nothing written yet.',
        'Running. Nothing written yet.',
        'Running in the foreground. The output is going to the User Scripts window, not to a file.',
        'No log on disk. This script has not run in the background since the last boot, or its last run was in the foreground.',
    ];

    public const SETTINGS = [
        'REFRESH_ENABLED'                  => ['1', 'switch'],
        'REFRESH_INTERVAL'                 => ['10', ['3' => '3s', '5' => '5s', '10' => '10s - Default', '20' => '20s', '30' => '30s', '60' => '60s']],
        'LOG_FONT_SIZE'                    => ['1.125rem', self::FONT_SIZES],
        'LOG_BG_COLOR'                     => ['', 'color'],
        'TAIL_LINES'                       => ['0', self::LINE_LIMITS],
        'LOG_FONT_FAMILY'                  => ['system', ['system' => 'System Mono - Default', 'monospace' => 'Generic Monospace', 'jetbrains' => 'JetBrains Mono (web font)', 'fira' => 'Fira Code (web font)', 'sourcecodepro' => 'Source Code Pro (web font)', 'ibmplex' => 'IBM Plex Mono (web font)']],
        'THEME_PRESET'                     => ['default', ['default' => 'Default - Current', 'terminal' => 'Terminal', 'dim' => 'Dim', 'contrast' => 'High Contrast', 'midnight' => 'Midnight', 'ocean' => 'Ocean', 'monokai' => 'Monokai']],
        'HIGHLIGHT_ENABLED'                => ['1', 'switch'],
        'HIGHLIGHT_MODE'                   => ['full', ['full' => 'Full - Default', 'keywords' => 'Keywords only']],
        'SYNTAX_HIGHLIGHTING'              => ['0', 'switch'],
        'SYNTAX_ENGINE'                    => ['hljs', ['hljs' => 'Highlight.js - Default', 'prism' => 'Prism']],
        'SEARCH_ENABLED'                   => ['0', 'switch'],
        'SEARCH_HIGHLIGHT'                 => ['0', 'switch'],
        'AUTO_SCROLL_DEFAULT'              => ['1', ['1' => 'On - Default', '0' => 'Off']],
        'PAUSE_ON_HOVER'                   => ['0', 'switch'],
        'SHOW_BADGES'                      => ['1', 'switch'],
        'SHOW_TOTAL_LINES'                 => ['1', 'switch'],
        'SHOW_TIMESTAMP'                   => ['1', 'switch'],
        'SHOW_FILTER_DROPDOWN'             => ['1', 'switch'],
        'SHOW_TOAST'                       => ['1', 'switch'],
        'EXPORT_FORMAT'                    => ['log', ['log' => '.log - Default', 'txt' => '.txt', 'json' => '.json']],
        'EXPORT_INCLUDE_TIMESTAMP'         => ['1', 'switch'],
        'TOOL_LOG_FONT_SIZE'               => ['1.125rem', self::FONT_SIZES],
        'TOOL_TAIL_LINES'                  => ['0', self::LINE_LIMITS],
        'TOOL_REFRESH_ENABLED'             => ['1', 'switch'],
        'TOOL_REFRESH_SECS'                => ['5', ['3' => '3 seconds', '5' => '5 seconds - Default', '10' => '10 seconds', '20' => '20 seconds']],
        'TOOL_EXPORT_FORMAT'               => ['txt', ['txt' => 'Plain text (.log) - Default', 'json' => 'JSON (.json)', 'csv' => 'CSV (.csv)']],
        'TOOL_AUTO_SCROLL'                 => ['1', 'switch'],
        'TOOL_PAUSE_ON_HOVER'              => ['1', 'switch'],
        'DASH_ENABLED_SYSTEM_LOGS'         => [self::DEFAULT_SYSTEM_LOGS, 'system'],
        'DASH_ENABLED_DOCKER_CONTAINERS'   => ['', 'docker'],
        'DASH_ENABLED_VMS'                 => ['', 'vm'],
        'DASH_ENABLED_USER_SCRIPTS'        => ['', 'script'],
        'DASH_ENABLED_CUSTOM_LOGS'         => ['', 'custom'],
        'TOOL_ENABLED_SYSTEM_LOGS'         => [self::DEFAULT_SYSTEM_LOGS, 'system'],
        'TOOL_ENABLED_DOCKER_CONTAINERS'   => ['', 'docker'],
        'TOOL_ENABLED_VMS'                 => ['', 'vm'],
        'TOOL_ENABLED_USER_SCRIPTS'        => ['', 'script'],
        'TOOL_ENABLED_CUSTOM_LOGS'         => ['', 'custom'],
        'BACKUP_ENABLED'                   => ['0', 'switch'],
        'BACKUP_RETENTION'                 => ['3', ['1' => '1 Month', '2' => '2 Months', '3' => '3 Months - Default', '4' => '4 Months', '5' => '5 Months', '6' => '6 Months']],
        'BACKUP_STORAGE'                   => ['/mnt/user/appdata/Logs-Viewer-Backup', 'folder'],
        'BACKUP_SCHEDULE'                  => ['23', ['23' => '23:59 - Default', '0' => '00:00', '2' => '02:00', '4' => '04:00', '6' => '06:00']],
        'BACKUP_INTERVAL_DAYS'             => ['1', ['1' => 'Every day - Default', '2' => 'Every 2 days', '3' => 'Every 3 days', '4' => 'Every 4 days']],
        'BACKUP_ENABLED_SYSTEM_LOGS'       => ['', 'system'],
        'BACKUP_ENABLED_DOCKER_CONTAINERS' => ['', 'docker'],
        'BACKUP_ENABLED_VMS'               => ['', 'vm'],
        'BACKUP_ENABLED_USER_SCRIPTS'      => ['', 'script'],
        'BACKUP_ENABLED_CUSTOM_LOGS'       => ['', 'custom'],
        'ALERTS_ENABLED'                   => ['0', 'switch'],
        'ALERTS_INTERVAL'                  => ['2', ['1' => 'Every 1 minute', '2' => 'Every 2 minutes - Default', '5' => 'Every 5 minutes']],
    ];

    public const CUSTOM_PATHS_FILE    = '/boot/config/plugins/logsviewer/custom-paths.json';
    private const USER_SCRIPTS_DIR    = '/boot/config/plugins/user.scripts/scripts';
    private const USER_SCRIPTS_TMP    = '/tmp/user.scripts/tmpScripts';
    public const ALERT_RULES_FILE     = '/boot/config/plugins/logsviewer/alerts-rules.json';
    private const ALERT_MUTES_FILE    = '/boot/config/plugins/logsviewer/alert-mutes.json';
    private const CFG_FILE            = '/boot/config/plugins/logsviewer/logsviewer.cfg';
    private const ALERTS_SCAN_SCRIPT  = '/usr/local/emhttp/plugins/logsviewer/include/logsviewer-alerts-scan.php';

    public function __construct()
    {
        if (lv_cache_dir() === null) $this->json(['error' => 'Cache folder not usable'], 503);
    }

    private static function writeTemp(string $path, string $data, int $newFileMode = 0644): ?string
    {
        $dir = dirname($path);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) return null;

        $mode = is_file($path) ? (@fileperms($path) & 0777) : $newFileMode;
        $tmp  = $path . '.' . getmypid() . '.tmp';

        if (@file_put_contents($tmp, $data, LOCK_EX) === false) { @unlink($tmp); return null; }
        @chmod($tmp, $mode);
        return $tmp;
    }

    private static function atomicWrite(string $path, string $data, int $newFileMode = 0644): bool
    {
        $tmp = self::writeTemp($path, $data, $newFileMode);
        if ($tmp === null) return false;
        if (@rename($tmp, $path)) return true;
        @unlink($tmp);
        return false;
    }

    public static function writeAll(array $files): bool
    {
        $old = $new = $done = [];
        $ok  = true;
        foreach ($files as $path => $data) {
            $old[$path] = is_file($path) ? @file_get_contents($path) : null;
            if ($old[$path] === $data) continue;
            $new[$path] = $data === null ? '' : self::writeTemp($path, $data);
            $ok = $old[$path] !== false && $new[$path] !== null;
            if (!$ok) break;
        }
        foreach ($ok ? $new : [] as $path => $tmp) {
            $ok = $tmp === '' ? @unlink($path) : @rename($tmp, $path);
            if (!$ok) break;
            $done[] = $path;
        }
        if ($ok) return true;

        foreach (array_filter($new) as $tmp) @unlink($tmp);
        foreach ($done as $path) $old[$path] === null ? @unlink($path) : self::atomicWrite($path, $old[$path]);
        return false;
    }

    public static function readCfg(): array
    {
        return array_filter(parse_plugin_cfg('logsviewer', true) ?: [], 'is_string');
    }

    private static function hexColor(string $value): string
    {
        if (!preg_match('/^#?([0-9a-f]{3}|[0-9a-f]{6})$/iD', trim($value), $m)) return '';
        return '#' . strtolower(strlen($m[1]) === 3 ? preg_replace('/./', '$0$0', $m[1]) : $m[1]);
    }

    public static function settings(array $cfg): array
    {
        $clean = [];
        foreach (self::SETTINGS as $key => [$default, $type]) {
            $value = $cfg[$key] ?? $default;
            if (is_array($type))        $clean[$key] = isset($type[$value]) ? $value : $default;
            elseif ($type === 'switch') $clean[$key] = $value === '1' ? '1' : '0';
            elseif ($type === 'color')  $clean[$key] = self::hexColor($value);
            elseif ($type === 'folder') $clean[$key] = self::backupPath($value) ?? $value;
            else                        $clean[$key] = self::cleanSources($type, $value);
        }
        return $clean;
    }

    public static function cfgToIni(array $cfg): string
    {
        $ini = '';
        foreach ($cfg as $key => $value) {
            $value = preg_replace('/[\x00-\x1f\x7f]/', '', (string)$value);
            $value = str_replace('"', '\"', $value);
            $ini .= "{$key}=\"{$value}\"\n";
        }
        return $ini;
    }

    private static function storableName(string $name): bool
    {
        return $name !== '' && strlen($name) <= 255 && trim($name) === $name
            && preg_match('/[\x00-\x1f\x7f,"<>\\\\\/]|\$\{/u', $name) === 0
            && html_entity_decode($name) === $name;
    }

    private static function validSource(string $category, string $key): bool
    {
        switch ($category) {
            case 'system': return isset(LV_SYSTEM_LOGS[$key]) || self::validSource('custom', $key) || self::validSource('script', $key);
            case 'docker': return preg_match('/^[a-zA-Z0-9][a-zA-Z0-9._-]{0,63}$/', $key) === 1;
            case 'vm':     return self::storableName($key);
            case 'script': return strncmp($key, 'script:', 7) === 0 && strpos($key, '..') === false && self::storableName(substr($key, 7));
            case 'custom': return preg_match('/^custom:[a-z0-9-]+$/', $key) === 1;
        }
        return false;
    }

    public static function cleanSources(string $category, string $csv): string
    {
        $keys = array_map('trim', explode(',', $csv));
        return implode(',', array_unique(array_filter($keys, fn($key) => self::validSource($category, $key))));
    }

    public static function backupPath(string $path): ?string
    {
        $path = rtrim(trim($path), '/');
        if (strncmp($path, '/mnt/user/', 10) !== 0 || strlen($path) >= 4096) return null;
        foreach (explode('/', substr($path, 10)) as $segment) {
            if ($segment === '.' || $segment === '..' || !self::storableName($segment)) return null;
        }
        return $path;
    }

    public static function migrateLegacySources(array &$cfg): bool
    {
        if (($cfg['MIGRATED_DASH_SOURCES'] ?? '0') === '1') return false;
        if (array_key_exists('DASH_ENABLED_SYSTEM_LOGS', $cfg)) return false;

        $legacySystem = (string)($cfg['ENABLED_SYSTEM_LOGS'] ?? ($cfg['ENABLED_SCRIPTS'] ?? ''));
        $legacyDocker = (string)($cfg['ENABLED_DOCKER_CONTAINERS'] ?? '');
        $legacyVm     = (string)($cfg['ENABLED_VMS'] ?? '');
        if ($legacySystem === '' && $legacyDocker === '' && $legacyVm === '') return false;

        $cfg['DASH_ENABLED_SYSTEM_LOGS']       = $legacySystem;
        $cfg['DASH_ENABLED_DOCKER_CONTAINERS'] = $legacyDocker;
        $cfg['DASH_ENABLED_VMS']               = $legacyVm;
        $cfg['MIGRATED_DASH_SOURCES']          = '1';

        return self::atomicWrite(self::CFG_FILE, self::cfgToIni($cfg));
    }

    private static function customKey(string $label): string
    {
        $slug = strtolower(trim($label));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim((string)$slug, '-');
        if ($slug === '') $slug = 'custom';
        return 'custom:' . $slug;
    }

    private static function customEntries(): array
    {
        $entries = is_file(self::CUSTOM_PATHS_FILE) ? @json_decode((string)@file_get_contents(self::CUSTOM_PATHS_FILE), true) : null;
        $clean   = [];
        foreach (is_array($entries) ? $entries : [] as $e) {
            if (!is_array($e) || !is_scalar($e['label'] ?? null) || !is_scalar($e['path'] ?? null)) continue;
            if ((string)$e['label'] !== '') $clean[] = ['label' => (string)$e['label'], 'path' => (string)$e['path']];
        }
        return $clean;
    }

    public static function customLogLabels(): array
    {
        $labels = [];
        foreach (self::customEntries() as $e) $labels[self::customKey($e['label'])] ??= $e['label'];
        return $labels;
    }

    private function getUserScriptLogs(): array
    {
        if ($this->_userScriptsCache !== null) return $this->_userScriptsCache;

        $out = [];
        foreach ((array)@glob(self::USER_SCRIPTS_DIR . '/*/script') as $scriptFile) {
            $dir    = dirname($scriptFile);
            $folder = basename($dir);
            if ($folder === '' || strpos($folder, '..') !== false) continue;

            $out[] = [
                'key'    => 'script:' . $folder,
                'label'  => self::userScriptLabel($folder),
                'folder' => $folder,
                'path'   => self::USER_SCRIPTS_TMP . '/' . $folder . '/log.txt',
            ];
        }

        usort($out, fn($a, $b) => strcasecmp($a['label'], $b['label']));
        return $this->_userScriptsCache = $out;
    }

    private function isUserScriptsAvailable(): bool
    {
        return is_dir(self::USER_SCRIPTS_DIR);
    }

    public static function foregroundScripts(): array
    {
        if (self::$_fgScriptsCache !== null) return self::$_fgScriptsCache;

        $found  = [];
        $prefix = self::USER_SCRIPTS_TMP . '/';
        foreach ((array)@glob('/proc/[0-9]*/cmdline') as $f) {
            $raw = @file_get_contents($f);
            if ($raw === false || strpos($raw, $prefix) === false) continue;
            foreach (explode("\0", $raw) as $arg) {
                if (strpos($arg, $prefix) !== 0) continue;
                $rest = substr($arg, strlen($prefix));
                $cut  = strrpos($rest, '/script');
                if ($cut) $found[substr($rest, 0, $cut)] = true;
            }
        }
        return self::$_fgScriptsCache = $found;
    }

    public static function userScriptLabel(string $folder): string
    {
        $label = trim((string)@file_get_contents(self::USER_SCRIPTS_DIR . '/' . $folder . '/name'));
        return ($label !== '' && preg_match('//u', $label)) ? $label : $folder;
    }

    public static function userScriptStatus(string $folder): string
    {
        if (is_file('/tmp/user.scripts/running/' . $folder)) return 'running';
        if (isset(self::foregroundScripts()[$folder]))       return 'foreground';
        return 'idle';
    }

    private function getUserScriptStatus(string $folder): string
    {
        return self::userScriptStatus($folder);
    }

    private function getCustomLogs(): array
    {
        $out = [];
        foreach (self::customEntries() as $e) {
            $path = lv_expand_date_path($e['path']);
            $key  = self::customKey($e['label']);
            if (isset($out[$key]) || !lv_log_path_allowed($path)) continue;
            $out[$key] = ['key' => $key, 'label' => $e['label'], 'path' => $path, 'dated' => $path !== $e['path']];
        }
        return array_values($out);
    }

    private function resolveSystemLogPath(string $label): ?string
    {
        if (isset(LV_SYSTEM_LOGS[$label])) return LV_SYSTEM_LOGS[$label][1];
        if (strpos($label, 'custom:') === 0) {
            foreach ($this->getCustomLogs() as $c) {
                if ($c['key'] === $label) return $c['path'];
            }
        }
        if (strpos($label, 'script:') === 0) {
            foreach ($this->getUserScriptLogs() as $s) {
                if ($s['key'] === $label) return $s['path'];
            }
        }
        return null;
    }

    private function resolveSystemLogName(string $label): string
    {
        if (isset(LV_SYSTEM_LOGS[$label])) return LV_SYSTEM_LOGS[$label][0];
        if (strpos($label, 'custom:') === 0) {
            foreach ($this->getCustomLogs() as $c) {
                if ($c['key'] === $label) return $c['label'];
            }
        }
        if (strpos($label, 'script:') === 0) {
            foreach ($this->getUserScriptLogs() as $s) {
                if ($s['key'] === $label) return $s['label'];
            }
        }
        return $label;
    }

    private ?array $_dockerStatesCache = null;
    private ?array $_userScriptsCache = null;
    private static ?array $_fgScriptsCache = null;
    private ?array $_vmStatesCache = null;
    private ?array $_cfgCache = null;
    private bool $_migrationDone = false;

    private function getCfg(): array
    {
        return $this->_cfgCache ??= self::readCfg();
    }

    public static function dockerStates(): array
    {
        $states = [];
        $raw = @shell_exec(lv_cmd('docker', 'ps -a --format "{{.Names}}\t{{.State}}" 2>/dev/null'));
        if ($raw) {
            foreach (array_filter(explode("\n", trim($raw))) as $line) {
                $p = explode("\t", $line);
                if (count($p) >= 2) $states[trim($p[0])] = trim($p[1]);
            }
        }
        return $states;
    }

    private function getDockerStates(): array
    {
        return $this->_dockerStatesCache ??= self::dockerStates();
    }

    public static function vmStates(): ?array
    {
        @exec(lv_cmd('virsh', 'list --all --name 2>/dev/null'), $all, $rc);
        if ($rc !== 0) return null;
        @exec(lv_cmd('virsh', 'list --state-running --name 2>/dev/null'), $running);
        $running = array_flip(array_map('trim', $running));

        $states = [];
        foreach ($all as $name) {
            $name = trim($name);
            if ($name !== '') $states[$name] = isset($running[$name]) ? 'running' : 'stopped';
        }
        return $states;
    }

    private function getVmStates(): array
    {
        return $this->_vmStatesCache ??= self::vmStates() ?? [];
    }

    public static function lightTheme(): bool
    {
        $theme = parse_plugin_cfg('dynamix', true)['display']['theme'] ?? '';
        return is_string($theme) && in_array(strtok($theme, '-'), ['white', 'azure'], true);
    }

    public static function generateNonce(): string
    {
        if (lv_cache_dir() === null) {
            lv_syslog('logsviewer_cache in /tmp is not a folder owned by root, not used');
            return '';
        }
        $file = self::NONCE_FILE;
        $now  = time();

        if (is_file($file)) {
            $data = @json_decode((string)@file_get_contents($file), true);
            if (is_array($data) && isset($data['token'], $data['ts'])
                && ($now - (int)$data['ts']) < self::NONCE_TTL) {
                return (string)$data['token'];
            }
        }

        $token = bin2hex(random_bytes(24));
        @file_put_contents($file, json_encode(['token' => $token, 'ts' => $now]), LOCK_EX);
        @chmod($file, 0600);
        return $token;
    }

    private function verifyNonce(): void
    {
        $provided = (string)(
            $_GET['_lvt'] ??
            $_SERVER['HTTP_X_LV_TOKEN'] ?? ''
        );
        if ($provided === '') { $this->json(['error' => 'Missing token'], 403); }

        $file = self::NONCE_FILE;
        if (!is_file($file)) { $this->json(['error' => 'Invalid token'], 403); }

        $data = @json_decode((string)@file_get_contents($file), true);
        if (!is_array($data) || !isset($data['token'], $data['ts'])) {
            $this->json(['error' => 'Invalid token'], 403);
        }
        if ((time() - (int)$data['ts']) > self::NONCE_TTL) {
            $this->json(['error' => 'Token expired'], 403);
        }
        if (!hash_equals((string)$data['token'], $provided)) {
            $this->json(['error' => 'Invalid token'], 403);
        }
    }

    private function enforceRateLimit(): void
    {
        $ip   = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $key  = hash('sha256', $ip);
        $file = self::RATE_LIMIT_FILE . '_' . $key;
        $now  = time();

        $data = ['count' => 0, 'window' => $now];
        if (is_file($file)) {
            $raw = @json_decode((string)@file_get_contents($file), true);
            if (is_array($raw)) $data = $raw;
        }

        if (($now - (int)$data['window']) >= 60) {
            $data = ['count' => 0, 'window' => $now];
        }

        $data['count']++;
        @file_put_contents($file, json_encode($data), LOCK_EX);
        @chmod($file, 0600);

        if ((int)$data['count'] > self::RATE_LIMIT_MAX) {
            header('Retry-After: 60');
            $this->json(['error' => 'Rate limit exceeded'], 429);
        }
    }

    public function run(): void
    {
        foreach ($_GET as $value) {
            if (!is_string($value)) $this->json(['error' => 'Invalid request'], 400);
        }

        $action = (string)($_GET['action'] ?? '');
        if ($action === 'download_backup') {
            $this->enforceLocalOrigin();
            $this->verifyNonce();
            $this->enforceRateLimit();
            $this->replyDownloadBackup();
            return;
        }

        $this->enforceAjaxGet();

        $action = (string)($_GET['action'] ?? '');
        if ($action === 'refresh_nonce') {
            $this->enforceRateLimit();
            $this->json(['token' => self::generateNonce()]);
        }

        $this->verifyNonce();
        $this->enforceRateLimit();

        $routes = [
            'get_script_states'     => fn() => $this->replyStates(),
            'discover_sources'      => fn() => $this->replyDiscoverSources(),
            'list_backups'          => fn() => $this->replyListBackups(),
            'get_alert_rules'       => fn() => $this->replyAlertRules(),
            'get_alert_history'     => fn() => $this->replyAlertHistory(),
            'clear_alert_history'   => fn() => $this->replyClearAlertHistory(),
            'run_alerts_scan'       => fn() => $this->replyRunAlertsScan(),
            'get_alert_mutes'       => fn() => $this->replyAlertMutes(),
            'set_alert_mute'        => fn() => $this->replySetAlertMute(),
            'unset_alert_mute'      => fn() => $this->replyUnsetAlertMute(),

        ];

        if (!isset($routes[$action])) {
            $this->json(['error' => 'Invalid action'], 400);
        }

        $routes[$action]();
    }

    private ?string $_contextCache = null;

    private function getContext(): string
    {
        if ($this->_contextCache === null) {
            $c = (string)($_GET['context'] ?? 'dash');
            $this->_contextCache = ($c === 'tool') ? 'tool' : 'dash';
        }
        return $this->_contextCache;
    }

    private function isToolContext(): bool
    {
        return $this->getContext() === 'tool';
    }

    private function migrateDashIfNeeded(array &$cfg): void
    {
        if ($this->_migrationDone) return;
        $this->_migrationDone = true;
        self::migrateLegacySources($cfg);
    }

    public static function csvToArray(string $csv): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $csv)), fn($v) => $v !== ''));
    }

    private function getEnabledSystem(array &$cfg, string $context): array
    {
        $key = ($context === 'tool') ? 'TOOL_ENABLED_SYSTEM_LOGS' : 'DASH_ENABLED_SYSTEM_LOGS';
        if ($context === 'dash') $this->migrateDashIfNeeded($cfg);
        return $this->csvToArray($cfg[$key] ?? self::SETTINGS[$key][0]);
    }

    private function getEnabledDocker(array &$cfg, string $context): array
    {
        $key = ($context === 'tool') ? 'TOOL_ENABLED_DOCKER_CONTAINERS' : 'DASH_ENABLED_DOCKER_CONTAINERS';
        if ($context === 'dash') $this->migrateDashIfNeeded($cfg);
        if (!array_key_exists($key, $cfg)) return [];
        return $this->csvToArray((string)($cfg[$key] ?? ''));
    }

    private function getEnabledVms(array &$cfg, string $context): array
    {
        $key = ($context === 'tool') ? 'TOOL_ENABLED_VMS' : 'DASH_ENABLED_VMS';
        if ($context === 'dash') $this->migrateDashIfNeeded($cfg);
        if (!array_key_exists($key, $cfg)) return [];
        return $this->csvToArray((string)($cfg[$key] ?? ''));
    }

    private function getEnabledScripts(array &$cfg, string $context): array
    {
        $key = ($context === 'tool') ? 'TOOL_ENABLED_USER_SCRIPTS' : 'DASH_ENABLED_USER_SCRIPTS';
        if ($context === 'dash') $this->migrateDashIfNeeded($cfg);
        if (!array_key_exists($key, $cfg)) return [];
        return $this->csvToArray((string)($cfg[$key] ?? ''));
    }

    private function getEnabledCustom(array &$cfg, string $context): array
    {
        $key = ($context === 'tool') ? 'TOOL_ENABLED_CUSTOM_LOGS' : 'DASH_ENABLED_CUSTOM_LOGS';
        if ($context === 'dash') $this->migrateDashIfNeeded($cfg);
        if (!array_key_exists($key, $cfg)) return [];
        return $this->csvToArray((string)($cfg[$key] ?? ''));
    }

    private function getMaxLines(array $cfg): int
    {
        $key = $this->isToolContext() ? 'TOOL_TAIL_LINES' : 'TAIL_LINES';
        $n   = (int)($cfg[$key] ?? 0);
        if ($n <= 0 || $n > self::HARD_MAX_LINES) $n = self::HARD_MAX_LINES;
        return $n;
    }

    private function replyDiscoverSources(): void
    {
        $cfg     = $this->getCfg();
        $context = $this->getContext();
        if ($context === 'dash') $this->migrateDashIfNeeded($cfg);

        $enabledSystem = $this->getEnabledSystem($cfg, $context);
        $enabledDocker = $this->getEnabledDocker($cfg, $context);
        $enabledVms    = $this->getEnabledVms($cfg, $context);
        $enabledCustom = $this->getEnabledCustom($cfg, $context);

        $systemLogs = [];
        foreach (LV_SYSTEM_LOGS as $key => [$name, $path]) {
            $exists       = is_file($path) && is_readable($path);
            $systemLogs[] = [
                'key'     => $key,
                'name'    => $name,
                'path'    => $path,
                'exists'  => $exists,
                'size'    => $exists ? (int)@filesize($path) : 0,
                'enabled' => in_array($key, $enabledSystem, true),
                'custom'  => false,
            ];
        }

        $enabledScripts = $this->getEnabledScripts($cfg, $context);
        $scriptsAvailable = $this->isUserScriptsAvailable();
        $userScripts = [];
        if ($scriptsAvailable) {
            foreach ($this->getUserScriptLogs() as $s) {
                $exists        = is_file($s['path']) && is_readable($s['path']);
                $userScripts[] = [
                    'key'       => $s['key'],
                    'name'      => $s['label'],
                    'path'      => $s['path'],
                    'status'    => $this->getUserScriptStatus($s['folder']),
                    'exists'    => $exists,
                    'size'      => $exists ? (int)@filesize($s['path']) : 0,
                    'enabled'   => in_array($s['key'], $enabledScripts, true),
                    'supported' => self::validSource('script', $s['key']),
                ];
            }
        }

        $customLogs = [];
        foreach ($this->getCustomLogs() as $c) {
            $exists       = is_file($c['path']) && is_readable($c['path']);
            $customLogs[] = [
                'key'     => $c['key'],
                'name'    => $c['label'],
                'path'    => $c['path'],
                'exists'  => $exists,
                'size'    => $exists ? (int)@filesize($c['path']) : 0,
                'enabled' => in_array($c['key'], $enabledCustom, true),
                'custom'  => true,
            ];
        }

        $dockerList       = $this->getDockerContainerList();
        $dockerContainers = [];
        foreach ($dockerList ?? [] as $c) {
            $c['enabled']       = in_array($c['name'], $enabledDocker, true);
            $c['supported']     = self::validSource('docker', $c['name']);
            $dockerContainers[] = $c;
        }

        $vmList = $this->getVmList();
        $vms    = [];
        foreach ($vmList ?? [] as $vm) {
            $vm['enabled']   = in_array($vm['name'], $enabledVms, true);
            $vm['supported'] = self::validSource('vm', $vm['name']);
            $vms[]           = $vm;
        }

        $this->json([
            'system' => ['available' => true,                 'sources' => $systemLogs],
            'docker' => ['available' => $dockerList !== null, 'sources' => $dockerContainers],
            'vm'     => ['available' => $vmList !== null,     'sources' => $vms],
            'script' => ['available' => $scriptsAvailable,    'sources' => $userScripts],
            'custom' => ['available' => true,                 'sources' => $customLogs],
        ]);
    }

    private function isDockerAvailable(): bool
    {
        return is_executable(lv_bin('docker'));
    }

    private function getDockerContainerList(): ?array
    {
        @exec(lv_cmd('docker', 'ps -a --format "{{.Names}}|{{.State}}|{{.ID}}" 2>/dev/null'), $lines, $rc);
        if ($rc !== 0) return null;
        if (!$lines) return [];

        $logPaths = [];
        $docker   = lv_bin('docker');
        $pathsRaw = @shell_exec(lv_cmd('sh', '-c ' . escapeshellarg($docker . ' inspect --format="{{.Name}}|{{.LogPath}}" $(' . $docker . ' ps -aq)') . ' 2>/dev/null'));
        if ($pathsRaw) {
            foreach (array_filter(explode("\n", trim($pathsRaw))) as $pLine) {
                $pp = explode('|', $pLine, 2);
                if (count($pp) === 2) {
                    $nameKey = ltrim(trim($pp[0]), '/');
                    $pathVal = trim($pp[1]);
                    if ($nameKey !== '' && $pathVal !== '') {
                        $logPaths[$nameKey] = $pathVal;
                    }
                }
            }
        }

        $logSizes = [];
        if (!empty($logPaths)) {
            $args = implode(' ', array_map('escapeshellarg', array_values($logPaths)));

            $sizesRaw = @shell_exec(lv_cmd('stat', '-c "%n|%s" -- ' . $args . ' 2>/dev/null'));
            if ($sizesRaw) {
                foreach (array_filter(explode("\n", trim($sizesRaw))) as $sLine) {
                    $sp = explode('|', $sLine, 2);
                    if (count($sp) === 2) {
                        $logSizes[trim($sp[0])] = (int)trim($sp[1]);
                    }
                }
            }
        }

        $containers = [];
        foreach ($lines as $line) {
            $parts = explode('|', $line);
            if (count($parts) < 3) continue;
            $name    = trim($parts[0]);
            $state   = trim($parts[1]);
            $id      = trim($parts[2]);
            $logPath = $logPaths[$name] ?? '';

            $logSize = ($logPath !== '' && isset($logSizes[$logPath])) ? $logSizes[$logPath] : 0;
            if ($logSize === 0 && $logPath !== '' && is_file($logPath)) {
                $logSize = (int)@filesize($logPath);
            }

            $containers[] = [
                'name'     => $name,
                'status'   => $state,
                'id'       => $id,
                'log_size' => $logSize,
            ];
        }

        usort($containers, fn($a, $b) => strcasecmp($a['name'], $b['name']));
        return $containers;
    }

    private function isVirshAvailable(): bool
    {
        return is_executable(lv_bin('virsh'));
    }

    private function getVmList(): ?array
    {
        $states = self::vmStates();
        if ($states === null) return null;

        $vms = [];
        foreach ($states as $name => $status) {
            $name    = (string)$name;
            $logPath = $this->safeVmLogPath($name) ?? '/dev/null';
            $vms[]   = [
                'name'     => $name,
                'status'   => $status,
                'log_path' => $logPath,
                'log_size' => is_file($logPath) ? (int)@filesize($logPath) : 0,
            ];
        }

        usort($vms, fn($a, $b) => strcasecmp($a['name'], $b['name']));
        return $vms;
    }

    private function replyStates(): void
    {
        $source = $_GET['source'] ?? '';
        if (!is_string($source)) {
            $this->json(['error' => 'Invalid source'], 400);
        }

        $cfg     = $this->getCfg();
        $cacheMs = $this->computeMicroCacheMs($cfg);

        if ($cacheMs > 0) {
            $cached = $this->cacheGet($cfg, $cacheMs);
            if ($cached !== null) {

                $cachedHash = md5($cached);
                $clientHash = (string)($_GET['_since_hash'] ?? '');
                if ($clientHash !== '' && preg_match('/^[a-f0-9]{32}$/', $clientHash) && $clientHash === $cachedHash) {
                    header('X-LV-Hash: ' . $cachedHash);
                    $this->json(['unchanged' => true, '_hash' => $cachedHash], 200);
                }
                http_response_code(200);
                header('Content-Type: application/json');
                header('Cache-Control: no-cache, must-revalidate');
                header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
                header('X-Content-Type-Options: nosniff');
                header('X-Frame-Options: SAMEORIGIN');
                header('Referrer-Policy: same-origin');
                header("Content-Security-Policy: default-src 'none'");
                header('X-LV-Hash: ' . $cachedHash);
                echo $cached;
                exit;
            }
        }

        $context  = $this->getContext();
        if ($context === 'dash') $this->migrateDashIfNeeded($cfg);
        $category = (string)($_GET['category'] ?? 'system');

        $singleSource = ($source !== '') ? $source : null;

        $normTs = (($_GET['_normts'] ?? '') === '1');

        if ($category === 'docker') {
            $rows = $this->fetchDockerLogs($cfg, $context, $singleSource, $normTs);
        } elseif ($category === 'vm') {
            $rows = $this->fetchVmLogs($cfg, $context, $singleSource);
        } elseif ($category === 'script') {
            $rows = $this->fetchUserScriptLogs($cfg, $context, $singleSource);
        } elseif ($category === 'custom') {
            $rows = $this->fetchCustomLogs($cfg, $context, $singleSource);
        } else {
            $rows = $this->fetchSystemLogs($cfg, $context, $singleSource);
        }

        $jsonOut = json_encode($rows, JSON_INVALID_UTF8_SUBSTITUTE);
        if ($cacheMs > 0 && $jsonOut !== false) {
            $this->cachePut($cfg, (string)$jsonOut);
        }

        if ($jsonOut !== false) {
            $contentHash = md5((string)$jsonOut);
            $clientHash  = (string)($_GET['_since_hash'] ?? '');

            if ($clientHash !== '' && preg_match('/^[a-f0-9]{32}$/', $clientHash) && $clientHash === $contentHash) {
                header('X-LV-Hash: ' . $contentHash);
                $this->json(['unchanged' => true, '_hash' => $contentHash], 200);
            }

            header('X-LV-Hash: ' . $contentHash);
        }

        $this->json($rows, 200);
    }

    private static function note(string $text): string
    {
        return in_array($text, self::NOTES, true) ? $text : '';
    }

    private function fetchSystemLogs(array $cfg, string $context, ?string $singleSource = null): array
    {
        $labels   = $this->getEnabledSystem($cfg, $context);
        if ($singleSource !== null) {
            $labels = in_array($singleSource, $labels, true) ? [$singleSource] : [];
        }
        $maxLines = $this->getMaxLines($cfg);
        $rows     = [];

        foreach ($labels as $label) {
            $path = $this->resolveSystemLogPath($label);
            if ($path === null) continue;

            [$fh, $snapSize] = $this->openSnapshot($path);
            if ($fh === null) {
                $text = "Log file not found or not readable."; $total = null;
            } elseif ($snapSize === 0) {
                fclose($fh); $text = "Log is empty."; $total = 0;
            } else {
                $text  = $this->tailFromSnapshot($fh, $snapSize, $maxLines);
                fclose($fh);
                $total = $this->fastCountLines($path);
            }

            $text   = $this->forceValidUtf8($text);
            $rows[] = [
                'name'         => $label,
                'display_name' => $this->resolveSystemLogName($label),
                'status'       => 'idle',
                'log'          => htmlspecialchars(trim($text), ENT_QUOTES, 'UTF-8'),
                'note'         => self::note($text),
                'total_lines'  => $total,
                'shown_lines'  => $this->countLinesInText($text),
                'max_lines'    => $maxLines,
                'source'       => 'system',
                'file_size'    => $snapSize,
            ];
        }

        return $rows;
    }

    private function fetchUserScriptLogs(array $cfg, string $context, ?string $singleSource = null): array
    {
        $keys = $this->getEnabledScripts($cfg, $context);
        if ($singleSource !== null) {
            $keys = in_array($singleSource, $keys, true) ? [$singleSource] : [];
        }
        if (empty($keys)) return [];
        $maxLines = $this->getMaxLines($cfg);
        $rows     = [];

        foreach ($this->getUserScriptLogs() as $s) {
            if (!in_array($s['key'], $keys, true)) continue;
            $path = $s['path'];

            $state = $this->getUserScriptStatus($s['folder']);

            [$fh, $snapSize] = $this->openSnapshot($path);
            if ($state === 'foreground') {
                if ($fh !== null) fclose($fh);
                $text  = "Running in the foreground. The output is going to the User Scripts window, not to a file.";
                $total = null;
            } elseif ($fh === null) {
                $text = ($state === 'running')
                    ? "Started. Nothing written yet."
                    : "No log on disk. This script has not run in the background since the last boot, or its last run was in the foreground.";
                $total = null;
            } elseif ($snapSize === 0) {
                fclose($fh);
                $text  = ($state === 'running') ? "Running. Nothing written yet." : "Log is empty.";
                $total = 0;
            } else {
                $text = $this->tailFromSnapshot($fh, $snapSize, $maxLines);
                fclose($fh);
                $total = $this->fastCountLines($path);
            }
            $text = $this->forceValidUtf8($text);
            $rows[] = [
                'name'         => $s['key'],
                'display_name' => $s['label'],
                'status'       => $state,
                'log'          => htmlspecialchars(trim($text), ENT_QUOTES, 'UTF-8'),
                'note'         => self::note($text),
                'total_lines'  => $total,
                'shown_lines'  => $this->countLinesInText($text),
                'max_lines'    => $maxLines,
                'source'       => 'script',
                'file_size'    => $snapSize,
            ];
        }

        return $rows;
    }

    private function fetchCustomLogs(array $cfg, string $context, ?string $singleSource = null): array
    {
        $labels   = $this->getEnabledCustom($cfg, $context);
        if ($singleSource !== null) {
            $labels = in_array($singleSource, $labels, true) ? [$singleSource] : [];
        }
        if (empty($labels)) return [];
        $maxLines = $this->getMaxLines($cfg);
        $rows     = [];

        foreach ($labels as $label) {
            if (strpos($label, 'custom:') !== 0) continue;
            $entry = null;
            foreach ($this->getCustomLogs() as $c) {
                if ($c['key'] === $label) { $entry = $c; break; }
            }
            if ($entry === null) continue;
            $path = $entry['path'];

            [$fh, $snapSize] = $this->openSnapshot($path);
            if ($fh === null) {
                $text = $entry['dated'] ? 'No log for today yet.' : "Log file not found or not readable."; $total = null;
            } elseif ($snapSize === 0) {
                fclose($fh); $text = "Log is empty."; $total = 0;
            } else {
                $text = $this->tailFromSnapshot($fh, $snapSize, $maxLines);
                fclose($fh);
                $total = $this->fastCountLines($path);
            }
            $text = $this->forceValidUtf8($text);
            $rows[] = [
                'name'         => $label,
                'display_name' => $this->resolveSystemLogName($label),
                'status'       => 'idle',
                'log'          => htmlspecialchars(trim($text), ENT_QUOTES, 'UTF-8'),
                'note'         => self::note($text),
                'total_lines'  => $total,
                'shown_lines'  => $this->countLinesInText($text),
                'max_lines'    => $maxLines,
                'source'       => 'custom',
                'file_size'    => $snapSize,
            ];
        }

        return $rows;
    }

    private function fetchDockerLogs(array $cfg, string $context, ?string $singleSource = null, bool $normTs = false): array
    {
        $enabled = $this->getEnabledDocker($cfg, $context);
        if (empty($enabled) || !$this->isDockerAvailable()) return [];
        if ($singleSource !== null) {
            $enabled = in_array($singleSource, $enabled, true) ? [$singleSource] : [];
            if (empty($enabled)) return [];
        }

        $maxLines = $this->getMaxLines($cfg);
        $rows     = [];

        $containerStates = $this->getDockerStates();

        $procs = [];
        $pipes = [];
        $validContainers = [];
        foreach ($enabled as $container) {
            if (!self::validSource('docker', $container)) continue;

            $tsFlag = $normTs ? '--timestamps ' : '';
            $cmd = lv_cmd('docker', 'logs ' . $tsFlag . '--tail ' . $maxLines . ' ' . escapeshellarg($container) . ' 2>&1');
            $desc = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
            $proc = @proc_open($cmd, $desc, $p);
            if (is_resource($proc)) {
                @fclose($p[0]);
                $procs[]    = $proc;
                $pipes[]    = $p;
                $validContainers[] = $container;
            }
        }

        foreach ($procs as $i => $proc) {
            $rawLog = $this->readDockerTail($pipes[$i][1]);
            @fclose($pipes[$i][1]);
            @fclose($pipes[$i][2]);
            if (@proc_close($proc) === 124) $rawLog = 'Docker did not answer in time.';

            $rawLog = $this->forceValidUtf8($rawLog);
            $container = $validContainers[$i];
            $rows[] = [
                'name'         => $container,
                'display_name' => $container,
                'status'       => $containerStates[$container] ?? 'unknown',
                'log'          => htmlspecialchars(trim($rawLog), ENT_QUOTES, 'UTF-8'),
                'note'         => self::note($rawLog),
                'total_lines'  => $this->countLinesInText($rawLog),
                'shown_lines'  => $this->countLinesInText($rawLog),
                'max_lines'    => $maxLines,
                'source'       => 'docker',
                'file_size'    => strlen($rawLog),
            ];
        }

        return $rows;
    }

    private function readDockerTail($pipe): string
    {
        $data = '';
        while (!feof($pipe)) {
            $data .= (string)@fread($pipe, 65536);
            if (strlen($data) > 2 * self::DOCKER_CAP_BYTES) $data = substr($data, -self::DOCKER_CAP_BYTES - 1);
        }
        return strlen($data) > self::DOCKER_CAP_BYTES ? self::dropCutLine(substr($data, -self::DOCKER_CAP_BYTES - 1)) : $data;
    }

    private static function dropCutLine(string $text): string
    {
        $cut = strpos($text, "\n");
        return $cut === false || trim(substr($text, $cut)) === '' ? $text : substr($text, $cut + 1);
    }

    private function fetchVmLogs(array $cfg, string $context, ?string $singleSource = null): array
    {
        $enabled = $this->getEnabledVms($cfg, $context);
        if (empty($enabled) || !$this->isVirshAvailable()) return [];
        if ($singleSource !== null) {
            $enabled = in_array($singleSource, $enabled, true) ? [$singleSource] : [];
            if (empty($enabled)) return [];
        }

        $maxLines = $this->getMaxLines($cfg);
        $rows     = [];

        $vmStates = $this->getVmStates();

        foreach ($enabled as $vmName) {
            if (!self::validSource('vm', $vmName)) continue;
            $logPath = $this->safeVmLogPath($vmName);
            if ($logPath === null) continue;

            [$fh, $snapSize] = $this->openSnapshot($logPath);
            if ($fh === null) {
                $text = "No log file for VM: {$vmName}"; $total = null;
            } elseif ($snapSize === 0) {
                fclose($fh); $text = "VM log is empty."; $total = 0;
            } else {
                $text  = $this->tailFromSnapshot($fh, $snapSize, $maxLines);
                fclose($fh);
                $total = $this->fastCountLines($logPath);
            }

            $text   = $this->forceValidUtf8($text);
            $rows[] = [
                'name'         => $vmName,
                'display_name' => $vmName,
                'status'       => $vmStates[$vmName] ?? 'unknown',
                'log'          => htmlspecialchars(trim($text), ENT_QUOTES, 'UTF-8'),
                'note'         => $fh === null ? 'No log file for VM: {name}' : self::note($text),
                'total_lines'  => $total,
                'shown_lines'  => $this->countLinesInText($text),
                'max_lines'    => $maxLines,
                'source'       => 'vm',
                'file_size'    => $snapSize,
            ];
        }

        return $rows;
    }

    private static function backupContents(string $file): ?array
    {
        $contents = ['system' => 0, 'docker' => 0, 'vms' => 0, 'scripts' => 0, 'custom' => 0];
        if (!is_file($file)) return null;
        if (!class_exists('\ZipArchive')) return $contents;

        $za = new \ZipArchive();
        if ($za->open($file, \ZipArchive::RDONLY) !== true) return null;
        $own = true;
        for ($i = 0; $own && $i < $za->numFiles; $i++) {
            $entry = (string)$za->getNameIndex($i, \ZipArchive::FL_ENC_RAW);
            $own   = preg_match('#^(system|docker|vms|scripts|custom)/([^/]+\.log)?$#D', $entry, $m) === 1;
            if ($own && isset($m[2])) $contents[$m[1]]++;
        }
        $za->close();
        return $own && array_sum($contents) > 0 ? $contents : null;
    }

    private function replyListBackups(): void
    {
        $cfg         = $this->getCfg();
        $storagePath = (string)($cfg['BACKUP_STORAGE'] ?? '');

        if ($storagePath === '' || !is_dir($storagePath)) {
            $this->json(['backups' => []]);
        }

        $backupDir = rtrim($storagePath, '/');
        $backups = [];
        foreach (@scandir($backupDir, SCANDIR_SORT_DESCENDING) ?: [] as $name) {
            if (!preg_match('/^(\d{4}-\d{2}-\d{2})\.zip$/D', $name, $m)) continue;
            $contents = self::backupContents($backupDir . '/' . $name);
            if ($contents === null) continue;
            $backups[] = [
                'date'     => $m[1],
                'size'     => (int)@filesize($backupDir . '/' . $name),
                'contents' => $contents,
            ];
        }

        $this->json(['backups' => $backups]);
    }

    private function replyDownloadBackup(): void
    {
        $date = (string)($_GET['date'] ?? '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            http_response_code(400);
            exit('Invalid date');
        }

        $cfg         = $this->getCfg();
        $storagePath = (string)($cfg['BACKUP_STORAGE'] ?? '');
        if ($storagePath === '' || !is_dir($storagePath)) {
            http_response_code(404);
            exit('Storage not configured');
        }

        $backupDir = (string)@realpath($storagePath);
        $real      = @realpath($backupDir . '/' . $date . '.zip');
        if ($backupDir === '' || $real === false || strncmp($real, $backupDir . '/', strlen($backupDir) + 1) !== 0 || self::backupContents($real) === null) {
            http_response_code(404);
            exit('Backup not found');
        }

        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="logsviewer-' . $date . '.zip"');
        header('Content-Length: ' . filesize($real));
        header('Cache-Control: no-cache');
        readfile($real);
        exit;
    }

    private function replyAlertRules(): void
    {
        self::loadAlertsLib();
        $this->json(['rules' => lv_alert_load_rules(self::ALERT_RULES_FILE)]);
    }

    public static function loadAlertsLib(): void
    {
        defined('LV_SCAN_LIBRARY_ONLY') || define('LV_SCAN_LIBRARY_ONLY', true);
        require_once self::ALERTS_SCAN_SCRIPT;
    }

    private function replyAlertHistory(): void
    {
        self::loadAlertsLib();
        $this->json(['history' => lv_alert_load_history()]);
    }

    private function replyClearAlertHistory(): void
    {
        self::loadAlertsLib();
        lv_alert_clear_history();

        $cdPath = '/tmp/logsviewer_cache/alert_cooldowns.json';
        if (is_file($cdPath)) self::atomicWrite($cdPath, '{}', 0600);
        $this->json(['cleared' => true]);
    }

    private function replyRunAlertsScan(): void
    {
        $phpBin = '';
        foreach (['/usr/bin/php', '/usr/local/bin/php', '/usr/local/emhttp/plugins/dynamix/scripts/php'] as $candidate) {
            if (is_executable($candidate)) { $phpBin = $candidate; break; }
        }
        if ($phpBin === '') $this->json(['error' => 'PHP binary not found'], 500);

        $script = self::ALERTS_SCAN_SCRIPT;
        if (!is_file($script)) $this->json(['error' => 'Scan script not found'], 500);

        $out = [];
        $rc  = 1;
        @exec(escapeshellarg($phpBin) . ' -f ' . escapeshellarg($script) . ' 2>/dev/null', $out, $rc);
        $result = trim(implode('', $out));

        if ($rc === 0 && $result === 'busy') {
            $this->json(['busy' => true, 'message' => 'A scan is already running. Try again in a moment.'], 409);
        }
        if ($rc !== 0 || !ctype_digit($result)) {
            lv_syslog("alert scan failed, exit code {$rc}");
            $this->json(['error' => 'Scan failed'], 500);
        }
        $this->json(['success' => true, 'new_alerts' => (int)$result]);
    }

    private static function loadAlertMutes(): array
    {
        self::loadAlertsLib();
        return lv_alert_load_active_mutes(self::ALERT_MUTES_FILE);
    }

    private static function saveAlertMutes(array $mutes): bool
    {
        $json = json_encode($mutes, JSON_PRETTY_PRINT);
        return $json !== false && self::atomicWrite(self::ALERT_MUTES_FILE, $json);
    }

    public static function dropOrphanMutes(array $rules): void
    {
        $mutes = self::loadAlertMutes();
        $kept  = array_intersect_key($mutes, array_flip(array_column($rules, 'id')));
        if (count($kept) < count($mutes)) self::saveAlertMutes($kept);
    }

    private function replyAlertMutes(): void
    {
        $this->json(['mutes' => self::loadAlertMutes()]);
    }

    private function replySetAlertMute(): void
    {
        $ruleId   = (string)($_GET['rule_id'] ?? '');
        $duration = (string)($_GET['duration'] ?? '');

        if ($ruleId === '' || !preg_match('/^[A-Za-z0-9_.-]{1,64}$/', $ruleId)) {
            $this->json(['error' => 'Invalid rule_id'], 400);
        }

        $allowedDurations = ['1h' => 3600, '24h' => 86400, '7d' => 604800, 'permanent' => 0];
        if (!array_key_exists($duration, $allowedDurations)) {
            $this->json(['error' => 'Invalid duration'], 400);
        }

        self::loadAlertsLib();
        if (!in_array($ruleId, array_column(lv_alert_load_rules(self::ALERT_RULES_FILE), 'id'), true)) {
            $this->json(['error' => 'Rule not found'], 404);
        }

        $mutes = self::loadAlertMutes();
        if ($duration === 'permanent') {
            $mutes[$ruleId] = ['expires' => 'permanent', 'created' => time()];
        } else {
            $mutes[$ruleId] = ['expires' => time() + $allowedDurations[$duration], 'created' => time()];
        }
        if (!self::saveAlertMutes($mutes)) $this->json(['error' => 'Mute not saved'], 500);
        $this->json(['muted' => true, 'rule_id' => $ruleId, 'duration' => $duration]);
    }

    private function replyUnsetAlertMute(): void
    {
        $ruleId = (string)($_GET['rule_id'] ?? '');
        if ($ruleId === '' || !preg_match('/^[A-Za-z0-9_.-]{1,64}$/', $ruleId)) {
            $this->json(['error' => 'Invalid rule_id'], 400);
        }
        $mutes = self::loadAlertMutes();
        if (isset($mutes[$ruleId])) {
            unset($mutes[$ruleId]);
            if (!self::saveAlertMutes($mutes)) $this->json(['error' => 'Mute not removed'], 500);
        }
        $this->json(['unmuted' => true, 'rule_id' => $ruleId]);
    }

    private function enforceAjaxGet(): void
    {
        if (!$this->isAjax()) { header('HTTP/1.1 403 Forbidden'); exit('Direct access not allowed'); }
        if ((string)($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') { header('HTTP/1.1 405 Method Not Allowed'); exit('Only GET'); }
        $this->enforceLocalOrigin();
    }

    private function enforceLocalOrigin(): void
    {
        $host = $_SERVER['HTTP_HOST'] ?? '';
        if ($host === '') return;

        foreach (['HTTP_ORIGIN', 'HTTP_REFERER'] as $key) {
            $val = $_SERVER[$key] ?? '';
            if ($val === '') continue;
            $parsed = parse_url($val);
            $reqHost = ($parsed['host'] ?? '') . (isset($parsed['port']) ? ':' . $parsed['port'] : '');
            if ($reqHost !== '' && $reqHost !== $host) {
                header('HTTP/1.1 403 Forbidden');
                exit('Cross-origin requests not allowed');
            }
        }
    }

    private function isAjax(): bool
    {
        $hdrs = function_exists('getallheaders') ? (getallheaders() ?: []) : [];
        $xrw  = $hdrs['X-Requested-With'] ?? $hdrs['x-requested-with'] ?? ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? null);
        return $xrw === 'XMLHttpRequest';
    }

    private function json($payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json');
        header('Cache-Control: no-cache, must-revalidate');
        header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: same-origin');
        header("Content-Security-Policy: default-src 'none'");
        header('Permissions-Policy: geolocation=(), camera=(), microphone=()');
        echo json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    private function openSnapshot(string $path): array
    {
        if (!is_file($path) || !is_readable($path)) return [null, null];
        $fh = @fopen($path, 'rb');
        if (!$fh) return [null, null];
        $st   = @fstat($fh);
        $size = (is_array($st) && isset($st['size']) && is_int($st['size'])) ? max(0, $st['size']) : null;
        return [$fh, $size];
    }

    private function countLinesInText(string $text): int
    {
        $t = trim(str_replace(["\r\n", "\r"], "\n", $text));
        return ($t === '') ? 0 : substr_count($t, "\n") + 1;
    }

    private function tailFromSnapshot($fh, ?int $snapSize, int $lines): string
    {
        if ($snapSize === null) {
            @rewind($fh);
            $data = stream_get_contents($fh, self::FORWARD_FALLBACK_CAP_BYTES);
            if ($data === false || trim((string)$data) === '') return "Log is empty.";
            $data = str_replace(["\r\n", "\r"], "\n", (string)$data);
            $all  = explode("\n", $data);
            if (end($all) === '') array_pop($all);
            return implode("\n", array_slice($all, -$lines));
        }

        $pos = $snapSize; $found = 0; $blocks = [];
        while ($pos > 0 && $found <= $lines && $snapSize - $pos < self::BACKREAD_CAP_BYTES) {
            $take  = min(8192, $pos);
            $pos  -= $take;
            $block = @fseek($fh, $pos) === 0 ? fread($fh, $take) : false;
            if ($block === false) return "Log exists but could not be read.";
            $found   += substr_count($block, "\n");
            $blocks[] = $block;
        }

        $text = implode('', array_reverse($blocks));
        if ($pos > 0) $text = self::dropCutLine($text);
        $all = explode("\n", rtrim(str_replace(["\r\n", "\r"], "\n", $text), "\n"));
        return $all === [''] ? "Log is empty." : implode("\n", array_slice($all, -$lines));
    }

    private function safeVmLogPath(string $vmName): ?string
    {
        $base = '/var/log/libvirt/qemu/';
        $path = $base . $vmName . '.log';
        $real = @realpath($path);

        if ($real === false) {

            if (strpos($vmName, '..') !== false || strpos($vmName, '/') !== false || strpos($vmName, '\\') !== false) {
                return null;
            }
            return $path;
        }

        if (strncmp($real, $base, strlen($base)) !== 0) return null;
        return $real;
    }

    private function fastCountLines(string $path): ?int
    {
        $st = @stat($path);
        if (!is_array($st) || !is_file($path) || !is_readable($path)) return null;
        $size  = (int)$st['size'];
        $inode = (int)$st['ino'];
        if ($size === 0) return 0;

        $cacheFile = self::CACHE_DIR . '/lines_' . md5($path) . '.json';
        $c      = @json_decode((string)@file_get_contents($cacheFile), true);
        $offset = 0;
        $count  = 0;
        $tail   = '';
        if (is_array($c) && (int)($c['i'] ?? -1) === $inode) {
            $o = (int)($c['o'] ?? 0);
            if ($o > 0 && $o <= $size) {
                $seen = (string)@file_get_contents($path, false, null, max(0, $o - 64), min(64, $o));
                if (md5($seen) === (string)($c['t'] ?? '')) {
                    $offset = $o;
                    $count  = (int)($c['n'] ?? 0);
                    $tail   = $seen;
                }
            }
        }

        if ($offset < $size) {
            $fh = @fopen($path, 'rb');
            if (!$fh) return null;
            @fseek($fh, $offset);
            $deadline = microtime(true) + self::COUNT_BUDGET_S;
            while ($offset < $size && microtime(true) < $deadline) {
                $chunk = fread($fh, min(self::COUNT_READ_BUF, $size - $offset));
                if ($chunk === false || $chunk === '') break;
                $count  += substr_count($chunk, "\n");
                $offset += strlen($chunk);
                $tail    = (strlen($chunk) >= 64) ? substr($chunk, -64) : substr($tail . $chunk, -64);
            }
            fclose($fh);
            self::atomicWrite($cacheFile, (string)json_encode(['i' => $inode, 'o' => $offset, 'n' => $count, 't' => md5($tail)]), 0600);
        }
        if ($offset < $size) return null;

        return (substr($tail, -1) === "\n") ? $count : $count + 1;
    }

    private static ?bool $_hasMbCheck = null;
    private static ?bool $_hasMbConvert = null;

    private function forceValidUtf8(string $s): string
    {
        if ($s === '') return $s;
        if (self::$_hasMbCheck === null) self::$_hasMbCheck = function_exists('mb_check_encoding');
        if (self::$_hasMbCheck && mb_check_encoding($s, 'UTF-8')) return $s;
        if (self::$_hasMbConvert === null) self::$_hasMbConvert = function_exists('mb_convert_encoding');
        if (self::$_hasMbConvert) return mb_convert_encoding($s, 'UTF-8', 'UTF-8');
        if (function_exists('iconv')) {
            $out = @iconv('UTF-8', 'UTF-8//IGNORE', $s);
            if ($out !== false && $out !== null) return (string)$out;
        }
        return preg_replace('/[^\P{C}\n\t\r]+/u', '', $s) ?? $s;
    }

    private function computeMicroCacheMs(array $cfg): int
    {
        $tool = $this->isToolContext();
        if ((string)($cfg[$tool ? 'TOOL_REFRESH_ENABLED' : 'REFRESH_ENABLED'] ?? '1') !== '1') return 0;
        $intervalS = (int)($cfg[$tool ? 'TOOL_REFRESH_SECS' : 'REFRESH_INTERVAL'] ?? 0);
        $ms = ($intervalS <= 0) ? 500 : (int)round($intervalS * 1000 * 0.25);
        return max(self::MICRO_CACHE_MIN_MS, min(self::MICRO_CACHE_MAX_MS, $ms));
    }

    private function cacheKey(array $cfg): string
    {
        $category  = (string)($_GET['category'] ?? 'system');
        if (!in_array($category, ['system', 'docker', 'vm', 'script', 'custom'], true)) $category = 'system';
        $source    = (string)($_GET['source'] ?? '');
        $ctx       = $this->isToolContext() ? 'tool' : 'dash';
        $sysKey    = $this->isToolContext() ? 'TOOL_ENABLED_SYSTEM_LOGS'       : 'DASH_ENABLED_SYSTEM_LOGS';
        $dockerKey = $this->isToolContext() ? 'TOOL_ENABLED_DOCKER_CONTAINERS' : 'DASH_ENABLED_DOCKER_CONTAINERS';
        $vmKey     = $this->isToolContext() ? 'TOOL_ENABLED_VMS'               : 'DASH_ENABLED_VMS';
        $customKey = $this->isToolContext() ? 'TOOL_ENABLED_CUSTOM_LOGS'       : 'DASH_ENABLED_CUSTOM_LOGS';
        $scriptKey = $this->isToolContext() ? 'TOOL_ENABLED_USER_SCRIPTS'      : 'DASH_ENABLED_USER_SCRIPTS';
        $onKey     = $this->isToolContext() ? 'TOOL_REFRESH_ENABLED'           : 'REFRESH_ENABLED';
        $secsKey   = $this->isToolContext() ? 'TOOL_REFRESH_SECS'              : 'REFRESH_INTERVAL';
        $normTs    = (($_GET['_normts'] ?? '') === '1') ? '1' : '0';
        return hash('sha256', implode('|', [
            'states', $category, $ctx, $source, $normTs,
            (string)($cfg[$sysKey] ?? ''),
            (string)($cfg[$dockerKey] ?? ''),
            (string)($cfg[$vmKey] ?? ''),
            (string)($cfg[$customKey] ?? ''),
            (string)($cfg[$scriptKey] ?? ''),
            (string)($cfg[$onKey] ?? ''),
            (string)($cfg[$secsKey] ?? ''),
            (string)$this->getMaxLines($cfg),
        ]));
    }

    private function cachePath(string $key): string { return self::CACHE_DIR . '/resp_' . $key . '.json'; }

    private function cacheGet(array $cfg, int $cacheMs): ?string
    {
        $path = $this->cachePath($this->cacheKey($cfg));
        $fh   = is_file($path) ? @fopen($path, 'rb') : false;
        if (!$fh) return null;
        $age  = (microtime(true) - (float)fgets($fh)) * 1000;
        $json = $age >= 0 && $age <= $cacheMs ? (string)stream_get_contents($fh) : '';
        fclose($fh);
        return $json === '' ? null : $json;
    }

    private function cachePut(array $cfg, string $json): void
    {
        $path = $this->cachePath($this->cacheKey($cfg));
        $tmp  = $path . '.' . getmypid() . '.tmp';
        if (@file_put_contents($tmp, sprintf("%.6F\n", microtime(true)) . $json, LOCK_EX) !== false) {
            @chmod($tmp, 0600);
            @rename($tmp, $path);
        } else {
            @unlink($tmp);
        }

        if (mt_rand(1, 100) !== 1) return;
        $now = time();
        foreach (['resp_' => 10, 'lines_' => 172800] as $prefix => $maxAge) {
            $files = @glob(self::CACHE_DIR . '/' . $prefix . '*.json');
            if (!is_array($files)) continue;
            foreach ($files as $f) {
                $st = @stat($f);
                if (is_array($st) && isset($st['mtime']) && ($now - (int)$st['mtime']) > $maxAge) @unlink($f);
            }
        }
    }
}

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    (new LogsViewerEndpoint())->run();
}

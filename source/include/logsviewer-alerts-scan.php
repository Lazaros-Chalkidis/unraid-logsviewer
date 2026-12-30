<?php
/* ============================================================================
   LOGS VIEWER
   Copyright (C) 2026-27 Lazaros Chalkidis
   License: GPLv3
   ========================================================================= */

declare(strict_types=1);

require_once __DIR__ . '/logsviewer-datepath.php';
require_once __DIR__ . '/logsviewer-shell.php';

defined('LV_ALERT_HISTORY')       || define('LV_ALERT_HISTORY', '/tmp/logsviewer_cache/alerts-history.json');
defined('LV_ALERT_HISTORY_FLASH') || define('LV_ALERT_HISTORY_FLASH', '/boot/config/plugins/logsviewer/alerts-history.json');

if (!function_exists('lv_alert_get_cfg')) {
    function lv_alert_get_cfg(string $file, string $key): string {
        if (!is_file($file)) return '';
        $lines = @file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!$lines) return '';
        foreach ($lines as $line) {
            if (strpos($line, $key . '=') === 0) {
                return trim(str_replace('"', '', substr($line, strlen($key) + 1)));
            }
        }
        return '';
    }
}

if (!function_exists('lv_alert_load_json')) {
    function lv_alert_load_json(string $path, $default = []) {
        if (!is_file($path)) return $default;
        $data = @json_decode((string)@file_get_contents($path), true);
        return is_array($data) ? $data : $default;
    }
}

if (!function_exists('lv_alert_write')) {
    function lv_alert_write(string $path, string $data): void {
        $tmp = $path . '.' . getmypid() . '.tmp';
        if (@file_put_contents($tmp, $data, LOCK_EX) === false) { @unlink($tmp); return; }
        @chmod($tmp, 0600);
        if (!@rename($tmp, $path)) @unlink($tmp);
    }
}

if (!function_exists('lv_alert_save_json')) {
    function lv_alert_save_json(string $path, $data): void {
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($json !== false) lv_alert_write($path, $json);
    }
}

if (!function_exists('lv_alert_load_history')) {
    function lv_alert_load_history(): array {
        return lv_alert_load_json(is_file(LV_ALERT_HISTORY) ? LV_ALERT_HISTORY : LV_ALERT_HISTORY_FLASH, []);
    }
}

if (!function_exists('lv_alert_flush_history')) {
    function lv_alert_flush_history(): void {
        if (lv_cache_dir() === null || !is_file(LV_ALERT_HISTORY) || !is_dir(dirname(LV_ALERT_HISTORY_FLASH))) return;
        $json = @file_get_contents(LV_ALERT_HISTORY);
        $data = is_string($json) ? json_decode($json, true) : null;
        if (!is_array($data)) return;
        $saved = is_file(LV_ALERT_HISTORY_FLASH) ? @file_get_contents(LV_ALERT_HISTORY_FLASH) : null;
        if ($saved === $json || ($saved === null && !$data)) return;
        lv_alert_write(LV_ALERT_HISTORY_FLASH, $json);
    }
}

if (!function_exists('lv_alert_clear_history')) {
    function lv_alert_clear_history(): void {
        if (lv_cache_dir() === null) return;
        lv_alert_write(LV_ALERT_HISTORY, '[]');
        lv_alert_flush_history();
    }
}

if (!function_exists('lv_alert_custom_key')) {
    function lv_alert_custom_key(string $label): string {
        $slug = strtolower(trim($label));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim((string)$slug, '-');
        if ($slug === '') $slug = 'custom';
        return 'custom:' . $slug;
    }
}

if (!function_exists('lv_alert_load_custom_logs')) {
    function lv_alert_load_custom_logs(string $customPathsFile, array $systemLogs, array &$typedPaths = []): array {
        $custom = lv_alert_load_json($customPathsFile, []);
        if (!is_array($custom) || empty($custom)) return $systemLogs;
        foreach ($custom as $entry) {
            if (!is_array($entry)) continue;
            $label = (string)($entry['label'] ?? '');
            $typed = (string)($entry['path'] ?? '');
            $path  = lv_expand_date_path($typed);
            if ($label === '' || !lv_log_path_allowed($path)) continue;
            $key = lv_alert_custom_key($label);
            if (isset($systemLogs[$key])) continue;
            $systemLogs[$key] = $path;
            $typedPaths[$key] = $typed;
        }
        return $systemLogs;
    }
}

if (!function_exists('lv_alert_load_user_scripts')) {
    function lv_alert_load_user_scripts(array $systemLogs): array {
        foreach ((array)@glob('/boot/config/plugins/user.scripts/scripts/*/script') as $scriptFile) {
            $folder = basename(dirname($scriptFile));
            if ($folder === '' || strpos($folder, '..') !== false) continue;
            $key = 'script:' . $folder;
            if (isset($systemLogs[$key])) continue;
            $systemLogs[$key] = '/tmp/user.scripts/tmpScripts/' . $folder . '/log.txt';
        }
        return $systemLogs;
    }
}

if (!function_exists('lv_alert_load_active_mutes')) {
    function lv_alert_load_active_mutes(string $mutesFile): array {
        $mutes = lv_alert_load_json($mutesFile, []);
        if (!is_array($mutes) || empty($mutes)) return [];
        $now = time();
        $changed = false;
        foreach ($mutes as $ruleId => $info) {
            if (!is_array($info)) { unset($mutes[$ruleId]); $changed = true; continue; }
            $exp = $info['expires'] ?? null;
            if ($exp === 'permanent') continue;
            if (!is_numeric($exp) || (int)$exp <= $now) {
                unset($mutes[$ruleId]);
                $changed = true;
            }
        }
        if ($changed) lv_alert_save_json($mutesFile, $mutes);
        return $mutes;
    }
}

if (!function_exists('lv_alert_clean_rules')) {
    function lv_alert_clean_rules(array $rules): array {
        $text  = fn($v): string => is_scalar($v) ? (string)$v : '';
        $list  = fn($v): array => array_values(array_filter(array_map($text, (array)$v), 'strlen'));
        $clean = [];
        foreach ($rules as $rule) {
            if (!is_array($rule)) continue;
            $severity = $rule['severity'] ?? '';
            $except   = array_values(preg_grep('/^[a-zA-Z0-9._-]+$/D', $list($rule['except'] ?? [])));
            $clean[]  = [
                'id'       => $text($rule['id'] ?? ''),
                'name'     => $text($rule['name'] ?? 'Unnamed'),
                'pattern'  => $text($rule['pattern'] ?? ''),
                'is_regex' => !empty($rule['is_regex']),
                'severity' => in_array($severity, ['info', 'warning', 'critical'], true) ? $severity : 'info',
                'sources'  => $list($rule['sources'] ?? []),
                'cooldown' => $text($rule['cooldown'] ?? '0'),
                'enabled'  => !empty($rule['enabled']),
                'tags'     => $list($rule['tags'] ?? []),
            ] + ($except ? ['except' => $except] : []);
        }
        return $clean;
    }
}

if (!function_exists('lv_alert_load_rules')) {
    function lv_alert_load_rules(string $file): array {
        return lv_alert_clean_rules(lv_alert_load_json($file));
    }
}

if (!function_exists('lv_alert_regex')) {
    function lv_alert_regex(string $pattern): ?string {
        if (strlen($pattern) > 500 || strpos($pattern, "\x01") !== false) return null;
        $regex = "\x01" . $pattern . "\x01i";
        return @preg_match($regex, '') === false ? null : $regex;
    }
}

if (!function_exists('lv_alert_safe_regex')) {
    function lv_alert_safe_regex(string $pattern, string $subject): bool {
        $regex = lv_alert_regex($pattern);
        if ($regex === null) return false;
        $prevLimit = (int)ini_get('pcre.backtrack_limit');
        ini_set('pcre.backtrack_limit', '10000');
        $result = @preg_match($regex, $subject);
        ini_set('pcre.backtrack_limit', (string)$prevLimit);
        return ($result === 1);
    }
}

if (!function_exists('lv_alert_tail')) {
    function lv_alert_tail($fh, int $offset): string {
        $length = min($offset, 64);
        if ($length < 1 || @fseek($fh, $offset - $length) !== 0) return '';
        $bytes = @fread($fh, $length);
        return is_string($bytes) && $bytes !== '' ? md5($bytes) : '';
    }
}

if (!function_exists('lv_alert_storage_up')) {
    function lv_alert_storage_up(string $path): bool {
        return strpos($path, '/mnt/') !== 0 || is_dir(dirname($path));
    }
}

if (!function_exists('lv_alert_send_notify')) {
    function lv_alert_send_notify(string $severity, string $ruleName, string $source, string $matchedLine, int $sent): void {
        [$ruleName, $matchedLine] = str_replace("\0", '', [$ruleName, $matchedLine]);
        $notifyCmd = '/usr/local/emhttp/webGui/scripts/notify';
        $nsev = match($severity) {
            'critical' => 'alert',
            'warning'  => 'warning',
            default    => 'normal',
        };
        $prefix = match($severity) {
            'critical' => 'Critical alert:',
            'warning'  => 'Warning detected:',
            default    => 'Info:',
        };
        if (strpos($source, 'script:') === 0) {
            $displaySource = 'User Script: ' . substr($source, 7);
        } elseif (strpos($source, 'custom:') === 0) {
            $displaySource = 'Custom: ' . ucwords(str_replace(['custom:', '-'], ['', ' '], $source));
        } else {
            $displaySource = LV_SYSTEM_LOGS[$source][0] ?? ucfirst($source);
        }
        $cleanLine = $matchedLine;
        $cleanLine = preg_replace('/^[A-Z][a-z]{2}\s+\d{1,2}\s+\d{2}:\d{2}:\d{2}\s+\S+\s+/', '', $cleanLine);
        $cleanLine = preg_replace('/^\[\s*[\d.]+\]\s*/', '', $cleanLine);
        $cleanLine = preg_replace('/^\d{4}\/\d{2}\/\d{2}\s+\d{2}:\d{2}:\d{2}\s*/', '', $cleanLine);
        $cleanLine = preg_replace('/^\[\d{2}-[A-Z][a-z]{2}-\d{4}\s+\d{2}:\d{2}:\d{2}[^\]]*\]\s*/', '', $cleanLine);
        $subject = escapeshellarg("{$prefix} {$ruleName} | {$displaySource}");
        $detail  = escapeshellarg(substr(trim($cleanLine), 0, 200));
        $event   = escapeshellarg('Logs Viewer Alert' . ($sent > 0 ? ' (' . ($sent + 1) . ')' : ''));
        @exec("{$notifyCmd} -i " . escapeshellarg($nsev) . " -e {$event} -s {$subject} -d {$detail}", $out, $rc);
        if ($rc !== 0) lv_syslog("alert notification not sent, notify exited {$rc}");
    }
}

if (!function_exists('lv_run_alerts_scan')) {
    function lv_run_alerts_scan(bool $markOnly = false): int {
        $rulesFile       = '/boot/config/plugins/logsviewer/alerts-rules.json';
        $mutesFile       = '/boot/config/plugins/logsviewer/alert-mutes.json';
        $customPathsFile = '/boot/config/plugins/logsviewer/custom-paths.json';
        $offsetsFile     = '/tmp/logsviewer_cache/alert-offsets.json';
        $cooldownFile    = '/tmp/logsviewer_cache/alert_cooldowns.json';
        $cfgFile         = '/boot/config/plugins/logsviewer/logsviewer.cfg';
        $maxHistory      = 500;
        $maxChunks       = 16;

        if (lv_cache_dir() === null) return 0;

        $legacyOffsets = '/boot/config/plugins/logsviewer/alert-offsets.json';
        if (is_file($legacyOffsets)) {
            if (!is_file($offsetsFile)) @copy($legacyOffsets, $offsetsFile);
            @unlink($legacyOffsets);
        }

        $typedPaths = [];
        $systemLogs = array_map(fn($log) => $log[1], array_diff_key(LV_SYSTEM_LOGS, ['syslog-previous' => 1]));
        $systemLogs = lv_alert_load_custom_logs($customPathsFile, $systemLogs, $typedPaths);
        $systemLogs = lv_alert_load_user_scripts($systemLogs);

        $rules     = $markOnly ? [] : lv_alert_load_rules($rulesFile);
        $offsets   = $markOnly ? [] : lv_alert_load_json($offsetsFile, []);
        $cooldowns = lv_alert_load_json($cooldownFile, []);
        $mutes     = lv_alert_load_active_mutes($mutesFile);

        $now       = time();
        $timestamp = date('Y-m-d H:i:s');
        $interval  = (int)(lv_alert_get_cfg($cfgFile, 'ALERTS_INTERVAL') ?: 5);
        $newAlerts = [];

        $activeRules = array_filter($rules, function($r) use ($mutes) {
            return $r['enabled'] && ($r['id'] === '' || !isset($mutes[$r['id']]));
        });

        $stored = 0;
        $store = function () use (&$offsets, &$cooldowns, &$newAlerts, &$stored, $offsetsFile, $cooldownFile, $maxHistory): void {
            lv_alert_save_json($offsetsFile, $offsets);
            lv_alert_save_json($cooldownFile, $cooldowns);
            if (count($newAlerts) === $stored) return;
            $history = array_merge($newAlerts, array_slice(lv_alert_load_history(), $stored));
            lv_alert_save_json(LV_ALERT_HISTORY, array_slice($history, 0, $maxHistory));
            $stored = count($newAlerts);
        };

        foreach ($systemLogs as $srcKey => $logPath) {
            $typed  = $typedPaths[$srcKey] ?? $logPath;
            $cursor = $offsets[$srcKey] ?? null;
            if (is_array($cursor) && isset($cursor['path']) && $cursor['path'] !== $typed) $cursor = null;
            if (!is_file($logPath)) {
                if ($cursor === null && lv_alert_storage_up($logPath)) $offsets[$srcKey] = ['inode' => 0, 'offset' => 0, 'path' => $typed];
                continue;
            }
            if (!is_readable($logPath)) continue;
            $fileSize     = (int)@filesize($logPath);
            $fileTime     = (int)@filemtime($logPath);
            $currentInode = (int)@fileinode($logPath);

            $savedInode  = $currentInode;
            $savedOffset = $fileSize;
            $savedSize   = -1;
            $savedTime   = -1;
            $savedTail   = '';
            if (is_int($cursor) || (is_string($cursor) && is_numeric($cursor))) {
                $savedOffset = (int)$cursor;
            } elseif (is_array($cursor)) {
                $savedInode  = (int)($cursor['inode']  ?? 0);
                $savedOffset = (int)($cursor['offset'] ?? 0);
                $savedSize   = (int)($cursor['size']   ?? -1);
                $savedTime   = (int)($cursor['mtime']  ?? -1);
                $savedTail   = is_string($cursor['tail'] ?? null) ? $cursor['tail'] : '';
            }

            $replaced = $savedInode !== 0 && $savedInode !== $currentInode;
            if ($replaced || $savedOffset > $fileSize) $savedOffset = 0;
            $idle = !$replaced && $savedSize === $fileSize && $savedTime === $fileTime;
            if ($idle && $savedOffset >= $fileSize) continue;

            $fh = $fileSize > 0 ? @fopen($logPath, 'rb') : null;
            if ($fh === false) continue;
            if ($fh && !$idle && $savedOffset > 0 && $savedTail !== '') {
                $tail = lv_alert_tail($fh, $savedOffset);
                if ($tail !== '' && $tail !== $savedTail) $savedOffset = 0;
            }
            $srcRules = array_filter($activeRules, fn($r) => $r['pattern'] !== '' && in_array($srcKey, $r['sources'], true));
            if (!$srcRules) $savedOffset = $fileSize;
            $startOffset = $savedOffset;
            $fired = [];

            for ($chunk = 0; $chunk < $maxChunks && $savedOffset < $fileSize; $chunk++) {
                @fseek($fh, $savedOffset);
                $newContent = @fread($fh, min($fileSize - $savedOffset, 1048576));
                if ($newContent === false || $newContent === '') break;
                $cut = strrpos($newContent, "\n");
                if ($cut !== false) {
                    $newContent = substr($newContent, 0, $cut + 1);
                } elseif (strlen($newContent) < 1048576 && !($idle && $savedOffset === $startOffset)) {
                    break;
                }

                $savedOffset += strlen($newContent);
                if (trim($newContent) === '') continue;
                $newLines = explode("\n", $newContent);

                foreach ($srcRules as $ruleKey => $rule) {
                    if (isset($fired[$ruleKey])) continue;
                    $pattern  = $rule['pattern'];
                    $cooldown = (int)$rule['cooldown'];
                    $cdKey    = $rule['id'] . '_' . $srcKey;

                    if ($cooldown > 0 && isset($cooldowns[$cdKey])) {
                        if (($now - (int)$cooldowns[$cdKey]) < $cooldown) continue;
                    }

                    $matched = null;
                    foreach ($newLines as $line) {
                        $line = trim($line);
                        if ($line === '') continue;
                        if ($rule['is_regex']) {
                            if (lv_alert_safe_regex($pattern, $line)) { $matched = $line; break; }
                        } else {
                            if (stripos($line, $pattern) !== false) { $matched = $line; break; }
                        }
                    }

                    if ($matched === null) continue;

                    $fired[$ruleKey] = true;
                    lv_alert_send_notify($rule['severity'], $rule['name'], $srcKey, $matched, count($newAlerts));
                    $cooldowns[$cdKey] = $now;
                    $newAlerts[] = [
                        'timestamp'    => $timestamp,
                        'rule'         => $rule['name'],
                        'rule_id'      => $rule['id'],
                        'severity'     => $rule['severity'],
                        'source'       => $srcKey,
                        'matched_line' => mb_strcut($matched, 0, 200, 'UTF-8'),
                        'tags'         => $rule['tags'],
                    ];
                }
            }
            $offsets[$srcKey] = ['inode' => $currentInode, 'offset' => $savedOffset, 'size' => $fileSize, 'mtime' => $fileTime, 'tail' => $fh ? lv_alert_tail($fh, $savedOffset) : '', 'path' => $typed];
            if ($fh) @fclose($fh);
        }

        $dockerRules = array_filter($activeRules, function($r) {
            return in_array('docker', $r['sources'], true);
        });
        if (!$dockerRules) $offsets['docker'] = $now - 1;

        $store();

        if ($dockerRules) {
            $floor  = (int)($offsets['docker'] ?? 0);
            $docker = lv_bin('docker');
            @exec(lv_cmd('sh', '-c ' . escapeshellarg($docker . ' inspect --format="{{.Name}}|{{.State.Status}}|{{.State.FinishedAt}}" $(' . $docker . ' ps -aq)') . ' 2>/dev/null'), $rows);

            foreach ($rows as $row) {
                $fields = explode('|', trim($row));
                if (count($fields) !== 3) continue;
                [$container, $state, $finished] = $fields;
                $container = ltrim($container, '/');
                if (!preg_match('/^[a-zA-Z0-9._-]+$/', $container)) continue;

                $live  = in_array($state, ['running', 'paused', 'restarting'], true);
                $place = isset($offsets['docker:' . $container]) ? (int)$offsets['docker:' . $container] : null;
                if (!$live && (int)strtotime($finished) < max($place ?? $now - $interval * 60, $floor)) continue;

                $until   = time() - ($live ? 1 : 0);
                $ctRules = array_filter($dockerRules, fn($r) => !in_array(strtolower($container), array_map('strtolower', $r['except'] ?? []), true));
                if (!$ctRules) {
                    $offsets['docker:' . $container] = $until;
                    $store();
                    continue;
                }

                $since = max($place ?? $until - $interval * 60, $until - 2 * $interval * 60, $floor);
                $out = @popen(lv_cmd('docker', 'logs --since ' . escapeshellarg(gmdate('Y-m-d\TH:i:s\Z', $since)) . ' --until ' . escapeshellarg(gmdate('Y-m-d\TH:i:s\Z', $until)) . ' ' . escapeshellarg($container) . ' 2>&1', 30), 'r');
                if (!$out) continue;
                $hits = [];
                while (($line = fgets($out, 1048576)) !== false) {
                    $line = trim($line);
                    if ($line === '') continue;
                    foreach ($ctRules as $ruleKey => $rule) {
                        $pattern = $rule['pattern'];
                        if ($pattern === '' || isset($hits[$ruleKey])) continue;
                        if ($rule['is_regex']) {
                            if (lv_alert_safe_regex($pattern, $line)) $hits[$ruleKey] = $line;
                        } else {
                            if (stripos($line, $pattern) !== false) $hits[$ruleKey] = $line;
                        }
                    }
                }
                if (pclose($out) !== 0) continue;
                $offsets['docker:' . $container] = $until;

                foreach ($ctRules as $ruleKey => $rule) {
                    if (!isset($hits[$ruleKey])) continue;

                    $cooldown = (int)$rule['cooldown'];
                    $cdKey    = $rule['id'] . '_docker_' . $container;

                    if ($cooldown > 0 && isset($cooldowns[$cdKey])) {
                        if (($now - (int)$cooldowns[$cdKey]) < $cooldown) continue;
                    }

                    $matched  = $hits[$ruleKey];
                    $srcLabel = 'Docker: ' . $container;
                    lv_alert_send_notify($rule['severity'], $rule['name'], $srcLabel, $matched, count($newAlerts));
                    $cooldowns[$cdKey] = $now;
                    $newAlerts[] = [
                        'timestamp'    => $timestamp,
                        'rule'         => $rule['name'],
                        'rule_id'      => $rule['id'],
                        'severity'     => $rule['severity'],
                        'source'       => 'docker:' . $container,
                        'matched_line' => mb_strcut($matched, 0, 200, 'UTF-8'),
                        'tags'         => $rule['tags'],
                    ];
                }
                $store();
            }
        }

        return count($newAlerts);
    }
}

if (PHP_SAPI === 'cli' && !defined('LV_SCAN_LIBRARY_ONLY')) {
    if (($argv[1] ?? '') === 'flush') {
        lv_alert_flush_history();
        exit(0);
    }
    $lockFh = lv_cache_dir() === null ? false : @fopen('/tmp/logsviewer_cache/alerts-scan.lock', 'c');
    if ($lockFh === false) {
        echo '0';
        exit(0);
    }
    if (!@flock($lockFh, LOCK_EX | LOCK_NB)) {
        echo 'busy';
        exit(0);
    }
    $count = lv_run_alerts_scan(($argv[1] ?? '') === 'mark');
    @flock($lockFh, LOCK_UN);
    @fclose($lockFh);
    echo (string)$count;
    exit(0);
}

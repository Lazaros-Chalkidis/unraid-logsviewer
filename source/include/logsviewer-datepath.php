<?php
/* ============================================================================
   LOGS VIEWER
   Copyright (C) 2026-27 Lazaros Chalkidis
   License: GPLv3
   ========================================================================= */

declare(strict_types=1);

defined('LV_SYSTEM_LOGS') || define('LV_SYSTEM_LOGS', [
    'syslog'          => ['Syslog',          '/var/log/syslog'],
    'syslog-previous' => ['Syslog Previous', '/boot/logs/syslog-previous'],
    'dmesg'           => ['Dmesg',           '/var/log/dmesg'],
    'graphql-api.log' => ['GraphQL API',     '/var/log/graphql-api.log'],
    'nginx-error'     => ['Nginx Errors',    '/var/log/nginx/error.log'],
    'phplog'          => ['PHP Log',         '/var/log/phplog'],
    'libvirt'         => ['Libvirt',         '/var/log/libvirt/libvirtd.log'],
]);

if (!function_exists('lv_timezone')) {
    function lv_timezone(): DateTimeZone {
        $link = @readlink('/etc/localtime');
        try {
            if (is_string($link) && strpos($link, '/usr/share/zoneinfo/') === 0) return new DateTimeZone(substr($link, 20));
        } catch (Throwable $e) {
        }
        return new DateTimeZone(date_default_timezone_get());
    }
}

if (!function_exists('lv_expand_date_path')) {
    function lv_expand_date_path(string $path): string {
        static $map = null;
        if (strpos($path, '{') === false) return $path;
        if ($map === null) {
            $now = new DateTime('now', lv_timezone());
            $map = ['{YYYY}' => $now->format('Y'), '{MM}' => $now->format('m'), '{DD}' => $now->format('d')];
        }
        return strtr($path, $map);
    }
}

if (!function_exists('lv_log_path_allowed')) {
    function lv_log_path_allowed(string $path): bool {
        if ($path === '' || $path[0] !== '/' || strpos($path, '..') !== false || strpos($path, "\0") !== false) return false;
        $real = @realpath($path);
        if ($real === false) $real = $path;
        foreach (['/var/log/', '/mnt/user/', '/mnt/cache/'] as $prefix) {
            if (strpos($real, $prefix) === 0) return true;
        }
        if (!preg_match('#^(/mnt/[^/]+)/([^/]+)/#', $real, $m)) return false;
        return @realpath('/mnt/user/' . $m[2]) === $m[1] . '/' . $m[2];
    }
}

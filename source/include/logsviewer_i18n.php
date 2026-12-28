<?php
/* ============================================================================
   LOGS VIEWER
   Copyright (C) 2026-27 Lazaros Chalkidis
   License: GPLv3
   ========================================================================= */

declare(strict_types=1);

function lv_i18n_init($locale): string
{
    global $lv_i18n_messages, $lv_i18n_locale;
    $lv_i18n_messages = [];
    $lv_i18n_locale   = '';
    if (!is_string($locale) || !preg_match('/^[a-z]{2,3}_[A-Z]{2}$/D', $locale)) return '';

    $file = dirname(__DIR__) . '/languages/' . $locale . '.js';
    if (!is_readable($file)) return '';

    $text     = (string)@file_get_contents($file);
    $start    = (int)strpos($text, '{');
    $messages = json_decode(substr($text, $start, (int)strrpos($text, '}') - $start + 1), true);
    if (!is_array($messages)) return '';

    $lv_i18n_messages = array_filter($messages, static fn($text): bool => is_string($text) && $text !== '');
    return $lv_i18n_locale = $locale;
}

function lv_i18n_fill(string $text, array $params): string
{
    $fill = [];
    foreach ($params as $key => $value) $fill['{' . $key . '}'] = (string)$value;
    return strtr($text, $fill);
}

function lv_t(string $message, array $params = []): string
{
    global $lv_i18n_messages;
    return lv_i18n_fill($lv_i18n_messages[$message] ?? $message, $params);
}

function lv_e(string $message, array $params = []): string
{
    return htmlspecialchars(lv_t($message, $params), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function lv_h(string $message, array $markup): string
{
    return lv_i18n_fill(lv_e($message), $markup);
}

function lv_button(string $label): string
{
    global $lv_i18n_messages;
    return isset($lv_i18n_messages[$label]) ? lv_e($label) : _($label);
}

function lv_i18n_lang(): string
{
    global $lv_i18n_locale;
    return empty($lv_i18n_locale) ? '' : ' lang="' . str_replace('_', '-', $lv_i18n_locale) . '"';
}

function lv_i18n_script(): string
{
    global $lv_i18n_locale;
    $root  = dirname(__DIR__);
    $files = ['js/logsviewer-i18n.js'];
    if (!empty($lv_i18n_locale)) $files[] = 'languages/' . $lv_i18n_locale . '.js';

    $html = '';
    foreach ($files as $file) {
        $html .= '<script src="/plugins/logsviewer/' . $file . '?v=' . (@filemtime($root . '/' . $file) ?: time()) . '"></script>' . "\n";
    }
    return $html;
}

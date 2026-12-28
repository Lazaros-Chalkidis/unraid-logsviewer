<?php
/* ============================================================================
   LOGS VIEWER
   Copyright (C) 2026-27 Lazaros Chalkidis
   License: GPLv3
   ========================================================================= */

require_once __DIR__ . '/logsviewer_api.php';
require_once __DIR__ . '/logsviewer_i18n.php';

if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest') {
    http_response_code(403);
    echo '<div class="lvt-error">Direct access denied.</div>';
    exit;
}

$allowed = ['logs'];
$tab     = is_string($_GET['tab'] ?? null) ? $_GET['tab'] : '';

if (!in_array($tab, $allowed, true)) {
    http_response_code(400);
    echo '<div class="lvt-error">Unknown tab: ' . htmlspecialchars($tab, ENT_QUOTES) . '</div>';
    exit;
}

$template = __DIR__ . '/tool-tab-' . $tab . '.php';
if (!is_file($template)) {
    http_response_code(404);
    echo '<div class="lvt-error">Template missing for tab: ' . htmlspecialchars($tab, ENT_QUOTES) . '</div>';
    exit;
}

$cfg = LogsViewerEndpoint::settings(LogsViewerEndpoint::readCfg());

lv_i18n_init($_GET['locale'] ?? '');

include $template;

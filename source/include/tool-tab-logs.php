<?php
/* ============================================================================
   LOGS VIEWER
   Copyright (C) 2026-27 Lazaros Chalkidis
   License: GPLv3
   ========================================================================= */

$enabledSystemLogs       = LogsViewerEndpoint::csvToArray($cfg['TOOL_ENABLED_SYSTEM_LOGS']);
$enabledDockerContainers = LogsViewerEndpoint::csvToArray($cfg['TOOL_ENABLED_DOCKER_CONTAINERS']);
$enabledVms              = LogsViewerEndpoint::csvToArray($cfg['TOOL_ENABLED_VMS']);
$enabledUserScripts      = LogsViewerEndpoint::csvToArray($cfg['TOOL_ENABLED_USER_SCRIPTS']);
$enabledCustomLogs       = LogsViewerEndpoint::csvToArray($cfg['TOOL_ENABLED_CUSTOM_LOGS']);

$enabledSystemLogs = array_values(array_filter($enabledSystemLogs, function ($key) {
    if (!isset(LV_SYSTEM_LOGS[$key])) return true;
    $p = LV_SYSTEM_LOGS[$key][1];
    return @is_file($p) && @is_readable($p) && (int)@filesize($p) > 0;
}));

$userScriptLabels = [];
$userScriptStates = [];
foreach ($enabledUserScripts as $_usKey) {
    $_usFolder = substr($_usKey, 7);
    $userScriptLabels[$_usKey] = LogsViewerEndpoint::userScriptLabel($_usFolder);
    $userScriptStates[$_usKey] = LogsViewerEndpoint::userScriptStatus($_usFolder);
}

$customLogLabels = LogsViewerEndpoint::customLogLabels();

$dockerStates = !empty($enabledDockerContainers) ? LogsViewerEndpoint::dockerStates() : [];

$vmStates = !empty($enabledVms) ? (LogsViewerEndpoint::vmStates() ?? []) : [];

$renderSource = function(string $category, string $name, string $label, string $stateClass = 'lvt-dot--idle', string $stateTitle = ''): string {
    $nameAttr  = htmlspecialchars($name,  ENT_QUOTES);
    $labelHtml = htmlspecialchars($label, ENT_QUOTES);
    $catAttr   = htmlspecialchars($category, ENT_QUOTES);
    $title     = $stateTitle !== '' ? ' title="' . lv_e($stateTitle) . '"' : '';
    return '<div class="lvt-source" role="button" tabindex="0"'
         . ' data-cat="' . $catAttr . '" data-name="' . $nameAttr . '" data-label="' . $labelHtml . '"' . $title . '>'
         . '<span class="lvt-source__dot ' . $stateClass . '" aria-hidden="true"></span>'
         . '<span class="lvt-source__label">' . $labelHtml . '</span>'
         . '<span class="lvt-source__size" aria-hidden="true"></span>'
         . '</div>';
};

$systemCount = count($enabledSystemLogs);
$dockerCount = count($enabledDockerContainers);
$vmCount     = count($enabledVms);
$scriptCount = count($enabledUserScripts);
$customCount = count($enabledCustomLogs);
?>
<div class="lvt-tab-panel" id="lvtPanelLogs">

  <div class="lvt-header">
    <div class="lvt-header__left">
      <img src="/plugins/logsviewer/img/logsviewermain.png" class="lvt-header__icon" alt="">
      <div>
        <h2 class="lvt-header__title">Logs Viewer</h2>
        <span class="lvt-header__sub"><?= lv_e('Browse log sources from your server') ?></span>
      </div>
    </div>
    <div class="lvt-header__right">
      <div class="lvt-header__icons">
        <?php if ($cfg['TOOL_REFRESH_ENABLED'] !== '1'): ?>
          <a href="#" id="lvtLogsRefresh" title="<?= lv_e('Refresh now') ?>" aria-label="<?= lv_e('Refresh now') ?>"><i class="fa fa-fw fa-refresh" aria-hidden="true"></i></a>
        <?php endif; ?>
        <a href="#" id="lvtLogsDownload" title="<?= lv_e('Download current log') ?>" aria-label="<?= lv_e('Download current log') ?>"><i class="fa fa-fw fa-arrow-down" aria-hidden="true"></i></a>
        <a href="/Settings/LogsviewerSettings" title="<?= lv_e('Logs Viewer Settings') ?>" aria-label="<?= lv_e('Logs Viewer Settings') ?>"><i class="fa fa-fw fa-cog" aria-hidden="true"></i></a>
      </div>
    </div>
  </div>

  <div class="lvt-logs-layout">

    <aside class="lvt-sidebar" id="lvtSidebar" aria-label="<?= lv_e('Log sources') ?>">

      <?php if ($systemCount > 0): ?>
      <div class="lvt-sidebar__group" data-group="system">
        <div class="lvt-sidebar__group-header">
          <span><i class="fa fa-server" aria-hidden="true"></i> <?= lv_e('System') ?></span>
          <span class="lvt-sidebar__group-count"><?= $systemCount ?></span>
        </div>
        <?php foreach ($enabledSystemLogs as $name):
          $label = LV_SYSTEM_LOGS[$name][0] ?? $customLogLabels[$name] ?? $userScriptLabels[$name] ?? ucfirst($name);

          echo $renderSource('system', $name, $label, 'lvt-dot--active', 'Available');
        endforeach; ?>
      </div>
      <?php endif; ?>

      <?php if ($dockerCount > 0): ?>
      <div class="lvt-sidebar__group" data-group="docker">
        <div class="lvt-sidebar__group-header">
          <span><i class="fa fa-cube" aria-hidden="true"></i> <?= lv_e('Docker Containers') ?></span>
          <span class="lvt-sidebar__group-count"><?= $dockerCount ?></span>
        </div>
        <?php foreach ($enabledDockerContainers as $name):
          $state = strtolower($dockerStates[$name] ?? 'unknown');
          $dotClass = 'lvt-dot--idle';
          $title    = 'Unknown state';
          if ($state === 'running')             { $dotClass = 'lvt-dot--active'; $title = 'Running'; }
          elseif (in_array($state, ['exited','dead','created','restarting','paused'], true))
                                                { $dotClass = 'lvt-dot--error';  $title = ucfirst($state); }
          echo $renderSource('docker', $name, $name, $dotClass, $title);
        endforeach; ?>
      </div>
      <?php endif; ?>

      <?php if ($vmCount > 0): ?>
      <div class="lvt-sidebar__group" data-group="vm">
        <div class="lvt-sidebar__group-header">
          <span><i class="fa fa-desktop" aria-hidden="true"></i> <?= lv_e('VMs') ?></span>
          <span class="lvt-sidebar__group-count"><?= $vmCount ?></span>
        </div>
        <?php foreach ($enabledVms as $name):
          $state    = $vmStates[$name] ?? 'unknown';
          $dotClass = ($state === 'running') ? 'lvt-dot--active' : 'lvt-dot--error';
          $title    = ucfirst($state);
          echo $renderSource('vm', $name, $name, $dotClass, $title);
        endforeach; ?>
      </div>
      <?php endif; ?>

      <?php if ($scriptCount > 0): ?>
      <div class="lvt-sidebar__group" data-group="script">
        <div class="lvt-sidebar__group-header">
          <span><i class="fa fa-terminal" aria-hidden="true"></i> <?= lv_e('User Scripts') ?></span>
          <span class="lvt-sidebar__group-count"><?= $scriptCount ?></span>
        </div>
        <?php foreach ($enabledUserScripts as $name):
          $label   = $userScriptLabels[$name] ?? $name;
          $st      = $userScriptStates[$name] ?? 'idle';
          $running = in_array($st, ['running', 'foreground'], true);
          $title   = ($st === 'foreground') ? 'Running in the foreground' : ($running ? 'Running' : 'Idle');
          echo $renderSource('script', $name, $label, $running ? 'lvt-dot--active' : 'lvt-dot--idle', $title);
        endforeach; ?>
      </div>
      <?php endif; ?>

      <?php if ($customCount > 0): ?>
      <div class="lvt-sidebar__group" data-group="custom">
        <div class="lvt-sidebar__group-header">
          <span><i class="fa fa-file-text-o" aria-hidden="true"></i> <?= lv_e('Custom') ?></span>
          <span class="lvt-sidebar__group-count"><?= $customCount ?></span>
        </div>
        <?php foreach ($enabledCustomLogs as $name):
          $label = $customLogLabels['custom:' . $name] ?? $customLogLabels[$name] ?? $name;

          echo $renderSource('custom', $name, $label, 'lvt-dot--active', 'Available');
        endforeach; ?>
      </div>
      <?php endif; ?>

      <?php if (!$systemCount && !$dockerCount && !$vmCount && !$scriptCount && !$customCount): ?>
      <div class="lvt-sidebar__empty">
        <i class="fa fa-info-circle" aria-hidden="true"></i>
        <p><?= lv_e('No sources enabled.') ?><br><?= lv_h('{link}Open Settings{end} to enable some.', ['link' => '<a href="/Settings/LogsviewerSettings">', 'end' => '</a>']) ?></p>
      </div>
      <?php endif; ?>

    </aside>

    <main class="lvt-main">

      <div class="lvt-main__header">
        <div class="lvt-sev-bar" id="lvtSevBar" aria-label="<?= lv_e('Severity filters') ?>">
          <button type="button" class="lvt-sev-count lvt-sev-count--info"     data-sev="info"     data-sev-filter="only-info"><?= lv_e('Info') ?> <strong id="lvtCountInfo">0</strong></button>
          <button type="button" class="lvt-sev-count lvt-sev-count--warning"  data-sev="warning"  data-sev-filter="only-warning"><?= lv_e('Warnings') ?> <strong id="lvtCountWarn">0</strong></button>
          <button type="button" class="lvt-sev-count lvt-sev-count--error"    data-sev="error"    data-sev-filter="only-error"><?= lv_e('Errors') ?> <strong id="lvtCountErr">0</strong></button>
          <button type="button" class="lvt-sev-count lvt-sev-count--critical" data-sev="critical" data-sev-filter="critical"><?= lv_e('Critical') ?> <strong id="lvtCountCrit">0</strong></button>
          <div class="lvt-filter-dd" id="lvtFilterDd">
            <button type="button" class="lvt-filter-dd__btn" id="lvtFilterDdBtn" aria-haspopup="true" aria-expanded="false" title="<?= lv_e('Cumulative severity filter') ?>">
              <i class="fa fa-filter" aria-hidden="true"></i> <?= lv_e('Filter') ?> <i class="fa fa-caret-down" aria-hidden="true"></i>
            </button>
            <div class="lvt-filter-dd__menu" id="lvtFilterDdMenu" role="menu" hidden>
              <button type="button" class="lvt-filter-dd__item" role="menuitemradio" data-level="info"><?= lv_e('Info and above') ?></button>
              <button type="button" class="lvt-filter-dd__item" role="menuitemradio" data-level="warning"><?= lv_e('Warning and above') ?></button>
              <button type="button" class="lvt-filter-dd__item" role="menuitemradio" data-level="error"><?= lv_e('Error and Critical') ?></button>
            </div>
          </div>
        </div>
        <div class="lvt-modes" role="tablist" aria-label="<?= lv_e('View mode') ?>">
          <button type="button" class="lvt-mode is-active" data-mode="live" aria-pressed="true"><?= lv_e('Live') ?></button>
          <button type="button" class="lvt-mode" data-mode="merge" aria-pressed="false"><?= lv_e('Merge') ?></button>
        </div>
      </div>

      <div class="lvt-filter-bar" id="lvtFilterBar" hidden>
        <div class="lvt-filter-bar__input">
          <i class="fa fa-search" aria-hidden="true"></i>
          <input type="text" id="lvtFilterSearch" placeholder="<?= lv_e('Filter text in current log…') ?>" aria-label="<?= lv_e('Search') ?>">
        </div>
        <span class="lvt-filter-bar__count" id="lvtFilterCount" hidden></span>
        <button type="button" class="lvt-filter-bar__clear" id="lvtFilterClear" title="<?= lv_e('Clear text filter') ?>" aria-label="<?= lv_e('Clear text filter') ?>">
          <i class="fa fa-times" aria-hidden="true"></i>
        </button>
      </div>

      <div class="lvt-merge-bar" id="lvtMergeBar" hidden>
        <div class="lvt-merge-bar__info">
          <i class="fa fa-link" aria-hidden="true"></i>
          <span id="lvtMergeBarText"><?= lv_e('Pick 2+ sources from the sidebar to merge them by timestamp') ?></span>
        </div>
        <div class="lvt-merge-bar__chips" id="lvtMergeBarChips"></div>
        <button type="button" class="lvt-iconbtn" id="lvtMergeClear" title="<?= lv_e('Clear merge selection') ?>" aria-label="<?= lv_e('Clear') ?>">
          <i class="fa fa-times" aria-hidden="true"></i>
        </button>
      </div>

      <div class="lvt-log-content" id="lvtLogContent" tabindex="0">
        <div class="lvt-log-placeholder">
          <i class="fa fa-list-alt" aria-hidden="true"></i>
          <p><?= lv_e('Choose a source from the left to start viewing logs.') ?></p>
        </div>
      </div>

      <div class="lvt-statusbar" id="lvtStatusbar">
        <div class="lvt-statusbar__left">
          <span class="lvt-statusbar__item"><i class="fa fa-list-ol" aria-hidden="true"></i> <?= lv_h('{count} lines', ['count' => '<strong id="lvtTotalLines">0</strong>']) ?></span>
        </div>
        <div class="lvt-statusbar__center">
          <div class="lvt-statusbar__search">
            <i class="fa fa-search" aria-hidden="true"></i>
            <input type="text" id="lvtFooterSearch" placeholder="<?= lv_e('Search current log...') ?>" autocomplete="off" spellcheck="false">
            <button type="button" class="lvt-statusbar__search-clear" id="lvtFooterSearchClear" title="<?= lv_e('Clear search') ?>" aria-label="<?= lv_e('Clear search') ?>" hidden><i class="fa fa-times" aria-hidden="true"></i></button>
          </div>
        </div>
        <div class="lvt-statusbar__right">
          <span class="lvt-poll-indicator" id="lvtPollIndicator" hidden>
            <span class="lvt-poll-dot"></span>
            <span id="lvtPollLabel"></span>
          </span>
        </div>
      </div>

    </main>

  </div>
</div>

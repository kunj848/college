<?php
declare(strict_types=1);

/**
 * Shared Minimalist Authenticated Admin Shell Header
 * Expected before include: $adminAuth (from nd_require_admin()), $adminPageId, $adminTitle
 */
$adminPageId = $adminPageId ?? 'dashboard';
$adminTitle = $adminTitle ?? 'Dashboard';
$adminBreadcrumbs = $adminBreadcrumbs ?? [];
$isLocalAdmin = nd_admin_is_local_autologin_active();
$adminRecord = nd_admin_user();
$needsPasswordChange = !$isLocalAdmin && !empty($adminRecord['must_change_password']);
$flash = nd_admin_flash_pop();
$currentAcademicSession = nd_current_academic_session();
$dynamicYearsList = nd_dynamic_academic_years();
$quickSearchQuery = trim((string) ($_GET['q'] ?? ''));

$activeDeptFilter = strtolower(trim((string) ($_GET['dept'] ?? 'all')));
if (!in_array($activeDeptFilter, ['all', 'bca', 'nursing'], true)) {
    $activeDeptFilter = 'all';
}

$activeAyFilter = trim((string) ($_GET['ay'] ?? ($adminPageId === 'dashboard' ? 'all' : $currentAcademicSession)));
if ($activeAyFilter !== 'all' && !isset($dynamicYearsList[$activeAyFilter])) {
    $activeAyFilter = $currentAcademicSession;
}

$rawUsername = (string) ($adminAuth['username'] ?? 'nd.nakum');
$rawDisplayName = (string) ($adminAuth['display_name'] ?? $rawUsername);
$rawRole = (string) ($adminAuth['role'] ?? 'Super Administrator');
if ($isLocalAdmin) {
  $rawDisplayName = 'Kunj Bosamiya';
  $rawRole = 'Super Administrator';
}
$avatarInitials = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $rawUsername) ?: 'ND', 0, 2));

$auditStore = nd_storage_read_json('audit_logs.json');
$recentNotifLogs = array_slice(is_array($auditStore['logs'] ?? null) ? $auditStore['logs'] : [], 0, 5);

$appSettings = nd_app_settings();
$rawDefaultTheme = (string) ($appSettings['default_theme'] ?? 'light');
$defaultTheme = in_array($rawDefaultTheme, ['dark', 'light', 'system'], true) ? $rawDefaultTheme : 'light';
$topbarHeadingText = ($adminPageId === 'dashboard') ? 'Dashboard' : $adminTitle;
?>
<!DOCTYPE html>
<html lang="en" data-adm-theme="<?= esc($defaultTheme === 'system' ? 'light' : $defaultTheme) ?>" data-adm-theme-pref="<?= esc($defaultTheme) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <meta name="theme-color" content="#0F1B30">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="default">
  <meta name="apple-mobile-web-app-title" content="Nakum Admin">
  <title><?= esc($adminTitle) ?> | Nakum Admin</title>
  <link rel="icon" type="image/png" href="<?= esc(asset('assets/images/logo/favicon.png')) ?>">
  <link rel="apple-touch-icon" href="<?= esc(nd_admin_url('assets/icons/apple-touch-icon.png')) ?>">
  <link rel="manifest" href="<?= esc(nd_admin_url('manifest.webmanifest')) ?>">
  <script>
    (function () {
      try {
        var t = localStorage.getItem('nd_admin_theme') || <?= json_encode($defaultTheme) ?>;
        var resolved = t;
        if (t === 'system') {
          resolved = (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
        }
        if (resolved === 'dark' || resolved === 'light') {
          document.documentElement.setAttribute('data-adm-theme', resolved);
        }
        document.documentElement.setAttribute('data-adm-theme-pref', t);
        if (localStorage.getItem('nd_admin_sidebar_collapsed') === '1') {
          document.documentElement.setAttribute('data-adm-sidebar', 'collapsed');
        }
      } catch (e) {}
    })();
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&family=Noto+Sans+Gujarati:wght@400;500;600&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= esc(nd_admin_url('assets/css/admin.css?v=' . @filemtime(dirname(__DIR__) . '/assets/css/admin.css'))) ?>">
  <link rel="stylesheet" href="<?= esc(asset('assets/css/faculty/faculty-admin.css')) ?>">
  <link rel="stylesheet" href="<?= esc(nd_admin_url('assets/css/admin-tokens.css?v=' . @filemtime(dirname(__DIR__) . '/assets/css/admin-tokens.css'))) ?>">
  <link rel="stylesheet" href="<?= esc(nd_admin_url('assets/css/admin-shell.css?v=' . @filemtime(dirname(__DIR__) . '/assets/css/admin-shell.css'))) ?>">
  <link rel="stylesheet" href="<?= esc(nd_admin_url('assets/css/admin-liquid-fluent.css?v=' . @filemtime(dirname(__DIR__) . '/assets/css/admin-liquid-fluent.css'))) ?>">
  <link rel="stylesheet" href="<?= esc(nd_admin_url('assets/css/admin-components.css?v=' . @filemtime(dirname(__DIR__) . '/assets/css/admin-components.css'))) ?>">
  <link rel="stylesheet" href="<?= esc(nd_admin_url('assets/css/admin-responsive.css?v=' . @filemtime(dirname(__DIR__) . '/assets/css/admin-responsive.css'))) ?>">
  <?php if (!empty($adminExtraCss) && is_array($adminExtraCss)): foreach ($adminExtraCss as $cssRel): ?>
    <link rel="stylesheet" href="<?= esc(nd_admin_url($cssRel . '?v=' . @filemtime(dirname(__DIR__) . '/' . ltrim($cssRel, '/')))) ?>">
  <?php endforeach; endif; ?>
</head>
<body class="adm-shell-body adm-minimal-ui" data-admin-page="<?= esc($adminPageId) ?>">
  <div class="adm-ambient-bg" aria-hidden="true"></div>

  <div class="adm-layout">
    <?php include __DIR__ . '/sidebar.php'; ?>
    <div class="adm-main-wrap">
      <header class="adm-topbar" role="banner">
        <div class="adm-topbar__left">
          <button type="button" class="adm-icon-btn adm-mobile-toggle" id="adm-sidebar-toggle" aria-label="Open navigation sidebar" aria-expanded="false">
            <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
          </button>
          <button type="button" class="adm-icon-btn adm-desktop-collapse" id="adm-sidebar-collapse-btn" aria-label="Toggle compact sidebar" aria-pressed="false" title="Collapse / Expand Sidebar">
            <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="9" y1="3" x2="9" y2="21"/></svg>
          </button>
          <div class="adm-topbar__heading">
            <h1 class="adm-topbar__title"><?= esc($topbarHeadingText) ?></h1>
            <?php if (!empty($adminBreadcrumbs)): ?>
              <nav class="adm-topbar__crumbs" aria-label="Breadcrumb">
                <a href="<?= esc(nd_admin_url('dashboard.php')) ?>">Admin</a>
                <?php foreach ($adminBreadcrumbs as $bc): ?>
                  <span aria-hidden="true">/</span>
                  <?php if (!empty($bc['href'])): ?>
                    <a href="<?= esc((string) $bc['href']) ?>"><?= esc((string) ($bc['label'] ?? '')) ?></a>
                  <?php else: ?>
                    <span><?= esc((string) ($bc['label'] ?? '')) ?></span>
                  <?php endif; ?>
                <?php endforeach; ?>
              </nav>
            <?php endif; ?>
          </div>
        </div>

        <button type="button" class="adm-cmd-pill" id="adm-cmd-open-btn" aria-label="Open global search (Ctrl+K)">
          <?= nd_admin_svg_icon('search') ?>
          <span class="adm-cmd-pill__text">Search...</span>
          <kbd class="adm-kbd">Ctrl K</kbd>
        </button>

        <div class="adm-topbar__right">
          <?php if ($adminPageId === 'dashboard'): ?>
            <div class="adm-dept-segmented" role="group" aria-label="Department Filter">
              <button type="button" class="adm-seg-btn <?= ($activeDeptFilter === 'all') ? 'is-active' : '' ?>" data-dash-dept="all">All</button>
              <button type="button" class="adm-seg-btn <?= ($activeDeptFilter === 'bca') ? 'is-active' : '' ?>" data-dash-dept="bca">BCA</button>
              <button type="button" class="adm-seg-btn <?= ($activeDeptFilter === 'nursing') ? 'is-active' : '' ?>" data-dash-dept="nursing">Nursing</button>
            </div>
          <?php endif; ?>

          <!-- Dynamic Academic Year Selector -->
          <div class="adm-ay-select-pill" title="Current Academic Year (Asia/Kolkata)">
            <select id="adm-topbar-ay" aria-label="Select Academic Year Filter">
              <?php if ($adminPageId === 'dashboard'): ?>
                <option value="all" <?= ($activeAyFilter === 'all') ? 'selected' : '' ?>>All Years</option>
              <?php endif; ?>
              <?php foreach ($dynamicYearsList as $yKey => $yLabel): ?>
                <option value="<?= esc($yKey) ?>" <?= ($activeAyFilter === $yKey) ? 'selected' : '' ?>>
                  <?= esc($yLabel) ?><?= ($yKey === $currentAcademicSession) ? ' •' : '' ?>
                </option>
              <?php endforeach; ?>
            </select>
            <span class="sr-only">AY <?= esc($currentAcademicSession) ?></span>
          </div>

          <!-- Theme Switcher (Light / Dark / System) -->
          <button type="button" class="adm-icon-btn adm-theme-pill-btn" id="adm-theme-toggle" aria-label="Cycle theme (Light, Dark, System)" title="Switch Theme">
            <span aria-hidden="true" class="adm-theme-btn__sun"><?= nd_admin_svg_icon('sun') ?></span>
            <span aria-hidden="true" class="adm-theme-btn__moon"><?= nd_admin_svg_icon('moon') ?></span>
            <span class="adm-theme-pill-btn__label" id="adm-theme-label">Light</span>
          </button>

          <!-- Subtle Notification Bell -->
          <div class="adm-notif-wrap" id="adm-notif-wrap">
            <button type="button" class="adm-icon-btn adm-bell-btn" id="adm-notif-trigger" aria-label="View admin notifications" aria-expanded="false" aria-haspopup="true">
              <?= nd_admin_svg_icon('bell') ?>
              <?php if ($needsPasswordChange): ?>
                <span class="adm-bell-dot" aria-hidden="true"></span>
              <?php endif; ?>
            </button>
            <div class="adm-notif-popover glass-card" id="adm-notif-popover" hidden>
              <div class="adm-notif-popover__head">
                <strong>Recent Activity</strong>
                <span class="adm-current-badge">AY <?= esc($currentAcademicSession) ?></span>
              </div>
              <div class="adm-notif-list">
                <?php if ($needsPasswordChange): ?>
                  <a href="<?= esc(nd_admin_url('settings.php')) ?>" class="adm-notif-item is-warn">
                    <strong>Update Setup Password</strong>
                    <span>Recommended before production deployment.</span>
                  </a>
                <?php endif; ?>
                <?php if (empty($recentNotifLogs)): ?>
                  <a href="<?= esc(nd_admin_url('documents.php')) ?>" class="adm-notif-item">
                    <strong>All Caught Up</strong>
                    <span>No recent notifications yet.</span>
                  </a>
                <?php else: ?>
                  <?php foreach ($recentNotifLogs as $nLog): ?>
                    <a href="<?= esc(nd_admin_url('security.php')) ?>" class="adm-notif-item">
                      <strong><?= esc(ucwords(str_replace('_', ' ', (string) ($nLog['action'] ?? 'Event')))) ?></strong>
                      <span><?= esc((string) ($nLog['username'] ?? $nLog['actor'] ?? 'system')) ?> &bull; <?= esc(nd_format_ist_timestamp((string) ($nLog['timestamp'] ?? ''))) ?></span>
                    </a>
                  <?php endforeach; ?>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <!-- Profile Avatar Menu (secondary pages neatly tucked here) -->
          <div class="adm-profile-menu" id="adm-profile-menu">
            <button type="button" class="adm-avatar-pill" id="adm-profile-trigger" aria-expanded="false" aria-haspopup="menu" title="<?= esc($rawDisplayName) ?> (<?= esc($rawRole) ?>)">
              <span><?= esc($avatarInitials) ?></span>
            </button>
            <div class="adm-profile-dropdown glass-card" id="adm-profile-dropdown" role="menu" hidden>
              <div class="adm-profile-dropdown__head">
                <strong><?= esc($rawDisplayName) ?></strong>
                <span><?= esc($rawRole) ?> &bull; <?= $isLocalAdmin ? 'Local Development' : ('AY ' . esc($currentAcademicSession)) ?></span>
              </div>
              <a href="<?= esc(nd_admin_url('activities.php')) ?>" class="adm-profile-dropdown__item" role="menuitem">
                <span aria-hidden="true"><?= nd_admin_svg_icon('calendar') ?></span>
                <span>Activities</span>
              </a>
              <a href="<?= esc(nd_admin_url('documents.php')) ?>" class="adm-profile-dropdown__item" role="menuitem">
                <span aria-hidden="true"><?= nd_admin_svg_icon('file') ?></span>
                <span>All Documents</span>
              </a>
              <?php if (!$isLocalAdmin): ?>
                <a href="<?= esc(nd_admin_url('security.php')) ?>" class="adm-profile-dropdown__item" role="menuitem">
                  <span aria-hidden="true"><?= nd_admin_svg_icon('lock') ?></span>
                  <span>Security &amp; Devices</span>
                </a>
                <a href="<?= esc(nd_admin_url('forgot-password.php')) ?>" class="adm-profile-dropdown__item" role="menuitem">
                  <span aria-hidden="true"><?= nd_admin_svg_icon('lock') ?></span>
                  <span>Forgot / Change Password</span>
                </a>
                <a href="<?= esc(nd_admin_url('settings.php')) ?>" class="adm-profile-dropdown__item" role="menuitem">
                  <span aria-hidden="true"><?= nd_admin_svg_icon('shield') ?></span>
                  <span>Settings</span>
                </a>
              <?php endif; ?>
              <a href="<?= esc(page_url('index.php')) ?>" target="_blank" rel="noopener noreferrer" class="adm-profile-dropdown__item" role="menuitem">
                <span aria-hidden="true"><?= nd_admin_svg_icon('external') ?></span>
                <span>Public Website</span>
              </a>
              <?php if (!$isLocalAdmin): ?>
                <div class="adm-profile-dropdown__divider"></div>
                <button type="button" class="adm-profile-dropdown__item adm-profile-dropdown__item--danger" data-open-logout-modal role="menuitem">
                  <span aria-hidden="true"><?= nd_admin_svg_icon('logout') ?></span>
                  <span>Sign out</span>
                </button>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </header>

      <div class="adm-offline-banner" id="adm-offline-banner" hidden role="status">
        <strong>You are offline.</strong> Changes cannot be saved until your connection returns.
      </div>
      <div class="adm-sync-banner" id="adm-sync-banner" hidden role="status">
        <span>Data was updated on another device or tab.</span>
        <button type="button" class="adm-btn adm-btn--gold adm-btn--xs" onclick="window.location.reload()">Refresh Now</button>
      </div>

      <main class="adm-main-content" id="adm-main-content">
        <?php if ($needsPasswordChange && $adminPageId !== 'settings'): ?>
          <div class="adm-notice adm-notice--warning glass-card" role="alert">
            <div class="adm-notice__text">
              <strong>Security Reminder:</strong> Initial setup password is still active. Please update it before production deployment.
            </div>
            <a href="<?= esc(nd_admin_url('settings.php')) ?>" class="adm-btn adm-btn--gold adm-btn--xs">Change Password</a>
          </div>
        <?php endif; ?>

        <?php if ($flash): ?>
          <div class="adm-alert adm-alert--<?= esc($flash['type'] ?? 'info') ?> glass-card" role="status" data-auto-dismiss="5500">
            <?= esc($flash['message'] ?? '') ?>
          </div>
        <?php endif; ?>

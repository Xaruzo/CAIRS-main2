<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

$site = setting('site_name', 'CAIRS');
$u = syncActiveUser();
$rawAvatarType = ($u && ($u['avatar_type'] ?? 'badge') === 'image') ? 'image' : 'badge';
$rawAvatarUrl = ($u && $rawAvatarType === 'image') ? sanitizeAvatarUrl($u['avatar_url'] ?? '') : '';
if ($rawAvatarUrl !== '' && str_starts_with($rawAvatarUrl, '/assets/') && !localAssetExists($rawAvatarUrl)) {
    $rawAvatarType = 'badge';
    $rawAvatarUrl = '';
}
$userProfile = $u ? [
    'full_name' => $u['full_name'],
    'email' => $u['email'],
    'role' => $u['role'],
    'phone' => $u['phone'] ?? '',
    'address' => $u['address'] ?? '',
    'created_at' => $u['created_at'] ?? '',
    'avatar_type' => $rawAvatarType,
    'avatar_style' => $u['avatar_style'] ?? 'initials',
    'avatar_shape' => ($u['avatar_shape'] ?? 'circle') === 'badge' ? 'badge' : 'circle',
    'avatar_url' => $rawAvatarUrl,
] : null;

$unread = 0;
$navBadgeCount = 0;
$navSosActive = false;
$navBadgeTarget = '';
if ($u) {
    $stmt = pdo()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([(int) $u['id']]);
    $unread = (int) $stmt->fetchColumn();

    if ($u['role'] === 'admin') {
        $navBadgeTarget = 'admin/reports.php';
        $bRow = pdo()->query(
            "SELECT COUNT(*) AS cnt, COALESCE(SUM(CASE WHEN is_sos = 1 THEN 1 ELSE 0 END), 0) AS sos_cnt
             FROM reports
             WHERE status = 'pending' OR (is_sos = 1 AND status IN ('assigned','in_progress'))"
        )->fetch();
        $navBadgeCount = (int) ($bRow['cnt'] ?? 0);
        $navSosActive = ((int) ($bRow['sos_cnt'] ?? 0)) > 0;
    } elseif ($u['role'] === 'volunteer') {
        $navBadgeTarget = 'volunteer/assigned_reports.php';
        $bStmt = pdo()->prepare(
            "SELECT COUNT(*) AS cnt, COALESCE(SUM(CASE WHEN is_sos = 1 THEN 1 ELSE 0 END), 0) AS sos_cnt
             FROM reports
             WHERE volunteer_id = ? AND status IN ('assigned','in_progress')"
        );
        $bStmt->execute([(int) $u['id']]);
        $bRow = $bStmt->fetch();
        $navBadgeCount = (int) ($bRow['cnt'] ?? 0);
        $navSosActive = ((int) ($bRow['sos_cnt'] ?? 0)) > 0;
    }
}

$flash = popFlash();
$current = ltrim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '', '/');
if (BASE_URL !== '' && str_starts_with($current, ltrim(BASE_URL, '/') . '/')) {
    $current = substr($current, strlen(ltrim(BASE_URL, '/') . '/'));
}

$menus = [
    'resident' => [
        ['resident/dashboard.php', 'Dashboard', 'dashboard', 'Home'],
        ['resident/report.php', 'Report an incident', 'plus', 'Report'],
        ['resident/sos.php', 'SOS emergency', 'siren', 'SOS'],
        ['resident/my_reports.php', 'My reports', 'list', 'Reports'],
    ],
    'admin' => [
        ['admin/dashboard.php', 'Dashboard', 'dashboard', 'Home'],
        ['admin/reports.php', 'Reports', 'file', 'Reports'],
        ['admin/residents.php', 'Residents', 'users', 'Users'],
        ['admin/volunteers.php', 'Volunteers', 'shield', 'Team'],
        ['admin/announcements.php', 'Announcements', 'megaphone', 'Notices'],
        ['admin/categories.php', 'Categories', 'tag', 'Tags'],
        ['admin/analytics.php', 'Analytics', 'chart', 'Stats'],
        ['admin/analytics.php#incident-map', 'Incident map', 'pin', 'Map'],
        ['admin/dispatch.php', 'Pin & Dispatch', 'radar', 'Dispatch'],
        ['admin/settings.php', 'Settings', 'sliders', 'Settings'],
    ],
    'volunteer' => [
        ['volunteer/dashboard.php', 'Dashboard', 'dashboard', 'Home'],
        ['volunteer/assigned_reports.php', 'Assigned reports', 'clipboard', 'Tasks'],
    ],
];

$pageTitle = $title ?? $site;
$pageDesc = "{$site} - Community Assistance and Incident Reporting System for barangay incident reporting, emergency SOS, and volunteer response.";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#0f1b2d">
<meta name="csrf-token" content="<?= e(csrfToken()) ?>">
<meta name="csp-nonce" content="<?= e(cspNonce()) ?>">
<meta name="description" content="<?= e($pageDesc) ?>">
<meta property="og:title" content="<?= e($pageTitle) ?> | <?= e($site) ?>">
<meta property="og:description" content="<?= e($pageDesc) ?>">
<title><?= e($pageTitle) ?> | <?= e($site) ?></title>
<link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/assets/images/favicon.svg">
<link rel="shortcut icon" type="image/svg+xml" href="<?= BASE_URL ?>/assets/images/favicon.svg">
<link rel="apple-touch-icon" href="<?= BASE_URL ?>/assets/images/favicon.svg">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<script nonce="<?= e(cspNonce()) ?>">(function(){try{var m=localStorage.getItem('cairs_theme');if(m!=='light'&&m!=='dark'&&m!=='system')m='light';var d=m==='dark'||(m==='system'&&window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches);var r=document.documentElement;r.setAttribute('data-theme',d?'dark':'light');r.setAttribute('data-theme-mode',m);var mt=document.querySelector('meta[name="theme-color"]');if(mt)mt.setAttribute('content',d?'#0b1220':'#0f1b2d');}catch(_){}})();</script>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="<?= $u ? 'app role-' . e($u['role']) : 'public' ?>" data-base="<?= e(BASE_URL) ?>"<?= $u ? ' data-poll="' . e(BASE_URL) . '/api/poll.php"' : '' ?>>
<?php if ($u): ?>
<a class="skip-link" href="#main">Skip to content</a>
<div class="sidebar-overlay" aria-hidden="true"></div>
<aside class="sidebar" id="sidebar" aria-label="Main navigation">
  <div class="sidebar-head">
    <a class="brand" href="<?= BASE_URL ?>/<?= homeFor($u['role']) ?>">
      <span class="brand-mark"><?= icon('shield', 20) ?></span><span><?= e($site) ?></span>
    </a>
    <button type="button" class="sidebar-close" id="sidebar-close-btn" aria-label="Collapse side panel" title="Collapse side panel">
      <span class="sc-ic-close"><?= icon('panel-close', 18) ?></span>
      <span class="sc-ic-open" aria-hidden="true"><?= icon('panel-open', 18) ?></span>
    </button>
  </div>
  <p class="nav-label">
    <span class="nav-label-full">Menu</span>
    <span class="nav-label-role" aria-hidden="true"><?= $u['role'] === 'admin' ? 'ADM' : ($u['role'] === 'volunteer' ? 'VOL' : 'RES') ?></span>
  </p>
  <nav>
    <?php foreach (($menus[$u['role']] ?? []) as [$navPath, $label, $ic, $shortLabel]): ?>
      <?php $hasNavBadge = ($navBadgeTarget !== '' && $navPath === $navBadgeTarget); ?>
      <a href="<?= BASE_URL ?>/<?= e($navPath) ?>" class="<?= $current === $navPath ? 'active' : '' ?>"<?= $current === $navPath ? ' aria-current="page"' : '' ?> title="<?= e($label) ?>"<?= $hasNavBadge ? ' data-nav-badge="1"' : '' ?>>
        <?= icon($ic, 19) ?><span class="nav-text"><?= e($label) ?></span><span class="nav-short" aria-hidden="true"><?= e($shortLabel) ?></span><?php if ($hasNavBadge && $navBadgeCount > 0): ?><span class="count<?= $navSosActive ? ' is-sos' : '' ?>"><?= $navBadgeCount ?></span><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </nav>
  <div class="sidebar-user-wrap">
    <div class="sidebar-profile-popover" id="sidebar-profile-popover" role="dialog" aria-label="Account menu" hidden>
      <div class="sp-card">
        <div class="sp-head">
          <?= renderAvatar($userProfile, '', true) ?>
          <div class="sp-id">
            <div class="sp-name-row">
              <strong data-user-name><?= e($u['full_name']) ?></strong>
              <span class="sp-role"><?= e(strtoupper($u['role'])) ?></span>
            </div>
            <span class="muted sp-email"><?= e($u['email']) ?></span>
          </div>
        </div>
        <div class="sp-meta">
          <span>Details</span>
          <b id="sp-details-text"><?= e(implode(' · ', array_filter([$userProfile['address'] ?? '', fmtPhDisplay($userProfile['phone'] ?? '')])) ?: 'No contact info yet') ?></b>
        </div>
      </div>
      <div class="sp-menu">
        <button type="button" class="sp-item" data-profile-open>
          <?= icon('user', 16) ?><span>Edit Profile &amp; Password</span>
        </button>
        <?php if ($u['role'] === 'admin'): ?>
          <a class="sp-item" href="<?= BASE_URL ?>/admin/settings.php" data-sp-close>
            <?= icon('sliders', 16) ?><span>System Settings</span>
          </a>
        <?php elseif ($u['role'] === 'resident'): ?>
          <a class="sp-item" href="<?= BASE_URL ?>/resident/sos.php" data-sp-close>
            <?= icon('siren', 16) ?><span>Emergency SOS</span>
          </a>
        <?php else: ?>
          <a class="sp-item" href="<?= BASE_URL ?>/volunteer/assigned_reports.php" data-sp-close>
            <?= icon('clipboard', 16) ?><span>Assigned Reports</span>
          </a>
        <?php endif; ?>
        <div class="sp-sep" role="separator"></div>
        <div class="sp-theme-row">
          <span class="sp-theme-lbl">Appearance</span>
          <div class="sp-theme-switch" role="group" aria-label="Color theme">
            <button type="button" class="sp-theme-btn" data-theme-set="light" aria-pressed="false" title="Light mode"><?= icon('sun', 13) ?><span>Light</span></button>
            <button type="button" class="sp-theme-btn" data-theme-set="dark" aria-pressed="false" title="Dark mode"><?= icon('moon', 13) ?><span>Dark</span></button>
          </div>
        </div>
        <div class="sp-sep" role="separator"></div>
        <a class="sp-item sp-danger" href="<?= BASE_URL ?>/logout.php">
          <?= icon('logout', 16) ?><span>Log out</span>
        </a>
      </div>
    </div>
    <button type="button" class="who who-btn" id="sidebar-user-btn" aria-haspopup="dialog" aria-expanded="false" aria-controls="sidebar-profile-popover" aria-label="Account menu">
      <?= renderAvatar($userProfile, '', true) ?>
      <div class="who-info">
        <strong data-user-name><?= e($u['full_name']) ?></strong>
        <span class="muted"><?= e($u['email']) ?></span>
      </div>
      <span class="who-chev"><?= icon('chevrons-up-down', 16) ?></span>
    </button>
  </div>
</aside>
<div class="main">
  <header class="topbar">
    <button class="nav-toggle" type="button" aria-label="Open navigation menu" aria-controls="sidebar" aria-expanded="false" title="Open navigation menu"><?= icon('menu', 20) ?></button>
    <nav class="crumbs" aria-label="Breadcrumb">
      <a class="crumb-root" href="<?= BASE_URL ?>/<?= homeFor($u['role']) ?>">Home</a><span class="sep">/</span>
      <a href="<?= BASE_URL ?>/<?= homeFor($u['role']) ?>"><?= e(ucfirst($u['role'])) ?></a><span class="sep">/</span><strong><?= e($pageTitle) ?></strong>
    </nav>
    <?php if ($u['role'] === 'admin'): ?>
    <form class="search" action="<?= BASE_URL ?>/admin/reports.php" method="get" role="search">
      <?= icon('search', 17) ?><label class="sr-only" for="top-search">Search reports</label>
      <input id="top-search" type="search" name="q" placeholder="Search reports or ID..." autocomplete="off" value="<?= e($current === 'admin/reports.php' ? (string) ($_GET['q'] ?? '') : '') ?>">
    </form>
    <?php endif; ?>
    <div class="top-actions">
      <button type="button" class="icon-btn theme-toggle" data-theme-toggle aria-label="Switch color theme" title="Switch color theme">
        <span class="theme-ic-sun" aria-hidden="true"><?= icon('sun', 18) ?></span>
        <span class="theme-ic-moon" aria-hidden="true"><?= icon('moon', 18) ?></span>
      </button>
      <div class="notif-pop-wrap">
        <button type="button" class="icon-btn" id="notif-bell-btn" aria-haspopup="dialog" aria-expanded="false" aria-controls="notif-popover" aria-label="Notifications<?= $unread ? " ({$unread} unread)" : '' ?>">
          <?= icon('bell', 19) ?><?php if ($unread): ?><span class="count"><?= $unread ?></span><?php endif; ?>
        </button>
        <div class="notif-popover" id="notif-popover" role="dialog" aria-label="Notifications" hidden>
          <div class="notif-pop-head">
            <div class="notif-pop-title">
              <span class="notif-pop-ic"><?= icon('bell', 16) ?></span>
              <div class="notif-pop-title-copy">
                <strong>Notifications</strong>
                <span class="notif-pop-sub<?= $unread ? ' has-unread' : '' ?>" id="notif-new-pill"><?= $unread ? ($unread . ' unread') : 'All caught up' ?></span>
              </div>
            </div>
            <div class="notif-pop-actions">
              <button type="button" class="notif-head-btn" id="notif-mark-all" title="Mark all as read"><?= icon('check-double', 14) ?><span>Mark read</span></button>
              <button type="button" class="notif-head-ic is-danger" id="notif-clear-all" aria-label="Clear notifications" title="Clear all notifications"><?= icon('trash', 15) ?></button>
              <button type="button" class="notif-head-ic" id="notif-close" aria-label="Close notifications" title="Close"><?= icon('x', 16) ?></button>
            </div>
          </div>
          <div class="notif-pop-tabs" role="tablist" aria-label="Notification filter">
            <button type="button" class="notif-tab is-active" role="tab" aria-selected="true" data-notif-tab="all">All <span data-notif-count="all">(0)</span></button>
            <button type="button" class="notif-tab" role="tab" aria-selected="false" data-notif-tab="unread">Unread <span data-notif-count="unread">(0)</span></button>
            <button type="button" class="notif-tab" role="tab" aria-selected="false" data-notif-tab="sos">SOS</button>
            <button type="button" class="notif-tab" role="tab" aria-selected="false" data-notif-tab="reports">Reports</button>
          </div>
          <div class="notif-pop-list" id="notif-list">
            <div class="notif-pop-empty">Loading notifications...</div>
          </div>
          <div class="notif-pop-foot">
            <span class="notif-pop-live"><i class="live-dot"></i> Live Alerts</span>
            <a class="notif-pop-hint" href="<?= BASE_URL ?>/notifications.php">View all <?= icon('arrow', 13) ?></a>
          </div>
        </div>
      </div>
      <button class="avatar-btn" type="button" data-profile-open aria-haspopup="dialog" aria-controls="profile-modal" aria-label="Open profile">
        <?= renderAvatar($userProfile, '', false) ?>
      </button>
    </div>
  </header>
<?php if ($u['role'] === 'resident' && $current !== 'resident/sos.php'): ?>
  <a class="sos-fab" href="<?= BASE_URL ?>/resident/sos.php" aria-label="Emergency SOS"><span class="sos-ring"></span><?= icon('siren', 22) ?><b>SOS</b></a>
<?php endif; ?>
<div class="main-scroll">
<?php endif; ?>
<main class="content" id="main">

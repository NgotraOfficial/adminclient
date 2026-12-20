<?php
// Loopix Client admin -- page shell (sidebar + topbar).
if (!defined('LOOPIX')) { http_response_code(403); exit('Forbidden'); }

$navGroups = [
    'Overview' => [
        ['dashboard', 'Dashboard', 'dashboard'],
    ],
    'Client' => [
        ['keys', 'License Keys', 'key'],
        ['updates', 'Online Updates', 'upload'],
        ['maintenance', 'Maintenance', 'tool'],
        ['socials', 'Social Links', 'link'],
        ['announcements', 'Announcements', 'bell'],
    ],
    'Security' => [
        ['attempts', 'Login Attempts', 'activity'],
        ['audit', 'Activity Log', 'file'],
    ],
    'System' => [
        ['backups', 'Backups & Health', 'database'],
        ['settings', 'Settings', 'sliders'],
    ],
];
// Cache-busting: the admin HTML always loads the matching CSS build, even through
// Cloudflare/browser caches (assets are served with a 4h static max-age).
$assetCss = __DIR__ . '/../assets/admin.css';
$assetVer = is_file($assetCss) ? (string)filemtime($assetCss) : '1';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= h($pageTitle) ?> — Loopix Admin</title>
<script>(function(){try{if(localStorage.getItem('loopix_theme')==='dark')document.documentElement.setAttribute('data-theme','dark');}catch(e){}})();</script>
<link rel="stylesheet" href="<?= h($self) ?>assets/admin.css?v=<?= h($assetVer) ?>">
</head>
<body>
<div class="app">
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="<?= h($self) ?>">
            <img src="<?= h($root) ?>/brand/logo.png" alt="Loopix" width="36" height="36">
            <span class="brand-text">
                <span class="brand-name">Loopix</span>
                <span class="brand-sub">Admin Panel</span>
            </span>
        </a>
        <nav class="nav" aria-label="Admin navigation">
            <?php foreach ($navGroups as $group => $items): ?>
            <div class="nav-group">
                <div class="nav-label"><?= h($group) ?></div>
                <?php foreach ($items as $it): list($slug, $label, $ic) = $it; $active = $page === $slug; ?>
                <a class="nav-link<?= $active ? ' active' : '' ?>" href="<?= h($self . '?p=' . $slug) ?>"<?= $active ? ' aria-current="page"' : '' ?>>
                    <?= icon($ic, 17) ?>
                    <span><?= h($label) ?></span>
                    <?php if ($slug === 'maintenance' && ($maintenanceActive || $cheatActive)): ?><span class="nav-dot" title="Maintenance active"></span><?php endif; ?>
                    <?php if ($slug === 'announcements' && $announcementActive): ?><span class="nav-dot ok" title="Announcement live"></span><?php endif; ?>
                </a>
                <?php endforeach; ?>
            </div>
            <?php endforeach; ?>
        </nav>
        <div class="side-foot">
            <a class="side-link" href="<?= h($root) ?>/" target="_blank" rel="noopener"><?= icon('external', 15) ?> View website</a>
            <div class="side-ver">v<?= h($curVer) ?> · PHP <?= h(PHP_VERSION) ?></div>
            <form method="post" action="<?= h($self) ?>">
                <input type="hidden" name="act" value="logout">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                <button class="btn ghost sm btn-block" type="submit"><?= icon('logout', 15) ?> Sign out</button>
            </form>
        </div>
    </aside>
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    <div class="main">
        <header class="topbar">
            <button type="button" class="btn ghost icon menu-btn" id="menuBtn" aria-label="Open menu"><?= icon('menu', 19) ?></button>
            <div class="topbar-title">
                <h1><?= h($pageTitle) ?></h1>
                <p><?= h($pageLead) ?></p>
            </div>
            <div class="topbar-actions">
                <?php if ($maintenanceActive): ?><span class="badge warn hide-sm" title="Loader / login maintenance is active"><?= icon('tool', 12) ?> Loader maintenance</span><?php endif; ?>
                <?php if ($cheatActive): ?><span class="badge warn hide-sm" title="Cheat menu maintenance is active"><?= icon('shield', 12) ?> Cheat maintenance</span><?php endif; ?>
                <a class="btn ghost sm hide-sm" href="<?= h($root) ?>/api/config.php" target="_blank" rel="noopener"><?= icon('globe', 15) ?> Remote config</a>
                <button type="button" class="btn ghost icon" id="themeToggle" title="Toggle light / dark theme" aria-label="Toggle light / dark theme">
                    <span class="ic-moon"><?= icon('moon', 17) ?></span>
                    <span class="ic-sun"><?= icon('sun', 17) ?></span>
                </button>
            </div>
        </header>
        <main class="content">
            <?php if (!empty($flashes)): ?>
            <div class="flashes">
                <?php foreach ($flashes as $fl): $ft = (string)($fl[0] ?? 'ok'); $fm = (string)($fl[1] ?? ''); ?>
                <div class="flash <?= $ft === 'ok' ? 'ok' : 'err' ?>" role="status">
                    <?= icon($ft === 'ok' ? 'check' : 'alert', 16) ?>
                    <span class="flash-msg"><?= h($fm) ?></span>
                    <button type="button" class="flash-x" data-dismiss aria-label="Dismiss"><?= icon('x', 14) ?></button>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

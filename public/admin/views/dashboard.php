<?php
// Loopix Client admin -- dashboard.
if (!defined('LOOPIX')) { http_response_code(403); exit('Forbidden'); }
?>
<?php if ($maintenanceActive || $cheatActive): ?>
<div class="alerts">
    <?php if ($maintenanceActive): ?>
    <div class="alert warn">
        <?= icon('tool', 18) ?>
        <div class="alert-body">
            <div class="alert-title">Loader / login maintenance is active</div>
            <div>New license checks and LOAD &amp; START are blocked. <?= $maintenanceUntil > 0 ? 'Auto-ends ' . h(fmt_time($maintenanceUntil)) : 'Stays on until you disable it.' ?></div>
        </div>
        <a class="btn sm ghost" href="<?= h($self . '?p=maintenance') ?>">Manage</a>
    </div>
    <?php endif; ?>
    <?php if ($cheatActive): ?>
    <div class="alert warn">
        <?= icon('shield', 18) ?>
        <div class="alert-body">
            <div class="alert-title">Cheat menu maintenance is active</div>
            <div>Loaders are told the cheat menu is offline and block LOAD &amp; START without clearing the saved license. <?= $cheatUntil > 0 ? 'Auto-ends ' . h(fmt_time($cheatUntil)) : 'Stays on until you disable it.' ?></div>
        </div>
        <a class="btn sm ghost" href="<?= h($self . '?p=maintenance') ?>">Manage</a>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php if ($announcementActive): ?>
<div class="alert info">
    <?= icon('bell', 18) ?>
    <div class="alert-body">
        <div class="alert-title">Announcement live: <?= h($announcement['title'] !== '' ? $announcement['title'] : 'Notice') ?></div>
        <div><?= h($announcement['message']) ?><?= (int)$announcement['until'] > 0 ? ' · until ' . h(fmt_time((int)$announcement['until'])) : '' ?></div>
    </div>
    <a class="btn sm ghost" href="<?= h($self . '?p=announcements') ?>">Edit</a>
</div>
<?php endif; ?>

<div class="grid g-4">
    <div class="card stat">
        <div class="stat-top"><span class="stat-label">Total keys</span><span class="stat-ic"><?= icon('key', 17) ?></span></div>
        <div class="stat-value"><?= (int)$stats['total'] ?></div>
        <div class="stat-foot"><?= (int)$stats['unused'] ?> never activated</div>
    </div>
    <div class="card stat ok">
        <div class="stat-top"><span class="stat-label">Active</span><span class="stat-ic"><?= icon('check', 17) ?></span></div>
        <div class="stat-value"><?= (int)$stats['active'] ?></div>
        <div class="stat-foot"><?= (int)$stats['expiring'] ?> expiring within 7 days</div>
    </div>
    <div class="card stat">
        <div class="stat-top"><span class="stat-label">Online (24h)</span><span class="stat-ic"><?= icon('activity', 17) ?></span></div>
        <div class="stat-value"><?= (int)$stats['online'] ?></div>
        <div class="stat-foot"><?= (int)$stats['bound'] ?> bound devices</div>
    </div>
    <div class="card stat">
        <div class="stat-top"><span class="stat-label">Blocked</span><span class="stat-ic"><?= icon('ban', 17) ?></span></div>
        <div class="stat-value"><?= (int)$stats['banned'] + (int)$stats['expired'] ?></div>
        <div class="stat-foot"><?= (int)$stats['banned'] ?> banned · <?= (int)$stats['expired'] ?> expired</div>
    </div>
</div>

<div class="card mt-16">
    <div class="card-h">
        <div>
            <div class="card-title"><?= icon('dashboard', 16) ?> Quick actions</div>
            <div class="card-sub">Everything the loader and cheat menu read is controlled from here.</div>
        </div>
    </div>
    <div class="quick-grid">
        <a class="quick-link" href="<?= h($self . '?p=keys') ?>"><span class="q-ic"><?= icon('plus', 17) ?></span><span><b>Generate keys</b><small>Create license keys</small></span></a>
        <a class="quick-link" href="<?= h($self . '?p=updates') ?>"><span class="q-ic"><?= icon('upload', 17) ?></span><span><b>Publish update</b><small>Version + runtime files</small></span></a>
        <a class="quick-link" href="<?= h($self . '?p=maintenance') ?>"><span class="q-ic"><?= icon('tool', 17) ?></span><span><b>Maintenance</b><small>Loader + cheat switches</small></span></a>
        <a class="quick-link" href="<?= h($self . '?p=socials') ?>"><span class="q-ic"><?= icon('link', 17) ?></span><span><b>Social links</b><small>Shown in-game profile</small></span></a>
        <a class="quick-link" href="<?= h($self . '?p=announcements') ?>"><span class="q-ic"><?= icon('bell', 17) ?></span><span><b>Announcement</b><small>Global client notice</small></span></a>
        <a class="quick-link" href="<?= h($self . '?p=backups') ?>"><span class="q-ic"><?= icon('database', 17) ?></span><span><b>Backup &amp; health</b><small>Snapshots + diagnostics</small></span></a>
    </div>
</div>

<div class="card mt-16">
    <div class="card-h">
        <div>
            <div class="card-title">Authentication activity</div>
            <div class="card-sub">Last 14 days · <?= (int)$chartTotalOk ?> successful · <?= (int)$chartTotalFail ?> failed</div>
        </div>
        <div class="legend">
            <span><i class="lg-dot ok"></i>Success</span>
            <span><i class="lg-dot bad"></i>Failed</span>
        </div>
    </div>
    <div class="bars" role="img" aria-label="Login attempts over the last 14 days">
        <?php foreach ($days as $dkey => $d):
            $okH = $d['ok'] > 0 ? ($d['ok'] / $chartMax) * 100 : 0;
            $failH = $d['fail'] > 0 ? ($d['fail'] / $chartMax) * 100 : 0;
        ?>
        <div class="bar-col">
            <div class="bar-stack" title="<?= h($d['label'] . ': ' . $d['ok'] . ' success, ' . $d['fail'] . ' failed') ?>">
                <?php if ($d['fail'] > 0): ?><span class="bar-seg fail" style="height:<?= number_format($failH, 2, '.', '') ?>%"></span><?php endif; ?>
                <?php if ($d['ok'] > 0): ?><span class="bar-seg ok" style="height:<?= number_format($okH, 2, '.', '') ?>%"></span><?php endif; ?>
            </div>
            <span class="bar-label"><?= h(date('j', strtotime($dkey))) ?></span>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="grid g-2 mt-16">
    <div class="card">
        <div class="card-h">
            <div>
                <div class="card-title"><?= icon('upload', 16) ?> Recent releases</div>
                <div class="card-sub">Published from the Online Updates page.</div>
            </div>
            <a class="btn ghost sm" href="<?= h($self . '?p=updates') ?>">All updates</a>
        </div>
        <?php if (!$releases): ?>
        <div class="empty">No releases published yet.</div>
        <?php else: ?>
        <div class="list">
            <?php foreach (array_slice($releases, 0, 6) as $r):
                $fj = json_decode((string)$r['files_json'], true);
                $fileNames = is_array($fj) ? array_keys($fj) : [];
            ?>
            <div class="list-item">
                <div class="list-main">
                    <div class="list-title"><span class="badge info mono">v<?= h($r['version'] !== '' ? $r['version'] : '0') ?></span> <span class="muted small"><?= h(fmt_time((int)$r['created_at'])) ?></span></div>
                    <div class="small"><?= $r['changelog'] !== '' ? h($r['changelog']) : '<span class="muted">No changelog</span>' ?></div>
                    <?php if ($fileNames): ?><div class="chips mt-4"><?php foreach ($fileNames as $fn): ?><span class="chip mono"><?= h($fn) ?></span><?php endforeach; ?></div><?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-h">
            <div>
                <div class="card-title"><?= icon('activity', 16) ?> Recent login attempts</div>
                <div class="card-sub">Latest calls to /api/auth.php.</div>
            </div>
            <a class="btn ghost sm" href="<?= h($self . '?p=attempts') ?>">View all</a>
        </div>
        <?php if (!$attempts): ?>
        <div class="empty">No login attempts recorded yet.</div>
        <?php else: ?>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>Time</th><th>IP</th><th>Result</th><th>Key</th><th>Detail</th></tr></thead>
                <tbody>
                <?php foreach ($attempts as $a): ?>
                <tr>
                    <td class="nowrap muted small"><?= h(fmt_time((int)$a['ts'])) ?></td>
                    <td class="nowrap"><code class="mono small"><?= h($a['ip']) ?></code></td>
                    <td><?= (int)$a['ok'] === 1 ? '<span class="badge ok">OK</span>' : '<span class="badge bad">Fail</span>' ?></td>
                    <td><?= $a['key_code'] !== '' ? '<code class="mono small">' . h($a['key_code']) . '</code>' : '<span class="muted">—</span>' ?></td>
                    <td class="small muted"><?= h($a['reason'] !== '' ? $a['reason'] : '—') ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

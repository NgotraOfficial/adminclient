<?php
// Loopix Client admin -- backups & health.
if (!defined('LOOPIX')) { http_response_code(403); exit('Forbidden'); }
$csrf = csrf_token();
$dbVer = '';
$integrity = 'unknown';
try {
    $dbVer = (string)db()->query('SELECT sqlite_version()')->fetchColumn();
    $integrity = (string)db()->query('PRAGMA quick_check')->fetchColumn();
} catch (Throwable $e) {
    $integrity = 'error';
}
$storageWritable = is_writable(LOOPIX_STORAGE);
$freeSpace = @disk_free_space(LOOPIX_STORAGE);
$backupTotal = 0;
foreach ($backups as $b) $backupTotal += (int)$b['size'];
?>
<div class="grid g-4">
    <div class="card stat<?= $integrity === 'ok' ? ' ok' : '' ?>">
        <div class="stat-top"><span class="stat-label">Database</span><span class="stat-ic"><?= icon('database', 17) ?></span></div>
        <div class="stat-value"><?= h(fmt_bytes($dbSize)) ?></div>
        <div class="stat-foot"><?= $integrity === 'ok' ? 'Integrity OK' : 'Integrity: ' . h($integrity) ?> · SQLite <?= h($dbVer !== '' ? $dbVer : '?') ?></div>
    </div>
    <div class="card stat">
        <div class="stat-top"><span class="stat-label">Backups</span><span class="stat-ic"><?= icon('clock', 17) ?></span></div>
        <div class="stat-value"><?= count($backups) ?></div>
        <div class="stat-foot"><?= $backups ? h(fmt_bytes($backupTotal)) . ' total' : 'No snapshots yet' ?></div>
    </div>
    <div class="card stat">
        <div class="stat-top"><span class="stat-label">Free disk</span><span class="stat-ic"><?= icon('server', 17) ?></span></div>
        <div class="stat-value"><?= $freeSpace !== false ? h(fmt_bytes((int)$freeSpace)) : '—' ?></div>
        <div class="stat-foot"><?= $storageWritable ? 'Storage writable' : 'Storage NOT writable' ?></div>
    </div>
    <div class="card stat">
        <div class="stat-top"><span class="stat-label">Transport</span><span class="stat-ic"><?= icon('globe', 17) ?></span></div>
        <div class="stat-value"><?= $hasHttps ? 'HTTPS' : 'HTTP' ?></div>
        <div class="stat-foot">PHP <?= h(PHP_VERSION) ?> · <?= h($serverSoftware) ?></div>
    </div>
</div>

<div class="toolbar mt-16">
    <div class="muted small">Snapshots are SQLite copies in <code>storage/backups/</code>. Download them here or keep off-server copies. The VPS setup script installs a daily cron backup.</div>
    <form method="post" action="<?= h($self) ?>">
        <input type="hidden" name="act" value="backup_create">
        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
        <button class="btn" type="submit"><?= icon('database', 16) ?> Create backup now</button>
    </form>
</div>

<div class="card card-table mt-12">
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Backup</th><th>Size</th><th>Created</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (!$backups): ?>
                <tr><td colspan="4"><div class="empty">No backups yet. Click "Create backup now" or let the daily cron job run.</div></td></tr>
            <?php endif; ?>
            <?php foreach ($backups as $b): ?>
            <tr>
                <td><code class="mono small"><?= h($b['name']) ?></code></td>
                <td class="nowrap"><?= h(fmt_bytes((int)$b['size'])) ?></td>
                <td class="nowrap muted small"><?= h(fmt_time((int)$b['mtime'])) ?></td>
                <td>
                    <div class="kacts">
                        <a class="btn sm soft" href="<?= h($self . '?p=backups&download=' . urlencode($b['name']) . '&csrf=' . urlencode($csrf)) ?>"><?= icon('download', 14) ?> Download</a>
                        <form method="post" action="<?= h($self) ?>" data-confirm="<?= h('Delete backup ' . $b['name'] . '?') ?>">
                            <input type="hidden" name="act" value="backup_delete">
                            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                            <input type="hidden" name="name" value="<?= h($b['name']) ?>">
                            <button class="btn sm ghost danger-t" type="submit"><?= icon('trash', 14) ?> Delete</button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card mt-16">
    <div class="card-h">
        <div>
            <div class="card-title"><?= icon('shield', 16) ?> Server health</div>
            <div class="card-sub">Quick diagnostics for this deployment.</div>
        </div>
    </div>
    <div class="health-grid">
        <div class="health-item"><span class="muted small">Panel installed</span><b><?= $installedAt > 0 ? h(fmt_time($installedAt)) : '—' ?></b></div>
        <div class="health-item"><span class="muted small">Storage path writable</span><b><?= $storageWritable ? '<span class="badge ok">Yes</span>' : '<span class="badge bad">No</span>' ?></b></div>
        <div class="health-item"><span class="muted small">Database integrity</span><b><?= $integrity === 'ok' ? '<span class="badge ok">OK</span>' : '<span class="badge bad">' . h($integrity) . '</span>' ?></b></div>
        <div class="health-item"><span class="muted small">HTTPS</span><b><?= $hasHttps ? '<span class="badge ok">On</span>' : '<span class="badge warn">Off</span>' ?></b></div>
        <div class="health-item"><span class="muted small">Server software</span><b class="small"><?= h($serverSoftware) ?></b></div>
        <div class="health-item"><span class="muted small">PHP version</span><b class="small"><?= h(PHP_VERSION) ?></b></div>
        <div class="health-item"><span class="muted small">Loader version</span><b class="small mono">v<?= h($curVer !== '' ? $curVer : '0') ?></b></div>
        <div class="health-item"><span class="muted small">Runtime files</span><b class="small"><?= ($upFiles['loopixClient.sh'] && $upFiles['netd_helper'] && $upFiles['msm_dma.ko']) ? '<span class="badge ok">All present</span>' : '<span class="badge bad">Missing</span>' ?></b></div>
    </div>
</div>

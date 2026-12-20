<?php
// Loopix Client admin -- admin activity log.
if (!defined('LOOPIX')) { http_response_code(403); exit('Forbidden'); }
?>
<div class="card card-table">
    <div class="card-pad card-h">
        <div>
            <div class="card-title"><?= icon('file', 16) ?> Activity log</div>
            <div class="card-sub">Last 150 admin and security events, newest first.</div>
        </div>
    </div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Time</th><th>IP</th><th>Action</th><th>Detail</th></tr></thead>
            <tbody>
            <?php if (!$auditRows): ?>
                <tr><td colspan="4"><div class="empty">No activity recorded yet.</div></td></tr>
            <?php endif; ?>
            <?php foreach ($auditRows as $row): ?>
            <tr>
                <td class="nowrap muted small"><?= h(fmt_time((int)$row['ts'])) ?></td>
                <td class="nowrap"><code class="mono small"><?= h($row['ip']) ?></code></td>
                <td class="nowrap"><span class="badge neutral mono"><?= h($row['action']) ?></span></td>
                <td class="small"><?= $row['detail'] !== '' ? h($row['detail']) : '<span class="muted">—</span>' ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

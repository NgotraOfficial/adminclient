<?php
// Loopix Client admin -- login attempts.
if (!defined('LOOPIX')) { http_response_code(403); exit('Forbidden'); }
$csrf = csrf_token();
$tabs = ['' => 'All', 'fail' => 'Failed', 'ok' => 'Successful'];
?>
<div class="toolbar">
    <div class="tabs">
        <?php foreach ($tabs as $tk => $tl): ?>
        <a class="tab<?= $ast === $tk ? ' active' : '' ?>" href="<?= h($self . '?p=attempts' . ($tk !== '' ? '&ast=' . $tk : '')) ?>"><?= h($tl) ?></a>
        <?php endforeach; ?>
    </div>
    <form method="post" action="<?= h($self) ?>" data-confirm="Clear all login attempt records?">
        <input type="hidden" name="act" value="attempts_clear">
        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
        <button class="btn ghost sm danger-t" type="submit"><?= icon('trash', 14) ?> Clear attempts</button>
    </form>
</div>

<div class="card card-table mt-12">
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Time</th><th>IP</th><th>Result</th><th>Reason</th><th>Key</th><th>HWID</th></tr></thead>
            <tbody>
            <?php if (!$attempts): ?>
                <tr><td colspan="6"><div class="empty">No login attempts recorded yet.</div></td></tr>
            <?php endif; ?>
            <?php foreach ($attempts as $a): ?>
            <tr>
                <td class="nowrap muted small"><?= h(fmt_time((int)$a['ts'])) ?></td>
                <td class="nowrap"><code class="mono small"><?= h($a['ip']) ?></code></td>
                <td><?= (int)$a['ok'] === 1 ? '<span class="badge ok">Success</span>' : '<span class="badge bad">Failed</span>' ?></td>
                <td class="small"><?= $a['reason'] !== '' ? h($a['reason']) : '<span class="muted">—</span>' ?></td>
                <td><?= $a['key_code'] !== '' ? '<code class="mono small">' . h($a['key_code']) . '</code>' : '<span class="muted">—</span>' ?></td>
                <td><code class="mono small" title="<?= h($a['hwid']) ?>"><?= $a['hwid'] !== '' ? h(substr($a['hwid'], 0, 12)) . (strlen($a['hwid']) > 12 ? '…' : '') : '—' ?></code></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<p class="field-hint mt-12">Showing the latest 200 auth calls. Failed attempts feed the per-IP rate limit (<?= (int)rate_limit_max() ?> in 15 minutes).</p>

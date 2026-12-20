<?php
// Loopix Client admin -- license keys.
if (!defined('LOOPIX')) { http_response_code(403); exit('Forbidden'); }
$csrf = csrf_token();
$now = time();
?>
<?php if ($generatedKeys): ?>
<div class="card gen-card">
    <div class="card-h">
        <div>
            <div class="card-title"><?= icon('check', 16) ?> New keys generated</div>
            <div class="card-sub">Copy them now — they are also listed in the table below.</div>
        </div>
        <button type="button" class="btn sm soft" data-copy="<?= h(implode("\n", $generatedKeys)) ?>"><?= icon('copy', 15) ?> Copy all</button>
    </div>
    <div class="gen-list">
        <?php foreach ($generatedKeys as $gk): ?>
        <div class="gen-row">
            <code class="mono"><?= h($gk) ?></code>
            <button type="button" class="btn ghost icon sm" data-copy="<?= h($gk) ?>" title="Copy key" aria-label="Copy key"><?= icon('copy', 14) ?></button>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-h">
        <div>
            <div class="card-title"><?= icon('plus', 16) ?> Generate license keys</div>
            <div class="card-sub">Each key binds to the first device (HWID) and caller IP that activates it.</div>
        </div>
    </div>
    <form method="post" action="<?= h($self) ?>" class="form-grid">
        <input type="hidden" name="act" value="gen">
        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
        <div>
            <label class="fl" for="genCount">Count</label>
            <input class="input" id="genCount" type="number" name="count" min="1" max="200" value="1" required>
        </div>
        <div>
            <label class="fl" for="genPlan">Plan label</label>
            <input class="input" id="genPlan" type="text" name="plan" value="standard" maxlength="32" list="planList">
            <datalist id="planList"><option value="standard"><option value="premium"><option value="vip"><option value="reseller"></datalist>
        </div>
        <div>
            <label class="fl" for="genDur">Duration</label>
            <select class="input" id="genDur" name="duration">
                <option value="7">7 days</option>
                <option value="30" selected>30 days</option>
                <option value="90">90 days</option>
                <option value="180">180 days</option>
                <option value="365">365 days</option>
                <option value="0">Lifetime</option>
                <option value="custom">Custom days…</option>
            </select>
        </div>
        <div class="custom-days" hidden>
            <label class="fl" for="genCustom">Custom days</label>
            <input class="input" id="genCustom" type="number" name="custom_days" min="1" max="36500" value="30">
        </div>
        <div class="span-2">
            <label class="fl" for="genNote">Note (optional)</label>
            <input class="input" id="genNote" type="text" name="note" maxlength="120" placeholder="e.g. reseller batch, customer name…">
        </div>
        <div class="form-actions span-all">
            <button class="btn" type="submit"><?= icon('plus', 16) ?> Generate keys</button>
            <span class="field-hint">Duration 7 / 30 / 90 / 180 / 365 days, lifetime, or custom.</span>
        </div>
    </form>
</div>

<div class="toolbar mt-16">
    <form method="get" action="<?= h($self) ?>" class="filters">
        <input type="hidden" name="p" value="keys">
        <input class="input f-search" type="search" name="q" value="<?= h($q) ?>" placeholder="Search key, note, HWID, IP, plan…" aria-label="Search keys">
        <select class="input f-select" name="st" aria-label="Filter status">
            <option value="">All statuses</option>
            <?php foreach (['active' => 'Active', 'unused' => 'Unused', 'bound' => 'Bound', 'expired' => 'Expired', 'banned' => 'Banned'] as $k => $lbl): ?>
            <option value="<?= h($k) ?>"<?= $fstatus === $k ? ' selected' : '' ?>><?= h($lbl) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn ghost" type="submit"><?= icon('sliders', 15) ?> Filter</button>
        <?php if ($q !== '' || $fstatus !== ''): ?><a class="btn ghost" href="<?= h($self . '?p=keys') ?>">Reset</a><?php endif; ?>
    </form>
    <a class="btn ghost" href="<?= h($self . '?p=keys&export=csv&csrf=' . urlencode($csrf)) ?>"><?= icon('download', 15) ?> Export CSV</a>
</div>

<div class="card card-table mt-12">
    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Key</th>
                    <th>Plan / Note</th>
                    <th>Status</th>
                    <th>Device binding</th>
                    <th>Expiry</th>
                    <th>Last seen</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$keys): ?>
                <tr><td colspan="7"><div class="empty">No license keys match. Generate a batch above or reset the filters.</div></td></tr>
            <?php endif; ?>
            <?php foreach ($keys as $k):
                $st = key_status($k);
                $exp = (int)$k['expires_at'];
                $expSoon = $st === 'active' && $exp > 0 && $exp <= $now + 7 * 86400;
                $hasBinding = $k['hwid'] !== '' || $k['ip'] !== '' || $k['last_ip'] !== '';
                $hasIp = $k['ip'] !== '' || $k['last_ip'] !== '';
            ?>
            <tr>
                <td>
                    <div class="key-cell">
                        <code class="mono key-code"><?= h($k['key_code']) ?></code>
                        <button type="button" class="btn ghost icon sm" data-copy="<?= h($k['key_code']) ?>" title="Copy key" aria-label="Copy key"><?= icon('copy', 13) ?></button>
                    </div>
                    <div class="muted small">#<?= (int)$k['id'] ?> · created <?= h(fmt_time((int)$k['created_at'])) ?></div>
                </td>
                <td>
                    <div><?= h($k['plan']) ?></div>
                    <?php if ($k['note'] !== ''): ?><div class="muted small"><?= h($k['note']) ?></div><?php endif; ?>
                </td>
                <td>
                    <?= status_badge($st) ?>
                    <?php if ((int)$k['uses'] > 0): ?><div class="muted small mt-4"><?= (int)$k['uses'] ?> uses</div><?php endif; ?>
                </td>
                <td>
                    <?php if ($k['hwid'] !== ''): ?>
                        <code class="mono small" title="<?= h($k['hwid']) ?>"><?= h(substr($k['hwid'], 0, 12)) ?><?= strlen($k['hwid']) > 12 ? '…' : '' ?></code>
                    <?php else: ?>
                        <span class="muted">Unbound</span>
                    <?php endif; ?>
                    <?php if ($hasIp): ?><div class="muted small">IP <?= h($k['ip'] !== '' ? $k['ip'] : $k['last_ip']) ?></div><?php endif; ?>
                </td>
                <td class="nowrap">
                    <?= $exp > 0 ? h(fmt_time($exp)) : '<span class="muted">Lifetime</span>' ?>
                    <?php if ($expSoon): ?><div class="mt-4"><span class="badge warn">Expiring soon</span></div><?php endif; ?>
                </td>
                <td class="nowrap muted small"><?= (int)$k['last_seen'] > 0 ? h(fmt_time((int)$k['last_seen'])) : '—' ?></td>
                <td>
                    <div class="kacts">
                        <form method="post" action="<?= h($self) ?>">
                            <input type="hidden" name="act" value="key_op">
                            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                            <input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
                            <input type="hidden" name="op" value="<?= $st === 'banned' ? 'unban' : 'ban' ?>">
                            <button class="btn sm <?= $st === 'banned' ? 'ghost' : 'warn-soft' ?>" type="submit"><?= $st === 'banned' ? 'Unban' : 'Ban' ?></button>
                        </form>
                        <?php if ($hasBinding): ?>
                        <form method="post" action="<?= h($self) ?>" data-confirm="<?= h('Reset device binding for ' . $k['key_code'] . '?') ?>">
                            <input type="hidden" name="act" value="key_op">
                            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                            <input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
                            <input type="hidden" name="op" value="unbind">
                            <button class="btn sm ghost" type="submit">Unbind</button>
                        </form>
                        <?php endif; ?>
                        <?php if ($hasIp): ?>
                        <form method="post" action="<?= h($self) ?>">
                            <input type="hidden" name="act" value="key_op">
                            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                            <input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
                            <input type="hidden" name="op" value="unbind_ip">
                            <button class="btn sm ghost" type="submit">Reset IP</button>
                        </form>
                        <?php endif; ?>
                        <form method="post" action="<?= h($self) ?>" class="ext-form">
                            <input type="hidden" name="act" value="key_op">
                            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                            <input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
                            <input type="hidden" name="op" value="extend">
                            <input class="input sm" type="number" name="days" min="1" max="3650" value="30" title="Days to add" aria-label="Days to extend">
                            <button class="btn sm ghost" type="submit">Extend</button>
                        </form>
                        <form method="post" action="<?= h($self) ?>" data-confirm="<?= h('Delete key ' . $k['key_code'] . '? This cannot be undone.') ?>">
                            <input type="hidden" name="act" value="key_op">
                            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                            <input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
                            <input type="hidden" name="op" value="delete">
                            <button class="btn sm ghost danger-t" type="submit">Delete</button>
                        </form>
                        <details class="note-edit">
                            <summary class="btn sm ghost">Note</summary>
                            <form method="post" action="<?= h($self) ?>" class="note-form">
                                <input type="hidden" name="act" value="key_op">
                                <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                                <input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
                                <input type="hidden" name="op" value="note">
                                <input class="input sm" type="text" name="note" value="<?= h($k['note']) ?>" maxlength="120" placeholder="Note">
                                <button class="btn sm soft" type="submit">Save</button>
                            </form>
                        </details>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<p class="field-hint mt-12">Showing up to 400 keys. Search or filter to narrow down. Unbind clears the device + IP so the key can be activated on a new phone.</p>

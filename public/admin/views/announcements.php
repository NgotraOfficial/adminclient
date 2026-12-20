<?php
// Loopix Client admin -- global announcement.
if (!defined('LOOPIX')) { http_response_code(403); exit('Forbidden'); }
$csrf = csrf_token();
$levelLabels = ['info' => 'Info (blue)', 'success' => 'Success (green)', 'warning' => 'Warning (amber)'];
$annUntil = (int)$announcement['until'];
$isExpired = $annUntil > 0 && $annUntil <= time();
$annLevelIcon = $announcement['level'] === 'warning' ? 'alert' : ($announcement['level'] === 'success' ? 'check' : 'info');
?>
<div class="grid g-2">
    <div class="card">
        <div class="card-h">
            <div>
                <div class="card-title"><?= icon('bell', 16) ?> Announcement</div>
                <div class="card-sub">Global notice delivered to loaders via <code>/api/config.php</code>.</div>
            </div>
            <?= $announcementActive ? '<span class="badge ok">Live</span>' : '<span class="badge neutral">Off</span>' ?>
        </div>
        <form method="post" action="<?= h($self) ?>" class="form-grid one">
            <input type="hidden" name="act" value="save_announcement">
            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
            <label class="switch-row">
                <span class="switch"><input type="checkbox" name="ann_enabled" value="1"<?= !empty($announcement['enabled']) ? ' checked' : '' ?>><span class="track"></span></span>
                <span class="sw-text"><b>Enabled</b><small>Loaders fetch it and show / log it once per unique notice.</small></span>
            </label>
            <div class="form-grid two-in">
                <div>
                    <label class="fl" for="annLevel">Style</label>
                    <select class="input" id="annLevel" name="ann_level">
                        <?php foreach ($levelLabels as $lv => $lbl): ?>
                        <option value="<?= h($lv) ?>"<?= $announcement['level'] === $lv ? ' selected' : '' ?>><?= h($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="fl" for="annUntil">Expires at (optional)</label>
                    <input class="input" id="annUntil" type="datetime-local" name="ann_until" value="<?= h(ts_to_dt_local($annUntil)) ?>">
                </div>
            </div>
            <?php if ($isExpired): ?>
            <div class="field-hint warn-t">The saved expiry is in the past — the notice is currently hidden until you update it.</div>
            <?php endif; ?>
            <div class="field-hint">Server time is <?= h(date('Y-m-d H:i')) ?>. Leave the expiry empty to keep the notice until you disable it.</div>
            <div>
                <label class="fl" for="annTitle">Title</label>
                <input class="input" id="annTitle" type="text" name="ann_title" value="<?= h($announcement['title']) ?>" maxlength="80" placeholder="e.g. Update released">
            </div>
            <div>
                <label class="fl" for="annMsg">Message</label>
                <textarea class="input" id="annMsg" name="ann_message" rows="4" maxlength="400" placeholder="Short notice shown to users…"><?= h($announcement['message']) ?></textarea>
                <div class="field-hint">Up to 400 characters. A title or a message is required before enabling.</div>
            </div>
            <div class="form-actions">
                <button class="btn" type="submit"><?= icon('check', 16) ?> Save announcement</button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-h">
            <div>
                <div class="card-title">Preview</div>
                <div class="card-sub">Approximate look of the notice in the loader.</div>
            </div>
        </div>
        <?php if ($announcement['title'] !== '' || $announcement['message'] !== ''): ?>
        <div class="ann-prev lv-<?= h($announcement['level']) ?>">
            <div class="ann-prev-h"><?= icon($annLevelIcon, 16) ?><b><?= h($announcement['title'] !== '' ? $announcement['title'] : 'Announcement') ?></b></div>
            <?php if ($announcement['message'] !== ''): ?><div class="ann-prev-b"><?= nl2br(h($announcement['message'])) ?></div><?php endif; ?>
            <div class="ann-prev-m"><?= $announcementActive ? 'Live now' : 'Not currently active' ?><?= $annUntil > 0 ? ' · expires ' . h(fmt_time($annUntil)) : '' ?></div>
        </div>
        <?php else: ?>
        <div class="empty">Nothing to preview yet. Add a title or message on the left.</div>
        <?php endif; ?>
        <div class="divider"></div>
        <dl class="kv small">
            <div><dt>Currently active</dt><dd><?= $announcementActive ? '<span class="badge ok">Yes</span>' : '<span class="badge neutral">No</span>' ?></dd></div>
            <div><dt>Saved enabled flag</dt><dd><?= !empty($announcement['enabled']) ? 'On' : 'Off' ?></dd></div>
            <div><dt>Level</dt><dd><?= h($announcement['level']) ?></dd></div>
            <div><dt>Expires</dt><dd><?= $annUntil > 0 ? h(fmt_time($annUntil)) . ($isExpired ? ' (expired)' : '') : 'Never (until disabled)' ?></dd></div>
        </dl>
    </div>
</div>

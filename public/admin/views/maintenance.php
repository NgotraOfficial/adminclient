<?php
// Loopix Client admin -- maintenance switches.
if (!defined('LOOPIX')) { http_response_code(403); exit('Forbidden'); }
$csrf = csrf_token();
$nowStr = date('Y-m-d H:i');
?>
<div class="alert info">
    <?= icon('info', 18) ?>
    <div class="alert-body">
        <div class="alert-title">Two independent kill switches</div>
        <div><b>Loader / login maintenance</b> blocks <code>/api/auth.php</code> — every login and LOAD &amp; START fails with your message. <b>Cheat menu maintenance</b> is delivered through <code>/api/config.php</code>; the loader blocks LOAD &amp; START with your message but keeps the saved license session.</div>
    </div>
</div>

<form method="post" action="<?= h($self) ?>">
    <input type="hidden" name="act" value="save_maintenance">
    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
    <div class="grid g-2">
        <div class="card">
            <div class="card-h">
                <div>
                    <div class="card-title"><?= icon('tool', 16) ?> Loader / login maintenance</div>
                    <div class="card-sub">Blocks authentication and runtime loads.</div>
                </div>
                <?= $maintenanceActive ? '<span class="badge warn">Active</span>' : '<span class="badge neutral">Off</span>' ?>
            </div>
            <label class="switch-row">
                <span class="switch"><input type="checkbox" name="loader_maint" value="1"<?= $maintenance ? ' checked' : '' ?>><span class="track"></span></span>
                <span class="sw-text"><b>Enable loader maintenance</b><small>Auth API returns the maintenance error to every client.</small></span>
            </label>
            <div class="field-block">
                <label class="fl" for="mmsg">Message shown to clients</label>
                <textarea class="input" id="mmsg" name="maintenance_msg" rows="3" maxlength="240"><?= h($maintenanceMsg) ?></textarea>
            </div>
            <div class="field-block">
                <label class="fl" for="muntil">Auto-disable at (optional)</label>
                <input class="input" id="muntil" type="datetime-local" name="maintenance_until" value="<?= h(ts_to_dt_local($maintenanceUntil)) ?>">
                <div class="field-hint">Server time is <?= h($nowStr) ?>. Leave empty to keep it on until you disable it. A past date means the switch has no effect.</div>
            </div>
        </div>

        <div class="card">
            <div class="card-h">
                <div>
                    <div class="card-title"><?= icon('shield', 16) ?> Cheat menu maintenance</div>
                    <div class="card-sub">Blocks LOAD &amp; START on the loader; in-game menu disabled.</div>
                </div>
                <?= $cheatActive ? '<span class="badge warn">Active</span>' : '<span class="badge neutral">Off</span>' ?>
            </div>
            <label class="switch-row">
                <span class="switch"><input type="checkbox" name="cheat_maint" value="1"<?= $cheatMaint ? ' checked' : '' ?>><span class="track"></span></span>
                <span class="sw-text"><b>Enable cheat menu maintenance</b><small>Clients read it from the remote config before preparing the runtime.</small></span>
            </label>
            <div class="field-block">
                <label class="fl" for="cmsg">Message shown in the loader</label>
                <textarea class="input" id="cmsg" name="cheat_msg" rows="3" maxlength="240"><?= h($cheatMsg) ?></textarea>
            </div>
            <div class="field-block">
                <label class="fl" for="cuntil">Auto-disable at (optional)</label>
                <input class="input" id="cuntil" type="datetime-local" name="cheat_until" value="<?= h(ts_to_dt_local($cheatUntil)) ?>">
                <div class="field-hint">Server time is <?= h($nowStr) ?>. Leave empty to keep it on until you disable it.</div>
            </div>
        </div>
    </div>
    <div class="form-actions mt-16">
        <button class="btn" type="submit"><?= icon('check', 16) ?> Save maintenance settings</button>
        <span class="field-hint">Changes apply on the next loader check / LOAD &amp; START.</span>
    </div>
</form>

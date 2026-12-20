<?php
// Loopix Client admin -- settings & endpoints.
if (!defined('LOOPIX')) { http_response_code(403); exit('Forbidden'); }
$csrf = csrf_token();
$clientEndpoints = [
    ['POST', '/api/auth.php', 'License check + 8-hex session token (30 min TTL)'],
    ['GET', '/api/config.php', 'Remote config: maintenance, announcement, socials, version'],
    ['GET', '/api/manifest.php', 'Full update manifest + config + sealed vault hashes'],
    ['GET', '/api/runtime.php?f=lpxctl', 'Sealed AES-256-GCM (LPX1) — native ARM64 runtime controller — X-Loopix-Key + X-Loopix-Hwid + X-Loopix-Session'],
    ['GET', '/api/runtime.php?f=loopixClient.sh', 'Sealed AES-256-GCM (LPX1) — legacy shell controller — X-Loopix-Key + X-Loopix-Hwid + X-Loopix-Session'],
    ['GET', '/api/runtime.php?f=netd_helper', 'Sealed AES-256-GCM (LPX1) — X-Loopix-Key + X-Loopix-Hwid + X-Loopix-Session'],
    ['GET', '/api/runtime.php?f=msm_dma.ko', 'Sealed AES-256-GCM (LPX1) — X-Loopix-Client: loopix-driver/1'],
];
?>
<div class="grid g-2">
    <div class="card">
        <div class="card-h">
            <div>
                <div class="card-title"><?= icon('shield', 16) ?> License policy &amp; admin password</div>
                <div class="card-sub">Applied by <code>/api/auth.php</code> and the admin login.</div>
            </div>
        </div>
        <form method="post" action="<?= h($self) ?>" class="form-grid one">
            <input type="hidden" name="act" value="save_settings">
            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
            <label class="switch-row">
                <span class="switch"><input type="checkbox" name="strict_ip" value="1"<?= $strictIp ? ' checked' : '' ?>><span class="track"></span></span>
                <span class="sw-text"><b>Strict IP binding</b><small>Bind each key to the first caller IP as well as HWID. Disable if users frequently switch between Wi-Fi and mobile data.</small></span>
            </label>
            <div>
                <label class="fl" for="rl">Failed logins allowed per IP <span class="muted">(15 minute window)</span></label>
                <input class="input" id="rl" type="number" name="rate_limit_max" min="5" max="500" value="<?= (int)$rateLimitMax ?>" required>
                <div class="field-hint">Between 5 and 500. Failed attempts beyond this limit are rejected with a rate limit error.</div>
            </div>
            <div class="divider"></div>
            <div class="field-block">
                <div class="card-sub"><b>Change admin password</b> — leave both fields empty to keep the current password.</div>
            </div>
            <div>
                <label class="fl" for="np">New password</label>
                <input class="input" id="np" type="password" name="new_password" minlength="8" autocomplete="new-password" placeholder="At least 8 characters">
            </div>
            <div>
                <label class="fl" for="np2">Confirm new password</label>
                <input class="input" id="np2" type="password" name="new_password2" minlength="8" autocomplete="new-password" placeholder="Repeat password">
            </div>
            <div class="form-actions">
                <button class="btn" type="submit"><?= icon('check', 16) ?> Save settings</button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-h">
            <div>
                <div class="card-title"><?= icon('server', 16) ?> API endpoints</div>
                <div class="card-sub">Public URLs on this server (<code><?= h($root !== '' ? $root : '/') ?></code>).</div>
            </div>
        </div>
        <div class="ep-list">
            <?php foreach ($clientEndpoints as $ep): ?>
            <div class="ep">
                <span class="badge <?= $ep[0] === 'POST' ? 'info' : 'neutral' ?>"><?= h($ep[0]) ?></span>
                <code class="mono"><?= h($ep[1]) ?></code>
                <span class="muted small"><?= h($ep[2]) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="divider"></div>
        <dl class="kv small">
            <div><dt>Admin URL</dt><dd class="mono"><?= h($self) ?></dd></div>
            <div><dt>Remote config</dt><dd><a class="link" href="<?= h($root) ?>/api/config.php" target="_blank" rel="noopener"><code class="mono"><?= h($root) ?>/api/config.php</code></a></dd></div>
            <div><dt>Panel installed</dt><dd><?= $installedAt > 0 ? h(fmt_time($installedAt)) : '—' ?></dd></div>
            <div><dt>PHP version</dt><dd><?= h(PHP_VERSION) ?></dd></div>
        </dl>
    </div>
</div>

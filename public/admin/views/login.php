<?php
// Loopix Client admin -- setup / login screen.
if (!defined('LOOPIX')) { http_response_code(403); exit('Forbidden'); }

function render_auth_page(string $title, string $mode, string $error, string $root, string $self): void {
    $isSetup = $mode === 'setup';
    $csrf = csrf_token();
    ?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= h($title) ?> — Loopix Admin</title>
<script>(function(){try{if(localStorage.getItem('loopix_theme')==='dark')document.documentElement.setAttribute('data-theme','dark');}catch(e){}})();</script>
<link rel="stylesheet" href="<?= h($self) ?>assets/admin.css">
</head>
<body class="auth-body">
<button type="button" class="btn ghost icon auth-theme" id="themeToggle" title="Toggle light / dark theme" aria-label="Toggle light / dark theme">
    <span class="ic-moon"><?= icon('moon', 17) ?></span>
    <span class="ic-sun"><?= icon('sun', 17) ?></span>
</button>
<main class="auth">
    <div class="auth-card">
        <div class="auth-brand">
            <img src="<?= h($root) ?>/brand/logo.png" alt="Loopix Client" width="54" height="54">
            <div>
                <div class="auth-name">Loopix Admin</div>
                <div class="auth-sub"><?= $isSetup ? 'First-time setup' : 'Control panel' ?></div>
            </div>
        </div>
        <?php if ($isSetup): ?>
        <p class="auth-lead">No admin password is set on this server yet. Create one now to lock the panel.</p>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
        <div class="alert danger" role="alert"><?= icon('alert', 16) ?><div><?= h($error) ?></div></div>
        <?php endif; ?>
        <form method="post" action="<?= h($self) ?>" class="auth-form">
            <input type="hidden" name="act" value="<?= $isSetup ? 'setup' : 'login' ?>">
            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
            <div>
                <label class="fl" for="pw"><?= $isSetup ? 'New admin password' : 'Admin password' ?></label>
                <input class="input" id="pw" type="password" name="password" minlength="8" required autofocus
                       autocomplete="<?= $isSetup ? 'new-password' : 'current-password' ?>" placeholder="••••••••">
                <?php if ($isSetup): ?><div class="field-hint">At least 8 characters. Stored as a bcrypt hash.</div><?php endif; ?>
            </div>
            <?php if ($isSetup): ?>
            <div>
                <label class="fl" for="pw2">Confirm password</label>
                <input class="input" id="pw2" type="password" name="password2" minlength="8" required
                       autocomplete="new-password" placeholder="••••••••">
            </div>
            <?php endif; ?>
            <button class="btn btn-block auth-submit" type="submit"><?= icon('shield', 16) ?> <?= $isSetup ? 'Create password & open panel' : 'Sign in' ?></button>
        </form>
        <div class="auth-foot">
            <a href="<?= h($root) ?>/">← Back to loopixclient.site</a>
        </div>
    </div>
</main>
<script src="<?= h($self) ?>assets/admin.js"></script>
</body>
</html>
<?php
}

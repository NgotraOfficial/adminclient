<?php
// Loopix Client server landing / health check.
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
$ver = trim((string)@file_get_contents(__DIR__ . '/loopix.version'));
$ff = trim((string)@file_get_contents(__DIR__ . '/loopix.ffversions'));
// Runtime artifacts are sealed (AES-256-GCM, LPX1) inside storage/vault and delivered only via
// /api/runtime.php; plaintext runtime files never live in the web root. Read the sealed
// metadata without bootstrapping db()/settings on this public page.
$vaultSealed = [];
foreach (['loopixClient.sh', 'netd_helper', 'msm_dma.ko'] as $vf) {
    $lpv = __DIR__ . '/storage/vault/' . $vf . '.lpv';
    $vaultSealed[$vf] = is_file($lpv) && filesize($lpv) > 32;
}
$esc = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Loopix Client</title>
<script>(function(){try{if(localStorage.getItem('loopix_theme')==='dark')document.documentElement.setAttribute('data-theme','dark');}catch(e){}})();</script>
<style>
:root{--bg:#f3f5f8;--card:#fff;--line:#e3e8ef;--line-soft:#eef2f6;--txt:#0f172a;--muted:#64748b;--acc:#0e9f6e;--acc-strong:#0a7a54;--acc-soft:#e6f6ef;--ok:#0f9d6e;--warn:#b54708;--warn-soft:#fff4e5;--ok-soft:#e6f6ef;--shadow:0 14px 34px rgba(15,23,42,.08)}
[data-theme="dark"]{--bg:#0a0f16;--card:#111823;--line:#1e2938;--line-soft:#182230;--txt:#e6edf5;--muted:#8b9bb0;--acc:#2dd49b;--acc-strong:#6fe9c0;--acc-soft:rgba(45,212,155,.12);--ok:#34d399;--warn:#fbbf24;--warn-soft:rgba(251,191,36,.12);--ok-soft:rgba(52,211,153,.13);--shadow:0 14px 34px rgba(0,0,0,.5)}
*,*::before,*::after{box-sizing:border-box}
html{-webkit-text-size-adjust:100%}
body{margin:0;min-height:100vh;background:radial-gradient(820px 440px at 82% -12%,var(--acc-soft),transparent 62%),var(--bg);color:var(--txt);font-family:system-ui,-apple-system,"Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif;font-size:14px;line-height:1.45;display:flex;align-items:center;justify-content:center;padding:36px 18px;-webkit-font-smoothing:antialiased}
.wrap{width:min(680px,100%)}
.hero{text-align:center;margin-bottom:22px}
.logo{width:78px;height:78px;border-radius:20px;object-fit:cover;display:block;margin:0 auto 14px;box-shadow:0 10px 28px var(--acc-ring,rgba(14,159,110,.22))}
h1{margin:0;font-size:30px;font-weight:760;letter-spacing:-.02em}
h1 span{color:var(--acc-strong)}
.sub{color:var(--muted);margin:7px 0 0;letter-spacing:.12em;font-size:11.5px;font-weight:600;text-transform:uppercase}
.card{background:var(--card);border:1px solid var(--line);border-radius:16px;box-shadow:var(--shadow);overflow:hidden}
.card-h{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:14px 18px;border-bottom:1px solid var(--line-soft)}
.card-h b{font-size:13.5px;font-weight:650}
.card-h small{font-size:11.5px;color:var(--muted)}
.rows{padding:4px 18px 8px}
.row{display:flex;justify-content:space-between;align-items:center;gap:14px;padding:11px 0;border-bottom:1px solid var(--line-soft);font-size:13.5px}
.row:last-child{border-bottom:0}
.k{color:var(--muted)}
.v{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:12.5px;font-weight:600;color:var(--acc-strong);text-align:right;word-break:break-word}
.badge{display:inline-flex;align-items:center;height:22px;padding:0 9px;border-radius:999px;font-size:10.5px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;font-family:system-ui,sans-serif}
.badge.ok{background:var(--ok-soft);color:var(--ok)}
.badge.warn{background:var(--warn-soft);color:var(--warn)}
.actions{display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:20px}
.btn{display:inline-flex;align-items:center;justify-content:center;height:40px;padding:0 20px;border-radius:10px;border:1px solid transparent;background:var(--acc);color:#fff;font-size:13px;font-weight:650;text-decoration:none;letter-spacing:.01em;transition:background .15s,border-color .15s,color .15s}
[data-theme="dark"] .btn{color:#05261c}
.btn:hover{filter:brightness(1.05)}
.btn.ghost{background:transparent;border-color:var(--line);color:var(--txt)}
.btn.ghost:hover{background:var(--card)}
.theme{position:fixed;top:16px;right:16px;width:38px;height:38px;border-radius:10px;border:1px solid var(--line);background:var(--card);color:var(--txt);cursor:pointer;display:inline-flex;align-items:center;justify-content:center}
.theme svg{width:17px;height:17px}
.theme .sun{display:none}
[data-theme="dark"] .theme .sun{display:block}
[data-theme="dark"] .theme .moon{display:none}
.foot{text-align:center;color:var(--muted);font-size:11.5px;margin-top:16px}
@media(max-width:480px){h1{font-size:25px}.row{font-size:12.5px}}
</style>
</head>
<body>
<button type="button" class="theme" id="themeToggle" title="Toggle light / dark theme" aria-label="Toggle light / dark theme">
<svg class="moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
<svg class="sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>
</button>
<div class="wrap">
    <div class="hero">
        <img class="logo" src="/brand/logo.png" alt="Loopix Client logo" width="78" height="78">
        <h1>Loopix <span>Client</span></h1>
        <div class="sub">Free Fire Max &middot; External Kernel Suite</div>
    </div>
    <div class="card">
        <div class="card-h">
            <b>Service status</b>
            <small>Updated on request</small>
        </div>
        <div class="rows">
            <div class="row"><span class="k">Service</span><span class="badge ok">Online</span></div>
            <div class="row"><span class="k">Latest loader version</span><span class="v"><?= $ver !== '' ? $esc($ver) : 'not published' ?></span></div>
            <div class="row"><span class="k">Supported Free Fire Max</span><span class="v"><?= $ff !== '' ? $esc(str_replace(["\r\n", "\r"], "\n", $ff)) : 'not set' ?></span></div>
            <div class="row"><span class="k">Control script</span><span class="badge <?= $vaultSealed['loopixClient.sh'] ? 'ok">Sealed &middot; vault' : 'warn">Pending' ?></span></div>
            <div class="row"><span class="k">Daemon</span><span class="badge <?= $vaultSealed['netd_helper'] ? 'ok">Sealed &middot; vault' : 'warn">Pending' ?></span></div>
            <div class="row"><span class="k">Kernel driver</span><span class="badge <?= $vaultSealed['msm_dma.ko'] ? 'ok">Sealed &middot; vault' : 'warn">Pending' ?></span></div>
            <div class="row"><span class="k">Runtime delivery</span><span class="v">/api/runtime.php &middot; AES-256-GCM</span></div>
        </div>
    </div>
    <div class="actions">
        <a class="btn" href="/admin/">Open admin panel</a>
        <a class="btn ghost" href="/api/config.php" target="_blank" rel="noopener">Remote config JSON</a>
    </div>
    <div class="foot">Loopix Client &middot; <?= date('Y') ?></div>
</div>
<script>
(function(){var b=document.getElementById('themeToggle');if(!b)return;b.addEventListener('click',function(){var r=document.documentElement,d=r.getAttribute('data-theme')==='dark';if(d)r.removeAttribute('data-theme');else r.setAttribute('data-theme','dark');try{localStorage.setItem('loopix_theme',d?'light':'dark');}catch(e){}});})();
</script>
</body>
</html>

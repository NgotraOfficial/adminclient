<?php
// Loopix Client — public landing page.
// Promotional only: intro, cheats/features, team and social links.
// No runtime details, versions, endpoints, status or admin links are exposed here;
// all operational data lives inside the admin panel.
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache');

$socials = [];
try {
    define('LOOPIX', 1);
    require __DIR__ . '/lib/core.php';
    $socials = socials_enabled();
} catch (Throwable $e) {
    $socials = [];
}
if (!$socials) {
    $socials = [
        ['label' => 'Telegram', 'handle' => '@loopixclient', 'url' => 'https://t.me/loopixclient'],
    ];
}
$primaryUrl = 'https://t.me/loopixclient';
foreach ($socials as $s) {
    if (!empty($s['url']) && preg_match('#^https?://#i', (string)$s['url'])) {
        $primaryUrl = (string)$s['url'];
        break;
    }
}
$esc = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
$year = date('Y');
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Loopix Client — Free Fire Max Enhancement Suite</title>
<meta name="description" content="Loopix Client is a premium Free Fire Max enhancement suite: headshot aim, ESP visuals, stream-safe overlay and a compact in-game menu.">
<script>(function(){try{if(localStorage.getItem('loopix_theme')==='dark')document.documentElement.setAttribute('data-theme','dark');}catch(e){}})();</script>
<style>
:root{--bg:#f4f6f9;--bg-2:#ffffff;--card:#ffffff;--line:#e3e8ef;--line-soft:#eef2f6;--txt:#0f172a;--muted:#64748b;--acc:#0e9f6e;--acc-strong:#0a7a54;--acc-soft:#e6f6ef;--ring:rgba(14,159,110,.18);--shadow:0 18px 44px rgba(15,23,42,.08);--glow1:rgba(14,159,110,.16);--glow2:rgba(56,189,248,.12)}
[data-theme="dark"]{--bg:#070b11;--bg-2:#0b1119;--card:#101823;--line:#1e2938;--line-soft:#182230;--txt:#e6edf5;--muted:#8b9bb0;--acc:#2dd49b;--acc-strong:#6fe9c0;--acc-soft:rgba(45,212,155,.12);--ring:rgba(45,212,155,.22);--shadow:0 18px 44px rgba(0,0,0,.5);--glow1:rgba(45,212,155,.14);--glow2:rgba(56,189,248,.10)}
*,*::before,*::after{box-sizing:border-box}
html{scroll-behavior:smooth;-webkit-text-size-adjust:100%}
body{margin:0;background:
  radial-gradient(820px 460px at 85% -10%,var(--glow1),transparent 62%),
  radial-gradient(700px 420px at -5% 30%,var(--glow2),transparent 60%),
  var(--bg);
  color:var(--txt);font-family:system-ui,-apple-system,"Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif;font-size:15px;line-height:1.55;-webkit-font-smoothing:antialiased}
a{color:inherit}
.wrap{width:min(1120px,100%);margin:0 auto;padding:0 22px}
/* top bar */
.top{position:sticky;top:0;z-index:20;background:color-mix(in srgb,var(--bg) 82%,transparent);backdrop-filter:blur(14px);border-bottom:1px solid var(--line-soft)}
.top-in{display:flex;align-items:center;justify-content:space-between;gap:16px;height:64px}
.brand{display:flex;align-items:center;gap:11px;text-decoration:none;font-weight:760;letter-spacing:-.01em;font-size:16px}
.brand img{width:34px;height:34px;border-radius:10px;object-fit:cover;box-shadow:0 6px 16px var(--ring)}
.brand span b{color:var(--acc-strong)}
.nav{display:flex;align-items:center;gap:22px}
.nav a{text-decoration:none;color:var(--muted);font-size:13.5px;font-weight:600}
.nav a:hover{color:var(--txt)}
.top-actions{display:flex;align-items:center;gap:10px}
.theme{width:38px;height:38px;border-radius:10px;border:1px solid var(--line);background:var(--card);color:var(--txt);cursor:pointer;display:inline-flex;align-items:center;justify-content:center}
.theme svg{width:17px;height:17px}
.theme .sun{display:none}
[data-theme="dark"] .theme .sun{display:block}
[data-theme="dark"] .theme .moon{display:none}
@media(max-width:640px){.nav{display:none}}
/* buttons */
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;height:44px;padding:0 22px;border-radius:12px;border:1px solid transparent;background:var(--acc);color:#fff;font-size:14px;font-weight:700;text-decoration:none;letter-spacing:.01em;transition:transform .15s,filter .15s}
[data-theme="dark"] .btn{color:#05261c}
.btn:hover{filter:brightness(1.06);transform:translateY(-1px)}
.btn.ghost{background:var(--card);border-color:var(--line);color:var(--txt)}
.btn.sm{height:36px;padding:0 15px;border-radius:10px;font-size:13px}
/* hero */
.hero{padding:74px 0 38px;text-align:center}
.hero .logo{width:92px;height:92px;border-radius:24px;object-fit:cover;display:block;margin:0 auto 20px;box-shadow:0 18px 40px var(--ring)}
.pill{display:inline-flex;align-items:center;gap:7px;padding:6px 12px;border-radius:999px;background:var(--acc-soft);color:var(--acc-strong);font-size:11.5px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;border:1px solid color-mix(in srgb,var(--acc) 25%,transparent)}
.pill i{width:6px;height:6px;border-radius:50%;background:var(--acc);display:inline-block}
h1{margin:16px 0 0;font-size:clamp(34px,6vw,58px);line-height:1.04;letter-spacing:-.035em;font-weight:800}
h1 b{color:var(--acc-strong)}
.lead{max-width:640px;margin:18px auto 0;color:var(--muted);font-size:16.5px}
.cta{display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-top:28px}
.tags{display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:26px}
.tag{font-size:12px;font-weight:650;color:var(--muted);border:1px solid var(--line);background:var(--card);padding:6px 12px;border-radius:999px}
/* section shell */
section{padding:56px 0}
.sec-head{text-align:center;max-width:660px;margin:0 auto 34px}
.sec-kicker{color:var(--acc-strong);font-size:11.5px;font-weight:700;letter-spacing:.12em;text-transform:uppercase}
h2{margin:8px 0 0;font-size:clamp(24px,3.6vw,34px);letter-spacing:-.03em;line-height:1.12;font-weight:780}
.sec-sub{margin:12px 0 0;color:var(--muted);font-size:15px}
/* feature grid */
.grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}
@media(max-width:900px){.grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:600px){.grid{grid-template-columns:1fr}}
.card{background:var(--card);border:1px solid var(--line);border-radius:18px;padding:22px;box-shadow:var(--shadow);position:relative;overflow:hidden}
.card::after{content:"";position:absolute;inset:0 0 auto 0;height:3px;background:linear-gradient(90deg,var(--acc),transparent 70%);opacity:.65}
.icon{width:42px;height:42px;border-radius:12px;display:inline-flex;align-items:center;justify-content:center;background:var(--acc-soft);color:var(--acc-strong);margin-bottom:14px}
.icon svg{width:21px;height:21px}
.card h3{margin:0;font-size:16.5px;letter-spacing:-.01em}
.card p{margin:8px 0 0;color:var(--muted);font-size:13.8px}
.card .chips{display:flex;gap:7px;flex-wrap:wrap;margin-top:14px}
.chip{font-size:11px;font-weight:650;color:var(--acc-strong);background:var(--acc-soft);padding:4px 9px;border-radius:999px}
/* team */
.team{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}
@media(max-width:760px){.team{grid-template-columns:1fr}}
.member{background:var(--card);border:1px solid var(--line);border-radius:18px;padding:24px;text-align:center;box-shadow:var(--shadow)}
.avatar{width:64px;height:64px;border-radius:50%;margin:0 auto 14px;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,var(--acc),#0b5f45);color:#fff;font-weight:800;font-size:20px;letter-spacing:-.02em;box-shadow:0 10px 24px var(--ring)}
.member h3{margin:0;font-size:16px}
.role{display:inline-block;margin-top:6px;font-size:11.5px;font-weight:700;letter-spacing:.07em;text-transform:uppercase;color:var(--acc-strong)}
.member p{margin:10px 0 0;color:var(--muted);font-size:13.6px}
/* socials */
.socials{display:flex;gap:12px;justify-content:center;flex-wrap:wrap}
.social{display:flex;align-items:center;gap:10px;background:var(--card);border:1px solid var(--line);border-radius:14px;padding:11px 16px;text-decoration:none;box-shadow:var(--shadow);transition:transform .15s,border-color .15s}
.social:hover{transform:translateY(-2px);border-color:var(--acc)}
.social b{font-size:13.5px;display:block;line-height:1.2}
.social small{color:var(--muted);font-size:11.5px}
.social .dot{width:34px;height:34px;border-radius:10px;background:var(--acc-soft);color:var(--acc-strong);display:inline-flex;align-items:center;justify-content:center;font-weight:800;font-size:13px;text-transform:uppercase}
/* footer */
.foot{border-top:1px solid var(--line-soft);padding:28px 0 36px;text-align:center;color:var(--muted);font-size:12.5px}
.foot-in{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;padding-top:22px;border-top:1px solid var(--line-soft)}
.foot .brand{font-size:14px}
.foot .brand img{width:26px;height:26px;border-radius:8px}
</style>
</head>
<body>

<header class="top">
  <div class="wrap top-in">
    <a class="brand" href="#top" aria-label="Loopix Client home">
      <img src="/brand/logo.png" alt="Loopix Client logo" width="34" height="34">
      <span>Loopix <b>Client</b></span>
    </a>
    <nav class="nav" aria-label="Main navigation">
      <a href="#cheats">Cheats</a>
      <a href="#team">Team</a>
      <a href="#join">Community</a>
    </nav>
    <div class="top-actions">
      <button type="button" class="theme" id="themeToggle" title="Toggle light / dark theme" aria-label="Toggle light / dark theme">
        <svg class="moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
        <svg class="sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>
      </button>
      <a class="btn sm" href="<?= $esc($primaryUrl) ?>" target="_blank" rel="noopener">Get Access</a>
    </div>
  </div>
</header>

<main id="top">
  <div class="wrap">
    <section class="hero">
      <img class="logo" src="/brand/logo.png" alt="Loopix Client logo" width="92" height="92">
      <div class="pill"><i></i> Free Fire Max &middot; Enhancement Suite</div>
      <h1>Play sharper.<br><b>Loopix Client.</b></h1>
      <p class="lead">A premium Free Fire Max suite built for competitive players. Precision headshot aim,
        crystal-clear ESP visuals and stream-safe overlays — all inside one compact in-game menu.</p>
      <div class="cta">
        <a class="btn" href="<?= $esc($primaryUrl) ?>" target="_blank" rel="noopener">Get Access</a>
        <a class="btn ghost" href="#cheats">Explore Cheats</a>
      </div>
      <div class="tags">
        <span class="tag">Headshot Aim</span>
        <span class="tag">ESP Visuals</span>
        <span class="tag">Stream Mode</span>
        <span class="tag">Fresh Updates</span>
      </div>
    </section>

    <section id="cheats">
      <div class="sec-head">
        <div class="sec-kicker">Our Cheats</div>
        <h2>Everything you need, nothing you don't</h2>
        <p class="sec-sub">Focused tools engineered for Free Fire Max, tuned for clarity and speed and wrapped in a clean, keyboard-and-touch friendly menu.</p>
      </div>
      <div class="grid">
        <article class="card">
          <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="2.4"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/></svg></div>
          <h3>Headshot Aim</h3>
          <p>Real head-bone targeting with adjustable FOV, smooth tracking and a clean toggle. Off by default — you control when it engages.</p>
          <div class="chips"><span class="chip">Real head bone</span><span class="chip">Aim FOV slider</span></div>
        </article>
        <article class="card">
          <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg></div>
          <h3>ESP Visuals</h3>
          <p>See enemies clearly with box and line indicators and distance readouts up to 100 meters. Local players, teammates and dead targets are never drawn.</p>
          <div class="chips"><span class="chip">100m range</span><span class="chip">Team-safe</span></div>
        </article>
        <article class="card">
          <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="M7 10h4M9 8v4M15.5 10h.01M18 12.5h.01"/></svg></div>
          <h3>Stream Mode</h3>
          <p>One tap flags every overlay window as secure, so screen capture and live streams stay clean while the menu stays visible on your device.</p>
          <div class="chips"><span class="chip">Capture safe</span><span class="chip">One tap</span></div>
        </article>
        <article class="card">
          <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="M3 9h18M8 4v16"/></svg></div>
          <h3>Compact In-Game Menu</h3>
          <p>A lightweight 288&times;252 landscape panel with four tabs — Home, ESP, Profile and Settings — opened from a draggable floating logo button.</p>
          <div class="chips"><span class="chip">4 tabs</span><span class="chip">Draggable button</span></div>
        </article>
        <article class="card">
          <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><path d="M21 3v6h-6"/></svg></div>
          <h3>Guest Reset Tool</h3>
          <p>A standalone companion app that lets you clear the guest profile and start fresh in seconds — bundled with the suite.</p>
          <div class="chips"><span class="chip">Standalone APK</span><span class="chip">One tap</span></div>
        </article>
        <article class="card">
          <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/></svg></div>
          <h3>Always Fresh</h3>
          <p>Every launch pulls the latest build from our servers after a quick license check, so you are never stuck on an outdated release.</p>
          <div class="chips"><span class="chip">Auto update</span><span class="chip">License login</span></div>
        </article>
      </div>
    </section>

    <section id="team">
      <div class="sec-head">
        <div class="sec-kicker">Our Team</div>
        <h2>The Loopix Client Team</h2>
        <p class="sec-sub">A small crew of players and builders obsessed with smooth aim, clean visuals and a polished experience.</p>
      </div>
      <div class="team">
        <div class="member">
          <div class="avatar">LC</div>
          <h3>Development</h3>
          <div class="role">Core &amp; Overlay</div>
          <p>Builds the aim engine, ESP renderer, overlay menu and the update pipeline behind every release.</p>
        </div>
        <div class="member">
          <div class="avatar">LX</div>
          <h3>Design</h3>
          <div class="role">Brand &amp; UX</div>
          <p>Shapes the visual identity, the compact four-tab menu and the whole Loopix look and feel.</p>
        </div>
        <div class="member">
          <div class="avatar">L+</div>
          <h3>Support</h3>
          <div class="role">Community &amp; Access</div>
          <p>Handles license access, answers questions and keeps the community updated through our socials.</p>
        </div>
      </div>
    </section>

    <section id="join">
      <div class="sec-head">
        <div class="sec-kicker">Community</div>
        <h2>Join the Loopix community</h2>
        <p class="sec-sub">Get access, updates and support through our official channels.</p>
      </div>
      <div class="socials">
        <?php foreach (array_slice($socials, 0, 8) as $s):
            $url = (string)($s['url'] ?? '');
            if (!preg_match('#^https?://#i', $url)) continue;
            $label = (string)($s['label'] ?? 'Community');
            $initial = strtoupper(substr($label, 0, 1));
        ?>
        <a class="social" href="<?= $esc($url) ?>" target="_blank" rel="noopener">
          <span class="dot"><?= $esc($initial) ?></span>
          <span><b><?= $esc($label) ?></b><small><?= $esc($s['handle'] ?? '') ?></small></span>
        </a>
        <?php endforeach; ?>
      </div>
      <div class="cta">
        <a class="btn" href="<?= $esc($primaryUrl) ?>" target="_blank" rel="noopener">Get Access</a>
      </div>
    </section>
  </div>
</main>

<footer class="foot">
  <div class="wrap">
    <div class="foot-in">
      <a class="brand" href="#top">
        <img src="/brand/logo.png" alt="Loopix Client logo" width="26" height="26">
        <span>Loopix <b>Client</b></span>
      </a>
      <div>Loopix Client &middot; Free Fire Max Enhancement Suite &middot; <?= $esc($year) ?></div>
    </div>
  </div>
</footer>

<script>
(function(){var b=document.getElementById('themeToggle');if(!b)return;b.addEventListener('click',function(){var r=document.documentElement,d=r.getAttribute('data-theme')==='dark';if(d)r.removeAttribute('data-theme');else r.setAttribute('data-theme','dark');try{localStorage.setItem('loopix_theme',d?'light':'dark');}catch(e){}});})();
</script>
</body>
</html>

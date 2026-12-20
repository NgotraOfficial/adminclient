<?php
// Loopix Client — public landing page.
// Promotional only: intro, gameplay visuals, cheats, team and social links.
// No runtime details, versions, endpoints, status or admin links are exposed here.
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
$img = function (string $name): string {
    foreach (['svg', 'webp', 'jpg', 'jpeg', 'png'] as $ext) {
        if (is_file(__DIR__ . '/brand/' . $name . '.' . $ext)) return '/brand/' . $name . '.' . $ext;
    }
    return '';
};
$heroImg = $img('hero-gameplay');
$espImg = $img('feature-esp');
$aimImg = $img('feature-aimbot');
$menuImg = $img('feature-menu');
$loaderImg = $img('feature-loader');
$esc = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
$year = date('Y');
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Loopix Client — Free Fire Max External Cheats &amp; ESP</title>
<meta name="description" content="Loopix Client is a fully encrypted external enhancement suite for Free Fire Max: headshot aimbot, ESP wallhack visuals, stream-safe overlay and a compact four-tab in-game menu inside a tamper-proof APK.">
<?php if ($heroImg !== ''): ?><meta property="og:image" content="<?= $esc($heroImg) ?>"><?php endif; ?>
<script>(function(){try{var t=localStorage.getItem('loopix_theme');if(t!=='light')document.documentElement.setAttribute('data-theme','dark');}catch(e){document.documentElement.setAttribute('data-theme','dark');}})();</script>
<style>
:root{--bg:#f4f6f9;--bg-2:#ffffff;--card:#ffffff;--line:#e3e8ef;--line-soft:#eef2f6;--txt:#0f172a;--muted:#5b6b80;--acc:#0e9f6e;--acc-2:#16c784;--acc-strong:#0a7a54;--acc-soft:#e6f6ef;--ring:rgba(14,159,110,.18);--shadow:0 18px 44px rgba(15,23,42,.08);--glow1:rgba(14,159,110,.16);--glow2:rgba(56,189,248,.10);--shot:#eef2f6;--shot-border:#dce5ee;--topbg:rgba(244,246,249,.82);--ink-on-img:#fff;--hero-fade:linear-gradient(90deg,rgba(6,10,16,.94) 0%,rgba(6,10,16,.78) 38%,rgba(6,10,16,.25) 70%,rgba(6,10,16,.1) 100%)}
[data-theme="dark"]{--bg:#05080d;--bg-2:#080d14;--card:#0c121b;--line:#1a2533;--line-soft:#121b27;--txt:#e9f0f8;--muted:#8ea0b5;--acc:#2dd49b;--acc-2:#3ee6a8;--acc-strong:#6fe9c0;--acc-soft:rgba(45,212,155,.12);--ring:rgba(45,212,155,.25);--shadow:0 22px 54px rgba(0,0,0,.55);--glow1:rgba(45,212,155,.16);--glow2:rgba(56,189,248,.09);--shot:#0a1018;--shot-border:#16222f;--topbg:rgba(5,8,13,.82);--hero-fade:linear-gradient(90deg,rgba(5,8,13,.97) 0%,rgba(5,8,13,.84) 38%,rgba(5,8,13,.35) 70%,rgba(5,8,13,.18) 100%)}
*,*::before,*::after{box-sizing:border-box}
html{scroll-behavior:smooth;-webkit-text-size-adjust:100%}
body{margin:0;background:var(--bg);color:var(--txt);font-family:system-ui,-apple-system,"Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif;font-size:15px;line-height:1.58;-webkit-font-smoothing:antialiased;overflow-x:hidden}
a{color:inherit}
img{max-width:100%;display:block}
.wrap{width:min(1140px,100%);margin:0 auto;padding:0 22px}
/* ---------- top bar ---------- */
.top{position:fixed;inset:0 0 auto 0;z-index:50;background:var(--topbg);backdrop-filter:blur(16px);border-bottom:1px solid var(--line-soft)}
.top-in{display:flex;align-items:center;justify-content:space-between;gap:16px;height:68px}
.brand{display:flex;align-items:center;gap:11px;text-decoration:none;font-weight:800;letter-spacing:-.01em;font-size:16.5px}
.brand img{width:36px;height:36px;border-radius:10px;object-fit:cover;box-shadow:0 6px 18px var(--ring)}
.brand b{color:var(--acc)}
.nav{display:flex;align-items:center;gap:26px}
.nav a{text-decoration:none;color:var(--muted);font-size:13.5px;font-weight:650;transition:color .15s}
.nav a:hover{color:var(--txt)}
.top-actions{display:flex;align-items:center;gap:10px}
.theme{width:38px;height:38px;border-radius:10px;border:1px solid var(--line);background:var(--card);color:var(--txt);cursor:pointer;display:inline-flex;align-items:center;justify-content:center}
.theme svg{width:17px;height:17px}
.theme .sun{display:none}
[data-theme="dark"] .theme .sun{display:block}
[data-theme="dark"] .theme .moon{display:none}
@media(max-width:760px){.nav{display:none}}
/* ---------- buttons ---------- */
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;height:46px;padding:0 24px;border-radius:12px;border:1px solid transparent;background:linear-gradient(180deg,var(--acc-2),var(--acc));color:#03150f;font-size:14px;font-weight:800;text-decoration:none;letter-spacing:.01em;box-shadow:0 10px 26px var(--ring);transition:transform .15s,filter .15s}
.btn:hover{filter:brightness(1.08);transform:translateY(-1px)}
.btn.ghost{background:rgba(255,255,255,.04);border-color:rgba(255,255,255,.16);color:#fff;box-shadow:none;backdrop-filter:blur(6px)}
.btn.ghost:hover{background:rgba(255,255,255,.09)}
.btn.sm{height:38px;padding:0 16px;border-radius:10px;font-size:13px}
[data-theme="light"] .btn.ghost{background:var(--card);border-color:var(--line);color:var(--txt)}
/* ---------- hero ---------- */
.hero{position:relative;min-height:min(92vh,820px);display:flex;align-items:center;padding:120px 0 64px;overflow:hidden;background:#05080d;color:#fff}
.hero-bg{position:absolute;inset:0;z-index:0;background:radial-gradient(900px 500px at 80% 10%,rgba(45,212,155,.22),transparent 60%),linear-gradient(135deg,#081018,#0b1a18 55%,#05080d)}
.hero-bg img{width:100%;height:100%;object-fit:cover;object-position:center 32%;opacity:.92}
.hero-bg::after{content:"";position:absolute;inset:0;background:var(--hero-fade)}
.hero-in{position:relative;z-index:1;width:100%}
.hero-copy{max-width:640px}
.eyebrow{display:inline-flex;align-items:center;gap:9px;padding:7px 13px;border-radius:999px;background:rgba(45,212,155,.12);border:1px solid rgba(45,212,155,.35);color:#7df0c8;font-size:11.5px;font-weight:750;letter-spacing:.12em;text-transform:uppercase}
.eyebrow i{width:7px;height:7px;border-radius:50%;background:var(--acc);box-shadow:0 0 12px var(--acc);display:inline-block}
.hero h1{margin:18px 0 0;font-size:clamp(40px,6.6vw,76px);line-height:.98;letter-spacing:-.045em;font-weight:900;text-transform:uppercase}
.hero h1 em{font-style:normal;color:var(--acc-2);display:block}
.hero .lead{margin:20px 0 0;color:rgba(233,240,248,.78);font-size:17px;max-width:560px}
.hero .cta{display:flex;gap:12px;flex-wrap:wrap;margin-top:30px}
.hero .meta{display:flex;gap:20px;flex-wrap:wrap;margin-top:26px;color:rgba(233,240,248,.62);font-size:12.5px;font-weight:600}
.hero .meta span{display:inline-flex;align-items:center;gap:7px}
.hero .meta span::before{content:"";width:5px;height:5px;border-radius:50%;background:var(--acc)}
/* stats strip */
.stats{position:relative;z-index:2;margin-top:56px;display:grid;grid-template-columns:repeat(4,1fr);gap:1px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.1);border-radius:18px;overflow:hidden;backdrop-filter:blur(10px)}
.stat{background:rgba(5,8,13,.62);padding:18px 20px}
.stat b{display:block;font-size:24px;letter-spacing:-.03em;font-weight:850;color:#fff}
.stat b i{font-style:normal;color:var(--acc-2)}
.stat span{font-size:11.5px;font-weight:650;letter-spacing:.09em;text-transform:uppercase;color:rgba(233,240,248,.56)}
@media(max-width:760px){.stats{grid-template-columns:repeat(2,1fr)}}
/* ---------- sections ---------- */
section{padding:78px 0}
.sec-head{text-align:center;max-width:680px;margin:0 auto 44px}
.kicker{color:var(--acc-strong);font-size:11.5px;font-weight:750;letter-spacing:.14em;text-transform:uppercase}
h2{margin:10px 0 0;font-size:clamp(26px,4vw,40px);letter-spacing:-.035em;line-height:1.08;font-weight:850}
.sec-sub{margin:14px 0 0;color:var(--muted);font-size:15.5px}
/* showcase rows */
.showcase{display:flex;flex-direction:column;gap:34px}
.shot{display:grid;grid-template-columns:1.15fr .85fr;gap:0;background:var(--card);border:1px solid var(--line);border-radius:22px;overflow:hidden;box-shadow:var(--shadow)}
.shot.rev{grid-template-columns:.85fr 1.15fr}
.shot.rev .shot-media{order:2}
.shot-media{position:relative;min-height:330px;background:radial-gradient(500px 300px at 50% 40%,var(--acc-soft),transparent 70%),var(--shot);overflow:hidden}
.shot-media img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;transition:transform .6s ease}
.shot:hover .shot-media img{transform:scale(1.035)}
.shot-media .tagline{position:absolute;left:16px;bottom:16px;padding:7px 12px;border-radius:999px;background:rgba(5,8,13,.72);border:1px solid rgba(255,255,255,.14);color:#fff;font-size:11.5px;font-weight:750;letter-spacing:.1em;text-transform:uppercase;backdrop-filter:blur(8px)}
.shot-body{padding:34px 34px;display:flex;flex-direction:column;justify-content:center}
.shot-body .num{font-size:11.5px;font-weight:800;color:var(--acc-strong);letter-spacing:.14em;text-transform:uppercase}
.shot-body h3{margin:10px 0 0;font-size:clamp(21px,2.6vw,28px);letter-spacing:-.03em;line-height:1.12;font-weight:820}
.shot-body p{margin:12px 0 0;color:var(--muted);font-size:14.5px}
.shot-body ul{list-style:none;padding:0;margin:18px 0 0;display:grid;gap:9px}
.shot-body li{position:relative;padding-left:24px;font-size:14px;color:var(--txt);font-weight:550}
.shot-body li::before{content:"";position:absolute;left:0;top:7px;width:13px;height:13px;border-radius:50%;background:var(--acc-soft);border:1px solid color-mix(in srgb,var(--acc) 45%,transparent);box-shadow:inset 0 0 0 3px var(--card)}
.shot-body li::after{content:"";position:absolute;left:4px;top:11px;width:5px;height:5px;border-radius:50%;background:var(--acc)}
@media(max-width:900px){.shot,.shot.rev{grid-template-columns:1fr}.shot.rev .shot-media{order:0}.shot-media{min-height:240px}}
/* feature grid */
.grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}
@media(max-width:900px){.grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:600px){.grid{grid-template-columns:1fr}}
.card{background:var(--card);border:1px solid var(--line);border-radius:18px;padding:22px;box-shadow:var(--shadow)}
.icon{width:42px;height:42px;border-radius:12px;display:inline-flex;align-items:center;justify-content:center;background:var(--acc-soft);color:var(--acc-strong);margin-bottom:14px}
.icon svg{width:21px;height:21px}
.card h3{margin:0;font-size:16.5px;letter-spacing:-.015em;font-weight:760}
.card p{margin:8px 0 0;color:var(--muted);font-size:13.8px}
/* team */
.team{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}
@media(max-width:760px){.team{grid-template-columns:1fr}}
.member{background:var(--card);border:1px solid var(--line);border-radius:18px;padding:26px;text-align:center;box-shadow:var(--shadow)}
.avatar{width:66px;height:66px;border-radius:50%;margin:0 auto 14px;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,var(--acc-2),#0a5f45);color:#03150f;font-weight:850;font-size:20px;letter-spacing:-.02em;box-shadow:0 10px 26px var(--ring)}
.member h3{margin:0;font-size:16px;font-weight:780}
.role{display:inline-block;margin-top:6px;font-size:11px;font-weight:750;letter-spacing:.1em;text-transform:uppercase;color:var(--acc-strong)}
.member p{margin:10px 0 0;color:var(--muted);font-size:13.6px}
/* cta banner */
.banner{position:relative;overflow:hidden;border-radius:24px;padding:52px 34px;text-align:center;background:radial-gradient(600px 280px at 50% 0%,rgba(45,212,155,.25),transparent 70%),linear-gradient(180deg,#0a1219,#060b11);border:1px solid #16222f;color:#fff;box-shadow:0 24px 60px rgba(0,0,0,.35)}
.banner h2{color:#fff}
.banner p{color:rgba(233,240,248,.72);max-width:560px;margin:14px auto 0}
.banner .btn{margin-top:26px}
/* socials */
.socials{display:flex;gap:12px;justify-content:center;flex-wrap:wrap}
.social{display:flex;align-items:center;gap:10px;background:var(--card);border:1px solid var(--line);border-radius:14px;padding:11px 16px;text-decoration:none;box-shadow:var(--shadow);transition:transform .15s,border-color .15s}
.social:hover{transform:translateY(-2px);border-color:var(--acc)}
.social b{font-size:13.5px;display:block;line-height:1.2}
.social small{color:var(--muted);font-size:11.5px}
.social .dot{width:34px;height:34px;border-radius:10px;background:var(--acc-soft);color:var(--acc-strong);display:inline-flex;align-items:center;justify-content:center;font-weight:800;font-size:13px;text-transform:uppercase}
/* footer */
.trust{display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:28px}
.trust span{display:inline-flex;align-items:center;gap:8px;font-size:12px;font-weight:700;letter-spacing:.03em;color:var(--acc-strong);background:var(--acc-soft);border:1px solid color-mix(in srgb,var(--acc) 28%,transparent);padding:7px 14px;border-radius:999px}
.trust span::before{content:"";width:6px;height:6px;border-radius:50%;background:var(--acc);box-shadow:0 0 10px var(--acc)}
.foot{border-top:1px solid var(--line-soft);padding:30px 0 38px;color:var(--muted);font-size:12.5px}
.foot-in{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap}
.foot .brand{font-size:14px}
.foot .brand img{width:26px;height:26px;border-radius:8px}
</style>
</head>
<body>

<header class="top">
  <div class="wrap top-in">
    <a class="brand" href="#top" aria-label="Loopix Client home">
      <img src="/brand/logo.png" alt="Loopix Client logo" width="36" height="36">
      <span>LOOPIX <b>CLIENT</b></span>
    </a>
    <nav class="nav" aria-label="Main navigation">
      <a href="#loader">Loader</a>
      <a href="#showcase">Gameplay</a>
      <a href="#cheats">Cheats</a>
      <a href="#security">Security</a>
      <a href="#team">Team</a>
      <a href="#community">Community</a>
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
  <section class="hero">
    <div class="hero-bg">
      <?php if ($heroImg !== ''): ?><img src="<?= $esc($heroImg) ?>" alt="Loopix Client gameplay with ESP overlay" fetchpriority="high"><?php endif; ?>
    </div>
    <div class="wrap hero-in">
      <div class="hero-copy">
        <span class="eyebrow"><i></i> Free Fire Max &middot; Full Encrypted APK</span>
        <h1>Dominate<em>every match.</em></h1>
        <p class="lead">Loopix Client is the complete package — a fully encrypted Android loader plus
          precision headshot aim, crystal-clear ESP visuals and stream-safe overlays inside one compact in-game menu.</p>
        <div class="cta">
          <a class="btn" href="<?= $esc($primaryUrl) ?>" target="_blank" rel="noopener">Get Access</a>
          <a class="btn ghost" href="#showcase">See It In Action</a>
        </div>
        <div class="meta">
          <span>Real head-bone aim</span>
          <span>100m ESP range</span>
          <span>Stream-safe overlay</span>
          <span>Encrypted &amp; anti-tamper</span>
        </div>
      </div>
      <div class="stats" aria-label="Highlights">
        <div class="stat"><b>AES-256</b><span>Sealed payloads</span></div>
        <div class="stat"><b>HWID</b><span>Locked licenses</span></div>
        <div class="stat"><b>100<i>m</i></b><span>ESP range</span></div>
        <div class="stat"><b>24<i>/7</i></b><span>Auto delivery</span></div>
      </div>
    </div>
  </section>

  <section id="loader" style="padding-top:58px;padding-bottom:34px">
    <div class="wrap">
      <div class="sec-head">
        <div class="kicker">The Loader + Cheats</div>
        <h2>One encrypted app. The whole suite inside.</h2>
        <p class="sec-sub">Loopix Client is a full Android APK — a hardened loader that verifies your license and delivers every cheat in one tap.</p>
      </div>
      <article class="shot rev">
        <div class="shot-media">
          <?php if ($loaderImg !== ''): ?><img src="<?= $esc($loaderImg) ?>" alt="Loopix Client encrypted loader with license login and LOAD &amp; START" loading="lazy"><?php endif; ?>
          <span class="tagline">Full APK &middot; Encrypted Loader</span>
        </div>
        <div class="shot-body">
          <div class="num">The Loader</div>
          <h3>From license key to match in seconds</h3>
          <p>Open the app, enter your license key and hit LOAD &amp; START. The loader verifies your device, checks the game version and delivers the latest encrypted build straight into the overlay.</p>
          <ul>
            <li>License key + HWID login — one key, one device</li>
            <li>Checks your Free Fire Max version before every launch</li>
            <li>Pulls the latest cheats fresh and encrypted, every time</li>
            <li>One tap into the compact four-tab in-game menu</li>
          </ul>
        </div>
      </article>
    </div>
  </section>

  <section id="showcase">
    <div class="wrap">
      <div class="sec-head">
        <div class="kicker">See it in action</div>
        <h2>Built to give you the edge</h2>
        <p class="sec-sub">Clean visuals, responsive aim and a menu that never gets in your way — every tool tuned for Free Fire Max.</p>
      </div>
      <div class="showcase">
        <article class="shot">
          <div class="shot-media">
            <?php if ($espImg !== ''): ?><img src="<?= $esc($espImg) ?>" alt="ESP wallhack overlay showing enemy boxes and distances" loading="lazy"><?php endif; ?>
            <span class="tagline">ESP &middot; Wallhack Vision</span>
          </div>
          <div class="shot-body">
            <div class="num">01 &mdash; Visuals</div>
            <h3>See every enemy before they see you</h3>
            <p>Enemy ESP draws crisp boxes, lines and distance readouts right over the action, so you always know where the fight is.</p>
            <ul>
              <li>Box &amp; line indicators with distance up to 100m</li>
              <li>Never draws local player, teammates or dead targets</li>
              <li>Toggle on demand — off by default</li>
            </ul>
          </div>
        </article>

        <article class="shot rev">
          <div class="shot-media">
            <?php if ($aimImg !== ''): ?><img src="<?= $esc($aimImg) ?>" alt="Headshot aimbot with FOV ring locked on target" loading="lazy"><?php endif; ?>
            <span class="tagline">Headshot Aim &middot; Aimbot</span>
          </div>
          <div class="shot-body">
            <div class="num">02 &mdash; Aim</div>
            <h3>Precision headshots, every engagement</h3>
            <p>Targets the real head bone with smooth tracking and an adjustable FOV, so you land the shots that matter without fighting your aim.</p>
            <ul>
              <li>Real head-bone target lock</li>
              <li>Aim FOV slider — from subtle assist to aggressive</li>
              <li>Clean on/off toggle in the menu</li>
            </ul>
          </div>
        </article>

        <article class="shot">
          <div class="shot-media">
            <?php if ($menuImg !== ''): ?><img src="<?= $esc($menuImg) ?>" alt="Compact Loopix Client in-game menu overlay" loading="lazy"><?php endif; ?>
            <span class="tagline">Compact 4-Tab Menu</span>
          </div>
          <div class="shot-body">
            <div class="num">03 &mdash; Control</div>
            <h3>Everything a tap away</h3>
            <p>A sleek 288&times;252 landscape panel opens from a draggable logo button — light on screen, heavy on control.</p>
            <ul>
              <li>Home, ESP, Profile &amp; Settings tabs</li>
              <li>Stream Mode hides overlays from capture</li>
              <li>Menu opacity, hide outside match, reset settings</li>
            </ul>
          </div>
        </article>
      </div>
    </div>
  </section>

  <section id="cheats" style="padding-top:22px">
    <div class="wrap">
      <div class="sec-head">
        <div class="kicker">Our Cheats</div>
        <h2>Everything you need to win</h2>
        <p class="sec-sub">Focused features engineered for Free Fire Max and wrapped in one clean, fast experience.</p>
      </div>
      <div class="grid">
        <article class="card">
          <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="2.4"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/></svg></div>
          <h3>Headshot Aim</h3>
          <p>Real head-bone targeting with adjustable FOV, smooth tracking and a clean toggle — off by default.</p>
        </article>
        <article class="card">
          <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg></div>
          <h3>ESP Visuals</h3>
          <p>Enemy boxes, lines and distances up to 100m. Local, teammates and dead targets are never drawn.</p>
        </article>
        <article class="card">
          <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="M7 10h4M9 8v4M15.5 10h.01M18 12.5h.01"/></svg></div>
          <h3>Stream Mode</h3>
          <p>One tap flags every overlay window as secure so captures and streams stay clean while you play.</p>
        </article>
        <article class="card">
          <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="M3 9h18M8 4v16"/></svg></div>
          <h3>Compact In-Game Menu</h3>
          <p>A lightweight 288&times;252 panel with four tabs, opened from a draggable floating logo button.</p>
        </article>
        <article class="card">
          <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><path d="M21 3v6h-6"/></svg></div>
          <h3>Guest Reset Tool</h3>
          <p>A standalone companion app that clears the guest profile and gets you back in fresh in seconds.</p>
        </article>
        <article class="card">
          <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/></svg></div>
          <h3>Always Fresh</h3>
          <p>Every launch checks your license and pulls the latest build straight from our servers.</p>
        </article>
      </div>
    </div>
  </section>

  <section id="security" style="padding-top:38px">
    <div class="wrap">
      <div class="sec-head">
        <div class="kicker">High Security</div>
        <h2>Encrypted, locked and tamper-proof</h2>
        <p class="sec-sub">This is not a plain APK you can pop open, edit or copy. Everything is sealed, authenticated and bound to your license.</p>
      </div>
      <div class="grid">
        <article class="card">
          <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="10" width="16" height="11" rx="3"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/><circle cx="12" cy="15.5" r="1.6"/><path d="M12 17v1.8"/></svg></div>
          <h3>AES-256-GCM Encryption</h3>
          <p>Every runtime payload is sealed with authenticated AES-256-GCM. Plaintext never sits on a server, in the APK or on disk.</p>
        </article>
        <article class="card">
          <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 4.5 6v6c0 4.4 3.1 7.6 7.5 9 4.4-1.4 7.5-4.6 7.5-9V6L12 3Z"/><path d="m8.8 12.2 2.2 2.2 4.3-4.6"/></svg></div>
          <h3>Tamper Detection</h3>
          <p>Each sealed blob carries a 128-bit authentication tag. Change a single byte of the package and it simply refuses to decrypt.</p>
        </article>
        <article class="card">
          <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="15" r="4"/><path d="m11 12 8-8M16 7l2.5 2.5M13.5 9.5 16 12"/></svg></div>
          <h3>HWID + IP License Lock</h3>
          <p>Your key binds to your device hardware and network, backed by server-side sessions. Copying or sharing a key does nothing.</p>
        </article>
        <article class="card">
          <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 4 6.5V12c0 4.6 3.4 8 8 9 4.6-1 8-4.4 8-9V6.5L12 3Z"/><path d="M9 9.5 15 15M15 9.5 9 15"/></svg></div>
          <h3>Anti-Reverse Engineering</h3>
          <p>Encrypted payloads, no readable assets and no exposed source. There is nothing useful to decompile, patch or leak from the APK.</p>
        </article>
        <article class="card">
          <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path d="m4 4 16 16"/></svg></div>
          <h3>Zero Plaintext Delivery</h3>
          <p>Nothing valuable is ever served unencrypted. The files are only released after a fresh license check, locked to your session.</p>
        </article>
        <article class="card">
          <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><path d="M21 3v6h-6"/></svg></div>
          <h3>Fresh Sealed Build Every Launch</h3>
          <p>Every time you load, a newly sealed build is delivered — there is no old copy lying around to crack, reuse or share.</p>
        </article>
      </div>
      <div class="trust" aria-label="Security highlights">
        <span>AES-256-GCM</span>
        <span>Tamper-proof</span>
        <span>HWID locked</span>
        <span>Anti-reverse</span>
        <span>Zero plaintext</span>
        <span>Full encrypted APK</span>
      </div>
    </div>
  </section>

  <section id="team">
    <div class="wrap">
      <div class="sec-head">
        <div class="kicker">Our Team</div>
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
    </div>
  </section>

  <section id="community" style="padding-top:10px">
    <div class="wrap">
      <div class="banner">
        <div class="kicker" style="color:#7df0c8">Ready to level up?</div>
        <h2>Join the Loopix community</h2>
        <p>Get access, updates and support through our official channels — and start your next match with the full encrypted Loopix suite.</p>
        <a class="btn" href="<?= $esc($primaryUrl) ?>" target="_blank" rel="noopener">Get Access</a>
      </div>
      <div class="socials" style="margin-top:30px">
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
    </div>
  </section>
</main>

<footer class="foot">
  <div class="wrap foot-in">
    <a class="brand" href="#top">
      <img src="/brand/logo.png" alt="Loopix Client logo" width="26" height="26">
      <span>LOOPIX <b>CLIENT</b></span>
    </a>
    <div>Loopix Client &middot; Free Fire Max External Enhancement Suite &middot; <?= $esc($year) ?></div>
  </div>
</footer>

<script>
(function(){var b=document.getElementById('themeToggle');if(!b)return;b.addEventListener('click',function(){var r=document.documentElement,d=r.getAttribute('data-theme')==='dark';if(d)r.removeAttribute('data-theme');else r.setAttribute('data-theme','dark');try{localStorage.setItem('loopix_theme',d?'light':'dark');}catch(e){}});})();
</script>
</body>
</html>

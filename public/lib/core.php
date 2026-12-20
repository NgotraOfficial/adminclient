<?php
// Loopix Client license + update server -- core library.
// PHP 7.4+ / 8.x with PDO SQLite. No external dependencies.
if (!defined('LOOPIX')) { http_response_code(403); exit('Forbidden'); }

define('LOOPIX_ROOT', dirname(__DIR__));
define('LOOPIX_STORAGE', LOOPIX_ROOT . '/storage');
define('LOOPIX_BACKUP_DIR', LOOPIX_STORAGE . '/backups');
define('LOOPIX_DB', LOOPIX_STORAGE . '/loopix.sqlite');
define('LOOPIX_UPLOAD_DIR', LOOPIX_ROOT); // loopix.version, loopix.ffversions and legacy plaintext runtime names live here (docroot)
define('LOOPIX_APP_PACKAGE', 'com.loopix.ffoverlay');
require_once __DIR__ . '/vault.php';

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    if (!is_dir(LOOPIX_STORAGE)) @mkdir(LOOPIX_STORAGE, 0750, true);
    $isNew = !file_exists(LOOPIX_DB);
    $pdo = new PDO('sqlite:' . LOOPIX_DB, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA journal_mode = WAL');
    $pdo->exec('PRAGMA busy_timeout = 5000');
    if ($isNew) @chmod(LOOPIX_DB, 0640);
    $pdo->exec("CREATE TABLE IF NOT EXISTS keys (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        key_code TEXT NOT NULL UNIQUE,
        plan TEXT NOT NULL DEFAULT 'standard',
        note TEXT NOT NULL DEFAULT '',
        hwid TEXT NOT NULL DEFAULT '',
        ip TEXT NOT NULL DEFAULT '',
        last_ip TEXT NOT NULL DEFAULT '',
        status TEXT NOT NULL DEFAULT 'active',
        expires_at INTEGER NOT NULL DEFAULT 0,
        created_at INTEGER NOT NULL,
        activated_at INTEGER NOT NULL DEFAULT 0,
        last_seen INTEGER NOT NULL DEFAULT 0,
        uses INTEGER NOT NULL DEFAULT 0
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
        k TEXT PRIMARY KEY,
        v TEXT NOT NULL DEFAULT ''
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS attempts (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        ip TEXT NOT NULL,
        ok INTEGER NOT NULL DEFAULT 0,
        reason TEXT NOT NULL DEFAULT '',
        key_code TEXT NOT NULL DEFAULT '',
        hwid TEXT NOT NULL DEFAULT '',
        ts INTEGER NOT NULL
    )");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_attempts_ip_ts ON attempts(ip, ts)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS releases (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        version TEXT NOT NULL DEFAULT '',
        ff_versions TEXT NOT NULL DEFAULT '',
        changelog TEXT NOT NULL DEFAULT '',
        files_json TEXT NOT NULL DEFAULT '{}',
        created_at INTEGER NOT NULL,
        updated_at INTEGER NOT NULL DEFAULT 0,
        status TEXT NOT NULL DEFAULT 'active',
        live INTEGER NOT NULL DEFAULT 0
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS audit_log (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        ts INTEGER NOT NULL,
        ip TEXT NOT NULL DEFAULT '',
        action TEXT NOT NULL DEFAULT '',
        detail TEXT NOT NULL DEFAULT ''
    )");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_audit_ts ON audit_log(ts)");
    // License sessions issued by /api/auth.php; required by /api/runtime.php (lpxctl,
    // loopixClient.sh, netd_helper) and written as the loader<->daemon session token.
    $pdo->exec("CREATE TABLE IF NOT EXISTS sessions (
        token TEXT PRIMARY KEY,
        key_code TEXT NOT NULL,
        hwid TEXT NOT NULL DEFAULT '',
        ip TEXT NOT NULL DEFAULT '',
        created_at INTEGER NOT NULL,
        expires_at INTEGER NOT NULL
    )");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_sessions_expires ON sessions(expires_at)");
    releases_migrate($pdo);
    return $pdo;
}

/**
 * Upgrade older installs: add release manager columns (status/updated_at/live) and mark
 * the release matching the currently served loopix.version as live.
 */
function releases_migrate(?PDO $pdo = null): void {
    static $done = false;
    if ($done) return;
    $done = true;
    if (!$pdo instanceof PDO) $pdo = db();
    try {
        $cols = [];
        foreach ($pdo->query('PRAGMA table_info(releases)') as $c) $cols[(string)$c['name']] = true;
        if (!isset($cols['updated_at'])) $pdo->exec("ALTER TABLE releases ADD COLUMN updated_at INTEGER NOT NULL DEFAULT 0");
        if (!isset($cols['status'])) $pdo->exec("ALTER TABLE releases ADD COLUMN status TEXT NOT NULL DEFAULT 'active'");
        if (!isset($cols['live'])) $pdo->exec("ALTER TABLE releases ADD COLUMN live INTEGER NOT NULL DEFAULT 0");
        $liveCount = (int)$pdo->query('SELECT COUNT(*) FROM releases WHERE live = 1')->fetchColumn();
        if ($liveCount === 0) {
            $cur = trim((string)@file_get_contents(LOOPIX_UPLOAD_DIR . '/loopix.version'));
            if ($cur !== '') {
                $st = $pdo->prepare('SELECT id FROM releases WHERE version = ? ORDER BY id DESC LIMIT 1');
                $st->execute([$cur]);
                $id = (int)$st->fetchColumn();
                if ($id <= 0) $id = (int)$pdo->query('SELECT id FROM releases ORDER BY id DESC LIMIT 1')->fetchColumn();
                if ($id > 0) $pdo->prepare('UPDATE releases SET live = 1, status = \'active\' WHERE id = ?')->execute([$id]);
            }
        }
    } catch (Throwable $e) {
    }
}

/** Atomic file write used for loopix.version / loopix.ffversions. */
function write_text_atomic(string $path, string $content): bool {
    $tmp = $path . '.new';
    if (@file_put_contents($tmp, $content) === false) return false;
    @chmod($tmp, 0644);
    if (!@rename($tmp, $path)) {
        @unlink($tmp);
        return false;
    }
    @chmod($path, 0644);
    return true;
}

/**
 * Rewrite the public loopix.version + loopix.ffversions pair. Empty version/FF list
 * takes updates offline (loader update check fails with "empty version manifest").
 */
function release_write_files(string $version, string $ffCsv): bool {
    $version = trim($version);
    $ff = [];
    foreach (preg_split('/[\s,;]+/', $ffCsv) ?: [] as $fv) {
        $fv = preg_replace('/[^A-Za-z0-9._+-]/', '', trim($fv));
        if ($fv !== '') $ff[] = substr($fv, 0, 48);
    }
    $ff = array_values(array_unique($ff));
    $okV = write_text_atomic(LOOPIX_UPLOAD_DIR . '/loopix.version', $version === '' ? '' : $version . "\n");
    $okF = write_text_atomic(LOOPIX_UPLOAD_DIR . '/loopix.ffversions', $ff ? implode("\n", $ff) . "\n" : '');
    return $okV && $okF;
}

/** Current sealed runtime snapshot stored on a release row. */
function release_files_snapshot(): array {
    $vmeta = vault_meta();
    $snap = [];
    foreach (vault_files() as $f) {
        $m = $vmeta[$f] ?? null;
        if (is_array($m) && (int)$m['sealed_size'] > 0) {
            $snap[$f] = [
                'size' => (int)$m['sealed_size'],
                'sha256' => (string)$m['sha256'],
                'encrypted' => true,
            ];
        }
    }
    return $snap;
}

/** Make one release live (or take updates offline with $id = 0). */
function release_set_live(int $id): bool {
    $pdo = db();
    $pdo->exec('UPDATE releases SET live = 0');
    if ($id <= 0) {
        release_write_files('', '');
        return true;
    }
    $pdo->prepare("UPDATE releases SET live = 1, status = 'active', updated_at = ? WHERE id = ?")
        ->execute([time(), $id]);
    $st = $pdo->prepare('SELECT * FROM releases WHERE id = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) {
        $pdo->exec('UPDATE releases SET live = 0');
        release_write_files('', '');
        return false;
    }
    return release_write_files((string)$row['version'], (string)$row['ff_versions']);
}

/**
 * After the live release is paused/deleted: promote the newest remaining active release,
 * or take updates offline when none is left.
 */
function release_promote_after(int $skipId): string {
    $pdo = db();
    $st = $pdo->prepare("SELECT * FROM releases WHERE id != ? AND status = 'active' ORDER BY id DESC LIMIT 1");
    $st->execute([$skipId]);
    $next = $st->fetch();
    if ($next) {
        $pdo->exec('UPDATE releases SET live = 0');
        $pdo->prepare('UPDATE releases SET live = 1, updated_at = ? WHERE id = ?')
            ->execute([time(), (int)$next['id']]);
        release_write_files((string)$next['version'], (string)$next['ff_versions']);
        return 'v' . $next['version'] . ' is now live';
    }
    $pdo->exec('UPDATE releases SET live = 0');
    release_write_files('', '');
    return 'no active release left — updates are paused until you resume or add one';
}

function setting_get(string $k, string $def = ''): string {
    try {
        $st = db()->prepare('SELECT v FROM settings WHERE k = ?');
        $st->execute([$k]);
        $v = $st->fetchColumn();
        return $v === false ? $def : (string)$v;
    } catch (Throwable $e) {
        return $def;
    }
}

function setting_set(string $k, string $v): void {
    if ($v === '') {
        db()->prepare('DELETE FROM settings WHERE k = ?')->execute([$k]);
        return;
    }
    $st = db()->prepare('INSERT INTO settings (k, v) VALUES (?, ?)
        ON CONFLICT(k) DO UPDATE SET v = excluded.v');
    $st->execute([$k, $v]);
}

function setting_bool(string $k, bool $def = false): bool {
    $v = setting_get($k, $def ? '1' : '0');
    return $v === '1' || strtolower($v) === 'true';
}

function setting_int(string $k, int $def = 0): int {
    $v = setting_get($k, (string)$def);
    return is_numeric($v) ? (int)$v : $def;
}

function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function now_ts(): int { return time(); }

function client_ip(): string {
    // Direct peer address. If the panel/server sits behind Cloudflare, CF-Connecting-IP is
    // trusted only when the peer is Cloudflare; kept simple and safe for shared hosting.
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
        $cf = trim((string)$_SERVER['HTTP_CF_CONNECTING_IP']);
        if (filter_var($cf, FILTER_VALIDATE_IP)) $ip = $cf;
    }
    return substr($ip, 0, 64);
}

function normalize_hwid(string $hwid): string {
    $hwid = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', $hwid));
    return substr($hwid, 0, 64);
}

function normalize_key(string $key): string {
    $k = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $key));
    if (preg_match('/^LOOP([0-9A-F]{16})$/', $k, $m)) {
        $x = $m[1];
        return 'LOOP-' . substr($x, 0, 4) . '-' . substr($x, 4, 4) . '-' . substr($x, 8, 4) . '-' . substr($x, 12, 4);
    }
    if (preg_match('/^([0-9A-F]{16})$/', $k, $m)) {
        $x = $m[1];
        return 'LOOP-' . substr($x, 0, 4) . '-' . substr($x, 4, 4) . '-' . substr($x, 8, 4) . '-' . substr($x, 12, 4);
    }
    return strtoupper(trim($key));
}

function generate_key_code(): string {
    $x = strtoupper(bin2hex(random_bytes(8)));
    return 'LOOP-' . substr($x, 0, 4) . '-' . substr($x, 4, 4) . '-' . substr($x, 8, 4) . '-' . substr($x, 12, 4);
}

function key_status(array $row): string {
    if (($row['status'] ?? '') === 'banned') return 'banned';
    $exp = (int)($row['expires_at'] ?? 0);
    if ($exp > 0 && $exp <= time()) return 'expired';
    return 'active';
}

function fmt_time(int $ts): string {
    if ($ts <= 0) return '—';
    return date('Y-m-d H:i', $ts);
}

function fmt_expiry(int $ts): string {
    if ($ts <= 0) return 'Lifetime';
    return date('Y-m-d H:i', $ts);
}

function fmt_bytes(int $n): string {
    if ($n < 1024) return $n . ' B';
    if ($n < 1048576) return number_format($n / 1024, 1) . ' KB';
    return number_format($n / 1048576, 2) . ' MB';
}

function json_out(array $data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

// ---------------------------------------------------------------- maintenance / remote control

/**
 * Loader/login maintenance: blocks /api/auth.php (so every load / re-login / LOAD & START is
 * rejected with the message) until `maintenance_until` passes (0 = until manually disabled).
 */
function loader_maintenance_active(): bool {
    if (!setting_bool('maintenance', false)) return false;
    $until = setting_int('maintenance_until', 0);
    return $until <= 0 || $until > time();
}

/** Cheat menu / in-game runtime maintenance, enforced by the loader & overlay via /api/config.php. */
function cheat_maintenance_active(): bool {
    if (!setting_bool('cheat_maintenance', false)) return false;
    $until = setting_int('cheat_until', 0);
    return $until <= 0 || $until > time();
}

function rate_limit_max(): int {
    $v = setting_int('rate_limit_max', 40);
    if ($v < 5) $v = 5;
    if ($v > 500) $v = 500;
    return $v;
}

function loader_version(): string {
    $v = trim((string)@file_get_contents(LOOPIX_UPLOAD_DIR . '/loopix.version'));
    return $v !== '' ? $v : '0';
}

function ff_supported_versions(): array {
    $raw = trim((string)@file_get_contents(LOOPIX_UPLOAD_DIR . '/loopix.ffversions'));
    $out = [];
    foreach (preg_split('/[\s,;]+/', $raw) ?: [] as $fv) {
        $fv = preg_replace('/[^A-Za-z0-9._+-]/', '', $fv);
        if ($fv !== '') $out[] = substr($fv, 0, 48);
    }
    return array_values(array_unique($out));
}

// ---------------------------------------------------------------- social links (JSON in settings)

function social_defaults(): array {
    return [
        ['label' => 'Telegram', 'handle' => '@loopixclient', 'url' => 'https://t.me/loopixclient', 'icon' => 'telegram', 'enabled' => true],
        ['label' => 'Instagram', 'handle' => '@loopixclient', 'url' => 'https://instagram.com/loopixclient', 'icon' => 'instagram', 'enabled' => true],
        ['label' => 'YouTube', 'handle' => '@loopixclient', 'url' => 'https://youtube.com/@loopixclient', 'icon' => 'youtube', 'enabled' => true],
        ['label' => 'Discord', 'handle' => 'discord.gg/loopix', 'url' => 'https://discord.gg/loopix', 'icon' => 'discord', 'enabled' => false],
    ];
}

function social_icons(): array {
    return ['telegram', 'instagram', 'youtube', 'discord', 'tiktok', 'website', 'custom'];
}

function social_clean(array $row): ?array {
    $label = trim((string)($row['label'] ?? ''));
    $handle = trim((string)($row['handle'] ?? ''));
    $url = trim((string)($row['url'] ?? ''));
    $icon = strtolower(trim((string)($row['icon'] ?? 'custom')));
    if ($label === '' || $url === '') return null;
    if (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $url)) return null;
    if (!in_array($icon, social_icons(), true)) $icon = 'custom';
    return [
        'label' => substr($label, 0, 32),
        'handle' => substr($handle, 0, 48),
        'url' => substr($url, 0, 240),
        'icon' => $icon,
        'enabled' => !empty($row['enabled']),
    ];
}

function socials_get(): array {
    $raw = setting_get('social_links', '');
    if ($raw === '') return social_defaults();
    $j = json_decode($raw, true);
    if (!is_array($j)) return social_defaults();
    $out = [];
    foreach ($j as $row) {
        if (!is_array($row)) continue;
        $c = social_clean($row);
        if ($c !== null) $out[] = $c;
        if (count($out) >= 12) break;
    }
    return $out;
}

function socials_save(array $rows): array {
    $out = [];
    foreach ($rows as $row) {
        if (!is_array($row)) continue;
        $c = social_clean($row);
        if ($c !== null) $out[] = $c;
        if (count($out) >= 12) break;
    }
    setting_set('social_links', json_encode($out, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    return $out;
}

function socials_enabled(): array {
    $out = [];
    foreach (socials_get() as $s) {
        if (!empty($s['enabled'])) $out[] = [
            'label' => $s['label'], 'handle' => $s['handle'], 'url' => $s['url'], 'icon' => $s['icon'],
        ];
    }
    return $out;
}

// ---------------------------------------------------------------- announcement

function announcement_get(): array {
    $def = ['enabled' => false, 'title' => '', 'message' => '', 'level' => 'info', 'until' => 0];
    $raw = setting_get('announcement', '');
    if ($raw === '') return $def;
    $j = json_decode($raw, true);
    if (!is_array($j)) return $def;
    $level = (string)($j['level'] ?? 'info');
    if (!in_array($level, ['info', 'success', 'warning'], true)) $level = 'info';
    return [
        'enabled' => !empty($j['enabled']),
        'title' => substr((string)($j['title'] ?? ''), 0, 80),
        'message' => substr((string)($j['message'] ?? ''), 0, 400),
        'level' => $level,
        'until' => max(0, (int)($j['until'] ?? 0)),
    ];
}

function announcement_active(): bool {
    $a = announcement_get();
    if (empty($a['enabled'])) return false;
    return (int)$a['until'] <= 0 || (int)$a['until'] > time();
}

// ---------------------------------------------------------------- public remote config (consumed by loader/overlay)

function loopix_public_config(): array {
    $a = announcement_get();
    $aActive = announcement_active();
    return [
        'ok' => true,
        'name' => 'Loopix Client',
        'api' => 1,
        'server_time' => time(),
        'version' => loader_version(),
        'ff_versions' => ff_supported_versions(),
        'maintenance' => loader_maintenance_active(),
        'maintenance_msg' => setting_get('maintenance_msg', 'Server is under maintenance. Try again shortly.'),
        'maintenance_until' => setting_int('maintenance_until', 0),
        'cheat_maintenance' => cheat_maintenance_active(),
        'cheat_msg' => setting_get('cheat_msg', 'Cheat menu is under maintenance. Try again shortly.'),
        'cheat_until' => setting_int('cheat_until', 0),
        'announcement' => [
            'enabled' => $aActive,
            'title' => $aActive ? $a['title'] : '',
            'message' => $aActive ? $a['message'] : '',
            'level' => $a['level'],
            'until' => $a['until'],
        ],
        'socials' => socials_enabled(),
    ];
}

// ---------------------------------------------------------------- audit log

function audit_log(string $action, string $detail = ''): void {
    try {
        $st = db()->prepare('INSERT INTO audit_log (ts, ip, action, detail) VALUES (?, ?, ?, ?)');
        $st->execute([time(), client_ip(), substr($action, 0, 48), substr($detail, 0, 400)]);
    } catch (Throwable $e) {
    }
}

// ---------------------------------------------------------------- admin session / csrf

function admin_session_start(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('loopix_admin');
    session_start();
}

function admin_logged_in(): bool {
    admin_session_start();
    return !empty($_SESSION['admin_ok']) && (int)($_SESSION['admin_at'] ?? 0) > time() - 86400;
}

function admin_setup_needed(): bool {
    return setting_get('admin_hash', '') === '';
}

function csrf_token(): string {
    admin_session_start();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}

function csrf_check(): void {
    admin_session_start();
    $t = $_POST['csrf'] ?? '';
    if (!is_string($t) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $t)) {
        http_response_code(403);
        exit('CSRF check failed. Go back and reload the panel.');
    }
}

function csrf_query_check(): void {
    admin_session_start();
    $t = (string)($_GET['csrf'] ?? '');
    if ($t === '' || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $t)) {
        http_response_code(403);
        exit('CSRF check failed. Reload the panel and try again.');
    }
}

function redirect(string $to): void {
    header('Location: ' . $to);
    exit;
}

<?php
// Loopix Client license check API.
// POST /api/auth.php
//   JSON or form: key, hwid, package (optional), version (optional)
// Response JSON:
//   {ok:true, key, plan, expires_at, session, hwid, ip}
//   {ok:false, error, message}
define('LOOPIX', 1);
require __DIR__ . '/../lib/core.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$raw = file_get_contents('php://input');
$in = [];
if ($raw !== false && $raw !== '') {
    $j = json_decode($raw, true);
    if (is_array($j)) $in = $j;
}
if (!$in) $in = $_POST;

$key = normalize_key((string)($in['key'] ?? ''));
$hwid = normalize_hwid((string)($in['hwid'] ?? ''));
$package = substr((string)($in['package'] ?? ''), 0, 64);
$version = substr((string)($in['version'] ?? ''), 0, 32);
$ip = client_ip();
$now = time();

function fail_auth(string $err, string $msg, string $key, string $hwid, string $ip): void {
    try {
        $st = db()->prepare('INSERT INTO attempts (ip, ok, reason, key_code, hwid, ts) VALUES (?,0,?,?,?,?)');
        $st->execute([$ip, $err, $key, $hwid, time()]);
    } catch (Throwable $e) {}
    json_out(['ok' => false, 'error' => $err, 'message' => $msg]);
}

// basic per-IP brute force guard (limit configurable in the admin panel)
try {
    $st = db()->prepare('SELECT COUNT(*) FROM attempts WHERE ip = ? AND ok = 0 AND ts > ?');
    $st->execute([$ip, $now - 900]);
    if ((int)$st->fetchColumn() >= rate_limit_max()) {
        json_out(['ok' => false, 'error' => 'rate_limited',
            'message' => 'Too many failed attempts. Try again in 15 minutes.']);
    }
} catch (Throwable $e) {}

if (loader_maintenance_active()) {
    json_out(['ok' => false, 'error' => 'maintenance',
        'message' => setting_get('maintenance_msg', 'Server is under maintenance. Try again shortly.'),
        'until' => setting_int('maintenance_until', 0)]);
}
if ($key === '' || !preg_match('/^LOOP-[0-9A-F]{4}-[0-9A-F]{4}-[0-9A-F]{4}-[0-9A-F]{4}$/', $key)) {
    fail_auth('invalid_key', 'Invalid license key format.', $key, $hwid, $ip);
}
if (strlen($hwid) < 8) {
    fail_auth('invalid_hwid', 'Device HWID missing or invalid.', $key, $hwid, $ip);
}

try {
    $st = db()->prepare('SELECT * FROM keys WHERE key_code = ?');
    $st->execute([$key]);
    $row = $st->fetch();
    if (!$row) fail_auth('invalid_key', 'License key not found.', $key, $hwid, $ip);
    if (($row['status'] ?? '') === 'banned') {
        fail_auth('banned', 'This license key has been banned.', $key, $hwid, $ip);
    }
    $exp = (int)$row['expires_at'];
    if ($exp > 0 && $exp <= $now) {
        fail_auth('expired', 'This license key has expired.', $key, $hwid, $ip);
    }

    // HWID binding: first successful login locks the key to this device.
    if (($row['hwid'] ?? '') === '') {
        $st = db()->prepare('UPDATE keys SET hwid = ?, ip = ?, last_ip = ?, activated_at = ?, last_seen = ?, uses = uses + 1 WHERE id = ?');
        $st->execute([$hwid, $ip, $ip, $now, $now, $row['id']]);
        $row['hwid'] = $hwid;
        $row['ip'] = $ip;
    } elseif (!hash_equals($row['hwid'], $hwid)) {
        $st = db()->prepare('UPDATE keys SET last_ip = ? WHERE id = ?');
        $st->execute([$ip, $row['id']]);
        fail_auth('hwid_mismatch', 'This key is locked to another device (HWID mismatch).', $key, $hwid, $ip);
    }

    // IP binding: strict when admin enables it; otherwise record the latest IP.
    $strictIp = setting_bool('strict_ip', true);
    if ($strictIp) {
        if (($row['ip'] ?? '') === '') {
            $st = db()->prepare('UPDATE keys SET ip = ? WHERE id = ?');
            $st->execute([$ip, $row['id']]);
            $row['ip'] = $ip;
        } elseif ($row['ip'] !== $ip) {
            $st = db()->prepare('UPDATE keys SET last_ip = ? WHERE id = ?');
            $st->execute([$ip, $row['id']]);
            fail_auth('ip_mismatch', 'IP mismatch: this key is locked to another network.', $key, $hwid, $ip);
        }
    }

    $session = bin2hex(random_bytes(4)); // 8 lowercase hex -> local daemon session token
    session_create($session, $key, $hwid, $ip);
    $st = db()->prepare('UPDATE keys SET last_ip = ?, last_seen = ?, uses = uses + 1 WHERE id = ?');
    $st->execute([$ip, $now, $row['id']]);
    $st = db()->prepare('INSERT INTO attempts (ip, ok, reason, key_code, hwid, ts) VALUES (?,1,?,?,?,?)');
    $st->execute([$ip, 'ok', $key, $hwid, $now]);

    json_out([
        'ok' => true,
        'key' => $key,
        'plan' => $row['plan'],
        'expires_at' => $exp,
        'session' => $session,
        'hwid' => $hwid,
        'ip' => $ip,
        'server_time' => $now,
        'message' => 'Authenticated',
    ]);
} catch (Throwable $e) {
    json_out(['ok' => false, 'error' => 'server_error', 'message' => 'Server error. Try again.'], 500);
}

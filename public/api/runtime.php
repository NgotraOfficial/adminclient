<?php
// Loopix Client gated runtime artifact delivery -- sealed (AES-256-GCM, "LPX1") blobs only.
//
// GET /api/runtime.php?f=lpxctl|loopixClient.sh|netd_helper|msm_dma.ko
//   lpxctl, loopixClient.sh, netd_helper : require valid license-session headers
//       X-Loopix-Key, X-Loopix-Hwid, X-Loopix-Session (from POST /api/auth.php)
//   msm_dma.ko                   : require X-Loopix-Client: loopix-driver/<ver>
//       (the separate driver APK has no license login)
//
// Response: 200 application/octet-stream, body = sealed LPX1 blob (magic|nonce|ciphertext|tag).
// Nothing is ever served in plaintext; the loader / driver decrypt in memory via CryptoBox.java.
define('LOOPIX', 1);
require __DIR__ . '/../lib/core.php';

function rt_header(string $name): string {
    $k = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
    return trim((string)($_SERVER[$k] ?? ''));
}

$f = (string)($_GET['f'] ?? '');
if (!in_array($f, vault_files(), true)) {
    json_out(['ok' => false, 'error' => 'not_found', 'message' => 'Unknown runtime file.'], 404);
}

$token = '';
$key = '';

if ($f === 'msm_dma.ko') {
    $client = strtolower(rt_header('X-Loopix-Client'));
    if (!preg_match('#^loopix-driver/[0-9a-z._-]{1,32}$#', $client)) {
        json_out(['ok' => false, 'error' => 'forbidden',
            'message' => 'Driver client header (X-Loopix-Client) required.'], 403);
    }
} else {
    $token = strtolower(rt_header('X-Loopix-Session'));
    $key = normalize_key(rt_header('X-Loopix-Key'));
    $hwid = normalize_hwid(rt_header('X-Loopix-Hwid'));
    if ($token === '' || $key === '' || $hwid === '') {
        json_out(['ok' => false, 'error' => 'unauthorized',
            'message' => 'License session headers required.'], 401);
    }
    if (!session_verify($token, $key, $hwid)) {
        json_out(['ok' => false, 'error' => 'unauthorized',
            'message' => 'Invalid or expired license session.'], 401);
    }
}

// Upgrade path for legacy plaintext runtime files: seal into the vault, remove from web root.
vault_migrate_legacy();
$sealed = vault_read_sealed($f);
if ($sealed === null) {
    json_out(['ok' => false, 'error' => 'not_published', 'message' => 'Runtime file not published.'], 404);
}

if ($token !== '' && $key !== '') {
    try {
        db()->prepare('UPDATE keys SET last_seen = ? WHERE key_code = ?')->execute([time(), $key]);
    } catch (Throwable $e) {
    }
}

header('Content-Type: application/octet-stream');
header('Content-Length: ' . strlen($sealed));
header('Content-Disposition: inline; filename="' . $f . '.lpv"');
header('X-Loopix-Envelope: LPX1-AES-256-GCM');
header('X-Loopix-Sha256: ' . hash('sha256', $sealed));
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
echo $sealed;
exit;

<?php
// Loopix Client runtime vault -- AES-256-GCM sealed artifacts ("LPX1" envelope).
//
// Runtime files (lpxctl, netd_helper, msm_dma.ko; legacy loopixClient.sh) are never stored or
// served in plaintext. They live encrypted in storage/vault/<name>.lpv and are delivered only
// through /api/runtime.php (license-session gated) over HTTPS. The loader / driver decrypt in
// memory with the matching key in CryptoBox.java.
//
// Envelope layout:  "LPX1" (4 bytes) | nonce (12 bytes) | ciphertext (N bytes) | GCM tag (16 bytes)
if (!defined('LOOPIX')) { http_response_code(403); exit('Forbidden'); }

define('LOOPIX_VAULT_DIR', LOOPIX_STORAGE . '/vault');
define('LOOPIX_VAULT_VERSION', 'LPX1');
// 32-byte shared key (base64). Must match CryptoBox.java in loopix-loader and loopix-driver.
define('LOOPIX_VAULT_KEY_B64', 'H35GqqXhRLnrr11NUa2UKmShnrP66Eid28+5AHlbPQU=');
define('LOOPIX_SESSION_TTL', 1800); // license session validity for runtime downloads (seconds)

function vault_files(): array {
    // lpxctl is the native loader controller (static ARM64 ELF). loopixClient.sh is kept only
    // so older installed loaders can still fetch their legacy control script.
    return ['lpxctl', 'loopixClient.sh', 'netd_helper', 'msm_dma.ko'];
}

function vault_key(): string {
    static $k = null;
    if ($k !== null) return $k;
    $raw = base64_decode(LOOPIX_VAULT_KEY_B64, true);
    if ($raw === false || strlen($raw) !== 32) {
        $raw = hash('sha256', 'loopix-vault-fallback', true);
    }
    $k = $raw;
    return $k;
}

function vault_seal_bytes(string $plain): string {
    $nonce = random_bytes(12);
    $tag = '';
    $ct = openssl_encrypt($plain, 'aes-256-gcm', vault_key(), OPENSSL_RAW_DATA, $nonce, $tag, '', 16);
    if ($ct === false || strlen($tag) !== 16) throw new RuntimeException('vault encryption failed');
    return LOOPIX_VAULT_VERSION . $nonce . $ct . $tag;
}

function vault_unseal_bytes(string $sealed): ?string {
    if (strlen($sealed) < 4 + 12 + 16 || substr($sealed, 0, 4) !== LOOPIX_VAULT_VERSION) return null;
    $nonce = substr($sealed, 4, 12);
    $tag = substr($sealed, -16);
    $ct = substr($sealed, 16, strlen($sealed) - 32);
    if ($ct === '') return '';
    $plain = openssl_decrypt($ct, 'aes-256-gcm', vault_key(), OPENSSL_RAW_DATA, $nonce, $tag, '');
    return $plain === false ? null : $plain;
}

function vault_path(string $name): ?string {
    if (!in_array($name, vault_files(), true)) return null;
    return LOOPIX_VAULT_DIR . '/' . $name . '.lpv';
}

function vault_meta_read(): array {
    $out = [];
    foreach (vault_files() as $f) $out[$f] = null;
    $raw = setting_get('vault_meta', '');
    $j = $raw !== '' ? json_decode($raw, true) : null;
    if (is_array($j)) {
        foreach (vault_files() as $f) {
            if (isset($j[$f]) && is_array($j[$f])) {
                $out[$f] = [
                    'sealed_size' => (int)($j[$f]['sealed_size'] ?? 0),
                    'sha256' => (string)($j[$f]['sha256'] ?? ''),
                    'updated_at' => (int)($j[$f]['updated_at'] ?? 0),
                ];
            }
        }
    }
    return $out;
}

function vault_meta_save(array $meta): void {
    $keep = [];
    foreach (vault_files() as $f) {
        if (!empty($meta[$f]) && is_array($meta[$f])) {
            $keep[$f] = [
                'sealed_size' => (int)($meta[$f]['sealed_size'] ?? 0),
                'sha256' => (string)($meta[$f]['sha256'] ?? ''),
                'updated_at' => (int)($meta[$f]['updated_at'] ?? 0),
            ];
        }
    }
    setting_set('vault_meta', json_encode($keep, JSON_UNESCAPED_SLASHES));
}

/** Metadata (sealed size + SHA-256 of the sealed blob + mtime) reconciled with disk. */
function vault_meta(): array {
    $out = vault_meta_read();
    foreach (vault_files() as $f) {
        $p = vault_path($f);
        if ($p === null || !is_file($p)) { $out[$f] = null; continue; }
        $size = (int)filesize($p);
        $mtime = (int)filemtime($p);
        $cur = $out[$f];
        if ($cur === null || (int)$cur['sealed_size'] !== $size || (int)$cur['updated_at'] !== $mtime || $cur['sha256'] === '') {
            $out[$f] = ['sealed_size' => $size, 'sha256' => (string)hash_file('sha256', $p), 'updated_at' => $mtime];
        }
    }
    return $out;
}

function vault_read_sealed(string $name): ?string {
    $p = vault_path($name);
    if ($p === null || !is_file($p)) return null;
    $raw = @file_get_contents($p);
    return ($raw === false || strlen($raw) < 32) ? null : $raw;
}

/** Seal plaintext bytes and write storage/vault/<name>.lpv atomically; delete any web-root copy. */
function vault_seal_named(string $name, string $plain): array {
    $path = vault_path($name);
    if ($path === null) return [false, 'unknown runtime file'];
    try {
        $sealed = vault_seal_bytes($plain);
    } catch (Throwable $e) {
        return [false, 'encryption failed'];
    }
    if (!is_dir(LOOPIX_VAULT_DIR)) @mkdir(LOOPIX_VAULT_DIR, 0750, true);
    $ht = LOOPIX_VAULT_DIR . '/.htaccess';
    if (!is_file($ht)) @file_put_contents($ht, "Require all denied\n");
    $tmp = $path . '.new';
    if (@file_put_contents($tmp, $sealed, LOCK_EX) === false) return [false, 'cannot write vault'];
    @chmod($tmp, 0640);
    if (!@rename($tmp, $path)) { @unlink($tmp); return [false, 'cannot store sealed file']; }
    $meta = vault_meta_read();
    $meta[$name] = ['sealed_size' => strlen($sealed), 'sha256' => hash('sha256', $sealed), 'updated_at' => time()];
    vault_meta_save($meta);
    // Never keep plaintext runtime artifacts in the web root.
    $legacy = LOOPIX_UPLOAD_DIR . '/' . $name;
    if (is_file($legacy)) @unlink($legacy);
    return [true, fmt_bytes(strlen($plain))];
}

/** Upgrade path: seal any legacy plaintext runtime files from the web root into the vault. */
function vault_migrate_legacy(): array {
    $migrated = [];
    foreach (vault_files() as $f) {
        $legacy = LOOPIX_UPLOAD_DIR . '/' . $f;
        if (!is_file($legacy)) continue;
        $plain = @file_get_contents($legacy);
        if ($plain === false) continue;
        $okHead = true;
        if (substr($f, -3) === '.sh') {
            $okHead = (substr($plain, 0, 2) === '#!');
        } else {
            $okHead = (substr($plain, 0, 4) === "\x7fELF");
        }
        if ($okHead) {
            list($ok, ) = vault_seal_named($f, $plain);
            if ($ok) $migrated[] = $f;
        } else {
            @unlink($legacy);
        }
    }
    return $migrated;
}

// ---------------------------------------------------------------- runtime sessions

function session_create(string $token, string $key, string $hwid, string $ip, int $ttl = LOOPIX_SESSION_TTL): void {
    if (!preg_match('/^[a-f0-9]{8}$/', $token)) return;
    try {
        $now = time();
        db()->prepare('DELETE FROM sessions WHERE expires_at < ?')->execute([$now]);
        $st = db()->prepare('INSERT OR REPLACE INTO sessions (token, key_code, hwid, ip, created_at, expires_at) VALUES (?, ?, ?, ?, ?, ?)');
        $st->execute([$token, $key, $hwid, $ip, $now, $now + $ttl]);
    } catch (Throwable $e) {
    }
}

function session_verify(string $token, string $key, string $hwid): bool {
    if (!preg_match('/^[a-f0-9]{8}$/', $token)) return false;
    if ($key === '' || $hwid === '') return false;
    try {
        $st = db()->prepare('SELECT key_code, hwid, expires_at FROM sessions WHERE token = ?');
        $st->execute([$token]);
        $s = $st->fetch();
        if (!$s) return false;
        if ((int)$s['expires_at'] < time()) return false;
        if (!hash_equals((string)$s['key_code'], $key)) return false;
        if (!hash_equals((string)$s['hwid'], $hwid)) return false;
        $ks = db()->prepare('SELECT status, expires_at, hwid FROM keys WHERE key_code = ?');
        $ks->execute([$key]);
        $row = $ks->fetch();
        if (!$row) return false;
        if (($row['status'] ?? '') === 'banned') return false;
        $exp = (int)$row['expires_at'];
        if ($exp > 0 && $exp <= time()) return false;
        if (!hash_equals((string)$row['hwid'], $hwid)) return false;
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

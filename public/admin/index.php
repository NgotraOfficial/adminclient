<?php
// Loopix Client admin panel -- front controller.
// Single dependency-free PHP app: license keys, online updates, maintenance, socials,
// announcements, logs, backups and remote client control.
define('LOOPIX', 1);
require __DIR__ . '/../lib/core.php';
vault_migrate_legacy(); // seal any legacy plaintext runtime files left in the web root
require_once __DIR__ . '/views/_icons.php';
require_once __DIR__ . '/views/login.php';
admin_session_start();

$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/admin/index.php');
$root = rtrim(str_replace('\\', '/', dirname(dirname($scriptName))), '/');
if ($root === '/') $root = '';
$self = $root . '/admin/';

$allowedPages = ['dashboard', 'keys', 'updates', 'maintenance', 'socials', 'announcements', 'attempts', 'audit', 'backups', 'settings'];
$page = (string)($_GET['p'] ?? 'dashboard');
if (!in_array($page, $allowedPages, true)) $page = 'dashboard';

$loginError = '';

// ------------------------------------------------------------------ small helpers

function flash_push(string $type, string $msg): void {
    $_SESSION['flash'][] = [$type, $msg];
}

function pull_flash(): array {
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return is_array($f) ? $f : [];
}

function post_redirect(string $self, string $page): void {
    header('Location: ' . $self . '?p=' . urlencode($page));
    exit;
}

function status_badge(string $status): string {
    $cls = $status === 'active' ? 'ok' : ($status === 'banned' ? 'bad' : 'warn');
    return '<span class="badge ' . $cls . '">' . h(strtoupper($status)) . '</span>';
}

function dt_local_to_ts(string $v): int {
    $v = trim($v);
    if ($v === '') return 0;
    $ts = strtotime(str_replace('T', ' ', $v));
    return ($ts === false || $ts < 0) ? 0 : (int)$ts;
}

function ts_to_dt_local(int $ts): string {
    return $ts > 0 ? date('Y-m-d\TH:i', $ts) : '';
}

/**
 * Validate and seal one uploaded runtime file into storage/vault/<name>.lpv.
 * Returns [status, name, detail] where status is ok | skip | err.
 */
function seal_upload_file(string $tmpName, int $errCode, int $size, bool $uploaded, string $kind, string $name): array {
    if ($errCode === UPLOAD_ERR_NO_FILE) return ['skip', $name, ''];
    if ($errCode !== UPLOAD_ERR_OK) return ['err', $name, 'upload error code ' . $errCode];
    if (!$uploaded) return ['err', $name, 'invalid upload'];
    if ($size < 32 || $size > 32 * 1024 * 1024) return ['err', $name, 'invalid size'];
    if (!in_array($name, vault_files(), true)) return ['err', $name, 'unknown runtime file'];
    $plain = @file_get_contents($tmpName);
    if ($plain === false || strlen($plain) !== $size) return ['err', $name, 'cannot read upload'];
    if ($kind === 'script') {
        if (substr($plain, 0, 2) !== '#!') return ['err', $name, 'not a shell script (missing #!)'];
    } else {
        if (substr($plain, 0, 4) !== "\x7fELF") return ['err', $name, 'not an ELF binary'];
    }
    // Seal with AES-256-GCM into storage/vault/<name>.lpv; the web-root copy (if any) is removed.
    list($ok, $detail) = vault_seal_named($name, $plain);
    if (!$ok) return ['err', $name, $detail];
    return ['ok', $name, $detail . ' sealed'];
}

function upload_one(string $field, string $kind, string $name): array {
    if (empty($_FILES[$field]) || !is_array($_FILES[$field])) return ['skip', ''];
    $f = $_FILES[$field];
    $tmp = (string)($f['tmp_name'] ?? '');
    $r = seal_upload_file(
        $tmp,
        (int)($f['error'] ?? UPLOAD_ERR_NO_FILE),
        (int)($f['size'] ?? 0),
        $tmp !== '' && is_uploaded_file($tmp),
        $kind,
        $name
    );
    return [$r[0], $r[2]];
}

/**
 * Bulk picker: <input type="file" name="file_bulk[]" multiple>. Files are matched by
 * basename to the runtime allow-list so all artifacts can be selected in one dialog.
 * Returns list of [status, name, detail].
 */
function upload_bulk(string $field): array {
    $out = [];
    if (empty($_FILES[$field]) || !is_array($_FILES[$field])) return $out;
    $f = $_FILES[$field];
    $names = is_array($f['name'] ?? null) ? $f['name'] : [];
    $tmps = is_array($f['tmp_name'] ?? null) ? $f['tmp_name'] : [];
    $errs = is_array($f['error'] ?? null) ? $f['error'] : [];
    $sizes = is_array($f['size'] ?? null) ? $f['size'] : [];
    $map = [
        'lpxctl' => ['lpxctl', 'elf'],
        'netd_helper' => ['netd_helper', 'elf'],
        'msm_dma.ko' => ['msm_dma.ko', 'elf'],
        'loopixclient.sh' => ['loopixClient.sh', 'script'],
    ];
    foreach ($names as $i => $orig) {
        $errCode = (int)($errs[$i] ?? UPLOAD_ERR_NO_FILE);
        if ($errCode === UPLOAD_ERR_NO_FILE) continue;
        $base = basename(str_replace('\\', '/', (string)$orig));
        $key = strtolower($base);
        if ($base === '' || !isset($map[$key])) {
            $out[] = ['err', $base !== '' ? $base : 'file', 'unknown filename (expected lpxctl, netd_helper, msm_dma.ko or loopixClient.sh)'];
            continue;
        }
        list($name, $kind) = $map[$key];
        $tmp = (string)($tmps[$i] ?? '');
        $r = seal_upload_file(
            $tmp,
            $errCode,
            (int)($sizes[$i] ?? 0),
            $tmp !== '' && is_uploaded_file($tmp),
            $kind,
            $name
        );
        $out[] = $r;
    }
    return $out;
}

function release_norm_version(string $v): string {
    $v = preg_replace('/[^A-Za-z0-9._+-]/', '', trim($v));
    return substr((string)$v, 0, 48);
}

/** Parse a Free Fire version list (lines / commas / spaces) into unique versions. */
function release_parse_ff(string $raw): array {
    $out = [];
    foreach (preg_split('/[\s,;]+/', $raw) ?: [] as $fv) {
        $fv = release_norm_version($fv);
        if ($fv !== '') $out[] = $fv;
    }
    return array_values(array_unique(array_slice($out, 0, 100)));
}

function backup_create_snapshot(): array {
    if (!is_dir(LOOPIX_BACKUP_DIR)) @mkdir(LOOPIX_BACKUP_DIR, 0750, true);
    $ht = LOOPIX_BACKUP_DIR . '/.htaccess';
    if (!is_file($ht)) @file_put_contents($ht, "Require all denied\n");
    $stamp = date('Ymd-His');
    $name = 'loopix-' . $stamp . '.sqlite';
    $dest = LOOPIX_BACKUP_DIR . '/' . $name;
    $n = 1;
    while (file_exists($dest)) { $name = 'loopix-' . $stamp . '-' . $n . '.sqlite'; $dest = LOOPIX_BACKUP_DIR . '/' . $name; $n++; }
    $ok = false;
    try {
        $pdo = db();
        $pdo->exec('VACUUM INTO ' . $pdo->quote($dest));
        $ok = is_file($dest) && filesize($dest) > 0;
    } catch (Throwable $e) {
        $ok = false;
    }
    if (!$ok) {
        try { db()->exec('PRAGMA wal_checkpoint(TRUNCATE)'); } catch (Throwable $e) {}
        $ok = @copy(LOOPIX_DB, $dest) && is_file($dest) && filesize($dest) > 0;
    }
    if (!$ok) { @unlink($dest); return [false, 'Backup failed: could not create a database snapshot.'];
    }
    @chmod($dest, 0640);
    return [true, $name];
}

function backup_path(string $name): ?string {
    if (!preg_match('/^loopix-[0-9]{8}-[0-9]{6}(-[0-9]+)?\.sqlite$/', $name)) return null;
    $p = realpath(LOOPIX_BACKUP_DIR . '/' . $name);
    $dir = realpath(LOOPIX_BACKUP_DIR);
    if ($p === false || $dir === false || strpos($p, $dir . DIRECTORY_SEPARATOR) !== 0 || !is_file($p)) return null;
    return $p;
}

// ------------------------------------------------------------------ unauthenticated: setup / login

if (admin_setup_needed()) {
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['act'] ?? '') === 'setup') {
        csrf_check();
        $p1 = (string)($_POST['password'] ?? '');
        $p2 = (string)($_POST['password2'] ?? '');
        if (strlen($p1) < 8) {
            $loginError = 'Password must be at least 8 characters.';
        } elseif ($p1 !== $p2) {
            $loginError = 'Passwords do not match.';
        } else {
            setting_set('admin_hash', password_hash($p1, PASSWORD_DEFAULT));
            setting_set('installed_at', (string)time());
            $_SESSION['admin_ok'] = true;
            $_SESSION['admin_at'] = time();
            audit_log('admin_setup', 'password hash created');
            flash_push('ok', 'Admin panel initialized. Generate your first license keys.');
            post_redirect($self, 'dashboard');
        }
    }
    render_auth_page('Create admin password', 'setup', $loginError, $root, $self);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['act'] ?? '') === 'login') {
    csrf_check();
    $pw = (string)($_POST['password'] ?? '');
    $hash = setting_get('admin_hash', '');
    $waitKey = 'login_fail_' . substr(hash('sha256', client_ip()), 0, 16);
    $fails = (int)setting_get($waitKey, '0');
    $last = (int)setting_get($waitKey . '_t', '0');
    if ($fails >= 6 && time() - $last < 300) {
        $loginError = 'Too many failed logins. Wait 5 minutes.';
    } elseif ($hash !== '' && password_verify($pw, $hash)) {
        setting_set($waitKey, '0');
        $_SESSION['admin_ok'] = true;
        $_SESSION['admin_at'] = time();
        session_regenerate_id(true);
        audit_log('admin_login', 'password login');
        header('Location: ' . $self);
        exit;
    } else {
        setting_set($waitKey, (string)($fails + 1));
        setting_set($waitKey . '_t', (string)time());
        audit_log('admin_login_fail', 'wrong password');
        $loginError = 'Wrong password.';
    }
}

if (!admin_logged_in()) {
    render_auth_page('Admin login', 'login', $loginError, $root, $self);
    exit;
}

// ------------------------------------------------------------------ cookie-authenticated downloads / exports (GET + CSRF token)

if ($page === 'backups' && isset($_GET['download'])) {
    csrf_query_check();
    $p = backup_path((string)$_GET['download']);
    if ($p === null) { http_response_code(404); exit('Backup not found'); }
    $name = basename($p);
    audit_log('backup_download', $name);
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('Content-Length: ' . filesize($p));
    header('Cache-Control: no-store');
    readfile($p);
    exit;
}

if ($page === 'keys' && ($_GET['export'] ?? '') === 'csv') {
    csrf_query_check();
    $rows = db()->query('SELECT * FROM keys ORDER BY id DESC')->fetchAll();
    audit_log('keys_export', count($rows) . ' rows');
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="loopix-keys-' . date('Ymd-His') . '.csv"');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['id', 'key_code', 'plan', 'status', 'note', 'hwid', 'ip', 'last_ip', 'expires_at', 'created_at', 'activated_at', 'last_seen', 'uses']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['id'], $r['key_code'], $r['plan'], key_status($r), $r['note'], $r['hwid'], $r['ip'], $r['last_ip'],
            (int)$r['expires_at'] > 0 ? date('Y-m-d H:i', (int)$r['expires_at']) : 'lifetime',
            (int)$r['created_at'] > 0 ? date('Y-m-d H:i', (int)$r['created_at']) : '',
            (int)$r['activated_at'] > 0 ? date('Y-m-d H:i', (int)$r['activated_at']) : '',
            (int)$r['last_seen'] > 0 ? date('Y-m-d H:i', (int)$r['last_seen']) : '',
            (int)$r['uses'],
        ]);
    }
    fclose($out);
    exit;
}

// ------------------------------------------------------------------ authenticated POST actions

$generatedKeys = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $act = (string)($_POST['act'] ?? '');
    $redirectPage = (string)($_POST['page'] ?? $page);
    if (!in_array($redirectPage, $allowedPages, true)) $redirectPage = 'dashboard';

    if ($act === 'logout') {
        audit_log('admin_logout', 'session ended');
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        header('Location: ' . $self);
        exit;
    }

    if ($act === 'gen') {
        $count = max(1, min(200, (int)($_POST['count'] ?? 1)));
        $plan = trim((string)($_POST['plan'] ?? 'standard'));
        if ($plan === '') $plan = 'standard';
        $plan = substr(preg_replace('/[^A-Za-z0-9 _-]/', '', $plan), 0, 32);
        $dur = (string)($_POST['duration'] ?? '30');
        $days = (int)$dur;
        if ($dur === 'custom') $days = (int)($_POST['custom_days'] ?? 30);
        $days = max(0, min(36500, $days));
        $note = substr(trim((string)($_POST['note'] ?? '')), 0, 120);
        $expires = $days > 0 ? time() + $days * 86400 : 0;
        $now = time();
        $made = 0;
        $st = db()->prepare('INSERT OR IGNORE INTO keys (key_code, plan, note, status, expires_at, created_at) VALUES (?, ?, ?, \'active\', ?, ?)');
        for ($i = 0; $i < $count; $i++) {
            $code = generate_key_code();
            $st->execute([$code, $plan, $note, $expires, $now]);
            if ($st->rowCount() > 0) {
                $made++;
                if ($count <= 80) $generatedKeys[] = $code;
            }
        }
        $_SESSION['generated'] = $generatedKeys;
        audit_log('keys_generate', $made . ' x ' . $plan . ' / ' . ($days > 0 ? $days . 'd' : 'lifetime') . ($note !== '' ? ' / ' . $note : ''));
        flash_push('ok', 'Generated ' . $made . ' key' . ($made === 1 ? '' : 's') . ' (' . $plan . ', '
            . ($days > 0 ? $days . ' days' : 'lifetime') . ').');
        post_redirect($self, 'keys');
    }

    if ($act === 'key_op') {
        $id = (int)($_POST['id'] ?? 0);
        $op = (string)($_POST['op'] ?? '');
        $st = db()->prepare('SELECT * FROM keys WHERE id = ?');
        $st->execute([$id]);
        $row = $st->fetch();
        if (!$row) {
            flash_push('err', 'Key not found.');
        } else {
            switch ($op) {
                case 'ban':
                    db()->prepare('UPDATE keys SET status = \'banned\' WHERE id = ?')->execute([$id]);
                    audit_log('key_ban', $row['key_code']);
                    flash_push('ok', 'Banned ' . $row['key_code']);
                    break;
                case 'unban':
                    db()->prepare('UPDATE keys SET status = \'active\' WHERE id = ?')->execute([$id]);
                    audit_log('key_unban', $row['key_code']);
                    flash_push('ok', 'Unbanned ' . $row['key_code']);
                    break;
                case 'unbind':
                    db()->prepare('UPDATE keys SET hwid = \'\', ip = \'\', last_ip = \'\' WHERE id = ?')->execute([$id]);
                    audit_log('key_unbind', $row['key_code']);
                    flash_push('ok', 'Reset HWID + IP binding for ' . $row['key_code']);
                    break;
                case 'unbind_ip':
                    db()->prepare('UPDATE keys SET ip = \'\', last_ip = \'\' WHERE id = ?')->execute([$id]);
                    audit_log('key_unbind_ip', $row['key_code']);
                    flash_push('ok', 'Reset IP binding for ' . $row['key_code']);
                    break;
                case 'delete':
                    db()->prepare('DELETE FROM keys WHERE id = ?')->execute([$id]);
                    audit_log('key_delete', $row['key_code']);
                    flash_push('ok', 'Deleted ' . $row['key_code']);
                    break;
                case 'extend':
                    $add = max(1, min(3650, (int)($_POST['days'] ?? 30)));
                    $base = max(time(), (int)$row['expires_at']);
                    $newExp = $base + $add * 86400;
                    db()->prepare('UPDATE keys SET expires_at = ?, status = CASE WHEN status = \'banned\' THEN status ELSE \'active\' END WHERE id = ?')
                        ->execute([$newExp, $id]);
                    audit_log('key_extend', $row['key_code'] . ' +' . $add . 'd');
                    flash_push('ok', 'Extended ' . $row['key_code'] . ' by ' . $add . ' days (until ' . fmt_expiry($newExp) . ')');
                    break;
                case 'note':
                    $note = substr(trim((string)($_POST['note'] ?? '')), 0, 120);
                    db()->prepare('UPDATE keys SET note = ? WHERE id = ?')->execute([$note, $id]);
                    audit_log('key_note', $row['key_code']);
                    flash_push('ok', 'Note updated.');
                    break;
            }
        }
        post_redirect($self, 'keys');
    }

    if ($act === 'publish') {
        $ver = release_norm_version((string)($_POST['version'] ?? ''));
        $changelog = substr(trim((string)($_POST['changelog'] ?? '')), 0, 1000);
        $ffList = release_parse_ff((string)($_POST['ff_versions'] ?? ''));
        $done = [];
        $errs = [];
        if ($ver === '') {
            flash_push('err', 'Loader version is required.');
            post_redirect($self, 'updates');
        }
        if (!$ffList) {
            flash_push('err', 'Add at least one supported Free Fire version.');
            post_redirect($self, 'updates');
        }
        if (release_write_files($ver, implode(', ', $ffList))) {
            $done[] = 'version -> ' . $ver;
            $done[] = 'Free Fire versions -> ' . implode(', ', array_slice($ffList, 0, 6))
                    . (count($ffList) > 6 ? ' +' . (count($ffList) - 6) : '');
        } else {
            $errs[] = 'cannot write loopix.version / loopix.ffversions';
        }
        $map = [
            'file_ctl' => ['lpxctl', 'elf'],
            'file_script' => ['loopixClient.sh', 'script'],
            'file_daemon' => ['netd_helper', 'elf'],
            'file_driver' => ['msm_dma.ko', 'elf'],
        ];
        $sealedNow = [];
        foreach ($map as $field => list($name, $kind)) {
            list($status, $detail) = upload_one($field, $kind, $name);
            if ($status === 'ok') {
                $done[] = $name . ' (' . $detail . ')';
                $sealedNow[$name] = true;
            } elseif ($status === 'err') {
                $errs[] = $name . ': ' . $detail;
            }
        }
        // Bulk multi-select picker: upload all runtime files in one go (matched by filename).
        foreach (upload_bulk('file_bulk') as $b) {
            list($status, $name, $detail) = $b;
            if ($status === 'ok') {
                if (isset($sealedNow[$name])) continue; // individual field already sealed it
                $done[] = $name . ' (' . $detail . ')';
                $sealedNow[$name] = true;
            } elseif ($status === 'err') {
                $errs[] = $name . ': ' . $detail;
            }
        }
        if ($done) {
            $snap = release_files_snapshot();
            $now = time();
            db()->exec('UPDATE releases SET live = 0');
            $rels = db()->prepare('INSERT INTO releases (version, ff_versions, changelog, files_json, created_at, updated_at, status, live) VALUES (?, ?, ?, ?, ?, ?, \'active\', 1)');
            $rels->execute([
                $ver,
                implode(', ', $ffList),
                $changelog,
                json_encode($snap, JSON_UNESCAPED_SLASHES),
                $now,
                $now,
            ]);
            audit_log('update_publish', 'v' . $ver . ' ' . implode('; ', $done));
            flash_push('ok', 'Published live: ' . implode(', ', $done));
        }
        if ($errs) flash_push('err', 'Upload issues: ' . implode('; ', $errs));
        if (!$done && !$errs) flash_push('err', 'Nothing to publish: set a version or choose a file.');
        post_redirect($self, 'updates');
    }

    if ($act === 'release_save') {
        $id = max(0, (int)($_POST['id'] ?? 0));
        $ver = release_norm_version((string)($_POST['version'] ?? ''));
        $ffList = release_parse_ff((string)($_POST['ff_versions'] ?? ''));
        $changelog = substr(trim((string)($_POST['changelog'] ?? '')), 0, 1000);
        $makeLive = !empty($_POST['make_live']);
        if ($ver === '') {
            flash_push('err', 'Release version is required.');
            post_redirect($self, 'updates');
        }
        if (!$ffList) {
            flash_push('err', 'Add at least one supported Free Fire version.');
            post_redirect($self, 'updates');
        }
        $ffCsv = implode(', ', $ffList);
        $now = time();
        if ($id > 0) {
            $st = db()->prepare('SELECT * FROM releases WHERE id = ?');
            $st->execute([$id]);
            $row = $st->fetch();
            if (!$row) {
                flash_push('err', 'Release not found.');
                post_redirect($self, 'updates');
            }
            $wasLive = (int)$row['live'] === 1;
            $status = $wasLive ? 'active' : (($row['status'] ?? 'active') === 'paused' ? 'paused' : 'active');
            if ($makeLive) $status = 'active';
            db()->prepare('UPDATE releases SET version = ?, ff_versions = ?, changelog = ?, updated_at = ?, status = ? WHERE id = ?')
                ->execute([$ver, $ffCsv, $changelog, $now, $status, $id]);
            if ($makeLive) {
                $ok = release_set_live($id);
                flash_push($ok ? 'ok' : 'err', $ok ? 'Saved v' . $ver . ' and set it live.' : 'Saved, but could not write loopix.version / loopix.ffversions.');
            } elseif ($wasLive) {
                $ok = release_write_files($ver, $ffCsv);
                flash_push($ok ? 'ok' : 'err', $ok ? 'Saved live release v' . $ver . ' (served immediately).' : 'Saved, but could not write loopix.version / loopix.ffversions.');
            } else {
                flash_push('ok', 'Saved release v' . $ver . '.');
            }
            audit_log('release_edit', '#' . $id . ' v' . $ver . ($makeLive ? ' (live)' : ''));
        } else {
            db()->prepare('INSERT INTO releases (version, ff_versions, changelog, files_json, created_at, updated_at, status, live) VALUES (?, ?, ?, ?, ?, ?, \'active\', 0)')
                ->execute([$ver, $ffCsv, $changelog, json_encode(release_files_snapshot(), JSON_UNESCAPED_SLASHES), $now, $now]);
            $newId = (int)db()->lastInsertId();
            if ($makeLive) {
                $ok = release_set_live($newId);
                flash_push($ok ? 'ok' : 'err', $ok ? 'Added release v' . $ver . ' and set it live.' : 'Added release, but could not write loopix.version / loopix.ffversions.');
            } else {
                flash_push('ok', 'Added release v' . $ver . ' (not live).');
            }
            audit_log('release_add', '#' . $newId . ' v' . $ver . ($makeLive ? ' (live)' : ''));
        }
        post_redirect($self, 'updates');
    }

    if ($act === 'release_op') {
        $id = (int)($_POST['id'] ?? 0);
        $op = (string)($_POST['op'] ?? '');
        $st = db()->prepare('SELECT * FROM releases WHERE id = ?');
        $st->execute([$id]);
        $row = $st->fetch();
        if (!$row) {
            flash_push('err', 'Release not found.');
            post_redirect($self, 'updates');
        }
        $ver = (string)$row['version'];
        $wasLive = (int)$row['live'] === 1;
        $now = time();
        switch ($op) {
            case 'make_live':
                $ok = release_set_live($id);
                audit_log('release_live', '#' . $id . ' v' . $ver);
                flash_push($ok ? 'ok' : 'err', $ok ? 'v' . $ver . ' is now live (loopix.version + loopix.ffversions updated).' : 'Could not write loopix.version / loopix.ffversions.');
                break;
            case 'pause':
                if (($row['status'] ?? 'active') === 'paused') {
                    flash_push('err', 'v' . $ver . ' is already paused.');
                    break;
                }
                db()->prepare("UPDATE releases SET status = 'paused', live = 0, updated_at = ? WHERE id = ?")->execute([$now, $id]);
                if ($wasLive) {
                    $msg = release_promote_after($id);
                    flash_push('ok', 'Paused v' . $ver . ' — ' . $msg . '.');
                    audit_log('release_pause', '#' . $id . ' v' . $ver . ' (was live)');
                } else {
                    flash_push('ok', 'Paused v' . $ver . '.');
                    audit_log('release_pause', '#' . $id . ' v' . $ver);
                }
                break;
            case 'resume':
                if (($row['status'] ?? 'active') !== 'paused') {
                    flash_push('err', 'v' . $ver . ' is already active.');
                    break;
                }
                db()->prepare("UPDATE releases SET status = 'active', updated_at = ? WHERE id = ?")->execute([$now, $id]);
                $liveId = (int)db()->query('SELECT id FROM releases WHERE live = 1 LIMIT 1')->fetchColumn();
                if ($liveId <= 0) {
                    release_set_live($id);
                    flash_push('ok', 'Resumed v' . $ver . ' and set it live.');
                } else {
                    flash_push('ok', 'Resumed v' . $ver . ' (available, not live).');
                }
                audit_log('release_resume', '#' . $id . ' v' . $ver);
                break;
            case 'delete':
                db()->prepare('DELETE FROM releases WHERE id = ?')->execute([$id]);
                if ($wasLive) {
                    $msg = release_promote_after($id);
                    flash_push('ok', 'Deleted release v' . $ver . ' — ' . $msg . '.');
                } else {
                    flash_push('ok', 'Deleted release v' . $ver . ' (runtime files untouched).');
                }
                audit_log('release_delete', '#' . $id . ' v' . $ver . ($wasLive ? ' (was live)' : ''));
                break;
            default:
                flash_push('err', 'Unknown release action.');
                break;
        }
        post_redirect($self, 'updates');
    }

    if ($act === 'save_maintenance') {
        $lm = !empty($_POST['loader_maint']);
        $cm = !empty($_POST['cheat_maint']);
        setting_set('maintenance', $lm ? '1' : '0');
        $lmsg = trim((string)($_POST['maintenance_msg'] ?? ''));
        if ($lmsg !== '') setting_set('maintenance_msg', substr($lmsg, 0, 240));
        setting_set('maintenance_until', (string)dt_local_to_ts((string)($_POST['maintenance_until'] ?? '')));
        setting_set('cheat_maintenance', $cm ? '1' : '0');
        $cmsg = trim((string)($_POST['cheat_msg'] ?? ''));
        if ($cmsg !== '') setting_set('cheat_msg', substr($cmsg, 0, 240));
        setting_set('cheat_until', (string)dt_local_to_ts((string)($_POST['cheat_until'] ?? '')));
        audit_log('maintenance_save', 'loader=' . ($lm ? 'ON' : 'OFF') . ' cheat=' . ($cm ? 'ON' : 'OFF'));
        flash_push('ok', 'Maintenance settings saved.');
        post_redirect($self, 'maintenance');
    }

    if ($act === 'save_socials') {
        $labels = $_POST['s_label'] ?? [];
        $handles = $_POST['s_handle'] ?? [];
        $urls = $_POST['s_url'] ?? [];
        $icons = $_POST['s_icon'] ?? [];
        $enabled = $_POST['s_enabled'] ?? [];
        $rows = [];
        if (is_array($labels)) {
            foreach ($labels as $i => $lbl) {
                $rows[] = [
                    'label' => (string)$lbl,
                    'handle' => (string)($handles[$i] ?? ''),
                    'url' => (string)($urls[$i] ?? ''),
                    'icon' => (string)($icons[$i] ?? 'custom'),
                    'enabled' => (string)($enabled[$i] ?? '0') === '1',
                ];
            }
        }
        $saved = socials_save($rows);
        audit_log('socials_save', count($saved) . ' links');
        flash_push('ok', 'Saved ' . count($saved) . ' social link' . (count($saved) === 1 ? '' : 's') . '. '
            . 'The first 3 enabled links appear in the in-game Profile menu.');
        post_redirect($self, 'socials');
    }

    if ($act === 'reset_socials') {
        socials_save(social_defaults());
        audit_log('socials_reset', 'default links restored');
        flash_push('ok', 'Social links reset to defaults.');
        post_redirect($self, 'socials');
    }

    if ($act === 'save_announcement') {
        $enabled = !empty($_POST['ann_enabled']);
        $title = substr(trim((string)($_POST['ann_title'] ?? '')), 0, 80);
        $message = substr(trim((string)($_POST['ann_message'] ?? '')), 0, 400);
        $level = (string)($_POST['ann_level'] ?? 'info');
        if (!in_array($level, ['info', 'success', 'warning'], true)) $level = 'info';
        $until = dt_local_to_ts((string)($_POST['ann_until'] ?? ''));
        if ($enabled && $title === '' && $message === '') {
            flash_push('err', 'Add a title or message before enabling the announcement.');
            post_redirect($self, 'announcements');
        }
        $ann = ['enabled' => $enabled, 'title' => $title, 'message' => $message, 'level' => $level, 'until' => $until];
        setting_set('announcement', json_encode($ann, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        audit_log('announcement_save', ($enabled ? 'ON' : 'OFF') . ' ' . $title);
        flash_push('ok', 'Announcement saved.');
        post_redirect($self, 'announcements');
    }

    if ($act === 'save_settings') {
        setting_set('strict_ip', !empty($_POST['strict_ip']) ? '1' : '0');
        $rl = max(5, min(500, (int)($_POST['rate_limit_max'] ?? 40)));
        setting_set('rate_limit_max', (string)$rl);
        $np = (string)($_POST['new_password'] ?? '');
        if ($np !== '') {
            $np2 = (string)($_POST['new_password2'] ?? '');
            if (strlen($np) < 8) {
                flash_push('err', 'New password must be at least 8 characters.');
                post_redirect($self, 'settings');
            }
            if ($np !== $np2) {
                flash_push('err', 'New passwords do not match.');
                post_redirect($self, 'settings');
            }
            setting_set('admin_hash', password_hash($np, PASSWORD_DEFAULT));
            audit_log('admin_password_change', 'password updated');
            flash_push('ok', 'Settings saved; admin password changed.');
        } else {
            audit_log('settings_save', 'strict_ip=' . (!empty($_POST['strict_ip']) ? '1' : '0') . ' rate=' . $rl);
            flash_push('ok', 'Settings saved.');
        }
        post_redirect($self, 'settings');
    }

    if ($act === 'backup_create') {
        list($ok, $detail) = backup_create_snapshot();
        if ($ok) {
            audit_log('backup_create', $detail);
            flash_push('ok', 'Backup created: ' . $detail);
        } else {
            flash_push('err', $detail);
        }
        post_redirect($self, 'backups');
    }

    if ($act === 'backup_delete') {
        $name = (string)($_POST['name'] ?? '');
        $p = backup_path($name);
        if ($p === null) {
            flash_push('err', 'Backup not found.');
        } elseif (@unlink($p)) {
            audit_log('backup_delete', $name);
            flash_push('ok', 'Deleted backup ' . $name);
        } else {
            flash_push('err', 'Could not delete backup.');
        }
        post_redirect($self, 'backups');
    }

    if ($act === 'attempts_clear') {
        $n = db()->exec('DELETE FROM attempts');
        audit_log('attempts_clear', (int)$n . ' rows removed');
        flash_push('ok', 'Cleared ' . (int)$n . ' login attempts.');
        post_redirect($self, 'attempts');
    }

    post_redirect($self, $redirectPage);
}

if (!empty($_SESSION['generated'])) {
    $generatedKeys = $_SESSION['generated'];
    unset($_SESSION['generated']);
}
$flashes = pull_flash();

// ------------------------------------------------------------------ data for views

$now = time();
$stats = [
    'total' => 0, 'active' => 0, 'banned' => 0, 'expired' => 0, 'bound' => 0,
    'online' => 0, 'expiring' => 0, 'unused' => 0,
];
foreach (db()->query('SELECT status, expires_at, hwid, last_seen FROM keys') as $r) {
    $stats['total']++;
    $st = key_status($r);
    if ($st === 'banned') $stats['banned']++;
    elseif ($st === 'expired') $stats['expired']++;
    else {
        $stats['active']++;
        $exp = (int)$r['expires_at'];
        if ($exp > 0 && $exp <= $now + 7 * 86400) $stats['expiring']++;
    }
    if ($r['hwid'] !== '') $stats['bound']++; else $stats['unused']++;
    if ((int)$r['last_seen'] > $now - 86400) $stats['online']++;
}

// 14-day auth chart
$days = [];
for ($i = 13; $i >= 0; $i--) {
    $ts = strtotime("-$i days");
    $key = date('Y-m-d', $ts);
    $days[$key] = ['label' => date('M j', $ts), 'ok' => 0, 'fail' => 0];
}
try {
    $st = db()->query("SELECT date(ts, 'unixepoch', 'localtime') d,
        SUM(CASE WHEN ok = 1 THEN 1 ELSE 0 END) ok_n,
        SUM(CASE WHEN ok = 0 THEN 1 ELSE 0 END) fail_n
        FROM attempts WHERE ts >= " . ($now - 14 * 86400) . " GROUP BY d");
    foreach ($st as $r) {
        if (isset($days[$r['d']])) {
            $days[$r['d']]['ok'] = (int)$r['ok_n'];
            $days[$r['d']]['fail'] = (int)$r['fail_n'];
        }
    }
} catch (Throwable $e) {}
$chartMax = 1;
$chartTotalOk = 0;
$chartTotalFail = 0;
foreach ($days as $d) {
    $chartMax = max($chartMax, $d['ok'] + $d['fail']);
    $chartTotalOk += $d['ok'];
    $chartTotalFail += $d['fail'];
}

$q = trim((string)($_GET['q'] ?? ''));
$fstatus = (string)($_GET['st'] ?? '');
$keys = [];
if ($page === 'keys') {
    $sql = 'SELECT * FROM keys WHERE 1=1';
    $args = [];
    if ($q !== '') {
        $sql .= ' AND (key_code LIKE ? OR note LIKE ? OR hwid LIKE ? OR ip LIKE ? OR plan LIKE ?)';
        $like = '%' . $q . '%';
        array_push($args, $like, $like, $like, $like, $like);
    }
    if ($fstatus === 'active') $sql .= ' AND status != \'banned\' AND (expires_at = 0 OR expires_at > ' . $now . ')';
    elseif ($fstatus === 'banned') $sql .= ' AND status = \'banned\'';
    elseif ($fstatus === 'expired') $sql .= ' AND status != \'banned\' AND expires_at > 0 AND expires_at <= ' . $now;
    elseif ($fstatus === 'unused') $sql .= ' AND hwid = \'\'';
    elseif ($fstatus === 'bound') $sql .= ' AND hwid != \'\'';
    $sql .= ' ORDER BY id DESC LIMIT 400';
    $st = db()->prepare($sql);
    $st->execute($args);
    $keys = $st->fetchAll();
}

$ast = (string)($_GET['ast'] ?? '');
$attempts = [];
try {
    if ($page === 'attempts') {
        $sql = 'SELECT * FROM attempts';
        if ($ast === 'ok') $sql .= ' WHERE ok = 1';
        elseif ($ast === 'fail') $sql .= ' WHERE ok = 0';
        $sql .= ' ORDER BY id DESC LIMIT 200';
        $attempts = db()->query($sql)->fetchAll();
    } elseif ($page === 'dashboard') {
        $attempts = db()->query('SELECT * FROM attempts ORDER BY id DESC LIMIT 8')->fetchAll();
    }
} catch (Throwable $e) {}

$auditRows = [];
if ($page === 'audit') {
    try { $auditRows = db()->query('SELECT * FROM audit_log ORDER BY id DESC LIMIT 150')->fetchAll(); } catch (Throwable $e) {}
}

$releases = [];
$liveRelease = null;
try {
    $releases = db()->query('SELECT * FROM releases ORDER BY id DESC LIMIT 50')->fetchAll();
    $lr = db()->query('SELECT * FROM releases WHERE live = 1 ORDER BY id DESC LIMIT 1')->fetch();
    $liveRelease = is_array($lr) ? $lr : null;
} catch (Throwable $e) {}

$curVer = trim((string)@file_get_contents(LOOPIX_UPLOAD_DIR . '/loopix.version'));
$ffVersions = ff_supported_versions();
$ffCur = implode(', ', $ffVersions);
// Runtime artifacts live sealed (AES-256-GCM) in storage/vault; metadata comes from the vault.
$upFiles = [];
$vaultMeta = vault_meta();
foreach (vault_files() as $f) {
    $m = $vaultMeta[$f] ?? null;
    $upFiles[$f] = (is_array($m) && (int)$m['sealed_size'] > 0) ? [
        'size' => (int)$m['sealed_size'],
        'mtime' => (int)$m['updated_at'],
        'sha' => (string)$m['sha256'],
        'sealed' => true,
    ] : null;
}
$ffPath = LOOPIX_UPLOAD_DIR . '/loopix.ffversions';
$upFiles['loopix.ffversions'] = is_file($ffPath) ? [
    'size' => filesize($ffPath), 'mtime' => filemtime($ffPath), 'sha' => hash_file('sha256', $ffPath),
] : null;

$strictIp = setting_bool('strict_ip', true);
$rateLimitMax = rate_limit_max();
$maintenance = setting_bool('maintenance', false);
$maintenanceActive = loader_maintenance_active();
$maintenanceUntil = setting_int('maintenance_until', 0);
$maintenanceMsg = setting_get('maintenance_msg', 'Server is under maintenance. Try again shortly.');
$cheatMaint = setting_bool('cheat_maintenance', false);
$cheatActive = cheat_maintenance_active();
$cheatUntil = setting_int('cheat_until', 0);
$cheatMsg = setting_get('cheat_msg', 'Cheat menu is under maintenance. Try again shortly.');
$socials = socials_get();
$iconChoices = social_icons();
$announcement = announcement_get();
$announcementActive = announcement_active();

$backups = [];
if (is_dir(LOOPIX_BACKUP_DIR)) {
    foreach (glob(LOOPIX_BACKUP_DIR . '/loopix-*.sqlite') ?: [] as $bp) {
        $backups[] = ['name' => basename($bp), 'size' => filesize($bp), 'mtime' => filemtime($bp)];
    }
    usort($backups, function ($a, $b) { return $b['mtime'] <=> $a['mtime']; });
}
$dbSize = is_file(LOOPIX_DB) ? filesize(LOOPIX_DB) : 0;
$walPath = LOOPIX_DB . '-wal';
if (is_file($walPath)) $dbSize += filesize($walPath);
$installedAt = (int)setting_get('installed_at', '0');
$hasHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
$serverSoftware = (string)($_SERVER['SERVER_SOFTWARE'] ?? 'PHP built-in / CLI');

$pageTitles = [
    'dashboard' => ['Dashboard', 'License server, online updates and live client control at a glance.'],
    'keys' => ['License Keys', 'Generate keys, bind or release devices, extend, ban and export.'],
    'updates' => ['Online Updates', 'Manage releases, switch the live version, pause updates and upload sealed runtime files.'],
    'maintenance' => ['Maintenance', 'Two independent kill switches: loader/login maintenance and cheat menu maintenance.'],
    'socials' => ['Social Links', 'Links published to the loader and shown in the in-game Profile menu.'],
    'announcements' => ['Announcements', 'Global notice delivered to loaders through the public remote config.'],
    'attempts' => ['Login Attempts', 'Recent authentication calls to /api/auth.php.'],
    'audit' => ['Activity Log', 'Admin actions recorded by the panel (who, what, when, from where).'],
    'backups' => ['Backups & Health', 'Database snapshots, downloads and server health checks.'],
    'settings' => ['Settings', 'License policy, rate limits, admin password and API endpoints.'],
];
list($pageTitle, $pageLead) = $pageTitles[$page];

// ------------------------------------------------------------------ render

require __DIR__ . '/views/layout_top.php';
require __DIR__ . '/views/' . $page . '.php';
require __DIR__ . '/views/layout_bottom.php';

<?php
// Loopix Client runtime vault CLI -- seal plaintext runtime artifacts into the encrypted vault
// (storage/vault/<name>.lpv, AES-256-GCM / LPX1) and remove any plaintext copy from the web root.
//
// Usage (run as the deploy user / root from anywhere):
//   php seal_cli.php seal    <webroot> <name> <plain-src>
//   php seal_cli.php migrate <webroot>
//   php seal_cli.php list    <webroot>
//
// <name> must be one of: lpxctl, loopixClient.sh, netd_helper, msm_dma.ko
// Scripts must start with "#!"; binaries must start with the ELF magic "\x7fELF".
// Exit codes: 0 ok, 1 error.

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only\n");
}

$argvv = $argv ?? [];
array_shift($argvv);
$cmd = (string)(array_shift($argvv) ?? '');
$webroot = rtrim((string)(array_shift($argvv) ?? ''), "/\\");

function cli_die(string $msg, int $code = 1): void {
    fwrite(STDERR, "seal_cli: " . $msg . "\n");
    exit($code);
}

if ($webroot === '' || !is_file($webroot . '/lib/core.php') || !is_file($webroot . '/lib/vault.php')) {
    cli_die("usage: php seal_cli.php <seal|migrate|list> <webroot> [name] [src]  (webroot must contain lib/core.php)");
}
define('LOOPIX', 1);
require $webroot . '/lib/core.php';

function cli_valid_kind(string $name, string $plain): ?string {
    if (!in_array($name, vault_files(), true)) return 'unknown runtime file name';
    $len = strlen($plain);
    if ($len < 32 || $len > 32 * 1024 * 1024) return 'invalid size (' . $len . ' bytes)';
    if (substr($name, -3) === '.sh') {
        if (substr($plain, 0, 2) !== '#!') return 'not a shell script (missing #!)';
    } else {
        if (substr($plain, 0, 4) !== "\x7fELF") return 'not an ELF binary';
    }
    return null;
}

if ($cmd === 'seal') {
    $name = (string)(array_shift($argvv) ?? '');
    $src = (string)(array_shift($argvv) ?? '');
    if ($name === '' || $src === '') cli_die('usage: php seal_cli.php seal <webroot> <name> <plain-src>');
    if (!is_file($src)) cli_die("source file not found: $src");
    $plain = @file_get_contents($src);
    if ($plain === false) cli_die("cannot read $src");
    $err = cli_valid_kind($name, $plain);
    if ($err !== null) cli_die("$name: $err");
    list($ok, $detail) = vault_seal_named($name, $plain);
    if (!$ok) cli_die("$name: $detail");
    $legacy = LOOPIX_UPLOAD_DIR . '/' . $name;
    if (is_file($legacy)) @unlink($legacy);
    echo "sealed $name -> " . basename(vault_path($name) ?? '') . " (" . $detail . ", AES-256-GCM LPX1)\n";
    exit(0);
}

if ($cmd === 'migrate') {
    $migrated = vault_migrate_legacy();
    if (!$migrated) { echo "migrate: no legacy plaintext runtime files in web root\n"; exit(0); }
    foreach ($migrated as $m) echo "sealed legacy $m\n";
    exit(0);
}

if ($cmd === 'list') {
    $meta = vault_meta();
    foreach (vault_files() as $f) {
        $m = $meta[$f] ?? null;
        if (is_array($m) && (int)$m['sealed_size'] > 0) {
            echo $f . "\tsealed\t" . (int)$m['sealed_size'] . " bytes\tsha256 " . $m['sha256'] . "\n";
        } else {
            echo $f . "\tmissing\n";
        }
    }
    exit(0);
}

cli_die("unknown command '$cmd' (expected seal, migrate or list)");

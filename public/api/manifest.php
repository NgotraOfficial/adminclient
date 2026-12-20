<?php
// Loopix Client update manifest (JSON view of the sealed runtime files + remote config).
define('LOOPIX', 1);
require __DIR__ . '/../lib/core.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

vault_migrate_legacy();
$version = loader_version();
$vault = vault_meta();
$files = [];
foreach (vault_files() as $f) {
    $m = $vault[$f] ?? null;
    if (!is_array($m) || (int)$m['sealed_size'] <= 0) continue;
    $files[$f] = [
        'size' => (int)$m['sealed_size'],
        'sha256' => (string)$m['sha256'],
        'mtime' => (int)$m['updated_at'],
        'encrypted' => true,
        'envelope' => 'LPX1-AES-256-GCM',
        'url' => '/api/runtime.php?f=' . rawurlencode($f),
        'auth' => $f === 'msm_dma.ko'
            ? 'X-Loopix-Client: loopix-driver/1'
            : 'X-Loopix-Key + X-Loopix-Hwid + X-Loopix-Session',
    ];
}
$cfg = loopix_public_config();
echo json_encode([
    'name' => 'Loopix Client',
    'version' => $version,
    'ff_versions' => ff_supported_versions(),
    'strict_ip' => setting_bool('strict_ip', true),
    'maintenance' => $cfg['maintenance'],
    'maintenance_msg' => $cfg['maintenance_msg'],
    'maintenance_until' => $cfg['maintenance_until'],
    'cheat_maintenance' => $cfg['cheat_maintenance'],
    'cheat_msg' => $cfg['cheat_msg'],
    'cheat_until' => $cfg['cheat_until'],
    'announcement' => $cfg['announcement'],
    'socials' => $cfg['socials'],
    'runtime' => [
        'endpoint' => '/api/runtime.php?f=<name>',
        'envelope' => 'LPX1-AES-256-GCM',
        'encrypted' => true,
        'session_endpoint' => '/api/auth.php',
        'session_header' => 'X-Loopix-Session',
    ],
    'files' => $files,
], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

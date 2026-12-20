<?php
// Loopix Client public remote config (maintenance, cheat maintenance, announcement, socials, version).
// GET /api/config.php -> JSON consumed by the loader/overlay. No secrets, no-store.
define('LOOPIX', 1);
require __DIR__ . '/../lib/core.php';
json_out(loopix_public_config());

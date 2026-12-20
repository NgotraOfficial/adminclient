<?php
// Loopix Client admin -- page shell end.
if (!defined('LOOPIX')) { http_response_code(403); exit('Forbidden'); }
$assetJs = __DIR__ . '/../assets/admin.js';
$jsVer = is_file($assetJs) ? (string)filemtime($assetJs) : '1';
?>
        </main>
        <footer class="footer">
            <span>Loopix Client Admin · <?= h(date('Y')) ?></span>
            <span>Remote config: <code>/api/config.php</code></span>
        </footer>
    </div>
</div>
<script src="<?= h($self) ?>assets/admin.js?v=<?= h($jsVer) ?>"></script>
</body>
</html>

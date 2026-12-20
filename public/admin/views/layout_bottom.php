<?php
// Loopix Client admin -- page shell end.
if (!defined('LOOPIX')) { http_response_code(403); exit('Forbidden'); }
?>
        </main>
        <footer class="footer">
            <span>Loopix Client Admin · <?= h(date('Y')) ?></span>
            <span>Remote config: <code>/api/config.php</code></span>
        </footer>
    </div>
</div>
<script src="<?= h($self) ?>assets/admin.js"></script>
</body>
</html>

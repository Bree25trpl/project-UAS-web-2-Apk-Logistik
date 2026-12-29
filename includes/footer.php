<?php
// includes/footer.php
require_once __DIR__ . '/session.php';

$appConfig = dirname(__DIR__) . '/config/app.php';
if (is_file($appConfig)) {
    require_once $appConfig;
}

$appName = defined('APP_NAME') ? APP_NAME : 'Sistem Informasi Logistik';
$baseUrl = defined('BASE_URL') ? BASE_URL : '/project-UAS-web-2-Apk-Logistik';
?>
</main>
</div>
</div>
<footer class="border-top bg-white py-3 px-4 text-muted small">
    <div class="d-flex justify-content-between flex-wrap gap-2">
        <span><?= htmlspecialchars($appName, ENT_QUOTES, 'UTF-8') ?> — Kelompok 3 (TRPL Politeknik Engineering Indorama)</span>
        <span>PHP Native • PDO • MySQL/MariaDB • Bootstrap</span>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/js/script.js"></script>
</body>

</html>
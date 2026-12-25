<?php
require_once dirname(__DIR__) . '/lib/auth.php';
require_once dirname(__DIR__) . '/lib/admin_ui.php';
require_once dirname(__DIR__) . '/lib/catalog.php';
require_once dirname(__DIR__) . '/lib/store.php';
requireAdmin();

$catalog = loadCatalog();
$settings = loadSettings();
adminHeader('Обзор', 'index');
?>
<div class="grid">
    <div class="stat">Оборудование в справочнике<strong><?= (int)($catalog['count'] ?? count($catalog['assets'])) ?></strong></div>
    <div class="stat">Администраторы<strong><?= usersCount() ?></strong></div>
    <div class="stat">Почта Jira<strong style="font-size:16px"><?= h($settings['recipient']) ?></strong></div>
</div>
<div class="card">
    <p>Jira доступна только по электронной почте. Сайт хранит справочник оборудования, печатает QR и отправляет заявку письмом.</p>
    <p class="muted" style="margin-top:10px">Адрес QR: <?= h(publicSiteUrl()) ?>/index.html?key=BZSO-10</p>
</div>
<div class="card">
    <a class="btn" href="catalog.php">Загрузить Excel</a>
    <a class="btn btn-secondary" href="card.php">Редактировать карточку</a>
    <a class="btn btn-secondary" href="print.php">Печать QR</a>
</div>
<?php adminFooter(); ?>

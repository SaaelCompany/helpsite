<?php
require_once dirname(__DIR__) . '/lib/auth.php';
require_once dirname(__DIR__) . '/lib/admin_ui.php';
require_once dirname(__DIR__) . '/lib/catalog.php';
require_once dirname(__DIR__) . '/lib/store.php';
require_once dirname(__DIR__) . '/lib/mail.php';
requireAdmin();
flushTicketMailQueue();

$projects = loadProjects();
$totalAssets = 0;
foreach ($projects as $project) {
    $catalog = loadCatalog($project['key']);
    $totalAssets += (int)($catalog['count'] ?? count($catalog['assets']));
}
adminHeader('Обзор', 'index');
?>
<div class="grid">
    <div class="stat">Проекты<strong><?= count($projects) ?></strong></div>
    <div class="stat">Оборудование в справочниках<strong><?= $totalAssets ?></strong></div>
    <div class="stat">Администраторы<strong><?= usersCount() ?></strong></div>
</div>
<div class="card">
    <p>Jira доступна только по электронной почте. У каждого проекта свой ящик: заявка уходит на адрес проекта, к которому относится оборудование.</p>
    <table style="margin-top:14px">
        <thead><tr><th>Проект</th><th>Ключ</th><th>Почта заявок</th><th>QR</th></tr></thead>
        <tbody>
        <?php foreach ($projects as $project): ?>
            <?php $catalog = loadCatalog($project['key']); ?>
            <tr>
                <td><?= h($project['name']) ?></td>
                <td><?= h($project['key']) ?></td>
                <td><?= h($project['recipient']) ?></td>
                <td><?php if (empty($project['qrEnabled'])): ?>QR выключены<?php else: ?><?php $qrCount = (int)($catalog['count'] ?? count($catalog['assets'])); ?><?= $qrCount > 0 ? ($qrCount . ' QR') : 'QR включены, справочник пуст' ?><?php endif; ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p class="muted" style="margin-top:10px">Адрес QR: <?= h(ticketUrlForKey('BZSO-10', defaultProjectKey())) ?></p>
</div>
<div class="card">
    <a class="btn" href="projects.php">Проекты и почта</a>
    <a class="btn btn-secondary" href="catalog.php">Загрузить Excel</a>
    <a class="btn btn-secondary" href="card.php">Редактировать карточку</a>
    <a class="btn btn-secondary" href="print.php">Печать QR</a>
</div>
<?php adminFooter(); ?>

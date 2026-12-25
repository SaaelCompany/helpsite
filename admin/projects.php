<?php
require_once dirname(__DIR__) . '/lib/auth.php';
require_once dirname(__DIR__) . '/lib/admin_ui.php';
require_once dirname(__DIR__) . '/lib/projects.php';
require_once dirname(__DIR__) . '/lib/catalog.php';
require_once dirname(__DIR__) . '/lib/store.php';
requireAdmin();

$ok = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'create') {
        $error = createProject(
            $_POST['key'] ?? '',
            $_POST['name'] ?? '',
            $_POST['recipient'] ?? '',
            $_POST['mailFromDomain'] ?? '@bzklinika.ru'
        );
        if ($error === '') {
            header('Location: catalog.php?project=' . urlencode(normalizeProjectKey($_POST['key'] !== '' ? $_POST['key'] : ($_POST['name'] ?? ''))));
            exit;
        }
    } elseif ($action === 'update') {
        $error = updateProject(
            $_POST['key'] ?? '',
            $_POST['name'] ?? '',
            $_POST['recipient'] ?? '',
            $_POST['mailFromDomain'] ?? '@bzklinika.ru'
        );
        if ($error === '') {
            $ok = 'Проект сохранён.';
        }
    } else {
        $error = 'Неизвестное действие.';
    }
}

$projects = loadProjects();
adminHeader('Проекты', 'projects');
?>
<?php if ($ok): ?><div class="alert alert-ok"><?= h($ok) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>
<div class="card">
    <p>У каждого проекта свой справочник оборудования и свой почтовый ящик Jira. Заявка с QR уходит на адрес выбранного проекта.</p>
</div>
<?php foreach ($projects as $project): ?>
<?php $catalog = loadCatalog($project['key']); ?>
<div class="card">
    <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="key" value="<?= h($project['key']) ?>">
        <p class="muted" style="margin-bottom:12px">Ключ проекта: <strong><?= h($project['key']) ?></strong> · в справочнике <?= (int)($catalog['count'] ?? count($catalog['assets'])) ?> единиц</p>
        <label for="name-<?= h($project['key']) ?>">Название</label>
        <input id="name-<?= h($project['key']) ?>" name="name" value="<?= h($project['name']) ?>" required>
        <label for="recipient-<?= h($project['key']) ?>">Почта, на которую поступают заявки</label>
        <input id="recipient-<?= h($project['key']) ?>" name="recipient" type="email" value="<?= h($project['recipient']) ?>" required>
        <label for="domain-<?= h($project['key']) ?>">Домен почты сотрудников</label>
        <input id="domain-<?= h($project['key']) ?>" name="mailFromDomain" value="<?= h($project['mailFromDomain']) ?>" required>
        <?php $projectAssets = (int)($catalog['count'] ?? count($catalog['assets'])); ?>
        <p class="muted" style="margin:-6px 0 12px"><?php if ($projectAssets > 0): ?>QR этого проекта: <?= (int)$projectAssets ?> шт., адрес вида <?= h(publicSiteUrl()) ?>/index.html?project=<?= h($project['key']) ?>&amp;key=...<?php else: ?>У этого проекта пока нет QR: справочник пуст. Добавьте оборудование, затем печатайте наклейки.<?php endif; ?></p>
        <div class="card-actions">
            <button type="submit">Сохранить проект</button>
            <a class="btn btn-secondary" href="catalog.php?project=<?= h(urlencode($project['key'])) ?>">Справочник</a>
            <a class="btn btn-secondary" href="print.php?project=<?= h(urlencode($project['key'])) ?>">Печать QR</a>
        </div>
    </form>
</div>
<?php endforeach; ?>
<div class="card">
    <h2 style="font-size:18px;margin-bottom:12px">Новый проект</h2>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
        <input type="hidden" name="action" value="create">
        <label for="key">Ключ проекта</label>
        <input id="key" name="key" placeholder="например: clinic2 или Клиника на Ленина">
        <p class="muted" style="margin:-6px 0 12px">Можно оставить пустым: ключ соберётся из названия. Русские буквы преобразуются в латиницу. Новый проект начинается с пустого справочника.</p>
        <label for="name">Название</label>
        <input id="name" name="name" placeholder="Название клиники или проекта" required>
        <label for="recipient">Почта, на которую поступают заявки</label>
        <input id="recipient" name="recipient" type="email" placeholder="help@example.ru" required>
        <label for="mailFromDomain">Домен почты сотрудников</label>
        <input id="mailFromDomain" name="mailFromDomain" value="@bzklinika.ru" required>
        <button type="submit">Добавить проект</button>
    </form>
</div>
<?php adminFooter(); ?>

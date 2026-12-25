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
            $_POST['mailFromDomain'] ?? '@bzklinika.ru',
            !empty($_POST['qrEnabled'])
        );
        if ($error === '' && !empty($_FILES['icon']['tmp_name'])) {
            $createdKey = normalizeProjectKey($_POST['key'] !== '' ? $_POST['key'] : ($_POST['name'] ?? ''));
            $error = saveProjectIcon($createdKey, $_FILES['icon']);
        }
        if ($error === '') {
            header('Location: projects.php');
            exit;
        }
    } elseif ($action === 'update') {
        $error = updateProject(
            $_POST['key'] ?? '',
            $_POST['name'] ?? '',
            $_POST['recipient'] ?? '',
            $_POST['mailFromDomain'] ?? '@bzklinika.ru',
            !empty($_POST['qrEnabled'])
        );
        if ($error === '' && !empty($_FILES['icon']['tmp_name'])) {
            $error = saveProjectIcon($_POST['key'] ?? '', $_FILES['icon']);
        }
        if ($error === '' && !empty($_POST['clearIcon'])) {
            $error = clearProjectIcon($_POST['key'] ?? '');
        }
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
    <p>У каждого проекта своя иконка, свой почтовый ящик и своя форма заявки. QR-коды нужны не всем проектам: их можно включить только там, где оборудование маркируется наклейками.</p>
</div>
<?php foreach ($projects as $project): ?>
<?php $catalog = loadCatalog($project['key']); ?>
<?php $iconUrl = projectIconUrl($project['key']); ?>
<div class="card">
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="key" value="<?= h($project['key']) ?>">
        <div class="project-head">
            <?php if ($iconUrl): ?>
                <img class="project-icon" src="../<?= h($iconUrl) ?>" alt="">
            <?php else: ?>
                <div class="project-icon project-icon-empty"><?= h(mb_substr($project['name'], 0, 1)) ?></div>
            <?php endif; ?>
            <?php $catalogCount = (int)($catalog['count'] ?? count($catalog['assets'])); ?>
            <p class="muted">Ключ проекта: <strong><?= h($project['key']) ?></strong> · в справочнике <?= $catalogCount ?> <?= ($catalogCount % 10 === 1 && $catalogCount % 100 !== 11) ? 'единица' : ((($catalogCount % 10 >= 2 && $catalogCount % 10 <= 4) && ($catalogCount % 100 < 10 || $catalogCount % 100 >= 20)) ? 'единицы' : 'единиц') ?></p>
        </div>
        <label for="name-<?= h($project['key']) ?>">Название</label>
        <input id="name-<?= h($project['key']) ?>" name="name" value="<?= h($project['name']) ?>" required>
        <label for="recipient-<?= h($project['key']) ?>">Почта, на которую поступают заявки</label>
        <input id="recipient-<?= h($project['key']) ?>" name="recipient" type="email" value="<?= h($project['recipient']) ?>" required>
        <label for="domain-<?= h($project['key']) ?>">Домен почты сотрудников</label>
        <input id="domain-<?= h($project['key']) ?>" name="mailFromDomain" value="<?= h($project['mailFromDomain']) ?>" required>
        <label class="check-line"><input type="checkbox" name="qrEnabled" value="1" <?= !empty($project['qrEnabled']) ? 'checked' : '' ?>> В этом проекте используются QR-коды</label>
        <label for="icon-<?= h($project['key']) ?>">Иконка проекта</label>
        <input id="icon-<?= h($project['key']) ?>" name="icon" type="file" accept=".png,.jpg,.jpeg,.webp,.ico,image/png,image/jpeg,image/webp,image/x-icon">
        <p class="muted" style="margin:-6px 0 12px">PNG, JPG, WEBP или ICO, до 1 МБ. Иконка показывается на форме заявки этого проекта.</p>
        <?php if ($iconUrl): ?>
            <label class="check-line"><input type="checkbox" name="clearIcon" value="1"> Убрать текущую иконку</label>
        <?php endif; ?>
        <?php $projectAssets = (int)($catalog['count'] ?? count($catalog['assets'])); ?>
        <p class="muted" style="margin:-6px 0 12px"><?php if (empty($project['qrEnabled'])): ?>QR для этого проекта выключены.<?php elseif ($projectAssets > 0): ?>QR этого проекта: <?= (int)$projectAssets ?> шт.<?php else: ?>QR включены, но справочник пока пуст.<?php endif; ?></p>
        <div class="card-actions">
            <button type="submit">Сохранить проект</button>
            <a class="btn btn-secondary" href="catalog.php?project=<?= h(urlencode($project['key'])) ?>">Справочник</a>
            <?php if (!empty($project['qrEnabled'])): ?>
                <a class="btn btn-secondary" href="print.php?project=<?= h(urlencode($project['key'])) ?>">Печать QR</a>
            <?php endif; ?>
        </div>
    </form>
</div>
<?php endforeach; ?>
<div class="card">
    <h2 style="font-size:18px;margin-bottom:12px">Новый проект</h2>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
        <input type="hidden" name="action" value="create">
        <label for="key">Ключ проекта</label>
        <input id="key" name="key" placeholder="например: marketing или Департамент маркетинга">
        <p class="muted" style="margin:-6px 0 12px">Можно оставить пустым: ключ соберётся из названия. Русские буквы преобразуются в латиницу.</p>
        <label for="name">Название</label>
        <input id="name" name="name" placeholder="Название проекта" required>
        <label for="recipient">Почта, на которую поступают заявки</label>
        <input id="recipient" name="recipient" type="email" placeholder="help@example.ru" required>
        <label for="mailFromDomain">Домен почты сотрудников</label>
        <input id="mailFromDomain" name="mailFromDomain" value="@bzklinika.ru" required>
        <label class="check-line"><input type="checkbox" name="qrEnabled" value="1"> В этом проекте используются QR-коды</label>
        <label for="icon">Иконка проекта</label>
        <input id="icon" name="icon" type="file" accept=".png,.jpg,.jpeg,.webp,.ico,image/png,image/jpeg,image/webp,image/x-icon">
        <button type="submit">Добавить проект</button>
    </form>
</div>
<?php adminFooter(); ?>

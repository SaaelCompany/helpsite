<?php
require_once dirname(__DIR__) . '/lib/auth.php';
require_once dirname(__DIR__) . '/lib/admin_ui.php';
require_once dirname(__DIR__) . '/lib/xlsx.php';
requireAdmin();

$ok = '';
$error = '';
$projectKey = requestedProjectKey();
$project = findProject($projectKey);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $projectKey = requestedProjectKey($_POST);
    $project = findProject($projectKey);
    if (!$project) {
        $error = 'Выберите проект.';
    } elseif (empty($_FILES['workbook']['tmp_name']) || !is_uploaded_file($_FILES['workbook']['tmp_name'])) {
        $error = 'Выберите файл Excel.';
    } else {
        $name = (string)($_FILES['workbook']['name'] ?? '');
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if ($ext !== 'xlsx') {
            $error = 'Нужен файл .xlsx из AssetHub.';
        } else {
            $parsed = parseEquipmentWorkbook($_FILES['workbook']['tmp_name']);
            if (empty($parsed['ok'])) {
                $error = $parsed['error'] ?? 'Не удалось прочитать книгу.';
            } elseif (!saveCatalog($parsed['catalog'], $projectKey)) {
                $error = 'Не удалось сохранить справочник.';
            } else {
                $uploadDir = dataDir() . '/uploads';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                move_uploaded_file($_FILES['workbook']['tmp_name'], $uploadDir . '/' . $projectKey . '.xlsx');
                $ok = 'Справочник проекта «' . $project['name'] . '» обновлён: ' . (int)$parsed['catalog']['count'] . ' единиц оборудования.';
            }
        }
    }
}

$catalog = loadCatalog($projectKey);
$projects = loadProjects();
adminHeader('Справочник', 'catalog');
?>
<?php if ($ok): ?><div class="alert alert-ok"><?= h($ok) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>
<div class="card">
    <form method="get">
        <label for="project">Проект</label>
        <select id="project" name="project" onchange="this.form.submit()">
            <?php foreach ($projects as $item): ?>
                <option value="<?= h($item['key']) ?>" <?= $item['key'] === $projectKey ? 'selected' : '' ?>><?= h($item['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <p>Сейчас в справочнике проекта <strong><?= h($project['name'] ?? $projectKey) ?></strong>: <strong><?= (int)($catalog['count'] ?? count($catalog['assets'])) ?></strong> единиц.</p>
    <p class="muted" style="margin:8px 0 16px">Источник: <?= h($catalog['source'] ?? 'не загружен') ?><?php if (!empty($catalog['updatedAt'])): ?>, обновлён <?= h($catalog['updatedAt']) ?><?php endif; ?></p>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
        <input type="hidden" name="project" value="<?= h($projectKey) ?>">
        <label for="workbook">Книга Excel из AssetHub</label>
        <input id="workbook" name="workbook" type="file" accept=".xlsx" required>
        <button type="submit">Загрузить и заменить справочник</button>
    </form>
</div>
<?php adminFooter(); ?>

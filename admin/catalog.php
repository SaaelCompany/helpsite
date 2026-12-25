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
    $action = (string)($_POST['action'] ?? 'upload');
    if (!$project) {
        $error = 'Выберите проект.';
    } elseif ($action === 'add') {
        $error = upsertCatalogAsset($projectKey, [
            'key' => $_POST['key'] ?? '',
            'name' => $_POST['name'] ?? '',
            'type' => $_POST['type'] ?? '',
            'status' => $_POST['status'] ?? '',
            'site' => $_POST['site'] ?? '',
            'room' => $_POST['room'] ?? '',
            'model' => $_POST['model'] ?? '',
            'vendor' => $_POST['vendor'] ?? '',
            'sn' => $_POST['sn'] ?? '',
            'inv' => $_POST['inv'] ?? '',
            'mol' => $_POST['mol'] ?? '',
        ]);
        if ($error === '') {
            $ok = 'Оборудование сохранено в справочнике проекта «' . $project['name'] . '».';
        }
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
$catalogCount = (int)($catalog['count'] ?? count($catalog['assets']));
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
    <p>Сейчас в справочнике проекта <strong><?= h($project['name'] ?? $projectKey) ?></strong>: <strong><?= $catalogCount ?></strong> <?= ($catalogCount % 10 === 1 && $catalogCount % 100 !== 11) ? 'единица' : ((($catalogCount % 10 >= 2 && $catalogCount % 10 <= 4) && ($catalogCount % 100 < 10 || $catalogCount % 100 >= 20)) ? 'единицы' : 'единиц') ?>.</p>
    <p class="muted" style="margin:8px 0 16px">Источник: <?= h($catalog['source'] ?? 'не загружен') ?><?php if (!empty($catalog['updatedAt'])): ?>, обновлён <?= h($catalog['updatedAt']) ?><?php endif; ?></p>
    <?php if ($catalogCount === 0): ?>
        <p>Проект можно вести с нуля: добавьте оборудование вручную или загрузите книгу Excel.</p>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
        <input type="hidden" name="project" value="<?= h($projectKey) ?>">
        <input type="hidden" name="action" value="upload">
        <label for="workbook">Книга Excel из AssetHub</label>
        <input id="workbook" name="workbook" type="file" accept=".xlsx" required>
        <button type="submit">Загрузить и заменить справочник</button>
    </form>
</div>
<div class="card">
    <h2 style="font-size:18px;margin-bottom:12px">Добавить оборудование вручную</h2>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
        <input type="hidden" name="project" value="<?= h($projectKey) ?>">
        <input type="hidden" name="action" value="add">
        <label for="key">Ключ</label>
        <input id="key" name="key" placeholder="Например: CL2-1" required>
        <label for="name">Название</label>
        <input id="name" name="name" required>
        <label for="site">Площадка</label>
        <input id="site" name="site" placeholder="Например: Регионы / Казань / Хирургия">
        <label for="type">Тип</label>
        <input id="type" name="type">
        <label for="room">Кабинет</label>
        <input id="room" name="room">
        <label for="model">Модель</label>
        <input id="model" name="model">
        <label for="sn">S/N</label>
        <input id="sn" name="sn">
        <label for="inv">Инвентарный номер</label>
        <input id="inv" name="inv">
        <button type="submit">Сохранить оборудование</button>
    </form>
</div>
<?php adminFooter(); ?>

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
    } elseif ($action === 'delete') {
        $error = deleteProject($_POST['key'] ?? '');
        if ($error === '') {
            header('Location: projects.php?deleted=1');
            exit;
        }
    } elseif ($action === 'move') {
        $error = moveProject($_POST['key'] ?? '', $_POST['direction'] ?? '');
        if ($error === '') {
            header('Location: projects.php');
            exit;
        }
    } elseif ($action === 'fields') {
        $error = saveProjectFields($_POST['key'] ?? '', collectProjectFieldsFromPost($_POST));
        if ($error === '') {
            $openKey = normalizeProjectKey($_POST['key'] ?? '');
            header('Location: projects.php?open=' . rawurlencode($openKey) . '&saved=1#fields-' . rawurlencode($openKey));
            exit;
        }
    } else {
        $error = 'Неизвестное действие.';
    }
}

$projects = loadProjects();
$openFields = normalizeProjectKey($_GET['open'] ?? '');
if ($ok === '' && isset($_GET['saved'])) {
    $ok = 'Поля сохранены.';
}
if ($ok === '' && isset($_GET['deleted'])) {
    $ok = 'Проект удалён.';
}
adminHeader('Проекты', 'projects');
?>
<?php if ($ok && !isset($_GET['saved'])): ?><div class="alert alert-ok"><?= h($ok) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>
<div class="card">
    <p>У каждого проекта своя иконка, свой почтовый ящик и свои поля заявки. Порядок карточек ниже задаёт порядок порталов на странице выбора проекта. QR-коды нужны не всем проектам: их можно включить только там, где оборудование маркируется наклейками.</p>
</div>
<div class="card">
    <h2 class="section-title">Порядок порталов</h2>
    <ol class="portal-order">
        <?php foreach ($projects as $index => $project): ?>
            <li>
                <span><?= h($project['name']) ?></span>
                <span class="portal-order-actions">
                    <form method="post">
                        <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
                        <input type="hidden" name="action" value="move">
                        <input type="hidden" name="key" value="<?= h($project['key']) ?>">
                        <input type="hidden" name="direction" value="up">
                        <button type="submit" class="btn-secondary" <?= $index === 0 ? 'disabled' : '' ?>>Выше</button>
                    </form>
                    <form method="post">
                        <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
                        <input type="hidden" name="action" value="move">
                        <input type="hidden" name="key" value="<?= h($project['key']) ?>">
                        <input type="hidden" name="direction" value="down">
                        <button type="submit" class="btn-secondary" <?= $index === count($projects) - 1 ? 'disabled' : '' ?>>Ниже</button>
                    </form>
                </span>
            </li>
        <?php endforeach; ?>
    </ol>
</div>
<?php foreach ($projects as $project): ?>
<?php $catalog = loadCatalog($project['key']); ?>
<?php $iconUrl = projectIconUrl($project['key']); ?>
<?php $fields = projectFields($project); ?>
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
        <p class="muted field-note">PNG, JPG, WEBP или ICO, до 1 МБ. Иконка показывается на форме заявки этого проекта.</p>
        <?php if ($iconUrl): ?>
            <label class="check-line"><input type="checkbox" name="clearIcon" value="1"> Убрать текущую иконку</label>
        <?php endif; ?>
        <?php $projectAssets = (int)($catalog['count'] ?? count($catalog['assets'])); ?>
        <p class="muted field-note"><?php if (empty($project['qrEnabled'])): ?>QR для этого проекта выключены.<?php elseif ($projectAssets > 0): ?>QR этого проекта: <?= (int)$projectAssets ?> шт.<?php else: ?>QR включены, но справочник пока пуст.<?php endif; ?></p>
        <div class="card-actions">
            <button type="submit">Сохранить проект</button>
            <a class="btn btn-secondary" href="catalog.php?project=<?= h(urlencode($project['key'])) ?>">Справочник</a>
            <?php if (!empty($project['qrEnabled'])): ?>
                <a class="btn btn-secondary" href="print.php?project=<?= h(urlencode($project['key'])) ?>">Печать QR</a>
            <?php endif; ?>
        </div>
    </form>
    <?php if (count($projects) > 1): ?>
        <form method="post" class="project-delete" onsubmit="return confirm(<?= h(json_encode('Удалить проект «' . $project['name'] . '»? Справочник и QR этого проекта тоже будут удалены.', JSON_UNESCAPED_UNICODE)) ?>);">
            <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="key" value="<?= h($project['key']) ?>">
            <button type="submit" class="btn-danger">Удалить проект</button>
        </form>
    <?php else: ?>
        <p class="muted field-note">Последний проект удалить нельзя.</p>
    <?php endif; ?>
    <details class="fields-panel" id="fields-<?= h($project['key']) ?>" <?= $openFields === $project['key'] ? 'open' : '' ?>>
        <summary>Поля заявки · <?= count($fields) ?></summary>
        <?php if (isset($_GET['saved']) && $openFields === $project['key']): ?>
            <div class="alert alert-ok">Поля сохранены.</div>
        <?php endif; ?>
        <form method="post" class="fields-form">
            <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
            <input type="hidden" name="action" value="fields">
            <input type="hidden" name="key" value="<?= h($project['key']) ?>">
            <p class="muted field-note">Эти поля показываются только в форме этого проекта. Логин, тема и описание остаются обязательными. Остальные поля можно удалить. Кнопки «Выше» и «Ниже» задают порядок полей в форме. Порядок сохраняется вместе с полями.</p>
            <div class="field-list">
                <?php foreach ($fields as $field): ?>
                    <div class="field-row">
                        <input type="hidden" name="field_id[]" value="<?= h($field['id']) ?>">
                        <input type="hidden" name="field_kind[]" value="<?= h($field['kind']) ?>">
                        <label class="check-line">
                            <input type="checkbox" name="field_enabled[<?= h($field['id']) ?>]" value="1" <?= !empty($field['enabled']) ? 'checked' : '' ?> <?= !empty($field['locked']) ? 'disabled' : '' ?>>
                            Показывать
                        </label>
                        <?php if (!empty($field['locked'])): ?>
                            <input type="hidden" name="field_enabled[<?= h($field['id']) ?>]" value="1">
                        <?php endif; ?>
                        <input name="field_label[]" value="<?= h($field['label']) ?>" aria-label="Название поля">
                        <label class="check-line">
                            <input type="checkbox" name="field_required[<?= h($field['id']) ?>]" value="1" <?= !empty($field['required']) ? 'checked' : '' ?> <?= !empty($field['locked']) ? 'disabled' : '' ?>>
                            Обязательное
                        </label>
                        <span class="field-row-actions">
                            <span class="field-order-actions">
                                <button type="button" class="btn-secondary field-up">Выше</button>
                                <button type="button" class="btn-secondary field-down">Ниже</button>
                            </span>
                            <?php if (!empty($field['locked'])): ?>
                                <input type="hidden" name="field_required[<?= h($field['id']) ?>]" value="1">
                                <span class="field-lock-note">Всегда включено</span>
                            <?php else: ?>
                                <button type="button" class="btn-danger field-delete">Удалить</button>
                            <?php endif; ?>
                        </span>
                        <?php if ($field['kind'] === 'select'): ?>
                            <textarea name="field_options[]" rows="3" placeholder="Каждый вариант с новой строки"><?= h(implode("\n", $field['options'])) ?></textarea>
                        <?php else: ?>
                            <input type="hidden" name="field_options[]" value="">
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="grid">
                <div>
                    <label for="new-label-<?= h($project['key']) ?>">Новое поле</label>
                    <input id="new-label-<?= h($project['key']) ?>" name="new_field_label" placeholder="Например: Отдел">
                </div>
                <div>
                    <label for="new-kind-<?= h($project['key']) ?>">Тип поля</label>
                    <select id="new-kind-<?= h($project['key']) ?>" name="new_field_kind">
                        <option value="text">Строка</option>
                        <option value="textarea">Текст</option>
                        <option value="select">Список</option>
                    </select>
                </div>
            </div>
            <label for="new-options-<?= h($project['key']) ?>">Варианты списка, каждый с новой строки</label>
            <textarea id="new-options-<?= h($project['key']) ?>" name="new_field_options" rows="3" placeholder="Для типа «Список»"></textarea>
            <label class="check-line"><input type="checkbox" name="new_field_required" value="1"> Новое поле обязательное</label>
            <button type="submit">Сохранить поля</button>
        </form>
    </details>
</div>
<?php endforeach; ?>
<div class="card">
    <h2 class="section-title">Новый проект</h2>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
        <input type="hidden" name="action" value="create">
        <label for="key">Ключ проекта</label>
        <input id="key" name="key" placeholder="например: marketing или Департамент маркетинга">
        <p class="muted field-note">Можно оставить пустым: ключ соберётся из названия. Русские буквы преобразуются в латиницу.</p>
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
<script>
function refreshFieldOrder(list) {
    var rows = list.querySelectorAll('.field-row');
    rows.forEach(function (row, index) {
        var up = row.querySelector('.field-up');
        var down = row.querySelector('.field-down');
        if (up) up.disabled = index === 0;
        if (down) down.disabled = index === rows.length - 1;
    });
}
document.querySelectorAll('.field-list').forEach(function (list) {
    refreshFieldOrder(list);
    list.addEventListener('click', function (event) {
        var button = event.target.closest('.field-up, .field-down, .field-delete');
        if (!button || !list.contains(button)) return;
        var row = button.closest('.field-row');
        if (!row) return;
        if (button.classList.contains('field-delete')) {
            row.remove();
        } else if (button.classList.contains('field-up') && row.previousElementSibling) {
            list.insertBefore(row, row.previousElementSibling);
        } else if (button.classList.contains('field-down') && row.nextElementSibling) {
            list.insertBefore(row.nextElementSibling, row);
        }
        refreshFieldOrder(list);
    });
});
</script>
<?php adminFooter(); ?>

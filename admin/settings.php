<?php
require_once dirname(__DIR__) . '/lib/auth.php';
require_once dirname(__DIR__) . '/lib/admin_ui.php';
require_once dirname(__DIR__) . '/lib/store.php';
requireAdmin();

$ok = '';
$error = '';
$settings = loadSettings();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $settings['siteUrl'] = trim((string)($_POST['siteUrl'] ?? ''));
    if (isset($_POST['savePicker'])) {
        foreach (['pickerBrand', 'pickerTitle', 'pickerLead', 'pickerQrMeta', 'pickerPlainMeta', 'pickerOpen', 'pickerAdmin'] as $key) {
            $settings[$key] = trim((string)($_POST[$key] ?? ''));
        }
    }
    if ($settings['siteUrl'] !== '' && !filter_var($settings['siteUrl'], FILTER_VALIDATE_URL)) {
        $error = 'Адрес сайта для QR указан неверно.';
    } elseif (!saveSettings($settings)) {
        $error = 'Не удалось сохранить настройки.';
    } else {
        $ok = 'Настройки сохранены.';
    }
}

adminHeader('Настройки', 'settings');
?>
<?php if ($ok): ?><div class="alert alert-ok"><?= h($ok) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>
<div class="card">
    <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
        <label for="siteUrl">Публичный адрес сайта для QR</label>
        <input id="siteUrl" name="siteUrl" placeholder="https://help.example.ru" value="<?= h($settings['siteUrl']) ?>">
        <p class="muted" style="margin:-6px 0 12px">Этот адрес попадёт в QR. Если поле пустое, берётся текущий адрес сайта.</p>
        <button type="submit">Сохранить</button>
    </form>
</div>
<div class="card">
    <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
        <input type="hidden" name="siteUrl" value="<?= h($settings['siteUrl']) ?>">
        <input type="hidden" name="savePicker" value="1">
        <p style="margin-bottom:12px">Текст на странице выбора проекта.</p>
        <label for="pickerBrand">Название в шапке</label>
        <input id="pickerBrand" name="pickerBrand" value="<?= h($settings['pickerBrand'] ?? '') ?>">
        <label for="pickerTitle">Заголовок</label>
        <input id="pickerTitle" name="pickerTitle" value="<?= h($settings['pickerTitle'] ?? '') ?>">
        <label for="pickerLead">Текст под заголовком</label>
        <textarea id="pickerLead" name="pickerLead" rows="3"><?= h($settings['pickerLead'] ?? '') ?></textarea>
        <label for="pickerQrMeta">Подпись проекта с QR</label>
        <input id="pickerQrMeta" name="pickerQrMeta" value="<?= h($settings['pickerQrMeta'] ?? '') ?>">
        <label for="pickerPlainMeta">Подпись проекта без QR</label>
        <input id="pickerPlainMeta" name="pickerPlainMeta" value="<?= h($settings['pickerPlainMeta'] ?? '') ?>">
        <label for="pickerOpen">Текст на карточке проекта</label>
        <input id="pickerOpen" name="pickerOpen" value="<?= h($settings['pickerOpen'] ?? '') ?>">
        <label for="pickerAdmin">Ссылка входа для администратора</label>
        <input id="pickerAdmin" name="pickerAdmin" value="<?= h($settings['pickerAdmin'] ?? '') ?>">
        <p class="muted" style="margin:-6px 0 12px">Пустое поле возвращает исходный текст. Названия проектов меняются в разделе «Проекты».</p>
        <button type="submit">Сохранить текст</button>
    </form>
</div>
<div class="card">
    <p>Почта, на которую поступают заявки, задаётся отдельно для каждого проекта.</p>
    <p class="muted" style="margin-top:8px">Сайт только отправляет письмо на этот адрес через почту хостинга. Корпоративный ящик к сайту не подключается, пароль от него не нужен. Адрес сотрудника остаётся в тексте заявки.</p>
    <p style="margin-top:12px"><a class="btn" href="projects.php">Открыть проекты</a></p>
</div>
<div class="card">
    <p>Проекты, справочники, администраторы и макет карточки сохраняются в папке <strong>storage/</strong>.</p>
    <p class="muted" style="margin-top:8px">При обновлении сайта загружайте новые файлы программы и оставляйте папку storage/ на сервере. Тогда проекты и настройки не пропадут.</p>
</div>
<?php adminFooter(); ?>

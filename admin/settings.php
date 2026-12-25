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
    $settings['mailFrom'] = trim((string)($_POST['mailFrom'] ?? ''));
    $settings['smtpHost'] = trim((string)($_POST['smtpHost'] ?? ''));
    $settings['smtpPort'] = trim((string)($_POST['smtpPort'] ?? '465'));
    $settings['smtpUser'] = trim((string)($_POST['smtpUser'] ?? ''));
    $smtpPassword = (string)($_POST['smtpPassword'] ?? '');
    if ($smtpPassword !== '') {
        $settings['smtpPassword'] = $smtpPassword;
    }
    if ($settings['siteUrl'] !== '' && !filter_var($settings['siteUrl'], FILTER_VALIDATE_URL)) {
        $error = 'Адрес сайта для QR указан неверно.';
    } elseif ($settings['mailFrom'] !== '' && !filter_var($settings['mailFrom'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Адрес отправителя указан неверно.';
    } elseif ($settings['smtpUser'] !== '' && !filter_var($settings['smtpUser'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Логин SMTP должен быть адресом почтового ящика.';
    } elseif (!in_array($settings['smtpPort'], ['465', '587'], true)) {
        $error = 'Порт SMTP должен быть 465 или 587.';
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
        <label for="mailFrom">Ящик отправителя на хостинге</label>
        <input id="mailFrom" name="mailFrom" type="email" placeholder="noreply@example.ru" value="<?= h($settings['mailFrom'] ?? '') ?>">
        <p class="muted" style="margin:-6px 0 12px">Письмо уходит с этого ящика, а адрес сотрудника остаётся в Reply-To и в тексте заявки. Так почтовый сервер реже задерживает письмо на несколько минут.</p>
        <label for="smtpHost">SMTP-сервер</label>
        <input id="smtpHost" name="smtpHost" placeholder="smtp.timeweb.ru" value="<?= h($settings['smtpHost'] ?? '') ?>">
        <label for="smtpPort">Порт SMTP</label>
        <select id="smtpPort" name="smtpPort">
            <option value="465" <?= (($settings['smtpPort'] ?? '465') === '465') ? 'selected' : '' ?>>465, SSL</option>
            <option value="587" <?= (($settings['smtpPort'] ?? '') === '587') ? 'selected' : '' ?>>587, TLS</option>
        </select>
        <label for="smtpUser">Логин SMTP</label>
        <input id="smtpUser" name="smtpUser" type="email" placeholder="noreply@example.ru" value="<?= h($settings['smtpUser'] ?? '') ?>">
        <label for="smtpPassword">Пароль SMTP</label>
        <input id="smtpPassword" name="smtpPassword" type="password" placeholder="<?= !empty($settings['smtpPassword']) ? 'Пароль уже сохранён' : 'Пароль почтового ящика' ?>">
        <p class="muted" style="margin:-6px 0 12px">Если заполнены сервер, логин и пароль, сайт отправляет письмо сразу через SMTP. На Timeweb отправитель должен совпадать с этим ящиком.</p>
        <button type="submit">Сохранить</button>
    </form>
</div>
<div class="card">
    <p>Почта, на которую поступают заявки, задаётся отдельно для каждого проекта.</p>
    <p style="margin-top:12px"><a class="btn" href="projects.php">Открыть проекты</a></p>
</div>
<div class="card">
    <p>Проекты, справочники, администраторы и макет карточки сохраняются в папке <strong>storage/</strong>.</p>
    <p class="muted" style="margin-top:8px">При обновлении сайта загружайте новые файлы программы и оставляйте папку storage/ на сервере. Тогда проекты и настройки не пропадут.</p>
</div>
<?php adminFooter(); ?>

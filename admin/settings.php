<?php
require_once dirname(__DIR__) . '/lib/auth.php';
require_once dirname(__DIR__) . '/lib/admin_ui.php';
require_once dirname(__DIR__) . '/lib/store.php';
require_once dirname(__DIR__) . '/lib/mail.php';
requireAdmin();
flushTicketMailQueue();

$ok = '';
$error = '';
$settings = loadSettings();
$waitingMail = ticketOutboxCount();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $settings['siteUrl'] = trim((string)($_POST['siteUrl'] ?? ''));
    $settings['mailFrom'] = trim((string)($_POST['mailFrom'] ?? ''));
    if ($settings['siteUrl'] !== '' && !filter_var($settings['siteUrl'], FILTER_VALIDATE_URL)) {
        $error = 'Адрес сайта для QR указан неверно.';
    } elseif ($settings['mailFrom'] !== '' && !filter_var($settings['mailFrom'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Ящик отправителя указан неверно.';
    } elseif (!saveSettings($settings)) {
        $error = 'Не удалось сохранить настройки.';
    } else {
        $ok = 'Настройки сохранены.';
        $settings = loadSettings();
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
        <input id="mailFrom" name="mailFrom" placeholder="noreply@домен-сайта" value="<?= h($settings['mailFrom'] ?? '') ?>">
        <p class="muted" style="margin:-6px 0 12px">Создайте этот ящик в почте хостинга. Пароль не нужен: сайт передаёт письмо почте хостинга и указывает этот адрес как отправителя. Корпоративный ящик сюда не ставьте. Если поле пустое, хостинг подставляет технический адрес, и корпоративная почта такое письмо часто не принимает.</p>
        <button type="submit">Сохранить</button>
    </form>
</div>
<div class="card">
    <p>Почта, на которую поступают заявки, задаётся отдельно для каждого проекта.</p>
    <p class="muted" style="margin-top:8px">Сайт только отправляет письмо на этот адрес через почту хостинга. Корпоративный ящик к сайту не подключается, пароль от него не нужен. Адрес сотрудника остаётся в тексте заявки.</p>
    <p class="muted" style="margin-top:8px">Писем в очереди: <?= (int)$waitingMail ?>. Они уходят после отправки заявки и при открытии сайта.</p>
    <p style="margin-top:12px"><a class="btn" href="projects.php">Открыть проекты</a></p>
</div>
<div class="card">
    <p>Проекты, справочники, администраторы и макет карточки сохраняются в папке <strong>storage/</strong>.</p>
    <p class="muted" style="margin-top:8px">При обновлении сайта загружайте новые файлы программы и оставляйте папку storage/ на сервере. Тогда проекты и настройки не пропадут.</p>
</div>
<?php adminFooter(); ?>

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
    if ($settings['siteUrl'] !== '' && !filter_var($settings['siteUrl'], FILTER_VALIDATE_URL)) {
        $error = 'Адрес сайта для QR указан неверно.';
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

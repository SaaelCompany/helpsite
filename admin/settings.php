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
    $settings['recipient'] = trim((string)($_POST['recipient'] ?? ''));
    if ($settings['recipient'] === '' || !filter_var($settings['recipient'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Укажите корректный адрес почты Jira.';
    } elseif ($settings['siteUrl'] !== '' && !filter_var($settings['siteUrl'], FILTER_VALIDATE_URL)) {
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
        <label for="recipient">Почта Jira</label>
        <input id="recipient" name="recipient" value="<?= h($settings['recipient']) ?>" required>
        <button type="submit">Сохранить</button>
    </form>
</div>
<?php adminFooter(); ?>

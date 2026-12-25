<?php
require_once dirname(__DIR__) . '/lib/auth.php';
require_once dirname(__DIR__) . '/lib/admin_ui.php';

if (usersCount() > 0) {
    header('Location: login.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = createAdminUser($_POST['login'] ?? '', $_POST['password'] ?? '', $_POST['name'] ?? '');
    if ($error === '') {
        loginAdmin($_POST['login'] ?? '', $_POST['password'] ?? '');
        header('Location: index.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Первый администратор</title>
    <link rel="stylesheet" href="../css/admin.css">
</head>
<body>
    <div class="auth-wrap">
        <form class="card auth-card" method="post">
            <h1>Первый администратор</h1>
            <p class="muted" style="margin-bottom:16px">Создайте учётную запись. Дальше администраторы смогут загружать справочник, править карточку и печатать QR.</p>
            <?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>
            <label for="name">Имя</label>
            <input id="name" name="name" required>
            <label for="login">Логин</label>
            <input id="login" name="login" required>
            <label for="password">Пароль</label>
            <input id="password" name="password" type="password" required>
            <button type="submit">Создать и войти</button>
        </form>
    </div>
</body>
</html>

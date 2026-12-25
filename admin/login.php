<?php
require_once dirname(__DIR__) . '/lib/auth.php';
require_once dirname(__DIR__) . '/lib/admin_ui.php';

if (usersCount() === 0) {
    header('Location: setup.php');
    exit;
}
if (currentAdmin()) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (loginAdmin($_POST['login'] ?? '', $_POST['password'] ?? '')) {
        header('Location: index.php');
        exit;
    }
    $error = 'Неверный логин или пароль.';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход администратора</title>
    <link rel="stylesheet" href="../css/admin.css">
</head>
<body>
    <div class="auth-wrap">
        <form class="card auth-card" method="post">
            <h1>Вход администратора</h1>
            <?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>
            <label for="login">Логин</label>
            <input id="login" name="login" required>
            <label for="password">Пароль</label>
            <input id="password" name="password" type="password" required>
            <button type="submit">Войти</button>
        </form>
    </div>
</body>
</html>

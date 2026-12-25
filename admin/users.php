<?php
require_once dirname(__DIR__) . '/lib/auth.php';
require_once dirname(__DIR__) . '/lib/admin_ui.php';
requireAdmin();

$error = '';
$ok = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $error = createAdminUser($_POST['login'] ?? '', $_POST['password'] ?? '', $_POST['name'] ?? '');
    if ($error === '') {
        $ok = 'Учётная запись создана.';
    }
}

adminHeader('Администраторы', 'users');
?>
<?php if ($ok): ?><div class="alert alert-ok"><?= h($ok) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>
<div class="card">
    <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
        <label for="name">Имя</label>
        <input id="name" name="name" required>
        <label for="login">Логин</label>
        <input id="login" name="login" required>
        <label for="password">Пароль</label>
        <input id="password" name="password" type="password" required>
        <button type="submit">Создать администратора</button>
    </form>
</div>
<div class="card">
    <table>
        <thead><tr><th>Имя</th><th>Логин</th><th>Создан</th></tr></thead>
        <tbody>
        <?php foreach (loadUsers()['users'] as $user): ?>
            <tr>
                <td><?= h($user['name'] ?? '') ?></td>
                <td><?= h($user['login'] ?? '') ?></td>
                <td><?= h($user['createdAt'] ?? '') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php adminFooter(); ?>

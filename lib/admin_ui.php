<?php

function adminHeader($title, $active) {
    $admin = currentAdmin();
    $name = $admin ? htmlspecialchars($admin['name'] ?: $admin['login'], ENT_QUOTES, 'UTF-8') : '';
    $items = [
        'index' => ['index.php', 'Обзор'],
        'projects' => ['projects.php', 'Проекты'],
        'catalog' => ['catalog.php', 'Справочник'],
        'card' => ['card.php', 'Карточка'],
        'print' => ['print.php', 'Печать QR'],
        'users' => ['users.php', 'Администраторы'],
        'settings' => ['settings.php', 'Настройки'],
    ];
    echo '<!DOCTYPE html><html lang="ru"><head><meta charset="UTF-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
    echo '<title>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . ' | Администрирование</title>';
    echo '<link rel="icon" href="../stp.ico">';
    echo '<link rel="preconnect" href="https://fonts.googleapis.com">';
    echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>';
    echo '<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">';
    echo '<link rel="stylesheet" href="../css/admin.css">';
    echo '</head><body><div class="admin-shell">';
    echo '<aside class="admin-nav"><div class="admin-brand">Будь Здоров<br><span>Администрирование</span></div><nav>';
    foreach ($items as $key => $item) {
        $class = $key === $active ? 'active' : '';
        echo '<a class="' . $class . '" href="' . $item[0] . '">' . $item[1] . '</a>';
    }
    echo '</nav><div class="admin-user">' . $name . '<br><a href="logout.php">Выйти</a></div></aside>';
    echo '<main class="admin-main"><h1>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h1>';
}

function adminFooter() {
    echo '</main></div></body></html>';
}

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

<?php

require_once __DIR__ . '/store.php';

function usersPath() {
    return dataDir() . '/users.json';
}

function loadUsers() {
    $data = readJsonFile(usersPath(), ['users' => []]);
    if (!isset($data['users']) || !is_array($data['users'])) {
        $data['users'] = [];
    }
    return $data;
}

function saveUsers($data) {
    return writeJsonFile(usersPath(), $data);
}

function usersCount() {
    return count(loadUsers()['users']);
}

function findUser($login) {
    $login = strtolower(trim((string)$login));
    foreach (loadUsers()['users'] as $user) {
        if (strtolower((string)($user['login'] ?? '')) === $login) {
            return $user;
        }
    }
    return null;
}

function startAdminSession() {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

function currentAdmin() {
    startAdminSession();
    $login = $_SESSION['admin_login'] ?? '';
    if ($login === '') {
        return null;
    }
    return findUser($login);
}

function requireAdmin() {
    if (usersCount() === 0) {
        header('Location: setup.php');
        exit;
    }
    if (!currentAdmin()) {
        header('Location: login.php');
        exit;
    }
}

function loginAdmin($login, $password) {
    $user = findUser($login);
    if (!$user || empty($user['password']) || !password_verify($password, $user['password'])) {
        return false;
    }
    startAdminSession();
    session_regenerate_id(true);
    $_SESSION['admin_login'] = $user['login'];
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return true;
}

function logoutAdmin() {
    startAdminSession();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function csrfToken() {
    startAdminSession();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function requireCsrf() {
    startAdminSession();
    $token = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if ($token === '' || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $token)) {
        http_response_code(403);
        exit('Неверный защитный токен.');
    }
}

function validAdminLogin($login) {
    return (bool)preg_match('/^[a-zA-Z0-9._-]{3,40}$/', $login);
}

function createAdminUser($login, $password, $name) {
    $login = trim((string)$login);
    $name = trim((string)$name);
    if (!validAdminLogin($login)) {
        return 'Логин: 3–40 символов, латиница, цифры, точка, дефис или подчёркивание.';
    }
    if (strlen($password) < 8) {
        return 'Пароль должен быть не короче 8 символов.';
    }
    if (findUser($login)) {
        return 'Такой логин уже есть.';
    }
    $data = loadUsers();
    $data['users'][] = [
        'login' => $login,
        'name' => $name !== '' ? $name : $login,
        'password' => password_hash($password, PASSWORD_DEFAULT),
        'createdAt' => date('c'),
    ];
    if (!saveUsers($data)) {
        return 'Не удалось сохранить учётную запись.';
    }
    return '';
}

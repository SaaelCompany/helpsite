<?php
require_once dirname(__DIR__) . '/lib/auth.php';
require_once dirname(__DIR__) . '/lib/card.php';
require_once dirname(__DIR__) . '/lib/catalog.php';
require_once dirname(__DIR__) . '/lib/store.php';

header('Content-Type: application/json; charset=utf-8');
requireAdmin();

$action = $_GET['action'] ?? $_POST['action'] ?? '';

if ($action === 'card' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode(['success' => true, 'layout' => loadCardLayout()], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'card' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $raw = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($raw)) {
        $raw = json_decode((string)($_POST['layout'] ?? ''), true);
    }
    if (!is_array($raw)) {
        echo json_encode(['success' => false, 'message' => 'Макет карточки пуст.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (!saveCardLayout($raw)) {
        echo json_encode(['success' => false, 'message' => 'Не удалось сохранить макет.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    echo json_encode(['success' => true, 'layout' => loadCardLayout()], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'logo' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $error = !empty($_POST['clear']) ? clearCardLogo() : saveCardLogo($_FILES['logo'] ?? []);
    if ($error !== '') {
        echo json_encode(['success' => false, 'message' => $error], JSON_UNESCAPED_UNICODE);
        exit;
    }
    echo json_encode(['success' => true, 'logo' => cardLogoUrl(true)], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'search') {
    $query = trim((string)($_GET['q'] ?? ''));
    $projectKey = requestedProjectKey($_GET);
    echo json_encode([
        'success' => true,
        'project' => $projectKey,
        'assets' => searchAssets($query, 80, $projectKey),
        'siteUrl' => publicSiteUrl(),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Неизвестное действие.'], JSON_UNESCAPED_UNICODE);

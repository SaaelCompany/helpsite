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

if ($action === 'printList') {
    $projectKey = requestedProjectKey($_GET);
    if (!projectUsesQr($projectKey)) {
        echo json_encode(['success' => false, 'message' => 'QR для этого проекта выключены.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $query = trim((string)($_GET['q'] ?? ''));
    $site = trim((string)($_GET['site'] ?? ''));
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = 200;
    $assets = searchAssets($query, 0, $projectKey, $site);
    $total = count($assets);
    $pages = max(1, (int)ceil($total / $limit));
    if ($page > $pages) {
        $page = $pages;
    }
    $slice = array_slice($assets, ($page - 1) * $limit, $limit);
    $items = [];
    foreach ($slice as $asset) {
        $items[] = [
            'key' => $asset['key'],
            'name' => $asset['name'],
            'site' => assetSiteLabel($asset),
            'type' => $asset['type'],
            'sn' => $asset['sn'],
            'inv' => $asset['inv'],
            'room' => $asset['room'],
        ];
    }
    echo json_encode([
        'success' => true,
        'project' => $projectKey,
        'page' => $page,
        'pages' => $pages,
        'limit' => $limit,
        'from' => $total ? (($page - 1) * $limit + 1) : 0,
        'to' => min($total, $page * $limit),
        'total' => $total,
        'assets' => $items,
        'siteUrl' => publicSiteUrl(),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'printKeys') {
    $projectKey = requestedProjectKey($_GET);
    if (!projectUsesQr($projectKey)) {
        echo json_encode(['success' => false, 'message' => 'QR для этого проекта выключены.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $query = trim((string)($_GET['q'] ?? ''));
    $site = trim((string)($_GET['site'] ?? ''));
    $keys = [];
    foreach (searchAssets($query, 0, $projectKey, $site) as $asset) {
        $keys[] = $asset['key'];
    }
    echo json_encode([
        'success' => true,
        'project' => $projectKey,
        'keys' => $keys,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'printAssets' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $raw = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($raw)) {
        $raw = $_POST;
    }
    $projectKey = requestedProjectKey($raw);
    $keys = $raw['keys'] ?? [];
    if (!is_array($keys)) {
        $keys = [];
    }
    $assets = [];
    foreach ($keys as $key) {
        $asset = findAsset($key, $projectKey);
        if ($asset) {
            $assets[] = publicAsset($asset);
        }
        if (count($assets) >= 200) {
            break;
        }
    }
    echo json_encode([
        'success' => true,
        'project' => $projectKey,
        'assets' => $assets,
        'siteUrl' => publicSiteUrl(),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Неизвестное действие.'], JSON_UNESCAPED_UNICODE);

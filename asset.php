<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/lib/catalog.php';

if (isset($_GET['branches'])) {
    echo json_encode([
        'success' => true,
        'branches' => catalogBranches(),
        'count' => count(loadCatalog()['assets']),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$key = normalizeAssetKey($_GET['key'] ?? '');
if ($key === '') {
    echo json_encode(['success' => false, 'message' => 'Укажите ключ оборудования.'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (!isValidAssetKey($key)) {
    echo json_encode(['success' => false, 'message' => 'Ключ оборудования указан неверно.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$asset = findAsset($key);
if (!$asset) {
    echo json_encode([
        'success' => false,
        'key' => $key,
        'message' => 'Оборудование с таким ключом не найдено.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode([
    'success' => true,
    'asset' => publicAsset($asset),
], JSON_UNESCAPED_UNICODE);

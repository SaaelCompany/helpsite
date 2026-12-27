<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/lib/catalog.php';
require_once __DIR__ . '/lib/projects.php';
require_once __DIR__ . '/lib/store.php';

if (isset($_GET['projects'])) {
    echo json_encode([
        'success' => true,
        'projects' => publicProjects(),
        'default' => defaultProjectKey(),
        'page' => pickerPageText(),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$projectKey = requestedProjectKey($_GET);

if (isset($_GET['branches'])) {
    echo json_encode([
        'success' => true,
        'project' => $projectKey,
        'branches' => catalogBranches($projectKey),
        'count' => count(loadCatalog($projectKey)['assets']),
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

$preferred = normalizeProjectKey($_GET['project'] ?? '');
list($foundProject, $asset) = findAssetProject($key, $preferred);
if (!$asset) {
    echo json_encode([
        'success' => false,
        'key' => $key,
        'project' => $foundProject,
        'message' => 'Оборудование с таким ключом не найдено.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$asset = publicAsset($asset);
$asset['project'] = $foundProject;
$project = findProject($foundProject);

echo json_encode([
    'success' => true,
    'project' => $foundProject,
    'projectName' => $project ? $project['name'] : $foundProject,
    'mailFromDomain' => $project ? $project['mailFromDomain'] : '@bzklinika.ru',
    'asset' => $asset,
], JSON_UNESCAPED_UNICODE);

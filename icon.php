<?php
require_once __DIR__ . '/lib/projects.php';

$projectKey = normalizeProjectKey($_GET['project'] ?? '');
$path = $projectKey !== '' ? projectIconFile($projectKey) : '';
if ($path === '' || !is_file($path)) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . projectIconMime($path));
header('Cache-Control: public, max-age=300');
header('Content-Length: ' . filesize($path));
readfile($path);

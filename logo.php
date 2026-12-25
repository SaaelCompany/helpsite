<?php
require_once __DIR__ . '/lib/card.php';

$path = cardLogoFile();
if ($path === '' || !is_file($path)) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . cardLogoMime($path));
header('Cache-Control: public, max-age=60');
header('Content-Length: ' . filesize($path));
readfile($path);

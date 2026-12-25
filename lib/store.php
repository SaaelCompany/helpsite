<?php

function dataDir() {
    $dir = dirname(__DIR__) . '/data';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    return $dir;
}

function readJsonFile($path, $fallback) {
    if (!is_file($path)) {
        return $fallback;
    }
    $decoded = json_decode((string)file_get_contents($path), true);
    return is_array($decoded) ? $decoded : $fallback;
}

function writeJsonFile($path, $payload) {
    $dir = dirname($path);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $tmp = $path . '.tmp';
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    if ($json === false) {
        return false;
    }
    if (file_put_contents($tmp, $json, LOCK_EX) === false) {
        return false;
    }
    return rename($tmp, $path);
}

function defaultSettings() {
    return [
        'siteUrl' => '',
        'recipient' => 'help@bzklinika.ru',
        'mailFromDomain' => '@bzklinika.ru',
    ];
}

function loadSettings() {
    $settings = readJsonFile(dataDir() . '/settings.json', defaultSettings());
    return array_merge(defaultSettings(), $settings);
}

function saveSettings($settings) {
    return writeJsonFile(dataDir() . '/settings.json', array_merge(defaultSettings(), $settings));
}

function publicSiteUrl() {
    $settings = loadSettings();
    $configured = trim((string)$settings['siteUrl']);
    if ($configured !== '') {
        return rtrim($configured, '/');
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $script = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    if (substr($script, -6) === '/admin') {
        $script = substr($script, 0, -6);
    }
    if ($script === '/' || $script === '\\' || $script === '.') {
        $script = '';
    }
    return $scheme . '://' . $host . $script;
}

function ticketUrlForKey($key, $projectKey = '') {
    $url = publicSiteUrl() . '/index.html?key=' . rawurlencode($key);
    $projectKey = strtolower(trim((string)$projectKey));
    if ($projectKey !== '') {
        $url .= '&project=' . rawurlencode($projectKey);
    }
    return $url;
}

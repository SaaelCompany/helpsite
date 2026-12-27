<?php

function legacyDataDir() {
    return dirname(__DIR__) . '/data';
}

function storageDir() {
    return dirname(__DIR__) . '/storage';
}

function copyTree($from, $to) {
    if (!is_dir($from)) {
        return;
    }
    if (!is_dir($to) && !mkdir($to, 0755, true) && !is_dir($to)) {
        return;
    }
    $items = scandir($from);
    if (!is_array($items)) {
        return;
    }
    foreach ($items as $item) {
        if ($item === '.' || $item === '..' || $item === '.htaccess' || $item === '.gitkeep') {
            continue;
        }
        $source = $from . '/' . $item;
        $target = $to . '/' . $item;
        if (is_dir($source)) {
            copyTree($source, $target);
        } elseif (is_file($source) && !is_file($target)) {
            copy($source, $target);
        }
    }
}

function migrateLegacyData() {
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $storage = storageDir();
    if (!is_dir($storage)) {
        mkdir($storage, 0755, true);
    }
    if (is_file($storage . '/projects.json')) {
        return;
    }
    $legacy = legacyDataDir();
    if (is_file($legacy . '/projects.json') || is_file($legacy . '/users.json') || is_file($legacy . '/equipment.json')) {
        copyTree($legacy, $storage);
    }
}

function dataDir() {
    migrateLegacyData();
    $dir = storageDir();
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
        'pickerBrand' => 'Клиника «Будь Здоров»',
        'pickerTitle' => 'Выберите проект',
        'pickerLead' => 'Откройте нужное направление и оставьте заявку. Если на оборудовании есть QR-код, его можно отсканировать сразу.',
        'pickerQrMeta' => 'Можно отсканировать QR на оборудовании',
        'pickerPlainMeta' => 'Заявка без QR-кода',
        'pickerOpen' => 'Открыть заявку',
        'pickerAdmin' => 'Вход для администратора',
    ];
}

function pickerPageText() {
    $settings = loadSettings();
    $defaults = defaultSettings();
    $text = [];
    foreach (['pickerBrand', 'pickerTitle', 'pickerLead', 'pickerQrMeta', 'pickerPlainMeta', 'pickerOpen', 'pickerAdmin'] as $key) {
        $value = trim((string)($settings[$key] ?? ''));
        $text[$key] = $value !== '' ? $value : $defaults[$key];
    }
    return $text;
}

function loadSettings() {
    $settings = readJsonFile(dataDir() . '/settings.json', defaultSettings());
    return array_merge(defaultSettings(), $settings);
}

function saveSettings($settings) {
    $clean = array_merge(defaultSettings(), $settings);
    unset($clean['mailFrom'], $clean['smtpHost'], $clean['smtpPort'], $clean['smtpUser'], $clean['smtpPassword']);
    return writeJsonFile(dataDir() . '/settings.json', $clean);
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
    $url = publicSiteUrl() . '/form.html?key=' . rawurlencode($key);
    $projectKey = strtolower(trim((string)$projectKey));
    if ($projectKey !== '') {
        $url .= '&project=' . rawurlencode($projectKey);
    }
    return $url;
}

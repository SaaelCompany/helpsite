<?php

function catalogPath() {
    return dirname(__DIR__) . '/data/equipment.json';
}

function loadCatalog() {
    static $catalog = null;
    static $mtime = null;
    $path = catalogPath();
    $currentMtime = is_file($path) ? filemtime($path) : 0;
    if ($catalog !== null && $mtime === $currentMtime) {
        return $catalog;
    }
    $mtime = $currentMtime;
    if (!is_file($path)) {
        $catalog = ['count' => 0, 'branches' => [], 'assets' => []];
        return $catalog;
    }
    $decoded = json_decode(file_get_contents($path), true);
    if (!is_array($decoded)) {
        $catalog = ['count' => 0, 'branches' => [], 'assets' => []];
        return $catalog;
    }
    $catalog = $decoded;
    if (!isset($catalog['assets']) || !is_array($catalog['assets'])) {
        $catalog['assets'] = [];
    }
    if (!isset($catalog['branches']) || !is_array($catalog['branches'])) {
        $catalog['branches'] = [];
    }
    return $catalog;
}

function normalizeAssetKey($key) {
    $key = strtoupper(trim((string)$key));
    $key = preg_replace('/\s+/', '', $key);
    return $key;
}

function isValidAssetKey($key) {
    return (bool)preg_match('/^[A-Z0-9][A-Z0-9._-]{1,63}$/', $key);
}

function findAsset($key) {
    $key = normalizeAssetKey($key);
    if ($key === '' || !isValidAssetKey($key)) {
        return null;
    }
    $catalog = loadCatalog();
    if (!isset($catalog['assets'][$key]) || !is_array($catalog['assets'][$key])) {
        return null;
    }
    return $catalog['assets'][$key];
}

function catalogBranches() {
    $catalog = loadCatalog();
    $branches = [];
    foreach ($catalog['branches'] as $branch) {
        $branch = trim((string)$branch);
        if ($branch !== '') {
            $branches[] = $branch;
        }
    }
    return $branches;
}

function branchFromSite($site) {
    $parts = array_values(array_filter(array_map('trim', explode('/', (string)$site)), function ($part) {
        return $part !== '';
    }));
    if (!$parts) {
        return '';
    }
    if ($parts[0] === 'Москва') {
        return 'Москва';
    }
    if ($parts[0] === 'Регионы' && isset($parts[1])) {
        return $parts[1];
    }
    return $parts[0];
}

function searchAssets($query, $limit = 50) {
    $query = trim((string)$query);
    $exact = $query !== '' ? findAsset($query) : null;
    if ($exact) {
        return [publicAsset($exact)];
    }
    $catalog = loadCatalog();
    $out = [];
    foreach ($catalog['assets'] as $asset) {
        if ($query !== '') {
            $haystack = mb_strtoupper(($asset['key'] ?? '') . ' ' . ($asset['name'] ?? '') . ' ' . ($asset['site'] ?? '') . ' ' . ($asset['inv'] ?? '') . ' ' . ($asset['sn'] ?? ''));
            if (mb_strpos($haystack, mb_strtoupper($query)) === false) {
                continue;
            }
        }
        $out[] = publicAsset($asset);
        if (count($out) >= $limit) {
            break;
        }
    }
    return $out;
}

function publicAsset($asset) {
    if (!is_array($asset)) {
        return null;
    }
    $fields = ['key', 'name', 'type', 'status', 'site', 'branch', 'mol', 'issued', 'model', 'vendor', 'sn', 'room', 'inv'];
    $out = [];
    foreach ($fields as $field) {
        $out[$field] = isset($asset[$field]) ? (string)$asset[$field] : '';
    }
    if ($out['branch'] === '' && $out['site'] !== '') {
        $out['branch'] = branchFromSite($out['site']);
    }
    return $out;
}

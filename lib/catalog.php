<?php

require_once __DIR__ . '/projects.php';

function catalogPath($projectKey = null) {
    $projectKey = normalizeProjectKey($projectKey ?: defaultProjectKey());
    $path = projectDir($projectKey) . '/equipment.json';
    if (!is_file($path) && $projectKey === 'bzso') {
        $legacy = dirname(__DIR__) . '/data/equipment.json';
        if (is_file($legacy)) {
            return $legacy;
        }
    }
    return $path;
}

function loadCatalog($projectKey = null) {
    static $cache = [];
    $projectKey = normalizeProjectKey($projectKey ?: defaultProjectKey());
    $path = catalogPath($projectKey);
    $currentMtime = is_file($path) ? filemtime($path) : 0;
    if (isset($cache[$projectKey]) && $cache[$projectKey]['mtime'] === $currentMtime) {
        return $cache[$projectKey]['catalog'];
    }
    if (!is_file($path)) {
        $catalog = ['count' => 0, 'branches' => [], 'assets' => [], 'project' => $projectKey];
        $cache[$projectKey] = ['mtime' => $currentMtime, 'catalog' => $catalog];
        return $catalog;
    }
    $decoded = json_decode(file_get_contents($path), true);
    if (!is_array($decoded)) {
        $catalog = ['count' => 0, 'branches' => [], 'assets' => [], 'project' => $projectKey];
        $cache[$projectKey] = ['mtime' => $currentMtime, 'catalog' => $catalog];
        return $catalog;
    }
    $catalog = $decoded;
    if (!isset($catalog['assets']) || !is_array($catalog['assets'])) {
        $catalog['assets'] = [];
    }
    if (!isset($catalog['branches']) || !is_array($catalog['branches'])) {
        $catalog['branches'] = [];
    }
    $catalog['project'] = $projectKey;
    $cache[$projectKey] = ['mtime' => $currentMtime, 'catalog' => $catalog];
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

function findAsset($key, $projectKey = null) {
    $key = normalizeAssetKey($key);
    if ($key === '' || !isValidAssetKey($key)) {
        return null;
    }
    $catalog = loadCatalog($projectKey);
    if (!isset($catalog['assets'][$key]) || !is_array($catalog['assets'][$key])) {
        return null;
    }
    $asset = $catalog['assets'][$key];
    $asset['project'] = $catalog['project'];
    return $asset;
}

function catalogBranches($projectKey = null) {
    $catalog = loadCatalog($projectKey);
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

function searchAssets($query, $limit = 50, $projectKey = null) {
    $query = trim((string)$query);
    $exact = $query !== '' ? findAsset($query, $projectKey) : null;
    if ($exact) {
        return [publicAsset($exact)];
    }
    $catalog = loadCatalog($projectKey);
    $out = [];
    foreach ($catalog['assets'] as $asset) {
        if ($query !== '') {
            $haystack = mb_strtoupper(($asset['key'] ?? '') . ' ' . ($asset['name'] ?? '') . ' ' . ($asset['site'] ?? '') . ' ' . ($asset['inv'] ?? '') . ' ' . ($asset['sn'] ?? ''));
            if (mb_strpos($haystack, mb_strtoupper($query)) === false) {
                continue;
            }
        }
        $asset['project'] = $catalog['project'];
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
    $fields = ['key', 'name', 'type', 'status', 'site', 'branch', 'mol', 'issued', 'model', 'vendor', 'sn', 'room', 'inv', 'project'];
    $out = [];
    foreach ($fields as $field) {
        $out[$field] = isset($asset[$field]) ? (string)$asset[$field] : '';
    }
    if ($out['branch'] === '' && $out['site'] !== '') {
        $out['branch'] = branchFromSite($out['site']);
    }
    return $out;
}

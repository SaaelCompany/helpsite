<?php

require_once __DIR__ . '/projects.php';

function catalogPath($projectKey = null) {
    $projectKey = normalizeProjectKey($projectKey ?: defaultProjectKey());
    $path = projectDir($projectKey) . '/equipment.json';
    if (!is_file($path) && $projectKey === 'bzso') {
        $legacy = dataDir() . '/equipment.json';
        if (!is_file($legacy)) {
            $legacy = legacyDataDir() . '/equipment.json';
        }
        if (is_file($legacy)) {
            return $legacy;
        }
    }
    return $path;
}

function catalogCacheStore($projectKey = null, $entry = null, $reset = false) {
    static $cache = [];
    if ($reset) {
        if ($projectKey === null) {
            $cache = [];
        } else {
            unset($cache[$projectKey]);
        }
        return $cache;
    }
    if ($entry !== null) {
        $cache[$projectKey] = $entry;
    }
    return $cache;
}

function resetCatalogCache($projectKey = null) {
    catalogCacheStore($projectKey, null, true);
}

function loadCatalog($projectKey = null) {
    $projectKey = normalizeProjectKey($projectKey ?: defaultProjectKey());
    $path = catalogPath($projectKey);
    $currentMtime = is_file($path) ? filemtime($path) : 0;
    $currentSize = is_file($path) ? filesize($path) : 0;
    $cache = catalogCacheStore();
    if (isset($cache[$projectKey]) && $cache[$projectKey]['mtime'] === $currentMtime && $cache[$projectKey]['size'] === $currentSize) {
        return $cache[$projectKey]['catalog'];
    }
    if (!is_file($path)) {
        $catalog = ['count' => 0, 'branches' => [], 'assets' => [], 'project' => $projectKey];
        catalogCacheStore($projectKey, ['mtime' => $currentMtime, 'size' => $currentSize, 'catalog' => $catalog]);
        return $catalog;
    }
    $decoded = json_decode(file_get_contents($path), true);
    if (!is_array($decoded)) {
        $catalog = ['count' => 0, 'branches' => [], 'assets' => [], 'project' => $projectKey];
        catalogCacheStore($projectKey, ['mtime' => $currentMtime, 'size' => $currentSize, 'catalog' => $catalog]);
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
    $cleaned = stripCatalogPersonalData($catalog);
    if ($cleaned) {
        require_once __DIR__ . '/xlsx.php';
        saveCatalog($catalog, $projectKey);
        $currentMtime = is_file($path) ? filemtime($path) : $currentMtime;
        $currentSize = is_file($path) ? filesize($path) : $currentSize;
    }
    catalogCacheStore($projectKey, ['mtime' => $currentMtime, 'size' => $currentSize, 'catalog' => $catalog]);
    return $catalog;
}

function stripCatalogPersonalData(&$catalog) {
    $changed = false;
    if (!isset($catalog['assets']) || !is_array($catalog['assets'])) {
        return false;
    }
    foreach ($catalog['assets'] as $key => $asset) {
        if (!is_array($asset)) {
            continue;
        }
        if (array_key_exists('mol', $asset) || array_key_exists('issued', $asset)) {
            unset($catalog['assets'][$key]['mol'], $catalog['assets'][$key]['issued']);
            $changed = true;
        }
    }
    return $changed;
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

function catalogSites($projectKey = null) {
    $catalog = loadCatalog($projectKey);
    $sites = [];
    foreach ($catalog['assets'] as $asset) {
        $site = trim((string)($asset['site'] ?? ''));
        if ($site === '') {
            $site = 'Без площадки';
        }
        $sites[$site] = true;
    }
    $list = array_keys($sites);
    sort($list, SORT_STRING);
    return $list;
}

function emptyCatalog($projectKey) {
    return [
        'count' => 0,
        'branches' => [],
        'assets' => [],
        'source' => 'пустой справочник',
        'updatedAt' => date('c'),
        'project' => normalizeProjectKey($projectKey),
    ];
}

function catalogBranchList($assets) {
    $formBranches = ['Москва', 'Санкт-Петербург', 'Уфа', 'Усть-Лабинск', 'Казань', 'Нижний Новгород', 'Краснодар', 'Сочи', 'Каменск-Уральский'];
    $branches = [];
    $seen = [];
    foreach ($formBranches as $branch) {
        $branches[] = $branch;
        $seen[$branch] = true;
    }
    foreach ($assets as $asset) {
        $branch = trim((string)($asset['branch'] ?? ''));
        if ($branch === '' && !empty($asset['site'])) {
            $branch = branchFromSite($asset['site']);
        }
        if ($branch !== '' && empty($seen[$branch])) {
            $branches[] = $branch;
            $seen[$branch] = true;
        }
    }
    return $branches;
}

function normalizeCatalogAsset($asset) {
    $key = normalizeAssetKey($asset['key'] ?? '');
    if ($key === '' || !isValidAssetKey($key)) {
        return null;
    }
    $site = trim((string)($asset['site'] ?? ''));
    $branch = trim((string)($asset['branch'] ?? ''));
    if ($branch === '' && $site !== '') {
        $branch = branchFromSite($site);
    }
    return [
        'key' => $key,
        'name' => trim((string)($asset['name'] ?? '')),
        'type' => trim((string)($asset['type'] ?? '')),
        'status' => trim((string)($asset['status'] ?? '')),
        'site' => $site,
        'branch' => $branch,
        'model' => trim((string)($asset['model'] ?? '')),
        'vendor' => trim((string)($asset['vendor'] ?? '')),
        'sn' => trim((string)($asset['sn'] ?? '')),
        'room' => trim((string)($asset['room'] ?? '')),
        'inv' => trim((string)($asset['inv'] ?? '')),
    ];
}

function upsertCatalogAsset($projectKey, $asset) {
    require_once __DIR__ . '/xlsx.php';
    $normalized = normalizeCatalogAsset($asset);
    if (!$normalized) {
        return 'Ключ оборудования указан неверно.';
    }
    if ($normalized['name'] === '') {
        return 'Укажите название оборудования.';
    }
    $catalog = loadCatalog($projectKey);
    if (!isset($catalog['assets']) || !is_array($catalog['assets'])) {
        $catalog = emptyCatalog($projectKey);
    }
    $catalog['assets'][$normalized['key']] = $normalized;
    $catalog['count'] = count($catalog['assets']);
    $catalog['branches'] = catalogBranchList($catalog['assets']);
    $catalog['updatedAt'] = date('c');
    if (empty($catalog['source']) || $catalog['source'] === 'пустой справочник') {
        $catalog['source'] = 'ручное заполнение';
    }
    return saveCatalog($catalog, $projectKey) ? '' : 'Не удалось сохранить оборудование.';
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

function assetSiteLabel($asset) {
    $site = trim((string)($asset['site'] ?? ''));
    return $site !== '' ? $site : 'Без площадки';
}

function searchAssets($query, $limit = 50, $projectKey = null, $site = '') {
    $query = trim((string)$query);
    $site = trim((string)$site);
    $exact = $query !== '' ? findAsset($query, $projectKey) : null;
    if ($exact) {
        if ($site === '' || assetSiteLabel($exact) === $site) {
            return [publicAsset($exact)];
        }
        return [];
    }
    $catalog = loadCatalog($projectKey);
    $out = [];
    foreach ($catalog['assets'] as $asset) {
        if ($site !== '' && assetSiteLabel($asset) !== $site) {
            continue;
        }
        if ($query !== '') {
            $haystack = mb_strtoupper(($asset['key'] ?? '') . ' ' . ($asset['name'] ?? '') . ' ' . ($asset['site'] ?? '') . ' ' . ($asset['inv'] ?? '') . ' ' . ($asset['sn'] ?? ''));
            if (mb_strpos($haystack, mb_strtoupper($query)) === false) {
                continue;
            }
        }
        $asset['project'] = $catalog['project'];
        $out[] = publicAsset($asset);
    }
    usort($out, function ($left, $right) {
        $siteCmp = strcasecmp(assetSiteLabel($left), assetSiteLabel($right));
        if ($siteCmp !== 0) {
            return $siteCmp;
        }
        return strcasecmp((string)($left['key'] ?? ''), (string)($right['key'] ?? ''));
    });
    if ($limit > 0 && count($out) > $limit) {
        $out = array_slice($out, 0, $limit);
    }
    return $out;
}

function publicAsset($asset) {
    if (!is_array($asset)) {
        return null;
    }
    $fields = ['key', 'name', 'type', 'status', 'site', 'branch', 'model', 'vendor', 'sn', 'room', 'inv', 'project'];
    $out = [];
    foreach ($fields as $field) {
        $out[$field] = isset($asset[$field]) ? (string)$asset[$field] : '';
    }
    if ($out['branch'] === '' && $out['site'] !== '') {
        $out['branch'] = branchFromSite($out['site']);
    }
    return $out;
}

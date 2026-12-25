<?php

require_once __DIR__ . '/store.php';

function projectsPath() {
    return dataDir() . '/projects.json';
}

function projectDir($projectKey) {
    return dataDir() . '/projects/' . normalizeProjectKey($projectKey);
}

function transliterateProjectKey($key) {
    $map = [
        'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e', 'ё' => 'e',
        'ж' => 'zh', 'з' => 'z', 'и' => 'i', 'й' => 'y', 'к' => 'k', 'л' => 'l', 'м' => 'm',
        'н' => 'n', 'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'у' => 'u',
        'ф' => 'f', 'х' => 'h', 'ц' => 'c', 'ч' => 'ch', 'ш' => 'sh', 'щ' => 'sch', 'ъ' => '',
        'ы' => 'y', 'ь' => '', 'э' => 'e', 'ю' => 'yu', 'я' => 'ya',
    ];
    $key = mb_strtolower(trim((string)$key));
    $key = strtr($key, $map);
    $key = preg_replace('/[^a-z0-9_-]+/', '-', $key);
    $key = trim($key, '-_');
    return $key;
}

function normalizeProjectKey($key) {
    $key = transliterateProjectKey($key);
    $key = preg_replace('/\s+/', '', $key);
    return $key;
}

function isValidProjectKey($key) {
    return (bool)preg_match('/^[a-z0-9][a-z0-9_-]{1,31}$/', $key);
}

function defaultProject() {
    $settings = loadSettings();
    return [
        'key' => 'bzso',
        'name' => 'Будь Здоров',
        'recipient' => $settings['recipient'] ?: 'help@bzklinika.ru',
        'mailFromDomain' => $settings['mailFromDomain'] ?: '@bzklinika.ru',
    ];
}

function ensureProjects() {
    $path = projectsPath();
    $data = readJsonFile($path, ['projects' => []]);
    if (!isset($data['projects']) || !is_array($data['projects'])) {
        $data['projects'] = [];
    }
    if (!$data['projects']) {
        $data['projects'][] = defaultProject();
        writeJsonFile($path, $data);
    }
    foreach ($data['projects'] as $project) {
        $key = normalizeProjectKey($project['key'] ?? '');
        if ($key === '' || !isValidProjectKey($key)) {
            continue;
        }
        $dir = projectDir($key);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $catalog = $dir . '/equipment.json';
        $legacy = dataDir() . '/equipment.json';
        if (!is_file($catalog) && $key === 'bzso' && is_file($legacy)) {
            copy($legacy, $catalog);
        }
    }
    return $data;
}

function loadProjects() {
    $data = ensureProjects();
    $projects = [];
    foreach ($data['projects'] as $project) {
        $normalized = normalizeProject($project);
        if ($normalized) {
            $projects[] = $normalized;
        }
    }
    return $projects;
}

function normalizeProject($project) {
    if (!is_array($project)) {
        return null;
    }
    $key = normalizeProjectKey($project['key'] ?? '');
    if ($key === '' || !isValidProjectKey($key)) {
        return null;
    }
    $recipient = trim((string)($project['recipient'] ?? ''));
    $domain = trim((string)($project['mailFromDomain'] ?? '@bzklinika.ru'));
    if ($domain !== '' && $domain[0] !== '@') {
        $domain = '@' . $domain;
    }
    return [
        'key' => $key,
        'name' => trim((string)($project['name'] ?? $key)) ?: $key,
        'recipient' => $recipient,
        'mailFromDomain' => $domain !== '' ? $domain : '@bzklinika.ru',
    ];
}

function saveProjects($projects) {
    $clean = [];
    foreach ($projects as $project) {
        $normalized = normalizeProject($project);
        if ($normalized) {
            $clean[] = $normalized;
        }
    }
    return writeJsonFile(projectsPath(), ['projects' => $clean]);
}

function findProject($key) {
    $key = normalizeProjectKey($key);
    if ($key === '') {
        return null;
    }
    foreach (loadProjects() as $project) {
        if ($project['key'] === $key) {
            return $project;
        }
    }
    return null;
}

function defaultProjectKey() {
    $projects = loadProjects();
    return $projects ? $projects[0]['key'] : 'bzso';
}

function resolveProject($key) {
    $project = findProject($key);
    if ($project) {
        return $project;
    }
    return findProject(defaultProjectKey());
}

function createProject($key, $name, $recipient, $mailFromDomain = '@bzklinika.ru') {
    $name = trim((string)$name);
    $key = trim((string)$key);
    if ($key === '' && $name !== '') {
        $key = $name;
    }
    $project = normalizeProject([
        'key' => $key,
        'name' => $name,
        'recipient' => $recipient,
        'mailFromDomain' => $mailFromDomain,
    ]);
    if (!$project) {
        return 'Ключ проекта: латиница или русское название, от 2 до 32 символов после преобразования.';
    }
    if ($project['name'] === '') {
        return 'Укажите название проекта.';
    }
    if ($project['recipient'] === '' || !filter_var($project['recipient'], FILTER_VALIDATE_EMAIL)) {
        return 'Укажите корректный адрес почты для заявок.';
    }
    if (findProject($project['key'])) {
        return 'Проект с таким ключом уже есть.';
    }
    $projects = loadProjects();
    $projects[] = $project;
    if (!saveProjects($projects)) {
        return 'Не удалось сохранить проект. Проверьте права на запись в папку data/.';
    }
    $dir = projectDir($project['key']);
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        return 'Проект создан, но не удалось создать папку справочника. Проверьте права на запись в папку data/.';
    }
    require_once __DIR__ . '/xlsx.php';
    if (!is_file($dir . '/equipment.json') && !saveCatalog(emptyCatalog($project['key']), $project['key'])) {
        return 'Проект создан, но не удалось создать пустой справочник. Проверьте права на запись в папку data/.';
    }
    return '';
}

function updateProject($key, $name, $recipient, $mailFromDomain = '@bzklinika.ru') {
    $key = normalizeProjectKey($key);
    $projects = loadProjects();
    $found = false;
    foreach ($projects as $index => $project) {
        if ($project['key'] !== $key) {
            continue;
        }
        $updated = normalizeProject([
            'key' => $key,
            'name' => $name,
            'recipient' => $recipient,
            'mailFromDomain' => $mailFromDomain,
        ]);
        if (!$updated || $updated['name'] === '') {
            return 'Укажите название проекта.';
        }
        if ($updated['recipient'] === '' || !filter_var($updated['recipient'], FILTER_VALIDATE_EMAIL)) {
            return 'Укажите корректный адрес почты для заявок.';
        }
        $projects[$index] = $updated;
        $found = true;
        break;
    }
    if (!$found) {
        return 'Проект не найден.';
    }
    return saveProjects($projects) ? '' : 'Не удалось сохранить проект.';
}

function findAssetProject($assetKey, $preferredProject = '') {
    require_once __DIR__ . '/catalog.php';
    $preferredProject = normalizeProjectKey($preferredProject);
    if ($preferredProject !== '' && findProject($preferredProject)) {
        $asset = findAsset($assetKey, $preferredProject);
        if ($asset) {
            return [$preferredProject, $asset];
        }
    }
    foreach (loadProjects() as $project) {
        if ($project['key'] === $preferredProject) {
            continue;
        }
        $asset = findAsset($assetKey, $project['key']);
        if ($asset) {
            return [$project['key'], $asset];
        }
    }
    $fallback = $preferredProject !== '' && findProject($preferredProject) ? $preferredProject : defaultProjectKey();
    return [$fallback, null];
}

function requestedProjectKey($source = null) {
    if ($source === null) {
        $source = array_merge($_GET, $_POST);
    }
    $key = normalizeProjectKey($source['project'] ?? '');
    if ($key !== '' && findProject($key)) {
        return $key;
    }
    return defaultProjectKey();
}

function publicProjects() {
    $out = [];
    foreach (loadProjects() as $project) {
        $out[] = [
            'key' => $project['key'],
            'name' => $project['name'],
            'mailFromDomain' => $project['mailFromDomain'],
        ];
    }
    return $out;
}

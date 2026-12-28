<?php

require_once __DIR__ . '/store.php';
require_once __DIR__ . '/fields.php';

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
        'qrEnabled' => array_key_exists('qrEnabled', $project) ? !empty($project['qrEnabled']) : ($key === 'bzso'),
        'icon' => basename((string)($project['icon'] ?? '')),
        'fields' => normalizeProjectFields($project['fields'] ?? null),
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

function createProject($key, $name, $recipient, $mailFromDomain = '@bzklinika.ru', $qrEnabled = false) {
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
        'qrEnabled' => !empty($qrEnabled),
        'fields' => defaultProjectFields(),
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
        return 'Не удалось сохранить проект. Проверьте права на запись в папку storage/.';
    }
    $dir = projectDir($project['key']);
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        return 'Проект создан, но не удалось создать папку справочника. Проверьте права на запись в папку storage/.';
    }
    require_once __DIR__ . '/xlsx.php';
    if (!is_file($dir . '/equipment.json') && !saveCatalog(emptyCatalog($project['key']), $project['key'])) {
        return 'Проект создан, но не удалось создать пустой справочник. Проверьте права на запись в папку storage/.';
    }
    return '';
}

function updateProject($key, $name, $recipient, $mailFromDomain = '@bzklinika.ru', $qrEnabled = false) {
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
            'qrEnabled' => !empty($qrEnabled),
            'icon' => $project['icon'] ?? '',
            'fields' => $project['fields'] ?? defaultProjectFields(),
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
        return [$preferredProject, findAsset($assetKey, $preferredProject)];
    }
    foreach (loadProjects() as $project) {
        $asset = findAsset($assetKey, $project['key']);
        if ($asset) {
            return [$project['key'], $asset];
        }
    }
    return [defaultProjectKey(), null];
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
    require_once __DIR__ . '/catalog.php';
    $out = [];
    foreach (loadProjects() as $project) {
        $catalog = loadCatalog($project['key']);
        $out[] = [
            'key' => $project['key'],
            'name' => $project['name'],
            'mailFromDomain' => $project['mailFromDomain'],
            'assets' => (int)($catalog['count'] ?? count($catalog['assets'])),
            'qrEnabled' => !empty($project['qrEnabled']),
            'icon' => projectIconUrl($project['key']),
            'fields' => publicProjectFields($project),
        ];
    }
    return $out;
}

function projectUsesQr($projectOrKey) {
    $project = is_array($projectOrKey) ? $projectOrKey : findProject($projectOrKey);
    return is_array($project) && !empty($project['qrEnabled']);
}

function projectIconFile($projectKey) {
    $dir = projectDir($projectKey);
    foreach (['png', 'jpg', 'jpeg', 'webp', 'ico'] as $ext) {
        $path = $dir . '/icon.' . $ext;
        if (is_file($path)) {
            return $path;
        }
    }
    return '';
}

function projectIconUrl($projectKey) {
    return projectIconFile($projectKey) !== '' ? ('icon.php?project=' . rawurlencode(normalizeProjectKey($projectKey))) : '';
}

function projectIconMime($path) {
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    $map = [
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'ico' => 'image/x-icon',
    ];
    return $map[$ext] ?? 'application/octet-stream';
}

function saveProjectIcon($projectKey, $file) {
    $projectKey = normalizeProjectKey($projectKey);
    if (!findProject($projectKey)) {
        return 'Проект не найден.';
    }
    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return 'Выберите файл иконки.';
    }
    if (!empty($file['size']) && (int)$file['size'] > 1024 * 1024) {
        return 'Иконка должна быть не больше 1 МБ.';
    }
    $info = @getimagesize($file['tmp_name']);
    $mime = is_array($info) ? (string)($info['mime'] ?? '') : '';
    $extMap = [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
        'image/x-icon' => 'ico',
        'image/vnd.microsoft.icon' => 'ico',
    ];
    if (!isset($extMap[$mime])) {
        return 'Нужна иконка PNG, JPG, WEBP или ICO.';
    }
    $dir = projectDir($projectKey);
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        return 'Не удалось сохранить иконку. Проверьте права на запись в папку storage/.';
    }
    foreach (['png', 'jpg', 'jpeg', 'webp', 'ico'] as $ext) {
        $old = $dir . '/icon.' . $ext;
        if (is_file($old)) {
            unlink($old);
        }
    }
    $target = $dir . '/icon.' . $extMap[$mime];
    if (!move_uploaded_file($file['tmp_name'], $target)) {
        return 'Не удалось сохранить иконку. Проверьте права на запись в папку storage/.';
    }
    $projects = loadProjects();
    foreach ($projects as $index => $project) {
        if ($project['key'] === $projectKey) {
            $projects[$index]['icon'] = basename($target);
        }
    }
    return saveProjects($projects) ? '' : 'Иконка сохранена, но список проектов не обновился.';
}

function moveProject($projectKey, $direction) {
    $projectKey = normalizeProjectKey($projectKey);
    $projects = loadProjects();
    $index = null;
    foreach ($projects as $i => $project) {
        if ($project['key'] === $projectKey) {
            $index = $i;
            break;
        }
    }
    if ($index === null) {
        return 'Проект не найден.';
    }
    $target = $direction === 'up' ? $index - 1 : $index + 1;
    if ($target < 0 || $target >= count($projects)) {
        return '';
    }
    $swap = $projects[$target];
    $projects[$target] = $projects[$index];
    $projects[$index] = $swap;
    return saveProjects($projects) ? '' : 'Не удалось изменить порядок проектов.';
}

function removeProjectFiles($projectKey) {
    $projectKey = normalizeProjectKey($projectKey);
    if (!isValidProjectKey($projectKey)) {
        return;
    }
    $root = realpath(dataDir() . '/projects');
    $dir = realpath(projectDir($projectKey));
    if ($root === false || $dir === false || strpos($dir, $root . DIRECTORY_SEPARATOR) !== 0) {
        return;
    }
    foreach (glob($dir . '/*') ?: [] as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }
    @rmdir($dir);
}

function deleteProject($projectKey) {
    $projectKey = normalizeProjectKey($projectKey);
    $projects = loadProjects();
    $kept = [];
    $found = false;
    foreach ($projects as $project) {
        if ($project['key'] === $projectKey) {
            $found = true;
            continue;
        }
        $kept[] = $project;
    }
    if (!$found) {
        return 'Проект не найден.';
    }
    if (!$kept) {
        return 'Нельзя удалить последний проект.';
    }
    if (!saveProjects($kept)) {
        return 'Не удалось удалить проект.';
    }
    removeProjectFiles($projectKey);
    return '';
}

function clearProjectIcon($projectKey) {
    $projectKey = normalizeProjectKey($projectKey);
    $dir = projectDir($projectKey);
    foreach (['png', 'jpg', 'jpeg', 'webp', 'ico'] as $ext) {
        $old = $dir . '/icon.' . $ext;
        if (is_file($old)) {
            unlink($old);
        }
    }
    $projects = loadProjects();
    foreach ($projects as $index => $project) {
        if ($project['key'] === $projectKey) {
            $projects[$index]['icon'] = '';
        }
    }
    return saveProjects($projects) ? '' : 'Не удалось убрать иконку.';
}

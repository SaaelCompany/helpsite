<?php

require_once __DIR__ . '/store.php';

function cardPath() {
    return dataDir() . '/card.json';
}

function cardLogoFile() {
    foreach (['png', 'jpg', 'jpeg', 'webp', 'ico'] as $ext) {
        $path = dataDir() . '/card-logo.' . $ext;
        if (is_file($path)) {
            return $path;
        }
    }
    return '';
}

function cardLogoUrl($fromAdmin = false) {
    if (cardLogoFile() === '') {
        return '';
    }
    return ($fromAdmin ? '../' : '') . 'logo.php';
}

function cardLogoMime($path) {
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

function saveCardLogo($file) {
    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return 'Выберите файл логотипа.';
    }
    if (!empty($file['size']) && (int)$file['size'] > 2 * 1024 * 1024) {
        return 'Логотип должен быть не больше 2 МБ.';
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
        return 'Нужен логотип PNG, JPG, WEBP или ICO.';
    }
    foreach (['png', 'jpg', 'jpeg', 'webp', 'ico'] as $ext) {
        $old = dataDir() . '/card-logo.' . $ext;
        if (is_file($old)) {
            unlink($old);
        }
    }
    $target = dataDir() . '/card-logo.' . $extMap[$mime];
    return move_uploaded_file($file['tmp_name'], $target) ? '' : 'Не удалось сохранить логотип. Проверьте права на запись в папку storage/.';
}

function clearCardLogo() {
    foreach (['png', 'jpg', 'jpeg', 'webp', 'ico'] as $ext) {
        $old = dataDir() . '/card-logo.' . $ext;
        if (is_file($old)) {
            unlink($old);
        }
    }
    return '';
}

function defaultCardLayout() {
    return [
        'width' => 86,
        'height' => 54,
        'background' => '#ffffff',
        'elements' => [
            ['id' => 'qr1', 'kind' => 'qr', 'token' => 'asset', 'text' => '', 'x' => 3, 'y' => 4, 'w' => 22, 'h' => 22, 'fontSize' => 8, 'color' => '#0f172a', 'align' => 'left', 'bold' => false],
            ['id' => 'name1', 'kind' => 'field', 'token' => 'name', 'text' => '', 'x' => 28, 'y' => 4, 'w' => 55, 'h' => 11, 'fontSize' => 9, 'color' => '#0f172a', 'align' => 'left', 'bold' => true],
            ['id' => 'type1', 'kind' => 'field', 'token' => 'type', 'text' => '', 'x' => 28, 'y' => 16, 'w' => 55, 'h' => 6, 'fontSize' => 8, 'color' => '#334155', 'align' => 'left', 'bold' => false],
            ['id' => 'place1', 'kind' => 'field', 'token' => 'site', 'text' => '', 'x' => 28, 'y' => 23, 'w' => 55, 'h' => 8, 'fontSize' => 7, 'color' => '#334155', 'align' => 'left', 'bold' => false],
            ['id' => 'key1', 'kind' => 'field', 'token' => 'key', 'text' => '', 'x' => 28, 'y' => 33, 'w' => 55, 'h' => 7, 'fontSize' => 11, 'color' => '#0047BB', 'align' => 'left', 'bold' => true],
            ['id' => 'scan1', 'kind' => 'text', 'token' => '', 'text' => 'Сканируйте для заявки', 'x' => 28, 'y' => 43, 'w' => 55, 'h' => 6, 'fontSize' => 7, 'color' => '#64748b', 'align' => 'left', 'bold' => false],
        ],
    ];
}

function loadCardLayout() {
    $layout = readJsonFile(cardPath(), defaultCardLayout());
    return normalizeCardLayout($layout);
}

function saveCardLayout($layout) {
    return writeJsonFile(cardPath(), normalizeCardLayout($layout));
}

function cardNumber($value, $fallback, $min, $max) {
    if (!is_numeric($value)) {
        return $fallback;
    }
    $number = (float)$value;
    if ($number < $min) {
        return $min;
    }
    if ($number > $max) {
        return $max;
    }
    return $number;
}

function normalizeCardLayout($layout) {
    $base = defaultCardLayout();
    if (!is_array($layout)) {
        return $base;
    }
    $out = [
        'width' => cardNumber($layout['width'] ?? $base['width'], 86, 30, 200),
        'height' => cardNumber($layout['height'] ?? $base['height'], 54, 20, 200),
        'background' => preg_match('/^#[0-9a-fA-F]{6}$/', (string)($layout['background'] ?? '')) ? $layout['background'] : '#ffffff',
        'elements' => [],
    ];
    $kinds = ['text' => true, 'field' => true, 'qr' => true, 'logo' => true];
    $tokens = ['key' => true, 'name' => true, 'type' => true, 'status' => true, 'site' => true, 'branch' => true, 'room' => true, 'model' => true, 'vendor' => true, 'sn' => true, 'inv' => true, 'mol' => true];
    $aligns = ['left' => true, 'center' => true, 'right' => true];
    $elements = isset($layout['elements']) && is_array($layout['elements']) ? $layout['elements'] : $base['elements'];
    foreach ($elements as $index => $element) {
        if (!is_array($element)) {
            continue;
        }
        $kind = (string)($element['kind'] ?? 'text');
        if (empty($kinds[$kind])) {
            $kind = 'text';
        }
        $token = (string)($element['token'] ?? '');
        if ($kind === 'field' && empty($tokens[$token])) {
            $token = 'name';
        }
        if ($kind === 'qr') {
            $token = 'asset';
        }
        if ($kind === 'logo') {
            $token = 'logo';
        }
        $align = (string)($element['align'] ?? 'left');
        if (empty($aligns[$align])) {
            $align = 'left';
        }
        $color = (string)($element['color'] ?? '#0f172a');
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            $color = '#0f172a';
        }
        $out['elements'][] = [
            'id' => preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($element['id'] ?? ('el' . $index))) ?: ('el' . $index),
            'kind' => $kind,
            'token' => $token,
            'text' => mb_substr(trim((string)($element['text'] ?? '')), 0, 120),
            'x' => cardNumber($element['x'] ?? 0, 0, 0, 200),
            'y' => cardNumber($element['y'] ?? 0, 0, 0, 200),
            'w' => cardNumber($element['w'] ?? 20, 20, 4, 200),
            'h' => cardNumber($element['h'] ?? 8, 8, 4, 200),
            'fontSize' => cardNumber($element['fontSize'] ?? 8, 8, 5, 28),
            'color' => $color,
            'align' => $align,
            'bold' => !empty($element['bold']),
        ];
    }
    if (!$out['elements']) {
        $out['elements'] = $base['elements'];
    }
    return $out;
}

function cardFieldValue($asset, $token) {
    if (!is_array($asset)) {
        return '';
    }
    return trim((string)($asset[$token] ?? ''));
}

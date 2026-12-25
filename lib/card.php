<?php

require_once __DIR__ . '/store.php';

function cardPath() {
    return dataDir() . '/card.json';
}

function defaultCardLayout() {
    return [
        'width' => 86,
        'height' => 54,
        'background' => '#ffffff',
        'elements' => [
            ['id' => 'qr1', 'kind' => 'qr', 'token' => 'asset', 'text' => '', 'x' => 3, 'y' => 5, 'w' => 28, 'h' => 28, 'fontSize' => 8, 'color' => '#0f172a', 'align' => 'left', 'bold' => false],
            ['id' => 'name1', 'kind' => 'field', 'token' => 'name', 'text' => '', 'x' => 34, 'y' => 5, 'w' => 49, 'h' => 12, 'fontSize' => 9, 'color' => '#0f172a', 'align' => 'left', 'bold' => true],
            ['id' => 'type1', 'kind' => 'field', 'token' => 'type', 'text' => '', 'x' => 34, 'y' => 18, 'w' => 49, 'h' => 6, 'fontSize' => 8, 'color' => '#334155', 'align' => 'left', 'bold' => false],
            ['id' => 'place1', 'kind' => 'field', 'token' => 'site', 'text' => '', 'x' => 34, 'y' => 25, 'w' => 49, 'h' => 8, 'fontSize' => 7, 'color' => '#334155', 'align' => 'left', 'bold' => false],
            ['id' => 'key1', 'kind' => 'field', 'token' => 'key', 'text' => '', 'x' => 34, 'y' => 35, 'w' => 49, 'h' => 7, 'fontSize' => 11, 'color' => '#0047BB', 'align' => 'left', 'bold' => true],
            ['id' => 'scan1', 'kind' => 'text', 'token' => '', 'text' => 'Сканируйте для заявки', 'x' => 34, 'y' => 44, 'w' => 49, 'h' => 6, 'fontSize' => 7, 'color' => '#64748b', 'align' => 'left', 'bold' => false],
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
    $kinds = ['text' => true, 'field' => true, 'qr' => true];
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

<?php

require_once __DIR__ . '/catalog.php';

function xlsxSharedStrings($zip) {
    $xml = $zip->getFromName('xl/sharedStrings.xml');
    if ($xml === false) {
        return [];
    }
    $root = @simplexml_load_string($xml);
    if (!$root) {
        return [];
    }
    $root->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
    $strings = [];
    foreach ($root->si as $si) {
        $text = '';
        if (isset($si->t)) {
            $text .= (string)$si->t;
        }
        foreach ($si->r as $run) {
            $text .= (string)$run->t;
        }
        $strings[] = $text;
    }
    return $strings;
}

function xlsxCellValue($cell, $strings) {
    $type = (string)$cell['t'];
    if ($type === 's') {
        $index = (int)$cell->v;
        return $strings[$index] ?? '';
    }
    if ($type === 'inlineStr') {
        $text = '';
        if (isset($cell->is->t)) {
            $text .= (string)$cell->is->t;
        }
        if (isset($cell->is->r)) {
            foreach ($cell->is->r as $run) {
                $text .= (string)$run->t;
            }
        }
        return $text;
    }
    return isset($cell->v) ? (string)$cell->v : '';
}

function xlsxColLetter($ref) {
    return preg_replace('/\d+/', '', (string)$ref);
}

function xlsxClean($value) {
    $value = str_replace("\xc2\xa0", ' ', (string)$value);
    $value = preg_replace('/\s+/u', ' ', $value);
    return trim($value);
}

function xlsxSheetNames($zip) {
    $xml = $zip->getFromName('xl/workbook.xml');
    $root = @simplexml_load_string($xml);
    if (!$root) {
        return [];
    }
    $names = [];
    $index = 1;
    foreach ($root->sheets->sheet as $sheet) {
        $names[] = ['name' => (string)$sheet['name'], 'index' => $index];
        $index++;
    }
    return $names;
}

function parseEquipmentWorkbook($path) {
    if (!class_exists('ZipArchive')) {
        return ['ok' => false, 'error' => 'На сервере нет расширения PHP zip.'];
    }
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        return ['ok' => false, 'error' => 'Не удалось открыть файл Excel.'];
    }
    $strings = xlsxSharedStrings($zip);
    $skip = ['Связи' => true, 'Жизненный цикл' => true, 'Обслуживание' => true, 'Облучатели' => true];
    $assets = [];
    foreach (xlsxSheetNames($zip) as $sheetInfo) {
        if (isset($skip[$sheetInfo['name']])) {
            continue;
        }
        $xml = $zip->getFromName('xl/worksheets/sheet' . $sheetInfo['index'] . '.xml');
        if ($xml === false) {
            continue;
        }
        $sheet = @simplexml_load_string($xml);
        if (!$sheet || !isset($sheet->sheetData->row)) {
            continue;
        }
        $rowNumber = 0;
        foreach ($sheet->sheetData->row as $row) {
            $rowNumber++;
            if ($rowNumber === 1) {
                continue;
            }
            $values = [];
            foreach ($row->c as $cell) {
                $values[xlsxColLetter((string)$cell['r'])] = xlsxCellValue($cell, $strings);
            }
            $key = strtoupper(xlsxClean($values['A'] ?? ''));
            if ($key === '') {
                continue;
            }
            $site = xlsxClean($values['E'] ?? '');
            $assets[$key] = [
                'key' => $key,
                'name' => xlsxClean($values['B'] ?? ''),
                'type' => xlsxClean($values['C'] ?? ''),
                'status' => xlsxClean($values['D'] ?? ''),
                'site' => $site,
                'branch' => branchFromSite($site),
                'mol' => xlsxClean($values['F'] ?? ''),
                'issued' => xlsxClean($values['G'] ?? ''),
                'model' => xlsxClean($values['I'] ?? ''),
                'vendor' => xlsxClean($values['J'] ?? ''),
                'sn' => xlsxClean($values['K'] ?? ''),
                'room' => xlsxClean($values['L'] ?? ''),
                'inv' => xlsxClean($values['M'] ?? ''),
            ];
        }
    }
    $zip->close();
    if (!$assets) {
        return ['ok' => false, 'error' => 'В книге не найдено оборудование с ключами.'];
    }
    $formBranches = ['Москва', 'Санкт-Петербург', 'Уфа', 'Усть-Лабинск', 'Казань', 'Нижний Новгород', 'Краснодар', 'Сочи', 'Каменск-Уральский'];
    $branches = [];
    $seen = [];
    foreach ($formBranches as $branch) {
        $branches[] = $branch;
        $seen[$branch] = true;
    }
    foreach ($assets as $asset) {
        $branch = $asset['branch'];
        if ($branch !== '' && empty($seen[$branch])) {
            $branches[] = $branch;
            $seen[$branch] = true;
        }
    }
    return [
        'ok' => true,
        'catalog' => [
            'source' => basename($path),
            'updatedAt' => date('c'),
            'count' => count($assets),
            'branches' => $branches,
            'assets' => $assets,
        ],
    ];
}

function saveCatalog($catalog, $projectKey = null) {
    require_once __DIR__ . '/catalog.php';
    $projectKey = normalizeProjectKey($projectKey ?: defaultProjectKey());
    if (!is_array($catalog)) {
        return false;
    }
    $catalog['project'] = $projectKey;
    $dir = projectDir($projectKey);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $saved = writeJsonFile($dir . '/equipment.json', $catalog);
    if ($saved) {
        resetCatalogCache($projectKey);
    }
    return $saved;
}

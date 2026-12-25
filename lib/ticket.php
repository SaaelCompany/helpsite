<?php

require_once __DIR__ . '/catalog.php';
require_once __DIR__ . '/fields.php';

function ticketField($source, $name) {
    return trim((string)($source[$name] ?? ''));
}

function collectTicket($source) {
    $login = ticketField($source, 'login');
    $phone = ticketField($source, 'phone');
    $subject = ticketField($source, 'subject');
    $message = ticketField($source, 'message');
    $branch = ticketField($source, 'branch');
    $room = ticketField($source, 'room');
    $key = normalizeAssetKey(ticketField($source, 'key'));
    $projectKey = normalizeProjectKey(ticketField($source, 'project'));
    $asset = null;

    if ($key !== '') {
        list($foundProject, $foundAsset) = findAssetProject($key, $projectKey);
        if ($foundAsset) {
            $projectKey = $foundProject;
            $asset = $foundAsset;
        }
    }

    $project = resolveProject($projectKey);
    if ($project) {
        $projectKey = $project['key'];
    }
    $fields = $project ? projectFields($project) : defaultProjectFields();
    $custom = [];
    $postedCustom = $source['custom'] ?? [];
    if (!is_array($postedCustom)) {
        $postedCustom = [];
    }
    foreach ($fields as $field) {
        if (strpos($field['id'], 'custom_') !== 0 || empty($field['enabled'])) {
            continue;
        }
        $value = trim((string)($postedCustom[$field['id']] ?? ticketField($source, $field['id'])));
        if ($field['kind'] === 'select' && $value !== '' && !in_array($value, $field['options'], true)) {
            $value = '';
        }
        $custom[$field['id']] = $value;
    }

    if ($asset) {
        if ($branch === '' && !empty($asset['branch'])) {
            $branch = $asset['branch'];
        }
        if ($room === '' && !empty($asset['room'])) {
            $room = $asset['room'];
        }
    }

    return [
        'login' => $login,
        'phone' => $phone,
        'subject' => $subject,
        'message' => $message,
        'branch' => $branch,
        'room' => $room,
        'key' => $key,
        'project' => $projectKey,
        'projectName' => $project ? $project['name'] : '',
        'recipient' => $project ? $project['recipient'] : '',
        'mailFromDomain' => $project ? $project['mailFromDomain'] : '@bzklinika.ru',
        'asset' => $asset ? publicAsset($asset) : null,
        'fields' => $fields,
        'custom' => $custom,
    ];
}

function validateTicket($ticket) {
    $errors = [];
    if (($ticket['project'] ?? '') === '' || !findProject($ticket['project'])) {
        $errors[] = 'Выберите проект.';
    } elseif (($ticket['recipient'] ?? '') === '' || !filter_var($ticket['recipient'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'У проекта не указана почта для заявок.';
    }
    if ($ticket['login'] === '') {
        $errors[] = 'Введите логин.';
    } elseif (!preg_match('/^[a-zA-Z0-9._-]+$/', $ticket['login'])) {
        $errors[] = 'Логин содержит недопустимые символы.';
    }
    if ($ticket['subject'] === '') {
        $errors[] = 'Введите тему заявки.';
    }
    if ($ticket['message'] === '') {
        $errors[] = 'Введите текст заявки.';
    }
    $fields = $ticket['fields'] ?? defaultProjectFields();
    foreach ($fields as $field) {
        if (empty($field['enabled'])) {
            continue;
        }
        if ($field['id'] === 'branch' && !empty($field['required']) && ($ticket['branch'] ?? '') === '') {
            $errors[] = 'Выберите филиал.';
        } elseif ($field['id'] === 'phone' && !empty($field['required']) && ($ticket['phone'] ?? '') === '') {
            $errors[] = 'Введите телефон.';
        } elseif ($field['id'] === 'room' && !empty($field['required']) && ($ticket['room'] ?? '') === '') {
            $errors[] = 'Введите номер кабинета.';
        } elseif ($field['id'] === 'key' && !empty($field['required']) && ($ticket['key'] ?? '') === '') {
            $errors[] = 'Укажите ключ оборудования.';
        } elseif (strpos($field['id'], 'custom_') === 0 && !empty($field['required']) && trim((string)(($ticket['custom'][$field['id']] ?? ''))) === '') {
            $errors[] = 'Заполните поле «' . $field['label'] . '».';
        }
    }
    if ($ticket['key'] !== '' && !isValidAssetKey($ticket['key'])) {
        $errors[] = 'Ключ оборудования указан неверно.';
    }
    return $errors;
}

function ticketEmail($ticket, $allowedDomain) {
    return $ticket['login'] . $allowedDomain;
}

function ticketSubject($ticket) {
    $parts = ['Заявка с сайта'];
    if (!empty($ticket['projectName'])) {
        $parts[] = '[' . $ticket['projectName'] . ']';
    }
    if (!empty($ticket['branch'])) {
        $parts[] = '[' . $ticket['branch'] . ']';
    }
    if ($ticket['key'] !== '') {
        $parts[] = '[' . $ticket['key'] . ']';
    }
    return implode(' ', $parts) . ' — ' . $ticket['subject'];
}

function appendTicketLine(&$lines, $label, $value) {
    $value = trim((string)$value);
    if ($value === '') {
        return;
    }
    $lines[] = $label . ': ' . $value;
}

function ticketBody($ticket, $allowedDomain) {
    $email = ticketEmail($ticket, $allowedDomain);
    $lines = [];
    appendTicketLine($lines, 'Проект', $ticket['projectName'] ?? '');
    appendTicketLine($lines, 'Ключ проекта', $ticket['project'] ?? '');
    appendTicketLine($lines, 'Тема', $ticket['subject']);
    appendTicketLine($lines, 'Email', $email);
    appendTicketLine($lines, 'Телефон', $ticket['phone']);
    appendTicketLine($lines, 'Филиал', $ticket['branch']);
    appendTicketLine($lines, 'Кабинет', $ticket['room']);
    appendTicketLine($lines, 'Ключ', $ticket['key']);
    foreach (($ticket['fields'] ?? []) as $field) {
        if (strpos($field['id'], 'custom_') !== 0 || empty($field['enabled'])) {
            continue;
        }
        appendTicketLine($lines, $field['label'], $ticket['custom'][$field['id']] ?? '');
    }

    $asset = $ticket['asset'];
    if (is_array($asset)) {
        appendTicketLine($lines, 'Актив', $asset['name']);
        appendTicketLine($lines, 'Тип', $asset['type']);
        appendTicketLine($lines, 'Статус', $asset['status']);
        appendTicketLine($lines, 'Площадка', $asset['site']);
        appendTicketLine($lines, 'Модель', $asset['model']);
        appendTicketLine($lines, 'Производитель', $asset['vendor']);
        appendTicketLine($lines, 'S/N', $asset['sn']);
        appendTicketLine($lines, 'Инвентарный номер', $asset['inv']);
        appendTicketLine($lines, 'МОЛ', $asset['mol']);
        appendTicketLine($lines, 'Кому выдано', $asset['issued']);
    } elseif ($ticket['key'] !== '') {
        $lines[] = 'Актив: ключ не найден в каталоге';
    }

    $lines[] = 'Сообщение:';
    $lines[] = $ticket['message'];
    return implode("\n", $lines);
}

function parseTicketBody($body) {
    $parsed = [
        'fields' => [],
        'message' => '',
    ];
    $lines = preg_split("/\r\n|\n|\r/", (string)$body);
    $inMessage = false;
    $message = [];
    foreach ($lines as $line) {
        if ($inMessage) {
            $message[] = $line;
            continue;
        }
        if (preg_match('/^Сообщение:\s*(.*)$/u', $line, $match)) {
            $inMessage = true;
            if ($match[1] !== '') {
                $message[] = $match[1];
            }
            continue;
        }
        if (preg_match('/^([^:]+):\s*(.*)$/u', $line, $match)) {
            $parsed['fields'][trim($match[1])] = trim($match[2]);
        }
    }
    $parsed['message'] = trim(implode("\n", $message));
    return $parsed;
}

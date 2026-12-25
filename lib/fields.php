<?php

function defaultProjectFields() {
    return [
        [
            'id' => 'login',
            'kind' => 'login',
            'label' => 'Ваш логин (часть email)',
            'required' => true,
            'enabled' => true,
            'locked' => true,
            'options' => [],
        ],
        [
            'id' => 'key',
            'kind' => 'key',
            'label' => 'Ключ оборудования',
            'required' => false,
            'enabled' => true,
            'locked' => false,
            'options' => [],
        ],
        [
            'id' => 'subject',
            'kind' => 'text',
            'label' => 'Тема заявки',
            'required' => true,
            'enabled' => true,
            'locked' => true,
            'options' => [],
        ],
        [
            'id' => 'room',
            'kind' => 'text',
            'label' => 'Номер кабинета',
            'required' => false,
            'enabled' => true,
            'locked' => false,
            'options' => [],
        ],
        [
            'id' => 'phone',
            'kind' => 'phone',
            'label' => 'Телефон (для связи)',
            'required' => false,
            'enabled' => true,
            'locked' => false,
            'options' => [],
        ],
        [
            'id' => 'message',
            'kind' => 'textarea',
            'label' => 'Описание проблемы',
            'required' => true,
            'enabled' => true,
            'locked' => true,
            'options' => [],
        ],
        [
            'id' => 'branch',
            'kind' => 'branch',
            'label' => 'Филиал',
            'required' => true,
            'enabled' => true,
            'locked' => false,
            'options' => [],
        ],
    ];
}

function builtinFieldIds() {
    return ['login', 'key', 'subject', 'room', 'phone', 'message', 'branch'];
}

function normalizeFieldOptions($options) {
    if (is_string($options)) {
        $options = preg_split('/\r\n|\n|\r/', $options);
    }
    if (!is_array($options)) {
        return [];
    }
    $clean = [];
    $seen = [];
    foreach ($options as $option) {
        $option = trim((string)$option);
        if ($option === '' || isset($seen[$option])) {
            continue;
        }
        $seen[$option] = true;
        $clean[] = $option;
        if (count($clean) >= 40) {
            break;
        }
    }
    return $clean;
}

function normalizeProjectField($field, $fallback = null) {
    if (!is_array($field)) {
        return $fallback;
    }
    $id = strtolower(trim((string)($field['id'] ?? '')));
    $kind = strtolower(trim((string)($field['kind'] ?? 'text')));
    $builtin = in_array($id, builtinFieldIds(), true);
    if ($builtin) {
        $defaults = [];
        foreach (defaultProjectFields() as $item) {
            $defaults[$item['id']] = $item;
        }
        $base = $defaults[$id];
        $label = trim((string)($field['label'] ?? $base['label']));
        return [
            'id' => $id,
            'kind' => $base['kind'],
            'label' => $label !== '' ? $label : $base['label'],
            'required' => !empty($base['locked']) ? true : !empty($field['required']),
            'enabled' => !empty($base['locked']) ? true : (!array_key_exists('enabled', $field) || !empty($field['enabled'])),
            'locked' => !empty($base['locked']),
            'options' => [],
        ];
    }
    if (!preg_match('/^custom_[a-z0-9]{4,16}$/', $id)) {
        return null;
    }
    if (!in_array($kind, ['text', 'textarea', 'select'], true)) {
        $kind = 'text';
    }
    $label = trim((string)($field['label'] ?? ''));
    if ($label === '') {
        return null;
    }
    $options = $kind === 'select' ? normalizeFieldOptions($field['options'] ?? []) : [];
    if ($kind === 'select' && !$options) {
        return null;
    }
    return [
        'id' => $id,
        'kind' => $kind,
        'label' => $label,
        'required' => !empty($field['required']),
        'enabled' => !array_key_exists('enabled', $field) || !empty($field['enabled']),
        'locked' => false,
        'options' => $options,
    ];
}

function normalizeProjectFields($fields) {
    $defaults = defaultProjectFields();
    if (!is_array($fields) || !$fields) {
        return $defaults;
    }
    $out = [];
    $seen = [];
    foreach ($fields as $field) {
        $normalized = normalizeProjectField($field);
        if (!$normalized || isset($seen[$normalized['id']])) {
            continue;
        }
        $seen[$normalized['id']] = true;
        $out[] = $normalized;
    }
    foreach ($defaults as $field) {
        if (!empty($field['locked']) && empty($seen[$field['id']])) {
            $out[] = $field;
        }
    }
    return $out;
}

function projectFields($projectOrKey) {
    if (is_array($projectOrKey)) {
        return normalizeProjectFields($projectOrKey['fields'] ?? null);
    }
    $project = findProject($projectOrKey);
    return normalizeProjectFields($project['fields'] ?? null);
}

function publicProjectFields($projectOrKey) {
    $fields = [];
    foreach (projectFields($projectOrKey) as $field) {
        if (empty($field['enabled'])) {
            continue;
        }
        $fields[] = [
            'id' => $field['id'],
            'kind' => $field['kind'],
            'label' => $field['label'],
            'required' => !empty($field['required']),
            'options' => $field['options'],
        ];
    }
    return $fields;
}

function findProjectField($projectOrKey, $fieldId) {
    foreach (projectFields($projectOrKey) as $field) {
        if ($field['id'] === $fieldId) {
            return $field;
        }
    }
    return null;
}

function newCustomFieldId() {
    return 'custom_' . bin2hex(random_bytes(4));
}

function saveProjectFields($projectKey, $fields) {
    $projectKey = normalizeProjectKey($projectKey);
    $projects = loadProjects();
    $found = false;
    foreach ($projects as $index => $project) {
        if ($project['key'] !== $projectKey) {
            continue;
        }
        $projects[$index]['fields'] = normalizeProjectFields($fields);
        $found = true;
        break;
    }
    if (!$found) {
        return 'Проект не найден.';
    }
    return saveProjects($projects) ? '' : 'Не удалось сохранить поля проекта.';
}

function collectProjectFieldsFromPost($source) {
    $fields = [];
    $ids = $source['field_id'] ?? [];
    if (!is_array($ids)) {
        return defaultProjectFields();
    }
    $labels = is_array($source['field_label'] ?? null) ? $source['field_label'] : [];
    $kinds = is_array($source['field_kind'] ?? null) ? $source['field_kind'] : [];
    $enabled = is_array($source['field_enabled'] ?? null) ? $source['field_enabled'] : [];
    $required = is_array($source['field_required'] ?? null) ? $source['field_required'] : [];
    $options = is_array($source['field_options'] ?? null) ? $source['field_options'] : [];
    $delete = is_array($source['field_delete'] ?? null) ? $source['field_delete'] : [];
    foreach ($ids as $index => $id) {
        $id = (string)$id;
        if (!empty($delete[$id]) && !in_array($id, ['login', 'subject', 'message'], true)) {
            continue;
        }
        $fields[] = [
            'id' => $id,
            'kind' => $kinds[$index] ?? 'text',
            'label' => $labels[$index] ?? '',
            'enabled' => !empty($enabled[$id]),
            'required' => !empty($required[$id]),
            'options' => $options[$index] ?? [],
        ];
    }
    $newLabel = trim((string)($source['new_field_label'] ?? ''));
    if ($newLabel !== '') {
        $fields[] = [
            'id' => newCustomFieldId(),
            'kind' => $source['new_field_kind'] ?? 'text',
            'label' => $newLabel,
            'enabled' => true,
            'required' => !empty($source['new_field_required']),
            'options' => $source['new_field_options'] ?? '',
        ];
    }
    return normalizeProjectFields($fields);
}

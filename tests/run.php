<?php
require_once dirname(__DIR__) . '/lib/ticket.php';
require_once dirname(__DIR__) . '/lib/xlsx.php';
require_once dirname(__DIR__) . '/lib/card.php';
require_once dirname(__DIR__) . '/lib/fields.php';
require_once dirname(__DIR__) . '/lib/store.php';
require_once dirname(__DIR__) . '/lib/mail.php';

$failed = 0;

function assertTrue($condition, $message) {
    global $failed;
    if ($condition) {
        echo "OK  $message\n";
        return;
    }
    $failed++;
    echo "FAIL  $message\n";
}

$defaultProject = findProject(defaultProjectKey());
assertTrue(is_array($defaultProject), 'default project exists');
assertTrue(($defaultProject['recipient'] ?? '') !== '', 'default project has a mailbox');

$asset = findAsset('bzso-10');
assertTrue(is_array($asset), 'lookup BZSO-10');
assertTrue(($asset['name'] ?? '') !== '', 'BZSO-10 has a name');
assertTrue(($asset['branch'] ?? '') === 'Клиника в Усть-Лабинске', 'BZSO-10 branch is the Ust-Labinsk clinic');
assertTrue(($asset['project'] ?? '') === 'bzso', 'BZSO-10 belongs to default project');
assertTrue(!array_key_exists('mol', publicAsset($asset)) && !array_key_exists('issued', publicAsset($asset)), 'public asset hides personal catalog fields');
assertTrue(findAsset('NO-SUCH-KEY') === null, 'unknown key is missing');
$allAssets = searchAssets('', 0, 'bzso');
assertTrue(count($allAssets) === 3650, 'print search can return the full catalog');
assertTrue(($allAssets[0]['site'] ?? '') <= ($allAssets[1]['site'] ?? ''), 'assets are sorted by site');
$siteAssets = searchAssets('', 0, 'bzso', 'Регионы / Усть-Лабинск / ОЛД');
assertTrue(count($siteAssets) === 9, 'site filter returns every asset of that site');
assertTrue(($siteAssets[0]['site'] ?? '') === 'Регионы / Усть-Лабинск / ОЛД', 'site filter keeps the selected site');
assertTrue(count(catalogSites('bzso')) === 85, 'catalog exposes all sites');
assertTrue(branchFromSite('Москва / Рязанка / ОЛД') === 'Клиника на Рязанке', 'Ryazanka site maps to the Ryazanka clinic');
assertTrue(branchFromSite('Москва / Разанка / ОЛД') === 'Клиника на Рязанке', 'misspelled Razanka still maps to the Ryazanka clinic');
assertTrue(branchFromSite('Москва / Сретенка / Хирургия №1') === 'Клиника на Сретенке', 'Sretenka site maps to the Sretenka clinic');
assertTrue(branchFromSite('Регионы / Казань / Хирургия') === 'Клиника в Казани', 'Kazan site maps to the Kazan clinic');
assertTrue(branchFromSite('Регионы / Сочи / ОЛД') === 'Клиника в Сочи', 'Sochi site maps to the Sochi clinic');
assertTrue(branchFromSite('Регионы / Краснодар / ОЛД') === 'Клиника в Краснодаре', 'Krasnodar site maps to the Krasnodar clinic');
assertTrue(branchFromSite('Москва / КДЛ / Диагностическое') === 'Лаборатория', 'KDL site maps to the laboratory');
assertTrue(in_array('Клиника на Рязанке', catalogBranches('bzso'), true), 'branch list includes the Ryazanka clinic');
assertTrue(!in_array('Москва', catalogBranches('bzso'), true), 'branch list no longer collapses Moscow clinics into one city');
assertTrue(in_array('Лаборатория', catalogBranches('bzso'), true), 'branch list includes the laboratory');
assertTrue(!in_array('КДЛ', catalogBranches('bzso'), true), 'branch list does not keep the KDL abbreviation');

$ticket = collectTicket([
    'login' => 'ivan.petrov',
    'phone' => '+7 999 000-00-00',
    'subject' => 'Не включается',
    'message' => "Экран пустой\nпосле включения",
    'branch' => '',
    'room' => '',
    'key' => 'BZSO-10',
    'project' => 'bzso',
]);
assertTrue($ticket['branch'] === 'Клиника в Усть-Лабинске', 'empty branch is filled from asset');
assertTrue($ticket['room'] !== '', 'empty room is filled from asset');
assertTrue($ticket['project'] === 'bzso', 'QR ticket keeps project');
assertTrue($ticket['recipient'] === $defaultProject['recipient'], 'QR ticket uses project mailbox');
assertTrue(validateTicket($ticket) === [], 'QR ticket validates');

$body = ticketBody($ticket, '@bzklinika.ru');
$parsed = parseTicketBody($body);
assertTrue(($parsed['fields']['Ключ'] ?? '') === 'BZSO-10', 'parser reads asset key');
assertTrue(($parsed['fields']['Проект'] ?? '') === $defaultProject['name'], 'parser reads project name');
assertTrue(($parsed['fields']['Ключ проекта'] ?? '') === 'bzso', 'parser reads project key');
assertTrue(($parsed['fields']['Email'] ?? '') === 'ivan.petrov@bzklinika.ru', 'parser reads email');
assertTrue(($parsed['fields']['Филиал'] ?? '') === 'Клиника в Усть-Лабинске', 'parser reads branch');
assertTrue(($parsed['fields']['Актив'] ?? '') === $asset['name'], 'parser reads asset name');
assertTrue(strpos($parsed['message'], 'Экран пустой') !== false, 'parser reads user message');
assertTrue(strpos($body, 'МОЛ:') === false && strpos($body, 'Кому выдано:') === false, 'ticket letter has no personal catalog fields');
assertTrue(strpos(ticketSubject($ticket), '[BZSO-10]') !== false, 'subject contains asset key');

$plain = collectTicket([
    'login' => 'ivan.petrov',
    'subject' => 'VPN',
    'message' => 'Не подключается',
    'branch' => 'Москва',
    'project' => 'bzso',
]);
$plainBody = ticketBody($plain, '@bzklinika.ru');
assertTrue(strpos($plainBody, 'Ключ:') === false, 'plain ticket has no asset key line');
assertTrue(validateTicket($plain) === [], 'plain ticket still validates');

$leftover = [];
foreach (loadProjects() as $project) {
    if ($project['key'] !== 'labtest' && $project['key'] !== 'klinika-s-nulya') {
        $leftover[] = $project;
    }
}
saveProjects($leftover);
$created = createProject('labtest', 'Тестовая клиника', 'help-lab@example.ru', '@example.ru');
assertTrue($created === '', 'second project can be created');
assertTrue(empty(findProject('labtest')['qrEnabled']), 'new project starts with QR turned off');
assertTrue(!empty(findProject('bzso')['qrEnabled']), 'default project keeps QR turned on');
assertTrue(updateProject('labtest', 'Тестовая клиника', 'help-lab@example.ru', '@example.ru', true) === '', 'QR can be enabled for a project');
assertTrue(!empty(findProject('labtest')['qrEnabled']), 'enabled QR stays on after save');
assertTrue(count(loadCatalog('labtest')['assets']) === 0, 'new project starts with an empty catalog');
$fromScratch = createProject('', 'Клиника с нуля', 'help-new@example.ru', '@example.ru');
assertTrue($fromScratch === '', 'project can be created from a Russian name');
assertTrue(findProject('klinika-s-nulya') !== null, 'Russian project name becomes a latin key');
assertTrue(upsertCatalogAsset('klinika-s-nulya', [
    'key' => 'NEW-1',
    'name' => 'Новый аппарат',
    'site' => 'Регионы / Казань / Тест',
    'room' => '7',
]) === '', 'equipment can be added manually');
assertTrue((findAsset('NEW-1', 'klinika-s-nulya')['name'] ?? '') === 'Новый аппарат', 'manual asset is stored in the new project');
$labCatalog = [
    'count' => 1,
    'branches' => ['Казань'],
    'assets' => [
        'LAB-1' => [
            'key' => 'LAB-1',
            'name' => 'Тестовый аппарат',
            'type' => 'Тест',
            'status' => 'В эксплуатации',
            'site' => 'Регионы / Казань / Тест',
            'branch' => 'Казань',
            'room' => '12',
        ],
    ],
];
assertTrue(saveCatalog($labCatalog, 'labtest'), 'second project catalog is saved');
assertTrue(findAsset('LAB-1', 'bzso') === null, 'LAB-1 is absent from default catalog');
$labAsset = findAsset('LAB-1', 'labtest');
assertTrue(is_array($labAsset) && ($labAsset['name'] ?? '') === 'Тестовый аппарат', 'LAB-1 is found in second project');
list($foundProject, $foundAsset) = findAssetProject('LAB-1', '');
assertTrue($foundProject === 'labtest' && is_array($foundAsset), 'key without project finds second catalog');
list($lockedProject, $lockedAsset) = findAssetProject('BZSO-10', 'labtest');
assertTrue($lockedProject === 'labtest' && $lockedAsset === null, 'QR project does not jump to another catalog');
$foreignTicket = collectTicket([
    'login' => 'ivan.petrov',
    'subject' => 'Не включается',
    'message' => 'Нет питания',
    'branch' => 'Казань',
    'key' => 'BZSO-10',
    'project' => 'labtest',
]);
assertTrue($foreignTicket['project'] === 'labtest', 'ticket stays in the selected project');
assertTrue($foreignTicket['asset'] === null, 'ticket does not take equipment from another project');
$public = publicProjects();
$publicKeys = array_map(function ($item) { return $item['key']; }, $public);
assertTrue(in_array('labtest', $publicKeys, true), 'public project list includes the second project');
$labTicket = collectTicket([
    'login' => 'ivan.petrov',
    'subject' => 'Не включается',
    'message' => 'Нет питания',
    'branch' => '',
    'key' => 'LAB-1',
    'project' => 'labtest',
]);
assertTrue($labTicket['project'] === 'labtest', 'second project ticket keeps project');
assertTrue($labTicket['recipient'] === 'help-lab@example.ru', 'second project ticket uses its mailbox');
assertTrue($labTicket['branch'] === 'Клиника в Казани', 'second project fills branch from its catalog');
assertTrue($labTicket['mailFromDomain'] === '@example.ru', 'second project uses its mail domain');
$labBody = ticketBody($labTicket, $labTicket['mailFromDomain']);
$labParsed = parseTicketBody($labBody);
assertTrue(($labParsed['fields']['Проект'] ?? '') === 'Тестовая клиника', 'parser reads second project');
assertTrue(($labParsed['fields']['Email'] ?? '') === 'ivan.petrov@example.ru', 'second project email uses its domain');
assertTrue(strpos(ticketUrlForKey('LAB-1', 'labtest'), 'form.html?') !== false, 'QR url opens the request form');
assertTrue(strpos(ticketUrlForKey('LAB-1', 'labtest'), 'project=labtest') !== false, 'QR url contains project');
assertTrue(count(projectFields('bzso')) >= 7, 'default project has form fields');
assertTrue(substr(dataDir(), -8) === '/storage', 'settings are stored in the storage folder');
$deletedFields = normalizeProjectFields([
    ['id' => 'login', 'enabled' => true, 'required' => true, 'label' => 'Логин'],
    ['id' => 'subject', 'enabled' => true, 'required' => true, 'label' => 'Тема'],
    ['id' => 'message', 'enabled' => true, 'required' => true, 'label' => 'Описание'],
]);
$deletedIds = array_map(function ($field) { return $field['id']; }, $deletedFields);
assertTrue(!in_array('phone', $deletedIds, true) && !in_array('branch', $deletedIds, true), 'optional fields stay deleted');
assertTrue(in_array('login', $deletedIds, true) && in_array('subject', $deletedIds, true) && in_array('message', $deletedIds, true), 'locked fields stay after cleanup');
$postedFields = collectProjectFieldsFromPost([
    'field_id' => ['login', 'phone', 'subject', 'message'],
    'field_kind' => ['login', 'phone', 'text', 'textarea'],
    'field_label' => ['Логин', 'Телефон', 'Тема', 'Описание'],
    'field_enabled' => ['login' => '1', 'subject' => '1', 'message' => '1'],
    'field_required' => ['login' => '1', 'subject' => '1', 'message' => '1'],
    'field_options' => ['', '', '', ''],
    'field_delete' => ['phone' => '1'],
]);
$postedIds = array_map(function ($field) { return $field['id']; }, $postedFields);
assertTrue(!in_array('phone', $postedIds, true), 'deleted phone field is not saved');
$orderedFields = normalizeProjectFields([
    ['id' => 'branch', 'enabled' => true, 'required' => true, 'label' => 'Филиал'],
    ['id' => 'login', 'enabled' => true, 'required' => true, 'label' => 'Логин'],
    ['id' => 'phone', 'enabled' => true, 'required' => false, 'label' => 'Телефон'],
    ['id' => 'subject', 'enabled' => true, 'required' => true, 'label' => 'Тема'],
    ['id' => 'message', 'enabled' => true, 'required' => true, 'label' => 'Описание'],
]);
$orderedIds = array_map(function ($field) { return $field['id']; }, $orderedFields);
assertTrue($orderedIds === ['branch', 'login', 'phone', 'subject', 'message'], 'saved field order is kept');
assertTrue(saveProjectFields('labtest', [
    ['id' => 'login', 'enabled' => true, 'required' => true, 'label' => 'Логин'],
    ['id' => 'subject', 'enabled' => true, 'required' => true, 'label' => 'Тема'],
    ['id' => 'message', 'enabled' => true, 'required' => true, 'label' => 'Описание'],
    ['id' => 'branch', 'enabled' => false, 'required' => false, 'label' => 'Филиал'],
    ['id' => 'phone', 'enabled' => false, 'required' => false, 'label' => 'Телефон'],
    ['id' => 'room', 'enabled' => false, 'required' => false, 'label' => 'Кабинет'],
    ['id' => 'key', 'enabled' => false, 'required' => false, 'label' => 'Ключ'],
    ['id' => 'custom_dept01', 'kind' => 'text', 'label' => 'Отдел', 'enabled' => true, 'required' => true],
]) === '', 'project fields can be saved separately');
$savedOrder = array_map(function ($field) { return $field['id']; }, publicProjectFields('labtest'));
assertTrue($savedOrder === ['login', 'subject', 'message', 'custom_dept01'], 'public form fields follow the saved order');
$customTicket = collectTicket([
    'login' => 'ivan.petrov',
    'subject' => 'Заявка маркетинга',
    'message' => 'Нужен макет',
    'project' => 'labtest',
    'custom' => ['custom_dept01' => 'Маркетинг'],
]);
assertTrue(validateTicket($customTicket) === [], 'ticket without branch validates when branch is off');
assertTrue(($customTicket['custom']['custom_dept01'] ?? '') === 'Маркетинг', 'custom field is collected');
assertTrue(strpos(ticketBody($customTicket, '@example.ru'), 'Отдел: Маркетинг') !== false, 'custom field goes into the letter');
$beforeOrder = array_map(function ($item) { return $item['key']; }, loadProjects());
assertTrue(moveProject('labtest', 'up') === '', 'project portal can move up');
$afterOrder = array_map(function ($item) { return $item['key']; }, loadProjects());
assertTrue($beforeOrder !== $afterOrder, 'project order changes after move');
$logoLayout = normalizeCardLayout(['elements' => [['kind' => 'logo', 'x' => 2, 'y' => 2, 'w' => 18, 'h' => 12]]]);
assertTrue(($logoLayout['elements'][0]['kind'] ?? '') === 'logo', 'card layout keeps a logo block');

$remaining = [];
foreach (loadProjects() as $project) {
    if ($project['key'] !== 'labtest' && $project['key'] !== 'klinika-s-nulya') {
        $remaining[] = $project;
    }
}
saveProjects($remaining);
foreach (['labtest', 'klinika-s-nulya'] as $cleanupKey) {
    $cleanupDir = projectDir($cleanupKey);
    if (is_file($cleanupDir . '/equipment.json')) {
        unlink($cleanupDir . '/equipment.json');
    }
    if (is_dir($cleanupDir)) {
        rmdir($cleanupDir);
    }
}

$parsedBook = parseEquipmentWorkbook(dirname(__DIR__) . '/equipment-RMO (4).xlsx');
assertTrue(!empty($parsedBook['ok']), 'xlsx workbook parses');
assertTrue(($parsedBook['catalog']['count'] ?? 0) === 3650, 'xlsx catalog has 3650 assets');
assertTrue(($parsedBook['catalog']['assets']['BZSO-10']['branch'] ?? '') === 'Клиника в Усть-Лабинске', 'xlsx BZSO-10 branch');

$layout = normalizeCardLayout(['width' => 10, 'elements' => [['kind' => 'field', 'token' => 'name', 'x' => 1, 'y' => 2, 'w' => 20, 'h' => 8]]]);
assertTrue($layout['width'] >= 30, 'card width stays within limits');
assertTrue(($layout['elements'][0]['token'] ?? '') === 'name', 'card keeps field token');

$outboxDir = ticketOutboxDir();
foreach (glob($outboxDir . '/*.json') ?: [] as $oldMail) {
    unlink($oldMail);
}
$queuedId = enqueueTicketMail('help@example.ru', 'Проверка очереди', 'Текст заявки');
assertTrue(is_string($queuedId) && $queuedId !== '', 'ticket mail is queued');
assertTrue(is_file($outboxDir . '/' . $queuedId . '.json'), 'queued ticket is stored in outbox');
$delivered = [];
ticketMailSender(function ($to, $subject, $body) use (&$delivered) {
    $delivered[] = [$to, $subject, $body];
    return true;
});
assertTrue(strpos((string)file_get_contents(dirname(__DIR__) . '/send.php'), 'sendTicketMail($recipient') !== false, 'ticket is sent with PHP mail before the form reports success');
$mailHeaders = ticketMailHeaders('ivan.petrov@bzklinika.ru');
assertTrue(in_array('From: ivan.petrov@bzklinika.ru', $mailHeaders, true), 'ticket mail keeps the original From header');
assertTrue(in_array('Reply-To: ivan.petrov@bzklinika.ru', $mailHeaders, true), 'ticket mail keeps the original Reply-To header');
assertTrue(!in_array('Message-ID: ', array_map(function ($header) { return substr($header, 0, 12); }, $mailHeaders), true), 'ticket mail does not add the later Message-ID header');
assertTrue(flushTicketMailQueue() === 1, 'queued ticket is sent by the mail flush');
assertTrue(($delivered[0][0] ?? '') === 'help@example.ru', 'queued ticket keeps the project mailbox');
assertTrue(!is_file($outboxDir . '/' . $queuedId . '.json'), 'sent ticket leaves the outbox');
$failedId = enqueueTicketMail('help@example.ru', 'Повтор', 'Текст');
ticketMailSender(function () {
    return false;
});
flushTicketMailQueue();
assertTrue(is_file($outboxDir . '/' . $failedId . '.json'), 'unsent ticket stays in the outbox');
ticketMailSender(function () {
    return true;
});
flushTicketMailQueue();
assertTrue(!is_file($outboxDir . '/' . $failedId . '.json'), 'unsent ticket is retried later');
$stuckId = enqueueTicketMail('help@example.ru', 'Застряло', 'Текст');
$stuckFile = $outboxDir . '/' . $stuckId . '.json';
rename($stuckFile, $stuckFile . '.sending');
touch($stuckFile . '.sending', time() - 180);
flushTicketMailQueue();
assertTrue(!is_file($stuckFile) && !is_file($stuckFile . '.sending'), 'ticket left mid-send returns to the queue and is sent');
ticketMailSender(null);

assertTrue(createProject('delete-me', 'Удаляемый проект', 'help-del@example.ru', '@example.ru') === '', 'temporary project can be created before delete');
assertTrue(is_dir(projectDir('delete-me')), 'temporary project folder exists');
assertTrue(deleteProject('delete-me') === '', 'project can be deleted');
assertTrue(findProject('delete-me') === null, 'deleted project is gone');
assertTrue(!is_dir(projectDir('delete-me')), 'deleted project files are removed');
assertTrue(findProject('bzso') !== null, 'default project stays after another project is deleted');
assertTrue(deleteProject('missing-project') === 'Проект не найден.', 'unknown project is not deleted');
if (count(loadProjects()) === 1) {
    assertTrue(deleteProject(loadProjects()[0]['key']) === 'Нельзя удалить последний проект.', 'last project cannot be deleted');
}
$printJs = (string)file_get_contents(dirname(__DIR__) . '/js/print.js');
$printCss = (string)file_get_contents(dirname(__DIR__) . '/css/admin.css');
assertTrue(strpos($printJs, 'marginBottom') === false && strpos($printJs, 'label-slot') !== false, 'print labels keep a separate slot for the real sticker size');
assertTrue(strpos($printCss, 'width: var(--label-w) !important') !== false, 'print layout uses the full sticker size');
assertTrue(strpos($printCss, 'margin-bottom: calc(54mm') === false, 'print layout does not pull stickers over each other');

$ruleFile = dirname(__DIR__) . '/jira/automation-site-ticket.json';
$ruleDoc = json_decode((string)file_get_contents($ruleFile), true);
assertTrue(is_array($ruleDoc) && ($ruleDoc['cloud'] ?? true) === false, 'automation rule file is a server export');
$rule = $ruleDoc['rules'][0] ?? [];
assertTrue(($rule['name'] ?? '') === 'Заявка с сайта: разобрать письмо', 'automation rule keeps its name');
assertTrue(($rule['projects'] ?? null) === [], 'automation rule stays global');
assertTrue(!empty($rule['created']) && !empty($rule['updated']), 'automation rule has the dates import requires');
$operations = [];
$advanced = [];
$containers = [];
$walk = function ($component) use (&$walk, &$operations, &$advanced, &$containers) {
    if (($component['type'] ?? '') === 'jira.condition.container.block') {
        $containers[] = $component;
    }
    $value = $component['value'] ?? null;
    if (is_array($value)) {
        foreach ($value['operations'] ?? [] as $operation) {
            $operations[] = $operation;
        }
        if (!empty($value['advancedFields'])) {
            $advanced[] = $value['advancedFields'];
        }
    }
    foreach (array_merge($component['children'] ?? [], $component['conditions'] ?? []) as $child) {
        $walk($child);
    }
};
foreach (($rule['components'] ?? []) as $component) {
    $walk($component);
}
$written = [];
$selects = [];
foreach ($operations as $operation) {
    $fieldId = $operation['fieldId'] ?? '';
    if ($fieldId === 'summary' || $fieldId === 'description') {
        continue;
    }
    $written[] = $fieldId;
    assertTrue(($operation['type'] ?? '') === 'SET', 'field ' . $fieldId . ' is a visible set operation');
    assertTrue($fieldId === 'reporter' || strpos($fieldId, 'customfield_') === 0, 'visible fields use a system key or customfield id');
    if ($fieldId === 'customfield_10308' || $fieldId === 'customfield_11611' || $fieldId === 'reporter') {
        assertTrue(($operation['value']['type'] ?? '') === 'SMART' && ($operation['value']['value'] ?? '') !== '', 'field ' . $fieldId . ' shows its smart value');
        $selects[$fieldId] = $operation['value']['value'];
    } else {
        assertTrue(is_string($operation['value'] ?? null) && $operation['value'] !== '', 'field ' . $fieldId . ' shows its text value');
    }
}
assertTrue($written === [
    'reporter',
    'customfield_10308',
    'customfield_10411',
    'customfield_11208',
    'customfield_11611',
    'customfield_11207',
    'customfield_12201',
    'customfield_11602',
    'customfield_11603',
    'customfield_11604',
], 'automation rule writes the RMO field ids from the edit form');
assertTrue(strpos($selects['customfield_11611'] ?? '', '.replace("Общеклиническое","Прочее")') !== false, 'catalog types outside the RMO list become Прочее');
assertTrue(count($advanced) === 1, 'only the AssetHub field keeps additional JSON');
$assetAdvanced = json_decode($advanced[0] ?? '', true);
assertTrue(($assetAdvanced['fields']['customfield_12201'] ?? '') !== '', 'asset key is still written if Automation skips the AssetHub field type');
$descriptionWrites = array_values(array_filter($operations, function ($operation) {
    return ($operation['fieldId'] ?? '') === 'description';
}));
assertTrue(count($descriptionWrites) === 1, 'description is rewritten only after the fields are filled');
assertTrue(($descriptionWrites[0]['value'] ?? '') === '{{issue.description.substringAfter("Сообщение:").replaceAll("(?m)^> ?", "").trim()}}', 'description keeps only the ticket message');
$lastComponent = $rule['components'][count($rule['components']) - 1] ?? [];
assertTrue(($lastComponent['id'] ?? '') === '109' && (($lastComponent['value']['operations'][0]['fieldId'] ?? '') === 'description'), 'message cleanup is the last automation step');
assertTrue(count($containers) === 9, 'each RMO field has its own if block');
foreach ($containers as $container) {
    assertTrue(($container['component'] ?? '') === 'CONDITION', 'if/else container is registered as CONDITION');
    assertTrue(count($container['children'] ?? []) === 1, 'optional field block is a single if, not an else-if chain');
    $ifBlock = $container['children'][0] ?? [];
    assertTrue(($ifBlock['component'] ?? '') === 'CONDITION_BLOCK' && ($ifBlock['type'] ?? '') === 'jira.condition.if.block', 'field condition stays an if block');
}

$sampleBody = "Тема: Не включается\nEmail: ivan.petrov@bzklinika.ru\nФилиал: Клиника в Усть-Лабинске\nКабинет: 133\nКлюч: BZSO-167\nКлюч проекта: bzso\nАктив: Холодильник фармоцевтический ХФ-140 «Позис»\nТип: Общеклиническое\nПроизводитель: Позис\nМодель: ХФ-140\nS/N: 215CV10086184\nИнвентарный номер: 2462\nСообщение:\nЭкран пустой";
$quotedBody = preg_replace('/^/m', '> ', $sampleBody);
$expected = [
    'Тема' => 'Не включается',
    'Email' => 'ivan.petrov@bzklinika.ru',
    'Филиал' => 'Клиника в Усть-Лабинске',
    'Кабинет' => '133',
    'Ключ' => 'BZSO-167',
    'Актив' => 'Холодильник фармоцевтический ХФ-140 «Позис»',
    'Тип' => 'Общеклиническое',
    'Производитель' => 'Позис',
    'Модель' => 'ХФ-140',
    'S/N' => '215CV10086184',
    'Инвентарный номер' => '2462',
];
foreach ([$sampleBody, $quotedBody] as $body) {
    $head = strstr($body, 'Сообщение:', true);
    preg_match('/(?m)^[> \t]*Email:[ \t]*([^\s\r\n]+)/', $head, $email);
    assertTrue(($email[1] ?? '') === 'ivan.petrov@bzklinika.ru', 'rule regex reads the ticket email');
    foreach ($expected as $label => $value) {
        if ($label === 'Email') {
            continue;
        }
        preg_match('/(?m)^[> \t]*' . preg_quote($label, '/') . ':[ \t]*([^\r\n]+)/', $head, $found);
        assertTrue(($found[1] ?? '') === $value, 'rule regex reads ' . $label);
    }
    $message = trim(preg_replace('/(?m)^> ?/', '', substr(strstr($body, 'Сообщение:'), strlen('Сообщение:'))));
    assertTrue($message === 'Экран пустой', 'description cleanup keeps only the message text');
}

$scanPage = (string)file_get_contents(dirname(__DIR__) . '/scan.html');
$indexPage = (string)file_get_contents(dirname(__DIR__) . '/index.html');
$formPage = (string)file_get_contents(dirname(__DIR__) . '/form.html');
$manifest = json_decode((string)file_get_contents(dirname(__DIR__) . '/manifest.json'), true);
assertTrue(strpos($indexPage, 'class="scan-corner"') !== false && strpos($indexPage, 'href="scan.html"') !== false, 'project picker keeps a small scanner button');
assertTrue(strpos($indexPage, 'min-height: 210px') === false && strpos($indexPage, 'project-copy') !== false, 'project cards stay compact');
assertTrue(strpos($indexPage, 'class="scan-link"') === false, 'project picker does not use the large scanner button');
assertTrue(strpos($formPage, 'id="scanKeyLink"') !== false && strpos($formPage, 'class="scan-corner"') !== false, 'ticket form can open the site QR scanner');
$scanScript = (string)file_get_contents(dirname(__DIR__) . '/js/qr-scan.js');
assertTrue(strpos($scanScript, 'getUserMedia') !== false, 'scanner asks for the phone camera');
assertTrue(strpos($scanScript, 'helpsite-camera-allowed') !== false && strpos($scanScript, "addEventListener('click', onGesture)") !== false && strpos($scanScript, 'разрешить камеру') !== false, 'scanner asks for camera permission from a tap and reuses it later');
assertTrue(strpos($scanPage, 'manualKey') === false && strpos($scanPage, 'scanFile') === false && strpos($scanPage, 'Включить камеру') === false, 'scanner page contains only QR scanning');
assertTrue(strpos($scanPage, 'top: calc(46% + min(34vw, 140px) + 18px)') !== false, 'camera permission label sits below the scan frame');
$pwaScript = (string)file_get_contents(dirname(__DIR__) . '/js/pwa.js');
assertTrue(strpos($indexPage, 'position: fixed') !== false && strpos($pwaScript, 'helpsite-install-dismissed') !== false && strpos($pwaScript, 'localStorage') !== false, 'install offer is a quiet dismissible notice');
assertTrue(is_array($manifest) && ($manifest['display'] ?? '') === 'standalone', 'web app manifest installs the site as a standalone app');
assertTrue(is_file(dirname(__DIR__) . '/icons/icon-192.png') && is_file(dirname(__DIR__) . '/icons/icon-512.png') && is_file(dirname(__DIR__) . '/icons/apple-touch-icon.png'), 'install icons exist for Android and iPhone');
assertTrue(strpos((string)file_get_contents(dirname(__DIR__) . '/sw.js'), 'helpsite-shell-v3') !== false, 'service worker is present for home screen install');
$qrTargetTest = [];
exec('node ' . escapeshellarg(dirname(__DIR__) . '/tests/qr-target.test.js'), $qrTargetTest, $qrTargetStatus);
assertTrue($qrTargetStatus === 0 && implode('', $qrTargetTest) === 'ok', 'scanned QR opens the ticket form');

if ($failed) {
    fwrite(STDERR, "$failed test(s) failed\n");
    exit(1);
}
echo "All tests passed\n";

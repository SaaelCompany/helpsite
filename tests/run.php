<?php
require_once dirname(__DIR__) . '/lib/ticket.php';
require_once dirname(__DIR__) . '/lib/xlsx.php';
require_once dirname(__DIR__) . '/lib/card.php';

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
assertTrue(($asset['branch'] ?? '') === 'Усть-Лабинск', 'BZSO-10 branch is Усть-Лабинск');
assertTrue(($asset['project'] ?? '') === 'bzso', 'BZSO-10 belongs to default project');
assertTrue(findAsset('NO-SUCH-KEY') === null, 'unknown key is missing');
assertTrue(branchFromSite('Москва / Рязанка / ОЛД') === 'Москва', 'Moscow site maps to Москва');
assertTrue(branchFromSite('Регионы / Казань / Хирургия') === 'Казань', 'region site maps to city');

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
assertTrue($ticket['branch'] === 'Усть-Лабинск', 'empty branch is filled from asset');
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
assertTrue(($parsed['fields']['Филиал'] ?? '') === 'Усть-Лабинск', 'parser reads branch');
assertTrue(($parsed['fields']['Актив'] ?? '') === $asset['name'], 'parser reads asset name');
assertTrue(strpos($parsed['message'], 'Экран пустой') !== false, 'parser reads user message');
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
    if ($project['key'] !== 'labtest') {
        $leftover[] = $project;
    }
}
saveProjects($leftover);
$created = createProject('labtest', 'Тестовая клиника', 'help-lab@example.ru', '@example.ru');
assertTrue($created === '', 'second project can be created');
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
assertTrue($labTicket['branch'] === 'Казань', 'second project fills branch from its catalog');
assertTrue($labTicket['mailFromDomain'] === '@example.ru', 'second project uses its mail domain');
$labBody = ticketBody($labTicket, $labTicket['mailFromDomain']);
$labParsed = parseTicketBody($labBody);
assertTrue(($labParsed['fields']['Проект'] ?? '') === 'Тестовая клиника', 'parser reads second project');
assertTrue(($labParsed['fields']['Email'] ?? '') === 'ivan.petrov@example.ru', 'second project email uses its domain');
assertTrue(strpos(ticketUrlForKey('LAB-1', 'labtest'), 'project=labtest') !== false, 'QR url contains project');

$remaining = [];
foreach (loadProjects() as $project) {
    if ($project['key'] !== 'labtest') {
        $remaining[] = $project;
    }
}
saveProjects($remaining);
$labDir = projectDir('labtest');
if (is_file($labDir . '/equipment.json')) {
    unlink($labDir . '/equipment.json');
}
if (is_dir($labDir)) {
    rmdir($labDir);
}

$parsedBook = parseEquipmentWorkbook(dirname(__DIR__) . '/equipment-RMO (4).xlsx');
assertTrue(!empty($parsedBook['ok']), 'xlsx workbook parses');
assertTrue(($parsedBook['catalog']['count'] ?? 0) === 3650, 'xlsx catalog has 3650 assets');
assertTrue(($parsedBook['catalog']['assets']['BZSO-10']['branch'] ?? '') === 'Усть-Лабинск', 'xlsx BZSO-10 branch');

$layout = normalizeCardLayout(['width' => 10, 'elements' => [['kind' => 'field', 'token' => 'name', 'x' => 1, 'y' => 2, 'w' => 20, 'h' => 8]]]);
assertTrue($layout['width'] >= 30, 'card width stays within limits');
assertTrue(($layout['elements'][0]['token'] ?? '') === 'name', 'card keeps field token');

if ($failed) {
    fwrite(STDERR, "$failed test(s) failed\n");
    exit(1);
}
echo "All tests passed\n";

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

$asset = findAsset('bzso-10');
assertTrue(is_array($asset), 'lookup BZSO-10');
assertTrue(($asset['name'] ?? '') !== '', 'BZSO-10 has a name');
assertTrue(($asset['branch'] ?? '') === 'Усть-Лабинск', 'BZSO-10 branch is Усть-Лабинск');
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
]);
assertTrue($ticket['branch'] === 'Усть-Лабинск', 'empty branch is filled from asset');
assertTrue($ticket['room'] !== '', 'empty room is filled from asset');
assertTrue(validateTicket($ticket) === [], 'QR ticket validates');

$body = ticketBody($ticket, '@bzklinika.ru');
$parsed = parseTicketBody($body);
assertTrue(($parsed['fields']['Ключ'] ?? '') === 'BZSO-10', 'parser reads asset key');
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
]);
$plainBody = ticketBody($plain, '@bzklinika.ru');
assertTrue(strpos($plainBody, 'Ключ:') === false, 'plain ticket has no asset key line');
assertTrue(validateTicket($plain) === [], 'plain ticket still validates');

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

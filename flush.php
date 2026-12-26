<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/lib/mail.php';

$handled = flushTicketMailQueue();
echo json_encode(['success' => true, 'handled' => $handled]);

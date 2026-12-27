<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/lib/ticket.php';
require_once __DIR__ . '/lib/store.php';
require_once __DIR__ . '/lib/mail.php';

// ---------- КОНФИГУРАЦИЯ ----------
$logFile = __DIR__ . '/logs/requests.log';
$dryRun = getenv('HELPSITE_DRY_RUN') === '1';

// Ваш SECRET KEY (если используете reCAPTCHA)
$recaptchaSecret = '6Ld-2LAtAAAAAJgqkSzHvY-N8nHVFfQfQwomWg9i';

// ---------- ФУНКЦИЯ ЛОГИРОВАНИЯ ----------
function logMessage($message) {
    global $logFile;
    $dir = dirname($logFile);
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    file_put_contents($logFile, date('Y-m-d H:i:s') . ' - ' . $message . PHP_EOL, FILE_APPEND);
}

// ---------- ПРОВЕРКА reCAPTCHA (если используется) ----------
$recaptchaResponse = $_POST['g-recaptcha-response'] ?? '';
if (!$dryRun && !empty($recaptchaSecret) && !empty($recaptchaResponse)) {
    $verifyUrl = 'https://www.google.com/recaptcha/api/siteverify';
    $verifyData = [
        'secret' => $recaptchaSecret,
        'response' => $recaptchaResponse,
        'remoteip' => $_SERVER['REMOTE_ADDR']
    ];
    $options = [
        'http' => [
            'method' => 'POST',
            'content' => http_build_query($verifyData)
        ]
    ];
    $context = stream_context_create($options);
    $verifyResponse = file_get_contents($verifyUrl, false, $context);
    $responseData = json_decode($verifyResponse, true);

    if (!$responseData['success']) {
        echo json_encode(['success' => false, 'message' => 'Ошибка проверки капчи. Попробуйте ещё раз.']);
        logMessage('Ошибка капчи: проверка не пройдена, IP: ' . $_SERVER['REMOTE_ADDR']);
        exit;
    }
}

// ---------- ПОЛУЧЕНИЕ ДАННЫХ ----------
$ticket = collectTicket($_POST);
$errors = validateTicket($ticket);
if (!empty($errors)) {
    echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
    logMessage('Ошибка валидации: ' . implode(', ', $errors) . ' IP: ' . $_SERVER['REMOTE_ADDR']);
    exit;
}

$recipient = $ticket['recipient'];
$allowedDomain = $ticket['mailFromDomain'] ?: '@bzklinika.ru';

// ---------- ФОРМИРОВАНИЕ ПИСЬМА ----------
$email = ticketEmail($ticket, $allowedDomain);
$body = ticketBody($ticket, $allowedDomain);

if ($dryRun) {
    $dir = dirname($logFile);
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    file_put_contents($dir . '/last-mail.json', json_encode([
        'to' => $recipient,
        'from' => $email,
        'subject' => ticketSubject($ticket),
        'body' => $body,
        'parsed' => parseTicketBody($body),
        'project' => $ticket['project'],
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    echo json_encode(['success' => true, 'message' => 'Заявка успешно отправлена!']);
    logMessage("DRY RUN от $email, проект {$ticket['project']}, филиал {$ticket['branch']}, ключ {$ticket['key']}, IP: " . $_SERVER['REMOTE_ADDR']);
    exit;
}

// ---------- ОТПРАВКА ----------
$queued = enqueueTicketMail($recipient, ticketSubject($ticket), $body, $email);
if ($queued) {
    logMessage("Принято от $email, проект {$ticket['project']}, филиал {$ticket['branch']}, ключ {$ticket['key']}, IP: " . $_SERVER['REMOTE_ADDR']);
    finishHttpResponse(json_encode(['success' => true, 'message' => 'Заявка успешно отправлена!']));
    flushTicketMailQueue();
    exit;
}

if (sendTicketMail($recipient, ticketSubject($ticket), $body, $email)) {
    echo json_encode(['success' => true, 'message' => 'Заявка успешно отправлена!']);
    logMessage("Успешно отправлено от $email, проект {$ticket['project']}, филиал {$ticket['branch']}, ключ {$ticket['key']}, IP: " . $_SERVER['REMOTE_ADDR']);
} else {
    echo json_encode(['success' => false, 'message' => 'Ошибка отправки письма. Попробуйте позже.']);
    logMessage("Ошибка mail() для $email, IP: " . $_SERVER['REMOTE_ADDR']);
}

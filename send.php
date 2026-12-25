<?php
// Разрешаем только AJAX-запросы (можно удалить, если выдаёт 403)
//if (empty($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) != 'xmlhttprequest') {
//    http_response_code(403);
//    exit('Forbidden');
//}

header('Content-Type: application/json');

// ---------- КОНФИГУРАЦИЯ ----------
$recipient = 'help@bzklinika.ru';
$allowedDomain = '@bzklinika.ru';
$logFile = __DIR__ . '/logs/requests.log';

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
if (!empty($recaptchaSecret) && !empty($recaptchaResponse)) {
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
$login = trim($_POST['login'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$subject = trim($_POST['subject'] ?? '');
$message = trim($_POST['message'] ?? '');
$branch = trim($_POST['branch'] ?? '');
$room = trim($_POST['room'] ?? '');

// ---------- ВАЛИДАЦИЯ ----------
$errors = [];
if (empty($login)) {
    $errors[] = 'Введите логин.';
} elseif (!preg_match('/^[a-zA-Z0-9._-]+$/', $login)) {
    $errors[] = 'Логин содержит недопустимые символы.';
}
if (empty($subject)) $errors[] = 'Введите тему заявки.';
if (empty($message)) $errors[] = 'Введите текст заявки.';
if (empty($branch)) $errors[] = 'Выберите филиал.';

if (!empty($errors)) {
    echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
    logMessage('Ошибка валидации: ' . implode(', ', $errors) . ' IP: ' . $_SERVER['REMOTE_ADDR']);
    exit;
}

// ---------- ФОРМИРОВАНИЕ ПИСЬМА ----------
$email = $login . $allowedDomain;

// Кодируем тему письма в UTF-8 (RFC 2047)
$fullSubject = "=?UTF-8?B?" . base64_encode("Заявка с сайта [$branch] — " . $subject) . "?=";

$body = "Тема: $subject\n";
$body .= "Email: $email\n";
$body .= "Телефон: $phone\n";
$body .= "Филиал: $branch\n";
if (!empty($room)) $body .= "Кабинет: $room\n";
$body .= "Сообщение:\n$message";

$headers = "From: $email\r\n";
$headers .= "Reply-To: $email\r\n";
$headers .= "Content-Type: text/plain; charset=utf-8\r\n";
$headers .= "MIME-Version: 1.0\r\n";

// ---------- ОТПРАВКА ----------
if (mail($recipient, $fullSubject, $body, $headers)) {
    echo json_encode(['success' => true, 'message' => 'Заявка успешно отправлена!']);
    logMessage("Успешно отправлено от $email, филиал $branch, IP: " . $_SERVER['REMOTE_ADDR']);
} else {
    echo json_encode(['success' => false, 'message' => 'Ошибка отправки письма. Попробуйте позже.']);
    logMessage("Ошибка mail() для $email, IP: " . $_SERVER['REMOTE_ADDR']);
}
?>
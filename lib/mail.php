<?php

require_once __DIR__ . '/store.php';

function ticketMailAddress($value) {
    $value = trim((string)$value);
    if ($value === '' || preg_match('/[\r\n]/', $value)) {
        return '';
    }
    return filter_var($value, FILTER_VALIDATE_EMAIL) ? $value : '';
}

function ticketMailFrom() {
    $settings = loadSettings();
    $configured = ticketMailAddress($settings['mailFrom'] ?? '');
    if ($configured !== '') {
        return $configured;
    }
    return ticketMailAddress(ini_get('sendmail_from'));
}

function ticketMailHeaders($from = '', $replyTo = '') {
    $from = ticketMailAddress($from);
    $replyTo = ticketMailAddress($replyTo);
    $domain = 'helpsite';
    if ($from !== '' && strpos($from, '@') !== false) {
        $domain = substr(strrchr($from, '@'), 1);
    }
    $headers = [];
    if ($from !== '') {
        $headers[] = 'From: ' . $from;
    }
    if ($replyTo !== '') {
        $headers[] = 'Reply-To: ' . $replyTo;
    }
    $headers[] = 'MIME-Version: 1.0';
    $headers[] = 'Content-Type: text/plain; charset=utf-8';
    $headers[] = 'Date: ' . date('r');
    $headers[] = 'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $domain . '>';
    $headers[] = 'X-Priority: 1';
    return $headers;
}

function ticketMailSender($sender = false) {
    static $current = null;
    if ($sender !== false) {
        $current = $sender;
    }
    return $current;
}

function sendTicketMail($to, $subject, $body, $replyTo = '') {
    $sender = ticketMailSender();
    if (is_callable($sender)) {
        return (bool)$sender($to, $subject, $body, $replyTo);
    }
    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $from = ticketMailFrom();
    $headerText = implode("\r\n", ticketMailHeaders($from, $replyTo));
    if ($from !== '') {
        return mail($to, $encodedSubject, $body, $headerText, '-f' . $from);
    }
    return mail($to, $encodedSubject, $body, $headerText);
}

function ticketOutboxDir() {
    $dir = storageDir() . '/outbox';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    return $dir;
}

function enqueueTicketMail($to, $subject, $body, $replyTo = '') {
    $id = bin2hex(random_bytes(8));
    $path = ticketOutboxDir() . '/' . $id . '.json';
    $payload = json_encode([
        'id' => $id,
        'to' => $to,
        'subject' => $subject,
        'body' => $body,
        'replyTo' => ticketMailAddress($replyTo),
        'created' => date('c'),
        'attempts' => 0,
    ], JSON_UNESCAPED_UNICODE);
    if ($payload === false || file_put_contents($path, $payload, LOCK_EX) === false) {
        return false;
    }
    return $id;
}

function logTicketMail($message) {
    $dir = dirname(__DIR__) . '/logs';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    file_put_contents($dir . '/requests.log', date('Y-m-d H:i:s') . ' - ' . $message . PHP_EOL, FILE_APPEND);
}

function ticketOutboxCount() {
    $dir = ticketOutboxDir();
    $queued = glob($dir . '/*.json') ?: [];
    $sending = glob($dir . '/*.json.sending') ?: [];
    return count($queued) + count($sending);
}

function recoverStuckTicketMail($maxAge = 120) {
    $dir = ticketOutboxDir();
    foreach (glob($dir . '/*.json.sending') ?: [] as $claimed) {
        if (!is_file($claimed) || (time() - filemtime($claimed)) < $maxAge) {
            continue;
        }
        $original = substr($claimed, 0, -strlen('.sending'));
        if (!is_file($original)) {
            @rename($claimed, $original);
        }
    }
}

function flushTicketMailQueue($limit = 8) {
    recoverStuckTicketMail();
    $dir = ticketOutboxDir();
    $files = glob($dir . '/*.json') ?: [];
    sort($files);
    $handled = 0;
    foreach ($files as $file) {
        if ($handled >= $limit) {
            break;
        }
        $claimed = $file . '.sending';
        if (!@rename($file, $claimed)) {
            continue;
        }
        $item = json_decode((string)file_get_contents($claimed), true);
        if (!is_array($item) || empty($item['to']) || empty($item['subject'])) {
            unlink($claimed);
            continue;
        }
        $ok = sendTicketMail($item['to'], $item['subject'], (string)($item['body'] ?? ''), (string)($item['replyTo'] ?? ''));
        if ($ok) {
            unlink($claimed);
            $from = ticketMailFrom();
            logTicketMail('Письмо заявки передано почте хостинга' . ($from !== '' ? ', отправитель ' . $from : ', отправитель хостинга по умолчанию'));
        } else {
            $item['attempts'] = (int)($item['attempts'] ?? 0) + 1;
            file_put_contents($claimed, json_encode($item, JSON_UNESCAPED_UNICODE), LOCK_EX);
            rename($claimed, $file);
            $error = error_get_last();
            $detail = is_array($error) && !empty($error['message']) ? ', ' . $error['message'] : '';
            logTicketMail('Почта хостинга не приняла письмо заявки, попытка ' . $item['attempts'] . $detail);
        }
        $handled++;
    }
    return $handled;
}

function finishHttpResponse($body) {
    ignore_user_abort(true);
    if (!headers_sent()) {
        header('Connection: close');
        header('Content-Length: ' . strlen($body));
    }
    echo $body;
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
        return;
    }
    if (function_exists('litespeed_finish_request')) {
        litespeed_finish_request();
        return;
    }
    while (ob_get_level() > 0) {
        ob_end_flush();
    }
    flush();
}

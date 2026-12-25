<?php

require_once __DIR__ . '/store.php';

function ticketMailFrom($replyTo) {
    $settings = loadSettings();
    $configured = trim((string)($settings['mailFrom'] ?? ''));
    if ($configured !== '' && filter_var($configured, FILTER_VALIDATE_EMAIL)) {
        return $configured;
    }
    $smtpUser = trim((string)($settings['smtpUser'] ?? ''));
    if ($smtpUser !== '' && filter_var($smtpUser, FILTER_VALIDATE_EMAIL)) {
        return $smtpUser;
    }
    return '';
}

function ticketMailHeaders($from, $replyTo) {
    $headers = [];
    if ($from !== '') {
        $headers[] = 'From: ' . $from;
    }
    $headers[] = 'Reply-To: ' . $replyTo;
    $headers[] = 'MIME-Version: 1.0';
    $headers[] = 'Content-Type: text/plain; charset=utf-8';
    $headers[] = 'Date: ' . date('r');
    $headers[] = 'Message-ID: <' . bin2hex(random_bytes(12)) . '@helpsite>';
    $headers[] = 'X-Priority: 1';
    return $headers;
}

function sendTicketMail($to, $subject, $body, $replyTo) {
    $from = ticketMailFrom($replyTo);
    $headers = ticketMailHeaders($from, $replyTo);
    $settings = loadSettings();
    $smtpHost = trim((string)($settings['smtpHost'] ?? ''));
    $smtpUser = trim((string)($settings['smtpUser'] ?? ''));
    $smtpPassword = (string)($settings['smtpPassword'] ?? '');
    if ($smtpHost !== '' && $smtpUser !== '' && $smtpPassword !== '') {
        return sendSmtpMail($smtpHost, (int)($settings['smtpPort'] ?? 465), $smtpUser, $smtpPassword, $from, $to, $subject, $body, $headers);
    }
    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $headerText = implode("\r\n", $headers);
    $envelope = filter_var($from, FILTER_VALIDATE_EMAIL) ? '-f' . $from : '';
    if ($envelope !== '') {
        return mail($to, $encodedSubject, $body, $headerText, $envelope);
    }
    return mail($to, $encodedSubject, $body, $headerText);
}

function smtpRead($socket) {
    $data = '';
    while (!feof($socket)) {
        $line = fgets($socket, 515);
        if ($line === false) {
            break;
        }
        $data .= $line;
        if (isset($line[3]) && $line[3] === ' ') {
            break;
        }
    }
    return $data;
}

function smtpCommand($socket, $command, $expect) {
    if ($command !== null && fwrite($socket, $command . "\r\n") === false) {
        return false;
    }
    $response = smtpRead($socket);
    return strpos($response, (string)$expect) === 0;
}

function sendSmtpMail($host, $port, $user, $password, $from, $to, $subject, $body, $headers) {
    $port = $port > 0 ? $port : 465;
    $remote = ($port === 465 ? 'ssl://' : '') . $host . ':' . $port;
    $socket = @stream_socket_client($remote, $errno, $errstr, 12, STREAM_CLIENT_CONNECT);
    if (!$socket) {
        return false;
    }
    stream_set_timeout($socket, 12);
    $ok = smtpCommand($socket, null, '220')
        && smtpCommand($socket, 'EHLO helpsite', '250');
    if ($ok && $port !== 465) {
        $ok = smtpCommand($socket, 'STARTTLS', '220')
            && stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)
            && smtpCommand($socket, 'EHLO helpsite', '250');
    }
    $ok = $ok
        && smtpCommand($socket, 'AUTH LOGIN', '334')
        && smtpCommand($socket, base64_encode($user), '334')
        && smtpCommand($socket, base64_encode($password), '235')
        && smtpCommand($socket, 'MAIL FROM:<' . $from . '>', '250')
        && smtpCommand($socket, 'RCPT TO:<' . $to . '>', '250')
        && smtpCommand($socket, 'DATA', '354');
    if ($ok) {
        $message = implode("\r\n", $headers) . "\r\n";
        $message .= 'To: ' . $to . "\r\n";
        $message .= 'Subject: =?UTF-8?B?' . base64_encode($subject) . "?=\r\n\r\n";
        $message .= str_replace("\n.", "\n..", str_replace("\r\n", "\n", $body));
        $message = str_replace("\n", "\r\n", $message);
        $ok = smtpCommand($socket, $message . "\r\n.", '250');
    }
    smtpCommand($socket, 'QUIT', '221');
    fclose($socket);
    return $ok;
}

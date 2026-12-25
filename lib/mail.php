<?php

function ticketMailHeaders() {
    return [
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=utf-8',
        'Date: ' . date('r'),
        'Message-ID: <' . bin2hex(random_bytes(12)) . '@helpsite>',
        'X-Priority: 1',
    ];
}

function sendTicketMail($to, $subject, $body) {
    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $headerText = implode("\r\n", ticketMailHeaders());
    return mail($to, $encodedSubject, $body, $headerText);
}

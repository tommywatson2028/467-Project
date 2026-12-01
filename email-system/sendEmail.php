<?php

function sendEmail($recipient, $subject, $message)
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = require __DIR__ . '/../../emailConfig.php';
    }

    if (empty($cfg['api_key']) || empty($cfg['from'])) {
        error_log('Email could not be sent: Brevo API configuration is missing');
        return false;
    }

    $data = json_encode([
        'sender' => ['email' => $cfg['from'], 'name' => $cfg['name'] ?? ''],
        'to' => [['email' => $recipient]],
        'subject' => $subject,
        'htmlContent' => $message
    ]);

    if ($data === false) {
        error_log('Email could not be sent: invalid message data');
        return false;
    }

    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/json\r\n"
                . "api-key: " . $cfg['api_key'] . "\r\n",
            'content' => $data,
            'timeout' => 10,
            'ignore_errors' => true,
            'follow_location' => 0
        ]
    ]);

    $response = @file_get_contents('https://api.brevo.com/v3/smtp/email', false, $context);
    $status = $http_response_header[0] ?? '';

    if ($response === false || !preg_match('/^HTTP\/\S+ 2\d\d\b/', $status)) {
        error_log('Email could not be sent: ' . ($status ?: 'Brevo API request failed'));
        return false;
    }

    return true;
}

?>
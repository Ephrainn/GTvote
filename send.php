<?php

require_once __DIR__ . '/bms_sms.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Only POST requests are supported.');
}

$number = $_POST['number'] ?? '';
$message = $_POST['message'] ?? '';

try {
    sendBmsSms($number, $message);
    echo 'Message sent.';
} catch (InvalidArgumentException $exception) {
    http_response_code(400);
    echo htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8');
} catch (RuntimeException $exception) {
    http_response_code(502);
    echo 'Unable to send message: ' . htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8');
}
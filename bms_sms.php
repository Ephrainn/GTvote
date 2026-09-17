<?php
/**
 * BMS (mNotify-compatible) SMS client.
 *
 * Required server environment variables:
 * - BMS_API_KEY
 * - BMS_SENDER_ID
 */

function sendBmsSms($recipient, $message)
{
    $api_key = getenv('BMS_API_KEY');
    $sender = getenv('BMS_SENDER_ID');

    if (!$api_key || !$sender) {
        throw new RuntimeException('BMS_API_KEY and BMS_SENDER_ID must be configured on the server.');
    }

    $recipient = trim($recipient);
    $message = trim($message);

    if ($recipient === '' || $message === '') {
        throw new InvalidArgumentException('A recipient and message are required.');
    }

    $url = 'https://api.mnotify.com/api/sms/quick?key=' . rawurlencode($api_key);
    $payload = json_encode([
        'recipient' => [$recipient],
        'sender' => $sender,
        'message' => $message,
        'is_schedule' => false,
        'schedule_date' => '',
    ]);

    if ($payload === false) {
        throw new RuntimeException('Unable to encode the BMS SMS request.');
    }

    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
    ]);

    $response_body = curl_exec($curl);
    $curl_error = curl_error($curl);
    $http_status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if ($response_body === false) {
        throw new RuntimeException('BMS request failed: ' . $curl_error);
    }

    $response = json_decode($response_body, true);
    if (!is_array($response)) {
        throw new RuntimeException('BMS returned an invalid response (HTTP ' . $http_status . ').');
    }

    if ($http_status < 200 || $http_status >= 300 || ($response['status'] ?? '') !== 'success') {
        $error_message = $response['message'] ?? ('BMS rejected the request (HTTP ' . $http_status . ').');
        throw new RuntimeException($error_message);
    }

    return $response;
}

function normalizePhoneNumber($phone)
{
    $digits = preg_replace('/\D+/', '', (string) $phone);

    if ($digits === '') {
        return '';
    }

    if (strpos($digits, '00') === 0) {
        $digits = substr($digits, 2);
    }

    // Treat Ghana local numbers as equivalent to their +233 format.
    if (strpos($digits, '0') === 0) {
        $digits = '233' . substr($digits, 1);
    } elseif (strpos($digits, '233') !== 0 && strlen($digits) === 9) {
        $digits = '233' . $digits;
    }

    return $digits;
}

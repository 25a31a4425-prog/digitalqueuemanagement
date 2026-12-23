<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
    exit;
}

$input = json_decode(file_get_contents('php://input') ?: '{}', true) ?: [];
if (!verifyCsrfToken(isset($input['csrf_token']) ? (string) $input['csrf_token'] : null)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token.']);
    exit;
}

$tokenNumber = trim((string) ($input['token_number'] ?? ''));
$customerName = trim((string) ($input['customer_name'] ?? ''));
$mobile = normalizePhone((string) ($input['mobile_number'] ?? ''));
$timing = trim((string) ($input['timing'] ?? date('h:i A')));
$mode = (string) ($input['mode'] ?? 'click_to_chat');

if ($tokenNumber === '' || $customerName === '' || !isValidPhone($mobile)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Please enter valid customer name, token number, and mobile number with country code.']);
    exit;
}

$message = buildWhatsAppMessage($tokenNumber, $timing);
$waDigits = preg_replace('/\D/', '', $mobile);
$clickToChatUrl = 'https://wa.me/' . $waDigits . '?text=' . rawurlencode($message);

$deliveryStatus = 'opened';
$channel = 'click_to_chat';
$apiResponse = null;

if ($mode === 'cloud_api') {
    $config = require __DIR__ . '/../config/whatsapp_config.php';
    if (empty($config['enabled']) || empty($config['phone_number_id']) || empty($config['access_token'])) {
        http_response_code(503);
        echo json_encode([
            'ok' => false,
            'error' => 'WhatsApp Business Cloud API is not configured. Use Click-to-Chat instead.',
            'click_to_chat_url' => $clickToChatUrl,
        ]);
        exit;
    }

    $endpoint = sprintf(
        'https://graph.facebook.com/%s/%s/messages',
        $config['api_version'],
        $config['phone_number_id']
    );
    $payload = json_encode([
        'messaging_product' => 'whatsapp',
        'to' => $waDigits,
        'type' => 'text',
        'text' => ['body' => $message],
    ]);

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $config['access_token'],
            'Content-Type: application/json',
        ],
    ]);
    $raw = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $channel = 'cloud_api';
    $deliveryStatus = ($httpCode >= 200 && $httpCode < 300) ? 'sent' : 'failed';
    $apiResponse = json_decode((string) $raw, true);
}

try {
    $pdo = getDB();
    $upd = $pdo->prepare('UPDATE queue_tokens SET mobile_number = ? WHERE token_number = ?');
    $upd->execute([$mobile, $tokenNumber]);

    $log = $pdo->prepare(
        'INSERT INTO notification_logs (token_number, customer_name, mobile_number, channel, delivery_status, message_text) VALUES (?, ?, ?, ?, ?, ?)'
    );
    $log->execute([$tokenNumber, $customerName, $mobile, $channel, $deliveryStatus, $message]);
} catch (Throwable $e) {
    // Logging failure should not block Click-to-Chat redirect
}

echo json_encode([
    'ok' => $deliveryStatus !== 'failed',
    'channel' => $channel,
    'delivery_status' => $deliveryStatus,
    'click_to_chat_url' => $clickToChatUrl,
    'message' => $deliveryStatus === 'sent'
        ? 'WhatsApp message sent via Cloud API.'
        : 'Opening WhatsApp Click-to-Chat...',
    'api_response' => $apiResponse,
]);

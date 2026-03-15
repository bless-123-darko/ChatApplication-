<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/phone.php';
require_once __DIR__ . '/../includes/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?: [];
$phoneRaw = trim($input['phone'] ?? $_POST['phone'] ?? '');
if (empty($phoneRaw)) {
    echo json_encode(['success' => false, 'error' => 'Phone required']);
    exit;
}

$phone = normalizePhone($phoneRaw);
if (!validatePhoneLength($phone)) {
    echo json_encode(['success' => false, 'error' => 'Invalid phone number. Use 10–15 digits.']);
    exit;
}

$pdo = $GLOBALS['pdo'];

// Rate limit: 1 per 60 seconds per phone
$stmt = $pdo->prepare('SELECT created_at FROM verification_codes WHERE phone = ?');
$stmt->execute([$phone]);
$row = $stmt->fetch();
if ($row && (time() - (int) $row['created_at']) < 60) {
    echo json_encode(['success' => false, 'error' => 'Please wait a minute before requesting another code.']);
    exit;
}

$code = (string) random_int(100000, 999999);
$expiresAt = time() + 600; // 10 minutes

$pdo->prepare('INSERT OR REPLACE INTO verification_codes (phone, code, expires_at) VALUES (?, ?, ?)')
    ->execute([$phone, $code, $expiresAt]);

$config = $GLOBALS['config'];
if (!empty($config['dev_otp_bypass'])) {
    echo json_encode(['success' => true, 'dev_code' => $config['dev_otp_code'] ?? '123456']);
    exit;
}

if (empty($config['twilio_sid']) || empty($config['twilio_token']) || empty($config['twilio_from'])) {
    echo json_encode(['success' => false, 'error' => 'SMS not configured. Use dev_otp_bypass in config.']);
    exit;
}

$url = 'https://api.twilio.com/2010-04-01/Accounts/' . $config['twilio_sid'] . '/Messages.json';
$body = http_build_query([
    'To' => (strpos($phone, '+') === 0 ? $phone : '+' . $phone),
    'From' => $config['twilio_from'],
    'Body' => 'Your verification code is: ' . $code,
]);
$ctx = stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' => [
            'Content-Type: application/x-www-form-urlencoded',
            'Authorization: Basic ' . base64_encode($config['twilio_sid'] . ':' . $config['twilio_token']),
        ],
        'content' => $body,
    ],
]);
$response = @file_get_contents($url, false, $ctx);
if ($response === false) {
    echo json_encode(['success' => false, 'error' => 'Failed to send SMS.']);
    exit;
}
$data = json_decode($response, true);
if (!empty($data['error_code'])) {
    echo json_encode(['success' => false, 'error' => $data['message'] ?? 'Failed to send SMS.']);
    exit;
}
echo json_encode(['success' => true]);
exit;

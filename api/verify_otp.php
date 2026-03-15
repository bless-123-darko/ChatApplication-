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
$code = trim($input['code'] ?? $_POST['code'] ?? '');

if (empty($phoneRaw) || empty($code)) {
    echo json_encode(['success' => false, 'error' => 'Phone and code required']);
    exit;
}

$phone = normalizePhone($phoneRaw);
$pdo = $GLOBALS['pdo'];
$config = $GLOBALS['config'];

if (!empty($config['dev_otp_bypass']) && $code === ($config['dev_otp_code'] ?? '123456')) {
    $_SESSION['verified_phone'] = $phone;
    echo json_encode(['success' => true]);
    exit;
}

$stmt = $pdo->prepare('SELECT phone, code, expires_at FROM verification_codes WHERE phone = ?');
$stmt->execute([$phone]);
$row = $stmt->fetch();

if (!$row || $row['code'] !== $code) {
    echo json_encode(['success' => false, 'error' => 'Invalid or expired code.']);
    exit;
}
if ((int) $row['expires_at'] < time()) {
    $pdo->prepare('DELETE FROM verification_codes WHERE phone = ?')->execute([$phone]);
    echo json_encode(['success' => false, 'error' => 'Code expired. Request a new one.']);
    exit;
}

$pdo->prepare('DELETE FROM verification_codes WHERE phone = ?')->execute([$phone]);
$_SESSION['verified_phone'] = $phone;
echo json_encode(['success' => true]);
exit;

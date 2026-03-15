<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/phone.php';
header('Content-Type: application/json');
requireLogin();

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
    echo json_encode(['success' => false, 'error' => 'Invalid phone number.']);
    exit;
}

$userId = (int) $_SESSION['user_id'];
$pdo = $GLOBALS['pdo'];

$stmt = $pdo->prepare('SELECT phone FROM users WHERE id = ?');
$stmt->execute([$userId]);
$me = $stmt->fetch();
if ($me && $me['phone'] === $phone) {
    echo json_encode(['success' => false, 'error' => 'You cannot add your own number.']);
    exit;
}

try {
    $pdo->prepare('INSERT OR IGNORE INTO contacts (user_id, contact_phone) VALUES (?, ?)')
        ->execute([$userId, $phone]);
    $pdo->prepare('UPDATE contacts SET contact_user_id = (SELECT id FROM users WHERE phone = ? LIMIT 1) WHERE user_id = ? AND contact_phone = ?')
        ->execute([$phone, $userId, $phone]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Could not add contact.']);
    exit;
}

$stmt = $pdo->prepare('SELECT contact_user_id FROM contacts WHERE user_id = ? AND contact_phone = ?');
$stmt->execute([$userId, $phone]);
$row = $stmt->fetch();
$onApp = !empty($row['contact_user_id']);

echo json_encode([
    'success' => true,
    'on_app' => $onApp,
    'user_id' => $onApp ? (int) $row['contact_user_id'] : null,
]);
exit;

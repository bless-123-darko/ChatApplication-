<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
header('Content-Type: application/json');
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$userId = (int) $_SESSION['user_id'];
$receiverId = isset($_POST['receiver_id']) ? (int) $_POST['receiver_id'] : 0;
$groupId = isset($_POST['group_id']) ? (int) $_POST['group_id'] : 0;
$body = trim($_POST['body'] ?? '');

if ($groupId) {
    if (!isUserInGroup($userId, $groupId)) {
        echo json_encode(['success' => false, 'error' => 'Not a member']);
        exit;
    }
    $receiverId = null;
} else {
    if (!$receiverId) {
        echo json_encode(['success' => false, 'error' => 'Receiver required']);
        exit;
    }
    $groupId = null;
}

$mediaPath = null;
$mediaType = null;

if (!empty($_FILES['media']['tmp_name']) && is_uploaded_file($_FILES['media']['tmp_name'])) {
    $uploadDir = __DIR__ . '/uploads/chat/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
    $ext = strtolower(pathinfo($_FILES['media']['name'], PATHINFO_EXTENSION)) ?: 'bin';
    $mime = $_FILES['media']['type'] ?? '';
    $isImage = preg_match('#^image/#', $mime);
    $safeName = $userId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $path = $uploadDir . $safeName;
    if (move_uploaded_file($_FILES['media']['tmp_name'], $path)) {
        $mediaPath = 'uploads/chat/' . $safeName;
        $mediaType = $isImage ? 'image' : 'file';
    }
}

if (empty($body) && empty($mediaPath)) {
    echo json_encode(['success' => false, 'error' => 'Message or file required']);
    exit;
}

$pdo = $GLOBALS['pdo'];
$status = $groupId ? 'sent' : 'unread'; // unread for private until receiver fetches
$stmt = $pdo->prepare('INSERT INTO messages (sender_id, receiver_id, group_id, body, media_path, media_type, status) VALUES (?, ?, ?, ?, ?, ?, ?)');
$stmt->execute([$userId, $receiverId, $groupId ?: null, $body ?: null, $mediaPath, $mediaType, $status]);
$msgId = (int) $pdo->lastInsertId();

if ($mediaPath && $mediaType === 'file') {
    $pdo->prepare('INSERT INTO media (message_id, file_path, file_type, file_name) VALUES (?, ?, ?, ?)')->execute([
        $msgId, $mediaPath, $_FILES['media']['type'] ?? 'application/octet-stream', $_FILES['media']['name'] ?? 'file'
    ]);
}

echo json_encode([
    'success' => true,
    'message_id' => $msgId,
    'created_at' => time(),
    'media_path' => $mediaPath,
    'media_type' => $mediaType,
]);
exit;

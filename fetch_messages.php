<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
header('Content-Type: application/json');
requireLogin();

$userId = (int) $_SESSION['user_id'];
$afterId = isset($_GET['after_id']) ? (int) $_GET['after_id'] : 0;
$receiverId = isset($_GET['receiver_id']) ? (int) $_GET['receiver_id'] : 0;
$groupId = isset($_GET['group_id']) ? (int) $_GET['group_id'] : 0;

if ($groupId) {
    if (!isUserInGroup($userId, $groupId)) {
        echo json_encode(['messages' => [], 'error' => 'Not a member']);
        exit;
    }
    $messages = getGroupMessages($groupId, $afterId);
} else {
    if (!$receiverId) {
        echo json_encode(['messages' => []]);
        exit;
    }
    $messages = getPrivateMessages($userId, $receiverId, $afterId);
}

// Mark as delivered/read for private chat (messages received by current user)
$pdo = $GLOBALS['pdo'];
foreach ($messages as $m) {
    if ((int) $m['sender_id'] !== $userId && (int) $m['receiver_id'] === $userId) {
        $pdo->prepare('UPDATE messages SET status = ? WHERE id = ?')->execute(['read', $m['id']]);
    }
}

// Normalize for JSON
$out = [];
foreach ($messages as $m) {
    $out[] = [
        'id' => (int) $m['id'],
        'sender_id' => (int) $m['sender_id'],
        'receiver_id' => $m['receiver_id'] ? (int) $m['receiver_id'] : null,
        'sender_name' => $m['sender_name'],
        'sender_avatar' => $m['sender_avatar'],
        'body' => $m['body'],
        'media_path' => $m['media_path'],
        'media_type' => $m['media_type'],
        'status' => $m['status'],
        'created_at' => (int) $m['created_at'],
        'is_mine' => (int) $m['sender_id'] === $userId,
    ];
}

echo json_encode(['messages' => $out]);
exit;

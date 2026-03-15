<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
header('Content-Type: application/json');
requireLogin();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if (!$id) {
    echo json_encode(['error' => 'Invalid group']);
    exit;
}

$stmt = $GLOBALS['pdo']->prepare('SELECT id, name, avatar_path, created_by FROM groups WHERE id = ?');
$stmt->execute([$id]);
$group = $stmt->fetch();
if (!$group) {
    echo json_encode(['error' => 'Group not found']);
    exit;
}

if (!isUserInGroup($_SESSION['user_id'], $id)) {
    echo json_encode(['error' => 'Not a member']);
    exit;
}

echo json_encode([
    'id' => (int) $group['id'],
    'name' => $group['name'],
    'avatar_path' => $group['avatar_path'],
]);
exit;

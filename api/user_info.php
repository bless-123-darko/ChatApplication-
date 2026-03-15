<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
header('Content-Type: application/json');
requireLogin();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if (!$id) {
    echo json_encode(['error' => 'Invalid user']);
    exit;
}

$stmt = $GLOBALS['pdo']->prepare('SELECT id, name, email, phone, avatar_path, last_seen FROM users WHERE id = ?');
$stmt->execute([$id]);
$user = $stmt->fetch();
if (!$user) {
    echo json_encode(['error' => 'User not found']);
    exit;
}

echo json_encode([
    'id' => (int) $user['id'],
    'name' => $user['name'],
    'avatar_path' => $user['avatar_path'],
    'phone' => $user['phone'] ?? null,
    'email' => $user['email'] ?? null,
    'online' => isUserOnline((int) $user['last_seen']),
]);
exit;

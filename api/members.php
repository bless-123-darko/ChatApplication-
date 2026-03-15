<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
header('Content-Type: application/json');
requireLogin();

$groupId = isset($_GET['group_id']) ? (int) $_GET['group_id'] : 0;
if (!$groupId) {
    echo json_encode(['members' => []]);
    exit;
}

if (!isUserInGroup($_SESSION['user_id'], $groupId)) {
    echo json_encode(['error' => 'Not a member', 'members' => []]);
    exit;
}

$members = getGroupMembers($groupId);
$out = [];
foreach ($members as $m) {
    $out[] = [
        'id' => (int) $m['id'],
        'name' => $m['name'],
        'avatar_path' => $m['avatar_path'],
        'role' => $m['role'],
    ];
}
echo json_encode(['members' => $out]);
exit;

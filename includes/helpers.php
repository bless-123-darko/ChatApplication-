<?php
/**
 * Helper functions for chat app
 */
require_once __DIR__ . '/db.php';

function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function timeAgo(int $timestamp): string {
    $diff = time() - $timestamp;
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    if ($diff < 604800) return floor($diff / 86400) . 'd ago';
    return date('M j', $timestamp);
}

function formatMessageTime(int $timestamp): string {
    $today = date('Y-m-d');
    $msgDate = date('Y-m-d', $timestamp);
    if ($msgDate === $today) {
        return date('g:i A', $timestamp);
    }
    if ($msgDate === date('Y-m-d', strtotime('-1 day'))) {
        return 'Yesterday ' . date('g:i A', $timestamp);
    }
    return date('M j, g:i A', $timestamp);
}

function isUserOnline(int $lastSeen): bool {
    return (time() - $lastSeen) < 120; // 2 minutes
}

/**
 * Get list of users for chat: contacts on the app + users we already have a conversation with
 */
function getUsersForChat(int $currentUserId): array {
    $stmt = $GLOBALS['pdo']->prepare('
        SELECT u.id, u.name, u.email, u.phone, u.avatar_path, u.last_seen,
               (SELECT COUNT(*) FROM messages m WHERE m.receiver_id = ? AND m.sender_id = u.id AND m.receiver_id IS NOT NULL AND m.status != "read") AS unread_count,
               (SELECT id FROM messages m WHERE ((m.sender_id = ? AND m.receiver_id = u.id) OR (m.sender_id = u.id AND m.receiver_id = ?)) AND m.receiver_id IS NOT NULL ORDER BY m.created_at DESC LIMIT 1) AS last_msg_id
        FROM users u
        WHERE u.id != ?
          AND (
              u.id IN (SELECT contact_user_id FROM contacts WHERE user_id = ? AND contact_user_id IS NOT NULL)
              OR u.id IN (
                  SELECT sender_id FROM messages WHERE receiver_id = ? AND receiver_id IS NOT NULL
                  UNION
                  SELECT receiver_id FROM messages WHERE sender_id = ? AND receiver_id IS NOT NULL
              )
          )
        ORDER BY last_msg_id DESC, u.name
    ');
    $stmt->execute([$currentUserId, $currentUserId, $currentUserId, $currentUserId, $currentUserId, $currentUserId, $currentUserId]);
    return $stmt->fetchAll();
}

/**
 * Get contacts who are registered on the app (for chat list and group member picker)
 */
function getContactsOnApp(int $currentUserId): array {
    $stmt = $GLOBALS['pdo']->prepare('
        SELECT u.id, u.name, u.email, u.phone, u.avatar_path, u.last_seen
        FROM contacts c
        JOIN users u ON u.id = c.contact_user_id
        WHERE c.user_id = ? AND c.contact_user_id IS NOT NULL
        ORDER BY u.name
    ');
    $stmt->execute([$currentUserId]);
    return $stmt->fetchAll();
}

/**
 * Get private chat messages between two users
 */
function getPrivateMessages(int $userId1, int $userId2, int $afterId = 0): array {
    $stmt = $GLOBALS['pdo']->prepare('
        SELECT m.id, m.sender_id, m.receiver_id, m.body, m.media_path, m.media_type, m.status, m.created_at,
               u.name AS sender_name, u.avatar_path AS sender_avatar
        FROM messages m
        JOIN users u ON u.id = m.sender_id
        WHERE m.receiver_id IS NOT NULL
          AND ((m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?))
          AND m.id > ?
        ORDER BY m.created_at ASC
    ');
    $stmt->execute([$userId1, $userId2, $userId2, $userId1, $afterId]);
    return $stmt->fetchAll();
}

/**
 * Get group messages
 */
function getGroupMessages(int $groupId, int $afterId = 0): array {
    $stmt = $GLOBALS['pdo']->prepare('
        SELECT m.id, m.sender_id, m.body, m.media_path, m.media_type, m.status, m.created_at,
               u.name AS sender_name, u.avatar_path AS sender_avatar
        FROM messages m
        JOIN users u ON u.id = m.sender_id
        WHERE m.group_id = ? AND m.id > ?
        ORDER BY m.created_at ASC
    ');
    $stmt->execute([$groupId, $afterId]);
    return $stmt->fetchAll();
}

/**
 * Get groups for current user with last message info
 */
function getGroupsForUser(int $userId): array {
    $stmt = $GLOBALS['pdo']->prepare('
        SELECT g.id, g.name, g.avatar_path, g.created_by,
               (SELECT id FROM messages WHERE group_id = g.id ORDER BY created_at DESC LIMIT 1) AS last_msg_id
        FROM groups g
        JOIN group_members gm ON gm.group_id = g.id
        WHERE gm.user_id = ?
        ORDER BY last_msg_id DESC, g.name
    ');
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

/**
 * Get group members
 */
function getGroupMembers(int $groupId): array {
    $stmt = $GLOBALS['pdo']->prepare('
        SELECT u.id, u.name, u.email, u.avatar_path, u.last_seen, gm.role
        FROM group_members gm
        JOIN users u ON u.id = gm.user_id
        WHERE gm.group_id = ?
        ORDER BY gm.role DESC, u.name
    ');
    $stmt->execute([$groupId]);
    return $stmt->fetchAll();
}

/**
 * Check if user is in group
 */
function isUserInGroup(int $userId, int $groupId): bool {
    $stmt = $GLOBALS['pdo']->prepare('SELECT 1 FROM group_members WHERE group_id = ? AND user_id = ?');
    $stmt->execute([$groupId, $userId]);
    return (bool) $stmt->fetch();
}

/**
 * Check if user is group admin
 */
function isGroupAdmin(int $userId, int $groupId): bool {
    $stmt = $GLOBALS['pdo']->prepare('SELECT role FROM group_members WHERE group_id = ? AND user_id = ?');
    $stmt->execute([$groupId, $userId]);
    $row = $stmt->fetch();
    return $row && $row['role'] === 'admin';
}

<?php
/**
 * Authentication: session, login, register, logout
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/phone.php';

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: index.php');
        exit;
    }
}

function getCurrentUser(): ?array {
    if (!isLoggedIn()) return null;
    $stmt = $GLOBALS['pdo']->prepare('SELECT id, name, email, phone, avatar_path, last_seen FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function updateLastSeen(int $userId): void {
    $stmt = $GLOBALS['pdo']->prepare('UPDATE users SET last_seen = ? WHERE id = ?');
    $stmt->execute([time(), $userId]);
}

function register(string $name, string $email, string $password): array {
    $pdo = $GLOBALS['pdo'];
    $hash = password_hash($password, PASSWORD_DEFAULT);
    try {
        $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
        $stmt->execute([trim($name), trim($email), $hash]);
        return ['success' => true, 'user_id' => (int) $pdo->lastInsertId()];
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'UNIQUE') !== false) {
            return ['success' => false, 'error' => 'Email already registered.'];
        }
        return ['success' => false, 'error' => 'Registration failed.'];
    }
}

function login(string $identifier, string $password): array {
    $pdo = $GLOBALS['pdo'];
    $identifier = trim($identifier);
    if (strpos($identifier, '@') !== false) {
        $stmt = $pdo->prepare('SELECT id, password_hash FROM users WHERE email = ?');
        $stmt->execute([$identifier]);
    } else {
        $phone = normalizePhone($identifier);
        $stmt = $pdo->prepare('SELECT id, password_hash FROM users WHERE phone = ?');
        $stmt->execute([$phone]);
    }
    $user = $stmt->fetch();
    if (!$user || !password_verify($password, $user['password_hash'])) {
        return ['success' => false, 'error' => 'Invalid phone/email or password.'];
    }
    updateLastSeen((int) $user['id']);
    $_SESSION['user_id'] = (int) $user['id'];
    return ['success' => true];
}

function registerWithPhone(string $name, string $phone, string $password, ?string $email = null): array {
    $pdo = $GLOBALS['pdo'];
    $phone = normalizePhone($phone);
    if (!validatePhoneLength($phone)) {
        return ['success' => false, 'error' => 'Invalid phone number.'];
    }
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $email = $email ? trim($email) : ($phone . '@phone.local');
    try {
        $stmt = $pdo->prepare('INSERT INTO users (name, email, phone, password_hash) VALUES (?, ?, ?, ?)');
        $stmt->execute([trim($name), $email, $phone, $hash]);
        return ['success' => true, 'user_id' => (int) $pdo->lastInsertId()];
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'UNIQUE') !== false) {
            return ['success' => false, 'error' => 'Phone number already registered.'];
        }
        return ['success' => false, 'error' => 'Registration failed.'];
    }
}

function getVerifiedPhone(): ?string {
    return isset($_SESSION['verified_phone']) ? $_SESSION['verified_phone'] : null;
}

function clearVerifiedPhone(): void {
    unset($_SESSION['verified_phone']);
}

function logout(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

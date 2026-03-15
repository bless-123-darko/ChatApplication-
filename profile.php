<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
requireLogin();

$user = getCurrentUser();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    if (strlen($name) < 2) {
        $message = '<div class="alert alert-danger">Name must be at least 2 characters.</div>';
    } else {
        $stmt = $GLOBALS['pdo']->prepare('UPDATE users SET name = ? WHERE id = ?');
        $stmt->execute([$name, $user['id']]);
    }
    if (!empty($_FILES['avatar']['tmp_name']) && is_uploaded_file($_FILES['avatar']['tmp_name'])) {
        $uploadDir = __DIR__ . '/uploads/avatars/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION)) ?: 'jpg';
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) $ext = 'jpg';
        $path = $uploadDir . $user['id'] . '_' . time() . '.' . $ext;
        if (move_uploaded_file($_FILES['avatar']['tmp_name'], $path)) {
            $rel = 'uploads/avatars/' . basename($path);
            $GLOBALS['pdo']->prepare('UPDATE users SET avatar_path = ? WHERE id = ?')->execute([$rel, $user['id']]);
            $user['avatar_path'] = $rel;
        }
    }
    if (empty($message)) {
        $message = '<div class="alert alert-success">Profile updated.</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-light min-h-screen py-5">
    <div class="container max-w-md">
        <div class="bg-white rounded-2xl shadow p-5">
            <h1 class="h4 mb-4">Profile</h1>
            <?= $message ?>
            <form method="post" enctype="multipart/form-data">
                <div class="text-center mb-4">
                    <img src="<?= $user['avatar_path'] ? e($user['avatar_path']) : 'assets/images/default-avatar.svg' ?>" alt="Avatar" class="rounded-circle mb-2" style="width:100px;height:100px;object-fit:cover;" onerror="this.src='assets/images/default-avatar.svg'">
                    <div>
                        <label class="btn btn-outline-secondary btn-sm">Change photo<input type="file" name="avatar" class="d-none" accept="image/*"></label>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Name</label>
                    <input type="text" name="name" class="form-control" value="<?= e($user['name']) ?>" required minlength="2">
                </div>
                <div class="mb-3">
                    <label class="form-label">Phone</label>
                    <input type="text" class="form-control" value="<?= e($user['phone'] ?? '—') ?>" disabled>
                </div>
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="text" class="form-control" value="<?= (isset($user['email']) && strpos($user['email'], '@phone.local') === false) ? e($user['email']) : '—' ?>" disabled>
                </div>
                <button type="submit" class="btn btn-success w-100">Save</button>
            </form>
            <hr>
            <a href="chat.php" class="btn btn-outline-secondary w-100">Back to Chat</a>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

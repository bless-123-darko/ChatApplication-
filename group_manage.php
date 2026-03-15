<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
requireLogin();

$user = getCurrentUser();
$groupId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if (!$groupId || !isUserInGroup($user['id'], $groupId)) {
    header('Location: group.php');
    exit;
}

$isAdmin = isGroupAdmin($user['id'], $groupId);
$stmt = $GLOBALS['pdo']->prepare('SELECT id, name, avatar_path, created_by FROM groups WHERE id = ?');
$stmt->execute([$groupId]);
$group = $stmt->fetch();
if (!$group) {
    header('Location: group.php');
    exit;
}

$members = getGroupMembers($groupId);
$allUsers = getContactsOnApp($user['id']);
$memberIds = array_column($members, 'id');
$availableUsers = array_filter($allUsers, function ($u) use ($memberIds) { return !in_array((int)$u['id'], $memberIds); });

// Update group name/avatar (admin only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isAdmin) {
    if (!empty($_POST['name'])) {
        $GLOBALS['pdo']->prepare('UPDATE groups SET name = ? WHERE id = ?')->execute([trim($_POST['name']), $groupId]);
        $group['name'] = trim($_POST['name']);
    }
    if (!empty($_FILES['avatar']['tmp_name']) && is_uploaded_file($_FILES['avatar']['tmp_name'])) {
        $uploadDir = __DIR__ . '/uploads/groups/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION)) ?: 'jpg';
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) $ext = 'jpg';
        $path = $uploadDir . $groupId . '_' . time() . '.' . $ext;
        if (move_uploaded_file($_FILES['avatar']['tmp_name'], $path)) {
            $rel = 'uploads/groups/' . basename($path);
            $GLOBALS['pdo']->prepare('UPDATE groups SET avatar_path = ? WHERE id = ?')->execute([$rel, $groupId]);
            $group['avatar_path'] = $rel;
        }
    }
    header('Location: group_manage.php?id=' . $groupId);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage group - <?= htmlspecialchars($group['name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light min-h-screen py-4">
    <div class="container max-w-lg">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h4 mb-0">Group: <?= htmlspecialchars($group['name']) ?></h1>
            <a href="chat.php" class="btn btn-outline-secondary">Back to Chat</a>
        </div>

        <div class="bg-white rounded-2xl shadow p-4 mb-4">
            <div class="text-center mb-4">
                <img src="<?= $group['avatar_path'] ? htmlspecialchars($group['avatar_path']) : 'assets/images/default-group.svg' ?>" alt="" class="rounded-circle mb-2" style="width:80px;height:80px;object-fit:cover;" onerror="this.src='assets/images/default-group.svg'">
            </div>
            <?php if ($isAdmin): ?>
            <form method="post" enctype="multipart/form-data" class="mb-4">
                <div class="mb-3">
                    <label class="form-label">Group name</label>
                    <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($group['name']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Group picture</label>
                    <input type="file" name="avatar" class="form-control" accept="image/*">
                </div>
                <button type="submit" class="btn btn-success">Save</button>
            </form>
            <?php endif; ?>

            <h2 class="h6 mb-3">Members</h2>
            <ul class="list-group list-group-flush">
                <?php foreach ($members as $m): ?>
                    <li class="list-group-item d-flex align-items-center">
                        <img src="<?= $m['avatar_path'] ? htmlspecialchars($m['avatar_path']) : 'assets/images/default-avatar.svg' ?>" alt="" class="rounded-circle me-3" style="width:40px;height:40px;object-fit:cover;" onerror="this.src='assets/images/default-avatar.svg'">
                        <div class="flex-grow-1">
                            <strong><?= htmlspecialchars($m['name']) ?></strong>
                            <?php if ($m['role'] === 'admin'): ?> <span class="badge bg-primary">Admin</span><?php endif; ?>
                        </div>
                        <?php if ($isAdmin && $m['role'] === 'member'): ?>
                            <form method="post" class="d-inline" onsubmit="return confirm('Remove this member?');">
                                <input type="hidden" name="action" value="remove_member">
                                <input type="hidden" name="group_id" value="<?= $groupId ?>">
                                <input type="hidden" name="user_id" value="<?= (int)$m['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                            </form>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>

            <?php if ($isAdmin && !empty($availableUsers)): ?>
            <hr>
            <h2 class="h6 mb-3">Add member</h2>
            <form method="post" class="d-flex gap-2">
                <input type="hidden" name="action" value="add_member">
                <input type="hidden" name="group_id" value="<?= $groupId ?>">
                <select name="user_id" class="form-select flex-grow-1" required>
                    <option value="">Select user...</option>
                    <?php foreach ($availableUsers as $u): ?>
                        <option value="<?= (int)$u['id'] ?>"><?= htmlspecialchars($u['name']) ?> (<?= htmlspecialchars($u['phone'] ?? $u['email'] ?? '') ?>)</option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-success">Add</button>
            </form>
            <?php endif; ?>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

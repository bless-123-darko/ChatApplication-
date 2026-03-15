<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
requireLogin();

$user = getCurrentUser();
$pdo = $GLOBALS['pdo'];
$message = '';
$error = '';

// Create group
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'create') {
        $name = trim($_POST['name'] ?? '');
        $memberIds = isset($_POST['members']) ? array_map('intval', (array) $_POST['members']) : [];
        if (strlen($name) < 2) {
            $error = 'Group name must be at least 2 characters.';
        } else {
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare('INSERT INTO groups (name, created_by) VALUES (?, ?)');
                $stmt->execute([$name, $user['id']]);
                $groupId = (int) $pdo->lastInsertId();
                $pdo->prepare('INSERT INTO group_members (group_id, user_id, role) VALUES (?, ?, ?)')->execute([$groupId, $user['id'], 'admin']);
                foreach ($memberIds as $uid) {
                    if ($uid && $uid !== $user['id']) {
                        $pdo->prepare('INSERT INTO group_members (group_id, user_id, role) VALUES (?, ?, ?)')->execute([$groupId, $uid, 'member']);
                    }
                }
                if (!empty($_FILES['avatar']['tmp_name']) && is_uploaded_file($_FILES['avatar']['tmp_name'])) {
                    $uploadDir = __DIR__ . '/uploads/groups/';
                    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                    $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION)) ?: 'jpg';
                    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) $ext = 'jpg';
                    $path = $uploadDir . $groupId . '_' . time() . '.' . $ext;
                    if (move_uploaded_file($_FILES['avatar']['tmp_name'], $path)) {
                        $rel = 'uploads/groups/' . basename($path);
                        $pdo->prepare('UPDATE groups SET avatar_path = ? WHERE id = ?')->execute([$rel, $groupId]);
                    }
                }
                $pdo->commit();
                header('Location: chat.php');
                exit;
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'Failed to create group.';
            }
        }
    }

    if ($_POST['action'] === 'add_member') {
        $groupId = (int) ($_POST['group_id'] ?? 0);
        $newUserId = (int) ($_POST['user_id'] ?? 0);
        if ($groupId && $newUserId && isGroupAdmin($user['id'], $groupId)) {
            $stmt = $pdo->prepare('SELECT 1 FROM group_members WHERE group_id = ? AND user_id = ?');
            $stmt->execute([$groupId, $newUserId]);
            if (!$stmt->fetch()) {
                $pdo->prepare('INSERT INTO group_members (group_id, user_id, role) VALUES (?, ?, ?)')->execute([$groupId, $newUserId, 'member']);
            }
            header('Location: group_manage.php?id=' . $groupId);
            exit;
        }
    }

    if ($_POST['action'] === 'remove_member') {
        $groupId = (int) ($_POST['group_id'] ?? 0);
        $removeUserId = (int) ($_POST['user_id'] ?? 0);
        if ($groupId && $removeUserId && isGroupAdmin($user['id'], $groupId)) {
            $pdo->prepare('DELETE FROM group_members WHERE group_id = ? AND user_id = ? AND role = ?')->execute([$groupId, $removeUserId, 'member']);
            header('Location: group_manage.php?id=' . $groupId);
            exit;
        }
    }
}

$allUsers = getContactsOnApp($user['id']);
$myGroups = getGroupsForUser($user['id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Groups</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-light min-h-screen">
    <div class="container py-4 max-w-lg">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h4 mb-0">Groups</h1>
            <a href="chat.php" class="btn btn-outline-secondary">Back to Chat</a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($message): ?>
            <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <div class="bg-white rounded-2xl shadow p-4 mb-4">
            <h2 class="h6 mb-3">Create new group</h2>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="action" value="create">
                <div class="mb-3">
                    <label class="form-label">Group picture (optional)</label>
                    <input type="file" name="avatar" class="form-control" accept="image/*">
                </div>
                <div class="mb-3">
                    <label class="form-label">Group name</label>
                    <input type="text" name="name" class="form-control" required minlength="2" placeholder="e.g. Family">
                </div>
                <div class="mb-3">
                    <label class="form-label">Add members</label>
                    <select name="members[]" class="form-select" multiple size="6">
                        <?php foreach ($allUsers as $u): ?>
                            <option value="<?= (int)$u['id'] ?>"><?= e($u['name']) ?> (<?= e($u['phone'] ?? $u['email'] ?? '') ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-muted">Ctrl+click to select multiple. Add contacts first from Chat → Add contact.</small>
                </div>
                <button type="submit" class="btn btn-success">Create group</button>
            </form>
        </div>

        <div class="bg-white rounded-2xl shadow p-4">
            <h2 class="h6 mb-3">My groups</h2>
            <?php if (empty($myGroups)): ?>
                <p class="text-muted mb-0">You have no groups yet. Create one above.</p>
            <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($myGroups as $g): ?>
                        <div class="list-group-item d-flex align-items-center">
                            <a href="chat.php?open=group&id=<?= (int)$g['id'] ?>" class="d-flex align-items-center flex-grow-1 text-decoration-none text-dark">
                                <img src="<?= $g['avatar_path'] ? htmlspecialchars($g['avatar_path']) : 'assets/images/default-group.svg' ?>" alt="" class="rounded-circle me-3" style="width:48px;height:48px;object-fit:cover;" onerror="this.src='assets/images/default-group.svg'">
                                <div class="flex-grow-1">
                                    <strong><?= htmlspecialchars($g['name']) ?></strong>
                                </div>
                            </a>
                            <?php if (isGroupAdmin($user['id'], (int)$g['id'])): ?>
                                <a href="group_manage.php?id=<?= (int)$g['id'] ?>" class="btn btn-sm btn-outline-secondary ms-2">Manage</a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

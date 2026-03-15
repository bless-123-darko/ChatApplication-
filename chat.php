<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
requireLogin();

$user = getCurrentUser();
updateLastSeen($user['id']);

$chats = getUsersForChat($user['id']);
$groups = getGroupsForUser($user['id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat - <?= e($user['name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="d-flex">
        <!-- Sidebar -->
        <div class="chat-sidebar flex-shrink-0" id="sidebar" style="width: 380px;">
            <div class="d-flex align-items-center p-3 border-bottom bg-white">
                <div class="position-relative me-3">
                    <img src="<?= $user['avatar_path'] ? e($user['avatar_path']) : 'assets/images/default-avatar.svg' ?>" alt="You" class="avatar-md" onerror="this.src='assets/images/default-avatar.svg'">
                </div>
                <div class="flex-grow-1">
                    <div class="fw-bold"><?= e($user['name']) ?></div>
                    <small class="text-success">Online</small>
                </div>
                <div class="dropdown">
                    <button class="btn btn-link text-dark p-0" data-bs-toggle="dropdown"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 16 16"><path d="M3 9.5a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3zm5 0a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3zm5 0a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3z"/></svg></button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#addContactModal">Add contact</a></li>
                        <li><a class="dropdown-item" href="group.php">New group</a></li>
                        <li><a class="dropdown-item" href="profile.php">Profile</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="logout.php">Logout</a></li>
                    </ul>
                </div>
            </div>
            <div class="search-box">
                <input type="text" class="form-control rounded-pill border-0 bg-light" id="searchChat" placeholder="Search chats...">
            </div>
            <div class="flex-grow-1 overflow-auto" id="chatList">
                <?php foreach ($groups as $g): ?>
                <div class="chat-list-item d-flex align-items-center" data-type="group" data-id="<?= (int)$g['id'] ?>">
                    <div class="position-relative me-3 flex-shrink-0">
                        <img src="<?= $g['avatar_path'] ? e($g['avatar_path']) : 'assets/images/default-group.svg' ?>" alt="" class="avatar-sm" onerror="this.src='assets/images/default-group.svg'">
                    </div>
                    <div class="flex-grow-1 min-w-0">
                        <div class="d-flex justify-content-between">
                            <span class="fw-semibold text-truncate"><?= e($g['name']) ?></span>
                        </div>
                        <small class="text-muted">Group</small>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php foreach ($chats as $c): ?>
                <div class="chat-list-item d-flex align-items-center" data-type="user" data-id="<?= (int)$c['id'] ?>">
                    <div class="position-relative me-3 flex-shrink-0">
                        <img src="<?= $c['avatar_path'] ? e($c['avatar_path']) : 'assets/images/default-avatar.svg' ?>" alt="" class="avatar-sm" onerror="this.src='assets/images/default-avatar.svg'">
                        <?php if (isUserOnline((int)$c['last_seen'])): ?>
                        <span class="online-dot position-absolute"></span>
                        <?php endif; ?>
                    </div>
                    <div class="flex-grow-1 min-w-0">
                        <div class="d-flex justify-content-between">
                            <span class="fw-semibold text-truncate"><?= e($c['name']) ?></span>
                            <?php if (!empty($c['unread_count']) && (int)$c['unread_count'] > 0): ?>
                            <span class="badge bg-success rounded-pill"><?= (int)$c['unread_count'] ?></span>
                            <?php endif; ?>
                        </div>
                        <small class="text-muted"><?= isUserOnline((int)$c['last_seen']) ? 'Online' : timeAgo((int)$c['last_seen']) ?></small>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Chat panel -->
        <div class="chat-panel flex-grow-1 d-flex flex-column" id="chatPanel">
            <div class="empty-chat" id="emptyChat">
                <p class="mb-0">Select a chat or create a group to start messaging.</p>
            </div>
            <div id="activeChat" class="d-none flex-grow-1 d-flex flex-column">
                <div class="chat-header d-flex align-items-center">
                    <button type="button" class="btn btn-link d-md-none me-2 p-0" id="backToList"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M15 8a.5.5 0 0 0-.5-.5H2.707l3.147-3.146a.5.5 0 1 0-.708-.708l-4 4a.5.5 0 0 0 0 .708l4 4a.5.5 0 0 0 .708-.708L2.707 8.5H14.5A.5.5 0 0 0 15 8z"/></svg></button>
                    <div class="position-relative me-3">
                        <img id="chatAvatar" src="" alt="" class="avatar-md" onerror="this.src='assets/images/default-avatar.svg'">
                        <span class="online-dot position-absolute d-none" id="chatOnlineDot"></span>
                    </div>
                    <div class="flex-grow-1 min-w-0">
                        <div class="fw-bold" id="chatTitle">—</div>
                        <small class="text-muted" id="chatSubtitle">—</small>
                    </div>
                    <div class="dropdown">
                        <button class="btn btn-link text-dark" data-bs-toggle="dropdown"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 16 16"><path d="M3 9.5a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3zm5 0a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3zm5 0a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3z"/></svg></button>
                        <ul class="dropdown-menu dropdown-menu-end" id="chatHeaderMenu">
                            <li><a class="dropdown-item" href="#" id="viewMembersBtn">View members</a></li>
                        </ul>
                    </div>
                </div>
                <div class="chat-messages overflow-auto" id="messageList"></div>
                <div class="chat-input-area">
                    <div class="d-flex align-items-end gap-2">
                        <button type="button" class="btn btn-light rounded-circle p-2" id="attachBtn" title="Attach file"><svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" viewBox="0 0 16 16"><path d="M.5 9.9a.5.5 0 0 1 .5.5v2.5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-2.5a.5.5 0 0 1 1 0v2.5a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2v-2.5a.5.5 0 0 1 .5-.5z"/><path d="M7.646 1.146a.5.5 0 0 1 .708 0l3 3a.5.5 0 0 1-.708.708L8.5 2.707V11.5a.5.5 0 0 1-1 0V2.707L5.354 4.854a.5.5 0 1 1-.708-.708l3-3z"/></svg></button>
                        <input type="file" class="d-none" id="fileInput" accept="image/*,.pdf,.doc,.docx,.txt">
                        <div class="flex-grow-1">
                            <textarea class="form-control rounded-pill border-0 bg-white" id="messageInput" rows="1" placeholder="Type a message..." style="resize: none; max-height: 120px;"></textarea>
                        </div>
                        <button type="button" class="btn btn-success rounded-circle p-2" id="sendBtn" title="Send"><svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" viewBox="0 0 16 16"><path d="M15.854.146a.5.5 0 0 1 .11.54l-5.819 14.547a.75.75 0 0 1-1.329.124l-3.178-4.995L.643 7.184a.75.75 0 0 1 .124-1.33L15.314.037a.5.5 0 0 1 .54.11ZM6.636 10.07l2.761 4.338L14.13 2.576 6.636 10.07Zm6.787-8.201L1.591 6.602l4.339 2.76 6.413-6.133Z"/></svg></button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add contact modal -->
    <div class="modal fade" id="addContactModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add contact</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small">Enter a phone number. If they're on the app, you can chat with them.</p>
                    <input type="tel" class="form-control mb-2" id="addContactPhone" placeholder="e.g. 1234567890">
                    <div id="addContactMessage" class="small"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-success" id="addContactBtn">Add</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Members modal (for groups) -->
    <div class="modal fade" id="membersModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Group members</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="membersList"></div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/chat.js"></script>
</body>
</html>

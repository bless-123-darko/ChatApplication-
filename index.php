<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

if (isLoggedIn()) {
    header('Location: chat.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'login';

    if ($action === 'register') {
        $verifiedPhone = getVerifiedPhone();
        if (!$verifiedPhone) {
            $error = 'Please verify your phone number first.';
        } else {
            $name = $_POST['name'] ?? '';
            $password = $_POST['password'] ?? '';
            $confirm = $_POST['confirm_password'] ?? '';
            $email = trim($_POST['email'] ?? '');
            if (strlen($name) < 2) {
                $error = 'Name must be at least 2 characters.';
            } elseif (strlen($password) < 6) {
                $error = 'Password must be at least 6 characters.';
            } elseif ($password !== $confirm) {
                $error = 'Passwords do not match.';
            } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Invalid email address.';
            } else {
                $result = registerWithPhone($name, $verifiedPhone, $password, $email ?: null);
                if ($result['success']) {
                    clearVerifiedPhone();
                    $_SESSION['user_id'] = $result['user_id'];
                    if (!empty($_FILES['avatar']['tmp_name']) && is_uploaded_file($_FILES['avatar']['tmp_name'])) {
                        $uploadDir = __DIR__ . '/uploads/avatars/';
                        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                        $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION)) ?: 'jpg';
                        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) $ext = 'jpg';
                        $path = $uploadDir . $result['user_id'] . '_' . time() . '.' . $ext;
                        if (move_uploaded_file($_FILES['avatar']['tmp_name'], $path)) {
                            $rel = 'uploads/avatars/' . basename($path);
                            $GLOBALS['pdo']->prepare('UPDATE users SET avatar_path = ? WHERE id = ?')->execute([$rel, $result['user_id']]);
                        }
                    }
                    header('Location: chat.php');
                    exit;
                }
                $error = $result['error'];
            }
        }
    } else {
        $identifier = $_POST['identifier'] ?? '';
        $password = $_POST['password'] ?? '';
        if (empty($identifier) || empty($password)) {
            $error = 'Please enter phone or email and password.';
        } else {
            $result = login($identifier, $password);
            if ($result['success']) {
                header('Location: chat.php');
                exit;
            }
            $error = $result['error'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat App - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="bg-white rounded-2xl shadow-xl p-8">
            <div class="text-center mb-6">
                <h1 class="text-2xl font-bold text-green-600">Chat App</h1>
                <p class="text-gray-500 text-sm mt-1">Sign in or create an account</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?= e($success) ?></div>
            <?php endif; ?>

            <ul class="nav nav-tabs mb-4" id="authTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="login-tab" data-bs-toggle="tab" data-bs-target="#login" type="button">Login</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="register-tab" data-bs-toggle="tab" data-bs-target="#register" type="button">Register</button>
                </li>
            </ul>

            <div class="tab-content" id="authTabsContent">
                <div class="tab-pane fade show active" id="login" role="tabpanel">
                    <form method="post" action="">
                        <input type="hidden" name="action" value="login">
                        <div class="mb-3">
                            <label class="form-label">Phone or email</label>
                            <input type="text" name="identifier" class="form-control" required placeholder="e.g. +1234567890 or you@example.com" value="<?= isset($identifier) ? e($identifier) : '' ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-success w-100">Login</button>
                    </form>
                </div>
                <div class="tab-pane fade" id="register" role="tabpanel">
                    <div id="register-step1">
                        <div class="mb-3">
                            <label class="form-label">Phone number</label>
                            <input type="tel" id="reg-phone" class="form-control" placeholder="e.g. 1234567890" required>
                            <small class="text-muted">We'll send a verification code by SMS</small>
                        </div>
                        <button type="button" class="btn btn-outline-primary w-100 mb-2" id="sendOtpBtn">Send code</button>
                        <div class="mb-3 d-none" id="otp-section">
                            <label class="form-label">Verification code</label>
                            <input type="text" id="reg-code" class="form-control" placeholder="6-digit code" maxlength="6" pattern="[0-9]*" inputmode="numeric">
                            <button type="button" class="btn btn-outline-primary w-100 mt-2" id="verifyOtpBtn">Verify</button>
                        </div>
                        <div id="otp-message" class="small mt-2"></div>
                    </div>
                    <form method="post" action="" enctype="multipart/form-data" id="register-form" class="d-none">
                        <input type="hidden" name="action" value="register">
                        <div class="mb-3">
                            <label class="form-label">Profile picture (optional)</label>
                            <input type="file" name="avatar" class="form-control" accept="image/*">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Name</label>
                            <input type="text" name="name" class="form-control" required minlength="2" value="<?= isset($name) ? e($name) : '' ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email (optional)</label>
                            <input type="email" name="email" class="form-control" placeholder="For login and recovery" value="<?= isset($email) ? e($email) : '' ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" required minlength="6">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Confirm password</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-success w-100">Create account</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
(function () {
    const sendOtpBtn = document.getElementById('sendOtpBtn');
    const verifyOtpBtn = document.getElementById('verifyOtpBtn');
    const regPhone = document.getElementById('reg-phone');
    const regCode = document.getElementById('reg-code');
    const otpSection = document.getElementById('otp-section');
    const otpMessage = document.getElementById('otp-message');
    const registerForm = document.getElementById('register-form');
    const registerStep1 = document.getElementById('register-step1');

    function showMsg(el, msg, isError) {
        el.textContent = msg;
        el.className = 'small mt-2 ' + (isError ? 'text-danger' : 'text-success');
        el.classList.remove('d-none');
    }

    sendOtpBtn && sendOtpBtn.addEventListener('click', function () {
        const phone = regPhone.value.trim();
        if (!phone) { showMsg(otpMessage, 'Enter phone number.', true); return; }
        otpMessage.classList.add('d-none');
        sendOtpBtn.disabled = true;
        fetch('api/send_otp.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ phone: phone })
        }).then(function (r) { return r.json(); }).then(function (data) {
            sendOtpBtn.disabled = false;
            if (data.success) {
                otpSection.classList.remove('d-none');
                regCode.focus();
                showMsg(otpMessage, data.dev_code ? 'Dev mode: use code ' + data.dev_code : 'Code sent. Check your phone.');
            } else {
                showMsg(otpMessage, data.error || 'Failed to send code.', true);
            }
        }).catch(function () {
            sendOtpBtn.disabled = false;
            showMsg(otpMessage, 'Network error.', true);
        });
    });

    verifyOtpBtn && verifyOtpBtn.addEventListener('click', function () {
        const phone = regPhone.value.trim();
        const code = regCode.value.trim();
        if (!phone || !code) { showMsg(otpMessage, 'Enter phone and code.', true); return; }
        otpMessage.classList.add('d-none');
        verifyOtpBtn.disabled = true;
        fetch('api/verify_otp.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ phone: phone, code: code })
        }).then(function (r) { return r.json(); }).then(function (data) {
            verifyOtpBtn.disabled = false;
            if (data.success) {
                registerStep1.classList.add('d-none');
                registerForm.classList.remove('d-none');
            } else {
                showMsg(otpMessage, data.error || 'Invalid code.', true);
            }
        }).catch(function () {
            verifyOtpBtn.disabled = false;
            showMsg(otpMessage, 'Network error.', true);
        });
    });
})();
    </script>
</body>
</html>

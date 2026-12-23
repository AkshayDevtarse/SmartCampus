<?php
session_start();
require_once 'config/db_config.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('../login.php');
}

$userId = (int)($_SESSION['user_id'] ?? 0);
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['profile_csrf'])) {
    $_SESSION['profile_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['profile_csrf'];
$success = '';
$error = '';

$stmt = $pdo->prepare("SELECT id, username, full_name, email, role, created_at, password FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    session_destroy();
    redirect('../login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf_token'] ?? '');
    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $currentPassword = (string)($_POST['current_password'] ?? '');
    $newPassword = (string)($_POST['new_password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');

    if (!$token || !hash_equals($csrfToken, $token)) {
        $error = 'Security validation failed. Please refresh and try again.';
    } elseif ($fullName === '' || strlen($fullName) > 100) {
        $error = 'Full name is required and must be within 100 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $error = 'Please enter a valid email address (maximum 100 characters).';
    } elseif ($newPassword !== '' && ($currentPassword === '' || !password_verify($currentPassword, $user['password']))) {
        $error = 'Enter your correct current password to change your password.';
    } elseif ($newPassword !== '' && (strlen($newPassword) < 8 || strlen($newPassword) > 72)) {
        $error = 'New password must contain between 8 and 72 characters.';
    } elseif ($newPassword !== '' && $newPassword !== $confirmPassword) {
        $error = 'New password and confirmation do not match.';
    } else {
        try {
            if ($newPassword !== '') {
                $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                $update = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, password = ? WHERE id = ?");
                $update->execute([$fullName, $email, $newHash, $userId]);
                $user['password'] = $newHash;
            } else {
                $update = $pdo->prepare("UPDATE users SET full_name = ?, email = ? WHERE id = ?");
                $update->execute([$fullName, $email, $userId]);
            }

            $user['full_name'] = $fullName;
            $user['email'] = $email;
            $_SESSION['full_name'] = $fullName;
            $_SESSION['profile_csrf'] = bin2hex(random_bytes(32));
            $csrfToken = $_SESSION['profile_csrf'];
            $success = 'Your profile has been updated successfully.';
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $error = 'This email address is already registered with another account.';
            } else {
                $error = 'Unable to update your profile right now. Please try again.';
            }
        }
    }
}
$initial = strtoupper(substr((string)$user['full_name'], 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Smart Campus</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <?php include 'includes/style.php'; ?>
    <style>
        .profile-card { max-width: 850px; margin: 0 auto; border: 0; border-radius: 18px; }
        .profile-avatar { width: 76px; height: 76px; border-radius: 50%; display:flex; align-items:center; justify-content:center; background:#e8f5f4; color:#087e83; font-size:30px; font-weight:800; }
        .profile-label { font-size:12px; font-weight:700; color:#667085; }
        .profile-field { border-radius:10px; padding:11px 13px; }
        .account-meta { background:#f6f9fa; border-radius:12px; padding:15px; }
    </style>
</head>
<body>
<div class="dashboard-wrapper">
    <aside class="modern-sidebar">
        <div class="mb-4 px-3">
            <a class="navbar-brand fw-bold fs-4 d-flex align-items-center" href="dashboard.php" style="color:var(--primary-color);">
                <i class="bi bi-building-check me-2"></i><span>Smart Campus</span>
            </a>
        </div>
        <nav class="flex-grow-1">
            <a href="dashboard.php" class="nav-item-modern"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
            <a href="items.php" class="nav-item-modern"><i class="bi bi-box-seam"></i> Browse Resources</a>
            <?php if (($user['role'] ?? '') !== 'admin'): ?>
                <a href="my_bookings.php" class="nav-item-modern"><i class="bi bi-clock-history"></i> My Bookings</a>
            <?php endif; ?>
            <a href="profile.php" class="nav-item-modern active"><i class="bi bi-person-circle"></i> My Profile</a>
        </nav>
        <div class="mt-auto pt-4 border-top">
            <a href="logout.php" class="nav-item-modern text-danger"><i class="bi bi-box-arrow-left"></i> Logout</a>
        </div>
    </aside>

    <main class="main-content">
        <div class="mb-4">
            <h2 class="mb-1">My Profile</h2>
            <p class="text-muted small mb-0">Manage your account details and password.</p>
        </div>

        <?php if ($success !== ''): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert"><?= e($success) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert"><?= e($error) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
        <?php endif; ?>

        <div class="card profile-card shadow-sm">
            <div class="card-body p-4 p-md-5">
                <div class="d-flex align-items-center gap-3 mb-4 pb-4 border-bottom">
                    <div class="profile-avatar"><?= e($initial) ?></div>
                    <div>
                        <h4 class="mb-1"><?= e($user['full_name']) ?></h4>
                        <div class="text-muted small">@<?= e($user['username']) ?> · <?= e(ucfirst($user['role'])) ?></div>
                    </div>
                </div>

                <form method="post" autocomplete="off">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <h5 class="mb-3">Personal Information</h5>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="full_name" class="form-label profile-label">FULL NAME</label>
                            <input id="full_name" type="text" name="full_name" class="form-control profile-field" maxlength="100" value="<?= e($user['full_name']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label profile-label">EMAIL ADDRESS</label>
                            <input id="email" type="email" name="email" class="form-control profile-field" maxlength="100" value="<?= e($user['email']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label profile-label">USERNAME</label>
                            <input type="text" class="form-control profile-field bg-light" value="<?= e($user['username']) ?>" readonly>
                            <div class="form-text">Username cannot be changed here.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label profile-label">ACCOUNT ROLE</label>
                            <input type="text" class="form-control profile-field bg-light" value="<?= e(ucfirst($user['role'])) ?>" readonly>
                        </div>
                    </div>

                    <div class="account-meta mb-4">
                        <h5 class="mb-1">Change Password</h5>
                        <p class="text-muted small mb-3">Leave these fields blank if you do not want to change your password.</p>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="current_password" class="form-label profile-label">CURRENT PASSWORD</label>
                                <input id="current_password" type="password" name="current_password" class="form-control profile-field" autocomplete="current-password">
                            </div>
                            <div class="col-md-4">
                                <label for="new_password" class="form-label profile-label">NEW PASSWORD</label>
                                <input id="new_password" type="password" name="new_password" class="form-control profile-field" minlength="8" maxlength="72" autocomplete="new-password">
                            </div>
                            <div class="col-md-4">
                                <label for="confirm_password" class="form-label profile-label">CONFIRM NEW PASSWORD</label>
                                <input id="confirm_password" type="password" name="confirm_password" class="form-control profile-field" minlength="8" maxlength="72" autocomplete="new-password">
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-end gap-2">
                        <a href="dashboard.php" class="btn btn-light">Back to Dashboard</a>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i> Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

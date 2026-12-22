<?php
session_start();
require_once 'src/config/db_config.php';
require_once 'src/includes/functions.php';

if (isLoggedIn()) {
    redirect('src/dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = cleanInput($_POST['username']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role'] = $user['role'];
        redirect('src/dashboard.php');
    } else {
        $error = "Invalid username or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Lab Booking System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <?php include 'src/includes/style.php'; ?>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card-modern animate-scale">
            <div class="auth-form-side">
                <div class="mb-5 animate-fade-up">
                    <h1 class="display-6 mb-1" style="color: var(--primary-color);">Welcome back</h1>
                    <p class="text-muted">Please enter your credentials to access the system</p>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger border-0 shadow-sm animate-fade-up" style="border-radius: 12px;"><?php echo $error; ?></div>
                <?php endif; ?>

                <form method="POST" class="animate-fade-up" style="animation-delay: 0.1s;">
                    <div class="mb-4">
                        <label class="form-label fw-semibold small">Username</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0" style="border-radius: 12px 0 0 12px;"><i class="bi bi-person text-muted"></i></span>
                            <input type="text" name="username" class="form-control form-control-modern border-start-0" placeholder="Enter your username" style="border-radius: 0 12px 12px 0;" required>
                        </div>
                    </div>
                    <div class="mb-4">
                        <div class="d-flex justify-content-between mb-1">
                            <label class="form-label fw-semibold small">Password</label>
                            <a href="#" class="text-xs text-decoration-none" style="color: var(--primary-color); font-size: 0.8rem;">Forgot password?</a>
                        </div>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0" style="border-radius: 12px 0 0 12px;"><i class="bi bi-shield-lock text-muted"></i></span>
                            <input type="password" name="password" class="form-control form-control-modern border-start-0" placeholder="••••••••" style="border-radius: 0 12px 12px 0;" required>
                        </div>
                    </div>
                    
                    <div class="mb-4 form-check">
                        <input type="checkbox" name="remember" class="form-check-input" id="remember">
                        <label class="form-check-label small text-muted" for="remember">Remember for 30 days</label>
                    </div>

                    <button type="submit" class="btn btn-primary-modern btn-modern w-100 mb-4 shadow-sm">
                        Sign in <i class="bi bi-arrow-right ms-2"></i>
                    </button>

                    <div class="text-center">
                        <p class="small text-muted mb-0">Don't have an account? <a href="src/register.php" style="color: var(--primary-color); font-weight: 600; text-decoration: none;">Sign up</a></p>
                    </div>
                </form>
            </div>

            <div class="auth-image-side">
                <div class="animate-scale" style="animation-delay: 0.2s;">
                    <div class="mb-4">
                        <i class="bi bi-lightning-charge-fill" style="font-size: 4rem; opacity: 0.9;"></i>
                    </div>
                    <h2 class="mb-3">Lab & Equipment Management</h2>
                    <p class="opacity-75 lead mb-0">Simplify your academic research with our modern booking system. Efficient, transparent, and built for Vavuniya.</p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

<?php
session_start();
require_once 'config/db_config.php';
require_once 'includes/functions.php';

if (isLoggedIn()) {
    redirect('dashboard.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = cleanInput($_POST['username']);
    $email = cleanInput($_POST['email']);
    $password = $_POST['password'];
    $full_name = cleanInput($_POST['full_name']);
    $role = cleanInput($_POST['role']);

    if (empty($username) || empty($email) || empty($password) || empty($full_name) || empty($role)) {
        $error = "All fields are required.";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        try {
            $stmt = $pdo->prepare("INSERT INTO users (username, password, email, full_name, role) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$username, $hashed_password, $email, $full_name, $role]);
            $success = "Registration successful! You can now <a href='../login.php'>login</a>.";
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $error = "Username or Email already exists.";
            } else {
                $error = "An error occurred. Please try again later.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Lab Booking System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <?php include 'includes/style.php'; ?>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card-modern animate-scale">
            <div class="auth-form-side">
                <div class="mb-4 animate-fade-up">
                    <h1 class="display-6 mb-1" style="color: var(--primary-color);">Create Account</h1>
                    <p class="text-muted">Join the Lab & Equipment Management System</p>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger border-0 shadow-sm animate-fade-up" style="border-radius: 12px;"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success border-0 shadow-sm animate-fade-up" style="border-radius: 12px;"><?php echo $success; ?></div>
                <?php endif; ?>

                <form method="POST" class="animate-fade-up" style="animation-delay: 0.1s;">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold small">Full Name</label>
                            <input type="text" name="full_name" class="form-control form-control-modern" placeholder="John Doe" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold small">Username</label>
                            <input type="text" name="username" class="form-control form-control-modern" placeholder="johndoe123" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Email Address</label>
                        <input type="email" name="email" class="form-control form-control-modern" placeholder="name@example.com" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Password</label>
                        <input type="password" name="password" class="form-control form-control-modern" placeholder="••••••••" required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold small">Your Role</label>
                        <select name="role" class="form-select form-control-modern" required>
                            <option value="student">Student</option>
                            <option value="lecturer">Lecturer</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary-modern btn-modern w-100 mb-4 shadow-sm">
                        Create Account <i class="bi bi-person-plus ms-2"></i>
                    </button>

                    <div class="text-center">
                        <p class="small text-muted mb-0">Already have an account? <a href="../login.php" style="color: var(--primary-color); font-weight: 600; text-decoration: none;">Sign in</a></p>
                    </div>
                </form>
            </div>

            <div class="auth-image-side" style="background: linear-gradient(135deg, #ec4899 0%, #6366f1 100%);">
                <div class="animate-scale" style="animation-delay: 0.2s;">
                    <div class="mb-4">
                        <i class="bi bi-mortarboard-fill" style="font-size: 4rem; opacity: 0.9;"></i>
                    </div>
                    <h2 class="mb-3">Empowering Research</h2>
                    <p class="opacity-75 lead mb-0">Gain easy access to university resources. Track your bookings, manage equipment, and focus on your studies.</p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

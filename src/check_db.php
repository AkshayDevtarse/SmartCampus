<?php
require_once 'config/db_config.php';
require_once 'includes/functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Diagnostic - Lab Booking</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php include 'includes/style.php'; ?>
</head>
<body class="p-5">
    <div class="bg-white p-5 rounded-4 shadow-sm animate-scale mx-auto" style="max-width: 600px;">
        <h2 class="mb-4">System Diagnostic</h2>
<?php
try {
    echo "Checking Database Connection... ";
    if ($pdo) {
        echo "<span style='color:green'>SUCCESS</span><br>";
    }

    echo "Checking 'users' table... ";
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $count = $stmt->fetchColumn();
    echo "<span style='color:green'>FOUND ($count users)</span><br>";

    echo "Checking 'admin' account... ";
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = 'admin'");
    $stmt->execute();
    $admin = $stmt->fetch();

    if ($admin) {
        echo "<span style='color:green'>FOUND</span><br>";
        
        if (isset($_GET['reset'])) {
            $new_password = 'admin123';
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $update = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
            $update->execute([$hashed]);
            echo "<br><div style='padding:10px; background:#d4edda; color:#155724; border-radius:5px;'>
                    <strong>Admin Password Reset Successfully!</strong><br>
                    Username: admin<br>
                    Password: admin123<br>
                    <a href='../login.php'>Go to Login</a>
                  </div>";
        } else {
            echo "<br><a href='?reset=1' style='display:inline-block; padding:8px 15px; background:#007bff; color:white; text-decoration:none; border-radius:4px;'>Reset Admin Password to 'admin123'</a>";
        }
    } else {
        echo "<span style='color:red'>NOT FOUND</span><br>";
        echo "<br><a href='?create=1' style='display:inline-block; padding:8px 15px; background:#28a745; color:white; text-decoration:none; border-radius:4px;'>Create Admin Account</a>";
        
        if (isset($_GET['create'])) {
            $hashed = password_hash('admin123', PASSWORD_DEFAULT);
            $insert = $pdo->prepare("INSERT INTO users (username, password, email, full_name, role) VALUES ('admin', ?, 'admin@vavuniya.ac.lk', 'Lab Administrator', 'admin')");
            $insert->execute([$hashed]);
            echo "<br><p style='color:green'>Admin account created! Password: admin123</p>";
        }
    }

} catch (Exception $e) {
    echo "<span style='color:red'>FAILED</span><br>";
    echo "Error: " . $e->getMessage();
}
?>

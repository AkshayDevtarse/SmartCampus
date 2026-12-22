<?php
require_once 'src/config/db_config.php';

$newPassword = 'admin123';
$newHash = password_hash($newPassword, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = ?");
$stmt->execute([$newHash, 'admin']);

echo "Admin password reset successfully!";
?>

<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

function redirect($path) {
    header("Location: $path");
    exit();
}

function cleanInput($data) {
    return htmlspecialchars(stripslashes(trim($data)));
}
?>


<?php
session_start();
require_once 'config/db_config.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('../login.php');
}

if (($_SESSION['role'] ?? '') !== 'admin') {
    die('Access denied. Admin only.');
}

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$search = trim($_GET['search'] ?? '');
$roleFilter = $_GET['role'] ?? '';

$sql = "SELECT id, username, full_name, email, role, created_at FROM users WHERE 1=1";
$params = [];

if ($search !== '') {
    $sql .= " AND (full_name LIKE ? OR username LIKE ? OR email LIKE ?)";
    $term = "%$search%";
    array_push($params, $term, $term, $term);
}

if (in_array($roleFilter, ['student', 'lecturer', 'admin'], true)) {
    $sql .= " AND role = ?";
    $params[] = $roleFilter;
}

$sql .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalStudents = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
$totalLecturers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='lecturer'")->fetchColumn();
$totalAdmins = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();

$name = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Admin';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>User Management | Smart Campus</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
body{background:#f5f8fa;font-family:Arial,sans-serif;color:#263746}
.sidebar{position:fixed;left:0;top:0;width:245px;height:100vh;background:white;border-right:1px solid #e9eef2;padding:25px 17px}
.brand{color:#087e83;font-size:19px;font-weight:800;margin-bottom:35px}
.link{display:block;text-decoration:none;color:#687987;padding:12px;border-radius:9px;margin:5px 0;font-size:14px}
.link:hover,.link.active{background:#e8f5f4;color:#087e83}
.main{margin-left:245px;padding:30px}
.card-box{background:white;border:1px solid #e9eef2;border-radius:13px;padding:20px;height:100%}
.stat{font-size:27px;font-weight:800;color:#087e83}
.muted{font-size:12px;color:#82909d}
.table{font-size:13px;vertical-align:middle}
.table thead th{font-size:11px;color:#82909d;background:#f8fafb}
.avatar{width:36px;height:36px;background:#e8f5f4;color:#087e83;border-radius:50%;display:grid;place-items:center;font-weight:bold}
@media(max-width:800px){.sidebar{position:static;width:100%;height:auto}.main{margin:0;padding:16px}}
</style>
</head>
<body>

<aside class="sidebar">
    <div class="brand"><i class="bi bi-mortarboard-fill"></i> SMART CAMPUS</div>
    <a class="link" href="dashboard.php"><i class="bi bi-grid me-2"></i>Dashboard</a>
    <a class="link active" href="users.php"><i class="bi bi-people me-2"></i>Users Management</a>
    <a class="link" href="items.php"><i class="bi bi-building me-2"></i>Resource Management</a>
    <a class="link" href="admin_requests.php"><i class="bi bi-calendar-check me-2"></i>Booking Approvals</a>
    <hr>
    <a class="link text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a>
</aside>

<main class="main">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1">Users Management</h3>
            <div class="muted">Manage registered campus users</div>
        </div>
        <div class="text-end">
            <div class="fw-bold"><?= h($name) ?></div>
            <div class="muted">Administrator</div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><div class="card-box"><div class="muted">Total Users</div><div class="stat"><?= $totalUsers ?></div></div></div>
        <div class="col-6 col-lg-3"><div class="card-box"><div class="muted">Students</div><div class="stat"><?= $totalStudents ?></div></div></div>
        <div class="col-6 col-lg-3"><div class="card-box"><div class="muted">Lecturers</div><div class="stat"><?= $totalLecturers ?></div></div></div>
        <div class="col-6 col-lg-3"><div class="card-box"><div class="muted">Administrators</div><div class="stat"><?= $totalAdmins ?></div></div></div>
    </div>

    <div class="card-box">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <div>
                <h5 class="fw-bold mb-1">Registered Users</h5>
                <div class="muted">Search and filter campus users</div>
            </div>
        </div>

        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-6">
                <input type="text" name="search" class="form-control" placeholder="Search name, username or email" value="<?= h($search) ?>">
            </div>
            <div class="col-md-3">
                <select name="role" class="form-select">
                    <option value="">All Roles</option>
                    <option value="student" <?= $roleFilter==='student'?'selected':'' ?>>Student</option>
                    <option value="lecturer" <?= $roleFilter==='lecturer'?'selected':'' ?>>Lecturer</option>
                    <option value="admin" <?= $roleFilter==='admin'?'selected':'' ?>>Admin</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-success flex-grow-1">Search</button>
                <a href="users.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Registered On</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="avatar"><?= h(strtoupper(substr($user['full_name'],0,1))) ?></div>
                                <strong><?= h($user['full_name']) ?></strong>
                            </div>
                        </td>
                        <td><?= h($user['username']) ?></td>
                        <td><?= h($user['email']) ?></td>
                        <td><span class="badge bg-light text-dark"><?= h(ucfirst($user['role'])) ?></span></td>
                        <td><?= h(date('d M Y', strtotime($user['created_at']))) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$users): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">No users found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="muted">Showing <?= count($users) ?> matching users</div>
    </div>
</main>
</body>
</html>

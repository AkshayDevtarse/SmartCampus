
<?php
session_start();

require_once 'config/db_config.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('../login.php');
}

$role = $_SESSION['role'] ?? 'student';
$userId = (int)($_SESSION['user_id'] ?? 0);

if ($role !== 'admin') {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ?");
    $stmt->execute([$userId]);
    $myBookings = (int)$stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT b.*, i.name AS item_name FROM bookings b LEFT JOIN items i ON b.item_id = i.id WHERE b.user_id = ? ORDER BY b.created_at DESC LIMIT 5");
    $stmt->execute([$userId]);
    $recentBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $stmt = $pdo->prepare("SELECT status, COUNT(*) AS total FROM bookings WHERE user_id = ? GROUP BY status");
    $stmt->execute([$userId]);
    $myStatus = array_fill_keys(['pending', 'approved', 'rejected', 'cancelled'], 0);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if (isset($myStatus[$row['status']])) {
            $myStatus[$row['status']] = (int)$row['total'];
        }
    }
} else {
    // Dashboard statistics
    $stats = [
        'users' => (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
        'resources' => (int)$pdo->query("SELECT COUNT(*) FROM items")->fetchColumn(),
        'available' => (int)$pdo->query("SELECT COUNT(*) FROM items WHERE status='available'")->fetchColumn(),
        'maintenance' => (int)$pdo->query("SELECT COUNT(*) FROM items WHERE status='maintenance'")->fetchColumn(),
        'bookings' => (int)$pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn(),
        'pending' => (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status='pending'")->fetchColumn(),
        'approved' => (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status='approved'")->fetchColumn(),
        'rejected' => (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status='rejected'")->fetchColumn()
    ];

    // Recent bookings
    $recentBookings = $pdo->query("
        SELECT b.*, u.full_name, i.name AS item_name
        FROM bookings b
        LEFT JOIN users u ON b.user_id = u.id
        LEFT JOIN items i ON b.item_id = i.id
        ORDER BY b.created_at DESC
        LIMIT 7
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Recent users
    $recentUsers = $pdo->query("
        SELECT full_name, username, role, created_at
        FROM users
        ORDER BY created_at DESC
        LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Monthly booking statistics - last 6 months
    $monthlyData = $pdo->query("
        SELECT DATE_FORMAT(booking_date, '%Y-%m') AS month_key,
               DATE_FORMAT(booking_date, '%b %Y') AS month_name,
               COUNT(*) AS total
        FROM bookings
        WHERE booking_date >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
        GROUP BY month_key, month_name
        ORDER BY month_key ASC
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Booking status
    $statusData = $pdo->query("
        SELECT status, COUNT(*) AS total
        FROM bookings
        GROUP BY status
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Resource types
    $resourceTypes = $pdo->query("
        SELECT type, COUNT(*) AS total
        FROM items
        GROUP BY type
    ")->fetchAll(PDO::FETCH_ASSOC);
}

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$displayName = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'User';
$initials = strtoupper(substr($displayName, 0, 1));
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Dashboard | Smart Campus</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
:root {
    --teal: #087e83;
    --teal-dark: #06666a;
    --teal-light: #e8f5f4;
    --bg: #f5f8fa;
    --text: #263746;
    --muted: #82909d;
    --border: #e9eef2;
}

* { box-sizing: border-box; }

body {
    margin: 0;
    background: var(--bg);
    color: var(--text);
    font-family: 'Inter', sans-serif;
    overflow-x: hidden;
}

.sidebar {
    width: 260px;
    height: 100vh;
    position: fixed;
    top: 0;
    left: 0;
    background: #fff;
    border-right: 1px solid var(--border);
    padding: 25px 17px;
    z-index: 1000;
    display: flex;
    flex-direction: column;
    transition: .3s;
}

.brand {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 5px 10px 30px;
    color: var(--teal);
    font-size: 19px;
    font-weight: 800;
}

.brand-icon {
    width: 40px;
    height: 40px;
    border-radius: 12px;
    display: grid;
    place-items: center;
    color: white;
    background: var(--teal);
    font-size: 21px;
}

.menu-label {
    color: #a3afb9;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1.3px;
    padding: 13px 12px 9px;
}

.side-link {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 12px 13px;
    margin: 3px 0;
    text-decoration: none;
    color: #697987;
    font-size: 13px;
    font-weight: 600;
    border-radius: 9px;
    transition: .2s;
}

.side-link i { font-size: 18px; }

.side-link:hover, .side-link.active {
    color: var(--teal);
    background: var(--teal-light);
}

.side-bottom {
    margin-top: auto;
    border-top: 1px solid var(--border);
    padding-top: 18px;
}

.main {
    margin-left: 260px;
    padding: 27px 32px;
    min-height: 100vh;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 28px;
}

.page-title {
    font-size: 24px;
    font-weight: 800;
    margin: 0;
}

.subtitle {
    color: var(--muted);
    font-size: 12px;
    margin-top: 6px;
}

.profile {
    display: flex;
    align-items: center;
    gap: 10px;
    background: white;
    padding: 8px 13px;
    border: 1px solid var(--border);
    border-radius: 12px;
}

.avatar {
    width: 37px;
    height: 37px;
    border-radius: 50%;
    display: grid;
    place-items: center;
    background: var(--teal-light);
    color: var(--teal);
    font-weight: 800;
}

.stat-card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 20px;
    height: 100%;
    transition: .2s;
}

.stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(20,50,70,.07);
}

.stat-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 18px;
}

.stat-icon {
    width: 43px;
    height: 43px;
    border-radius: 12px;
    display: grid;
    place-items: center;
    font-size: 20px;
}

.stat-value {
    font-size: 27px;
    font-weight: 800;
    margin-bottom: 4px;
}

.stat-label {
    color: var(--muted);
    font-size: 12px;
    font-weight: 600;
}

.panel {
    background: white;
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 21px;
    height: 100%;
}

.panel-title {
    font-size: 15px;
    font-weight: 800;
    margin-bottom: 5px;
}

.panel-subtitle {
    font-size: 11px;
    color: var(--muted);
}

.chart-box {
    height: 255px;
    margin-top: 20px;
    position: relative;
}

.table {
    font-size: 12px;
    vertical-align: middle;
}

.table thead th {
    color: var(--muted);
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: .5px;
    background: #f8fafb;
    padding: 13px 10px;
    white-space: nowrap;
}

.table tbody td { padding: 13px 10px; }

.status {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 700;
    text-transform: capitalize;
}

.pending { background: #fff4dc; color: #a56b00; }
.approved { background: #e2f6ec; color: #16834d; }
.rejected { background: #ffe8e8; color: #c23c3c; }
.cancelled { background: #edf0f3; color: #697987; }

.quick-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 13px;
    text-decoration: none;
    border: 1px solid var(--border);
    border-radius: 11px;
    color: var(--text);
    margin-top: 10px;
    transition: .2s;
}

.quick-link:hover {
    border-color: var(--teal);
    background: var(--teal-light);
}

.quick-icon {
    width: 37px;
    height: 37px;
    border-radius: 10px;
    background: var(--teal-light);
    color: var(--teal);
    display: grid;
    place-items: center;
    font-size: 17px;
}

.user-row {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 0;
    border-bottom: 1px solid var(--border);
}

.user-row:last-child { border-bottom: 0; }

.user-small {
    width: 35px;
    height: 35px;
    display: grid;
    place-items: center;
    background: var(--teal-light);
    color: var(--teal);
    border-radius: 50%;
    font-weight: 800;
    font-size: 12px;
}

.mobile-toggle {
    display: none;
    border: 0;
    background: white;
    border-radius: 8px;
    padding: 8px 12px;
    font-size: 20px;
}

.overlay {
    display: none;
}

@media(max-width: 991px) {
    .sidebar { transform: translateX(-100%); }
    .sidebar.show { transform: translateX(0); }
    .main { margin-left: 0; padding: 20px; }
    .mobile-toggle { display: block; }
    .overlay.show {
        display: block;
        position: fixed;
        inset: 0;
        background: rgba(0,0,0,.35);
        z-index: 999;
    }
}

@media(max-width: 576px) {
    .main { padding: 15px; }
    .page-title { font-size: 20px; }
    .profile-details { display: none; }
}
</style>
</head>

<body>

<div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

<aside class="sidebar" id="sidebar">

    <div class="brand">
        <div class="brand-icon"><i class="bi bi-mortarboard-fill"></i></div>
        <div>SMART CAMPUS
            <div style="font-size:9px;color:#8b9aa5;font-weight:600;letter-spacing:1px;">RESOURCE MANAGEMENT</div>
        </div>
    </div>

    <div class="menu-label">MAIN MENU</div>

    <a href="dashboard.php" class="side-link active">
        <i class="bi bi-grid-1x2-fill"></i> Dashboard
    </a>

    <a href="items.php" class="side-link">
        <i class="bi bi-building"></i> Campus Resources
    </a>
    <?php if ($role === 'admin'): ?>
    <a href="availability.php" class="side-link">
        <i class="bi bi-calendar-check"></i> Availability
    </a>
    <a href="maintenance.php" class="side-link">
        <i class="bi bi-tools"></i> Maintenance
    </a>
    <a href="reports.php" class="side-link">
        <i class="bi bi-bar-chart-line"></i> Reports
    </a>
    <?php endif; ?>
    <?php if ($role === 'admin'): ?>
<a href="users.php" class="side-link">
    <i class="bi bi-people-fill"></i> Users Management
</a>
<?php endif; ?>

    <?php if ($role === 'admin'): ?>

    <a href="admin_requests.php" class="side-link">
        <i class="bi bi-calendar-check"></i> Booking Requests
        <?php if ($stats['pending'] > 0): ?>
        <span class="badge bg-danger ms-auto"><?= $stats['pending'] ?></span>
        <?php endif; ?>
    </a>
    <a href="resource_usage.php" class="side-link">
        <i class="bi bi-arrow-left-right"></i> Resource Usage
    </a>

    <?php else: ?>

    <a href="my_bookings.php" class="side-link">
        <i class="bi bi-clock-history"></i> My Bookings
    </a>

    <?php endif; ?>

    <div class="menu-label">CAMPUS TOOLS</div>
    <a href="booking_calendar.php" class="side-link"><i class="bi bi-calendar3"></i> Booking Calendar</a>
    <a href="notifications.php" class="side-link"><i class="bi bi-bell"></i> Notifications</a>

    <a href="complaints.php" class="side-link"><i class="bi bi-chat-left-text"></i> Feedback &amp; Complaints</a>
    <a href="fines.php" class="side-link"><i class="bi bi-receipt"></i> Resource Fines</a>
    <?php if ($role === 'admin'): ?>
    <a href="resource_qr.php" class="side-link"><i class="bi bi-qr-code"></i> QR Labels</a>
    <a href="analytics.php" class="side-link"><i class="bi bi-graph-up"></i> Advanced Analytics</a>
    <?php endif; ?>
    <div class="menu-label mt-3">ACCOUNT</div>

    <a href="profile.php" class="side-link">
        <i class="bi bi-person-circle"></i> My Profile
    </a>

    <div class="side-bottom">
        <div class="d-flex align-items-center gap-2 px-2 mb-3">
            <div class="avatar"><?= h($initials) ?></div>
            <div class="overflow-hidden">
                <div class="fw-bold small text-truncate"><?= h($displayName) ?></div>
                <div class="text-muted" style="font-size:10px"><?= h(ucfirst($role)) ?></div>
            </div>
        </div>
        <a href="logout.php" class="side-link text-danger">
            <i class="bi bi-box-arrow-right"></i> Logout
        </a>
    </div>

</aside>

<main class="main">

    <header class="topbar">
        <div class="d-flex align-items-center gap-3">
            <button class="mobile-toggle" onclick="toggleSidebar()">
                <i class="bi bi-list"></i>
            </button>
            <div>
                <h1 class="page-title">
                    <?= $role === 'admin' ? 'Admin Dashboard' : 'My Dashboard' ?>
                </h1>
                <div class="subtitle">
                    Welcome back, <?= h($displayName) ?>! Here's your campus overview.
                </div>
            </div>
        </div>

        <div class="d-flex align-items-center gap-3">
            <div class="text-end d-none d-sm-block">
                <div class="fw-bold small" id="currentDate"></div>
                <div class="text-muted" style="font-size:10px" id="currentTime"></div>
            </div>
            <div class="profile">
                <div class="avatar"><?= h($initials) ?></div>
                <div class="profile-details">
                    <div class="fw-bold small"><?= h($displayName) ?></div>
                    <div class="text-muted" style="font-size:10px"><?= h(ucfirst($role)) ?></div>
                </div>
            </div>
        </div>
    </header>

    <?php if ($role === 'admin'): ?>

    <!-- STATISTICS -->
    <div class="row g-3 mb-4">

        <?php
        $cards = [
            ['users','Registered Users','bi-people-fill','#e8f0ff','#4275d6'],
            ['resources','Total Resources','bi-building','#e5f5f3','#087e83'],
            ['available','Available Resources','bi-check-circle-fill','#e2f6ec','#16834d'],
            ['bookings','Total Bookings','bi-calendar-check-fill','#f0eaff','#7956c9'],
            ['pending','Pending Approvals','bi-hourglass-split','#fff4dc','#c48a1b'],
            ['maintenance','Under Maintenance','bi-tools','#ffe9e9','#d65a5a']
        ];
        foreach ($cards as $card):
        ?>

        <div class="col-6 col-xl-4">
            <div class="stat-card">
                <div class="stat-top">
                    <div class="stat-icon" style="background:<?= $card[3] ?>;color:<?= $card[4] ?>">
                        <i class="bi <?= $card[2] ?>"></i>
                    </div>
                    <i class="bi bi-arrow-up-right text-muted"></i>
                </div>
                <div class="stat-value"><?= number_format($stats[$card[0]]) ?></div>
                <div class="stat-label"><?= h($card[1]) ?></div>
            </div>
        </div>

        <?php endforeach; ?>

    </div>

    <!-- CHARTS -->
    <div class="row g-3 mb-4">

        <div class="col-lg-8">
            <div class="panel">
                <div class="panel-title">Booking Analytics</div>
                <div class="panel-subtitle">Monthly booking activity - Last 6 months</div>
                <div class="chart-box">
                    <canvas id="bookingChart"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="panel">
                <div class="panel-title">Booking Status</div>
                <div class="panel-subtitle">Overall booking distribution</div>
                <div class="chart-box">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </div>

    </div>

    <!-- RECENT BOOKINGS AND QUICK ACTIONS -->
    <div class="row g-3 mb-4">

        <div class="col-lg-8">
            <div class="panel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <div class="panel-title">Recent Booking Requests</div>
                        <div class="panel-subtitle">Latest campus resource bookings</div>
                    </div>
                    <a href="admin_requests.php" class="btn btn-sm btn-outline-success">View All</a>
                </div>

                <div class="table-responsive">
                    <table class="table" id="bookingTable">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Resource</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>

                        <?php if (count($recentBookings) > 0): ?>
                            <?php foreach ($recentBookings as $booking): ?>
                            <tr>
                                <td class="fw-semibold"><?= h($booking['full_name'] ?? 'Unknown') ?></td>
                                <td><?= h($booking['item_name'] ?? 'Resource') ?></td>
                                <td><?= h($booking['booking_date']) ?></td>
                                <td>
                                    <span class="status <?= h($booking['status']) ?>">
                                        <?= h($booking['status']) ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="text-center text-muted py-4">No bookings available yet.</td></tr>
                        <?php endif; ?>

                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="panel">
                <div class="panel-title">Quick Actions</div>
                <div class="panel-subtitle mb-3">Frequently used operations</div>

                <a href="items.php" class="quick-link">
                    <div class="quick-icon"><i class="bi bi-plus-circle"></i></div>
                    <div>
                        <div class="fw-bold small">Manage Resources</div>
                        <div class="text-muted" style="font-size:10px">Add and update resources</div>
                    </div>
                    <i class="bi bi-chevron-right ms-auto"></i>
                </a>

                <a href="admin_requests.php" class="quick-link">
                    <div class="quick-icon"><i class="bi bi-calendar-check"></i></div>
                    <div>
                        <div class="fw-bold small">Booking Approvals</div>
                        <div class="text-muted" style="font-size:10px">Review booking requests</div>
                    </div>
                    <i class="bi bi-chevron-right ms-auto"></i>
                </a>

                <a href="items.php" class="quick-link">
                    <div class="quick-icon"><i class="bi bi-tools"></i></div>
                    <div>
                        <div class="fw-bold small">Resource Status</div>
                        <div class="text-muted" style="font-size:10px">Check availability and maintenance</div>
                    </div>
                    <i class="bi bi-chevron-right ms-auto"></i>
                </a>

            </div>
        </div>

    </div>

    <!-- RECENT USERS AND RESOURCE OVERVIEW -->
    <div class="row g-3">

        <div class="col-lg-6">
            <div class="panel">
                <div class="panel-title">Recently Registered Users</div>
                <div class="panel-subtitle mb-2">Latest members of the campus portal</div>

                <?php foreach ($recentUsers as $user): ?>
                <div class="user-row">
                    <div class="user-small">
                        <?= h(strtoupper(substr($user['full_name'],0,1))) ?>
                    </div>
                    <div class="flex-grow-1">
                        <div class="fw-bold small"><?= h($user['full_name']) ?></div>
                        <div class="text-muted" style="font-size:10px">@<?= h($user['username']) ?></div>
                    </div>
                    <span class="badge bg-light text-dark"><?= h(ucfirst($user['role'])) ?></span>
                </div>
                <?php endforeach; ?>

                <?php if (count($recentUsers) === 0): ?>
                <p class="text-muted small mt-3">No users found.</p>
                <?php endif; ?>

            </div>
        </div>

        <div class="col-lg-6">
            <div class="panel">
                <div class="panel-title">Resource Overview</div>
                <div class="panel-subtitle mb-3">Campus resource categories</div>

                <?php foreach ($resourceTypes as $type): ?>
                <div class="d-flex justify-content-between align-items-center py-3 border-bottom">
                    <div class="d-flex align-items-center gap-2">
                        <div class="quick-icon"><i class="bi bi-box-seam"></i></div>
                        <span class="fw-semibold small"><?= h(ucfirst($type['type'])) ?></span>
                    </div>
                    <span class="fw-bold"><?= (int)$type['total'] ?></span>
                </div>
                <?php endforeach; ?>

                <div class="d-flex justify-content-between mt-3">
                    <span class="text-muted small">Unavailable resources</span>
                    <strong class="text-danger"><?= $stats['resources'] - $stats['available'] - $stats['maintenance'] ?></strong>
                </div>
            </div>
        </div>

    </div>

    <?php else: ?>

    <!-- USER DASHBOARD -->
    <div class="row g-3 mb-4">
        <?php foreach ([
            ['Total Bookings', $myBookings, 'bi-calendar-check'],
            ['Pending', $myStatus['pending'], 'bi-hourglass-split'],
            ['Approved', $myStatus['approved'], 'bi-check-circle'],
            ['Rejected', $myStatus['rejected'], 'bi-x-circle']
        ] as $stat): ?>
        <div class="col-6 col-lg-3">
            <div class="stat-card">
                <div class="stat-icon mb-3" style="background:#e8f5f4;color:#087e83"><i class="bi <?= h($stat[2]) ?>"></i></div>
                <div class="stat-value"><?= (int)$stat[1] ?></div>
                <div class="stat-label"><?= h($stat[0]) ?></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <div class="panel">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div class="panel-title">My Recent Bookings</div>
            <a href="my_bookings.php" class="btn btn-outline-success btn-sm">View All Bookings</a>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Resource</th><th>Date</th><th>Start Time</th><th>End Time</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($recentBookings as $booking): ?>
                <tr>
                    <td><?= h($booking['item_name'] ?? 'Resource unavailable') ?></td>
                    <td><?= h($booking['booking_date']) ?></td>
                    <td><?= h($booking['start_time']) ?></td>
                    <td><?= h($booking['end_time']) ?></td>
                    <td><span class="status <?= h($booking['status']) ?>"><?= h($booking['status']) ?></span></td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$recentBookings): ?>
                <tr><td colspan="5" class="text-center text-muted">No bookings yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <a href="items.php" class="btn btn-success btn-sm">Browse &amp; Book Resources</a>
    </div>

    <?php endif; ?>

    <footer class="text-center text-muted small mt-4 py-3">
        Smart Campus Resource Management System &copy; <?= date('Y') ?>
    </footer>

</main>

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('show');
    document.getElementById('overlay').classList.toggle('show');
}

function updateClock() {
    const now = new Date();
    document.getElementById('currentDate').textContent =
        now.toLocaleDateString('en-IN', {day:'2-digit', month:'short', year:'numeric'});
    document.getElementById('currentTime').textContent =
        now.toLocaleTimeString('en-IN');
}
updateClock();
setInterval(updateClock, 1000);

<?php if ($role === 'admin'): ?>

const monthlyLabels = <?= json_encode(array_column($monthlyData, 'month_name')) ?>;
const monthlyValues = <?= json_encode(array_map('intval', array_column($monthlyData, 'total'))) ?>;

const statusLabels = <?= json_encode(array_column($statusData, 'status')) ?>;
const statusValues = <?= json_encode(array_map('intval', array_column($statusData, 'total'))) ?>;

new Chart(document.getElementById('bookingChart'), {
    type: 'line',
    data: {
        labels: monthlyLabels,
        datasets: [{
            label: 'Bookings',
            data: monthlyValues,
            borderColor: '#087e83',
            backgroundColor: 'rgba(8,126,131,.10)',
            fill: true,
            tension: .4,
            pointRadius: 4,
            pointBackgroundColor: '#087e83'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, ticks: { precision: 0 } },
            x: { grid: { display: false } }
        }
    }
});

new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: {
        labels: statusLabels,
        datasets: [{
            data: statusValues,
            backgroundColor: ['#e8b64c','#168c62','#d65a5a','#91a0ad'],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '70%',
        plugins: {
            legend: { position: 'bottom', labels: { usePointStyle: true, padding: 16 } }
        }
    }
});

<?php endif; ?>
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

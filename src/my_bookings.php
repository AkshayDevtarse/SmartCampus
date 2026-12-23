<?php
session_start();
require_once 'config/db_config.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('../login.php');
}

$user_id = (int)($_SESSION['user_id'] ?? 0);

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];
$flashMessage = '';
$flashType = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel_booking') {
    $postedToken = (string)($_POST['csrf_token'] ?? '');
    $bookingId = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);

    if (!$postedToken || !hash_equals($csrfToken, $postedToken)) {
        $flashMessage = 'Security check failed. Please refresh the page and try again.';
        $flashType = 'danger';
    } elseif (!$bookingId || $bookingId < 1) {
        $flashMessage = 'Invalid booking selected.';
        $flashType = 'danger';
    } else {
        $cancelStmt = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ? AND user_id = ? AND status = 'pending'");
        $cancelStmt->execute([$bookingId, $user_id]);

        if ($cancelStmt->rowCount() === 1) {
            $flashMessage = 'Your pending booking has been cancelled successfully.';
            $flashType = 'success';
        } else {
            $flashMessage = 'This booking cannot be cancelled. Only your pending bookings can be cancelled.';
            $flashType = 'warning';
        }
    }

    $redirectStatus = strtolower(trim((string)($_POST['return_status'] ?? 'all')));
    if (!in_array($redirectStatus, ['all', 'pending', 'approved', 'rejected', 'cancelled'], true)) {
        $redirectStatus = 'all';
    }
    header('Location: my_bookings.php?status=' . urlencode($redirectStatus) . '&notice=' . urlencode($flashType) . '&message=' . urlencode($flashMessage));
    exit;
}

if (isset($_GET['message'])) {
    $flashMessage = (string)$_GET['message'];
    $flashType = in_array($_GET['notice'] ?? '', ['success', 'warning', 'danger', 'info'], true) ? $_GET['notice'] : 'info';
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$allowedStatuses = ['pending', 'approved', 'rejected', 'cancelled'];
$filter = strtolower(trim((string)($_GET['status'] ?? 'all')));
if ($filter !== 'all' && !in_array($filter, $allowedStatuses, true)) {
    $filter = 'all';
}

$countStmt = $pdo->prepare("SELECT status, COUNT(*) AS total FROM bookings WHERE user_id = ? GROUP BY status");
$countStmt->execute([$user_id]);
$statusCounts = array_fill_keys($allowedStatuses, 0);
foreach ($countStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    if (isset($statusCounts[$row['status']])) {
        $statusCounts[$row['status']] = (int)$row['total'];
    }
}
$totalBookings = array_sum($statusCounts);

$sql = "SELECT b.*, i.name AS item_name, i.type AS item_type
        FROM bookings b
        LEFT JOIN items i ON b.item_id = i.id
        WHERE b.user_id = ?";
$params = [$user_id];
if ($filter !== 'all') {
    $sql .= " AND b.status = ?";
    $params[] = $filter;
}
$sql .= " ORDER BY b.booking_date DESC, b.start_time DESC, b.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

$statusLabels = [
    'pending' => 'Pending',
    'approved' => 'Approved',
    'rejected' => 'Rejected',
    'cancelled' => 'Cancelled'
];
$statusClasses = [
    'pending' => 'warning',
    'approved' => 'success',
    'rejected' => 'danger',
    'cancelled' => 'secondary'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - Smart Campus</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <?php include 'includes/style.php'; ?>
</head>
<body>
<div class="dashboard-wrapper">
    <aside class="modern-sidebar">
        <div class="mb-4 px-3">
            <a class="navbar-brand fw-bold fs-4 d-flex align-items-center" href="dashboard.php" style="color: var(--primary-color);">
                <i class="bi bi-building-check me-2"></i><span>Smart Campus</span>
            </a>
        </div>
        <nav class="flex-grow-1">
            <a href="dashboard.php" class="nav-item-modern"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
            <a href="items.php" class="nav-item-modern"><i class="bi bi-box-seam"></i> Campus Resources</a>
            <a href="my_bookings.php" class="nav-item-modern active"><i class="bi bi-clock-history"></i> My Bookings</a>
            <a href="profile.php" class="nav-item-modern"><i class="bi bi-person-circle"></i> My Profile</a>
        </nav>
        <div class="mt-auto pt-4 border-top">
            <a href="logout.php" class="nav-item-modern text-danger"><i class="bi bi-box-arrow-left"></i> Logout</a>
        </div>
    </aside>

    <main class="main-content">
        <header class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 animate-fade-up">
            <div>
                <h2 class="mb-1">My Bookings</h2>
                <p class="text-muted small mb-0">Track your resource requests and booking history.</p>
            </div>
            <a href="items.php" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Book a Resource</a>
        </header>

        <?php if ($flashMessage !== ''): ?>
            <div class="alert alert-<?= e($flashType) ?> alert-dismissible fade show" role="alert">
                <?= e($flashMessage) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100"><div class="card-body">
                    <div class="text-muted small">Total Bookings</div>
                    <div class="fs-3 fw-bold"><?= $totalBookings ?></div>
                </div></div>
            </div>
            <?php foreach (['pending', 'approved', 'rejected'] as $status): ?>
                <div class="col-6 col-lg-3">
                    <div class="card border-0 shadow-sm h-100"><div class="card-body">
                        <div class="text-muted small"><?= e($statusLabels[$status]) ?></div>
                        <div class="fs-3 fw-bold"><?= (int)$statusCounts[$status] ?></div>
                    </div></div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="card border-0 shadow-sm overflow-hidden" style="border-radius: 18px;">
            <div class="card-body border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h5 class="mb-1">Booking History</h5>
                    <p class="text-muted small mb-0">Showing <?= count($bookings) ?> of <?= $totalBookings ?> booking(s).</p>
                </div>
                <form method="get" class="d-flex align-items-center gap-2">
                    <label for="statusFilter" class="small text-muted">Filter:</label>
                    <select id="statusFilter" name="status" class="form-select form-select-sm" onchange="this.form.submit()" style="min-width: 145px;">
                        <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>All Statuses</option>
                        <?php foreach ($allowedStatuses as $status): ?>
                            <option value="<?= e($status) ?>" <?= $filter === $status ? 'selected' : '' ?>><?= e($statusLabels[$status]) ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="px-4 py-3 small text-muted">RESOURCE</th>
                            <th class="py-3 small text-muted">TYPE</th>
                            <th class="py-3 small text-muted">DATE</th>
                            <th class="py-3 small text-muted">TIME</th>
                            <th class="py-3 small text-muted">STATUS</th>
                            <th class="px-4 py-3 small text-muted">ADMIN REMARK</th>
                            <th class="py-3 small text-muted">ACTION</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($bookings)): ?>
                        <tr><td colspan="7" class="text-center py-5">
                            <i class="bi bi-calendar2-x fs-1 text-muted d-block mb-2"></i>
                            <div class="fw-semibold">No bookings found</div>
                            <div class="text-muted small"><?= $filter === 'all' ? 'You have not made any resource bookings yet.' : 'There are no bookings with this status.' ?></div>
                            <?php if ($filter !== 'all'): ?><a href="my_bookings.php" class="btn btn-sm btn-outline-primary mt-3">Clear Filter</a><?php endif; ?>
                        </td></tr>
                    <?php else: ?>
                        <?php foreach ($bookings as $b):
                            $status = strtolower((string)($b['status'] ?? ''));
                            $statusLabel = $statusLabels[$status] ?? 'Unknown';
                            $statusClass = $statusClasses[$status] ?? 'dark';
                            $itemType = $b['item_type'] ?? 'unknown';
                        ?>
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="fw-semibold text-dark"><?= e($b['item_name'] ?? 'Resource unavailable') ?></div>
                                    <div class="text-muted small">Booking #<?= (int)$b['id'] ?></div>
                                </td>
                                <td><span class="badge bg-light text-dark border"><?= e(ucfirst((string)$itemType)) ?></span></td>
                                <td class="text-muted small"><?= e(date('d M Y', strtotime((string)$b['booking_date']))) ?></td>
                                <td class="text-muted small"><?= e(date('h:i A', strtotime((string)$b['start_time']))) ?> – <?= e(date('h:i A', strtotime((string)$b['end_time']))) ?></td>
                                <td><span class="badge text-bg-<?= e($statusClass) ?>"><?= e($statusLabel) ?></span></td>
                                <td class="px-4 py-3"><small class="text-muted"><?= e($b['admin_remark'] ?: '—') ?></small></td>
                                <td class="py-3">
                                    <?php if ($status === 'pending'): ?>
                                        <form method="post" onsubmit="return confirm('Are you sure you want to cancel this pending booking?');">
                                            <input type="hidden" name="action" value="cancel_booking">
                                            <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <input type="hidden" name="return_status" value="<?= e($filter) ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-x-circle me-1"></i>Cancel
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted small">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

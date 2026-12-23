
<?php
session_start();
require_once __DIR__ . '/config/db_config.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit;
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');

$fromDate = DateTime::createFromFormat('Y-m-d', $from);
$toDate = DateTime::createFromFormat('Y-m-d', $to);

if (
    !$fromDate || $fromDate->format('Y-m-d') !== $from ||
    !$toDate || $toDate->format('Y-m-d') !== $to ||
    $from > $to
) {
    $from = date('Y-m-01');
    $to = date('Y-m-d');
}

$params = [$from, $to];

// Overall booking statistics
$statsStmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END), 0) AS approved,
        COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) AS pending,
        COALESCE(SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END), 0) AS rejected,
        COALESCE(SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END), 0) AS cancelled
    FROM bookings
    WHERE booking_date BETWEEN ? AND ?
");
$statsStmt->execute($params);
$stats = $statsStmt->fetch() ?: ['total' => 0, 'approved' => 0, 'pending' => 0, 'rejected' => 0, 'cancelled' => 0];

$totalUsers = (int)$pdo->query(
    "SELECT COUNT(*) FROM users WHERE role = 'student'"
)->fetchColumn();

$totalResources = (int)$pdo->query(
    "SELECT COUNT(*) FROM items"
)->fetchColumn();

// Resource-wise report
$resourceStmt = $pdo->prepare("
    SELECT
        i.id,
        i.name,
        i.type,
        i.status AS resource_status,
        COUNT(b.id) AS total_bookings,
        COALESCE(SUM(CASE WHEN b.status = 'approved' THEN 1 ELSE 0 END), 0) AS approved_bookings,
        COALESCE(SUM(CASE WHEN b.status = 'pending' THEN 1 ELSE 0 END), 0) AS pending_bookings,
        COALESCE(SUM(CASE WHEN b.status = 'rejected' THEN 1 ELSE 0 END), 0) AS rejected_bookings
    FROM items i
    LEFT JOIN bookings b
        ON b.item_id = i.id
        AND b.booking_date BETWEEN ? AND ?
    GROUP BY i.id, i.name, i.type, i.status
    ORDER BY total_bookings DESC, i.name
");
$resourceStmt->execute($params);
$resourceReports = $resourceStmt->fetchAll();

// Student-wise report
$studentStmt = $pdo->prepare("
    SELECT
        u.id,
        u.full_name,
        u.username,
        COUNT(b.id) AS total_bookings,
        COALESCE(SUM(CASE WHEN b.status = 'approved' THEN 1 ELSE 0 END), 0) AS approved_bookings,
        COALESCE(SUM(CASE WHEN b.status = 'pending' THEN 1 ELSE 0 END), 0) AS pending_bookings
    FROM users u
    LEFT JOIN bookings b
        ON b.user_id = u.id
        AND b.booking_date BETWEEN ? AND ?
    WHERE u.role = 'student'
    GROUP BY u.id, u.full_name, u.username
    ORDER BY total_bookings DESC, u.full_name
");
$studentStmt->execute($params);
$studentReports = $studentStmt->fetchAll();

// Detailed booking report
$bookingStmt = $pdo->prepare("
    SELECT
        b.id,
        b.booking_date,
        b.start_time,
        b.end_time,
        b.purpose,
        b.status,
        u.full_name,
        u.username,
        i.name AS item_name,
        i.type AS item_type
    FROM bookings b
    LEFT JOIN users u ON b.user_id = u.id
    LEFT JOIN items i ON b.item_id = i.id
    WHERE b.booking_date BETWEEN ? AND ?
    ORDER BY b.booking_date DESC, b.start_time DESC
");
$bookingStmt->execute($params);
$bookings = $bookingStmt->fetchAll();

// Resource usage statistics and history for the selected report period
$usageStatsStmt = $pdo->prepare("
    SELECT COUNT(*) AS total_issues,
           COALESCE(SUM(CASE WHEN checked_in_at IS NULL THEN 1 ELSE 0 END), 0) AS currently_issued,
           COALESCE(SUM(CASE WHEN checked_in_at IS NOT NULL THEN 1 ELSE 0 END), 0) AS returned
    FROM resource_usage
    WHERE DATE(checked_out_at) BETWEEN ? AND ?
");
$usageStatsStmt->execute($params);
$usageStats = $usageStatsStmt->fetch() ?: ['total_issues' => 0, 'currently_issued' => 0, 'returned' => 0];

$usageStmt = $pdo->prepare("
    SELECT ru.id, ru.booking_id, ru.checked_out_at, ru.checked_in_at,
           ru.issue_remarks, ru.return_remarks, b.booking_date,
           borrower.full_name AS borrower_name, issuer.full_name AS issuer_name,
           returner.full_name AS returner_name, i.name AS item_name
    FROM resource_usage ru
    INNER JOIN bookings b ON b.id = ru.booking_id
    LEFT JOIN users borrower ON borrower.id = b.user_id
    LEFT JOIN users issuer ON issuer.id = ru.issued_by
    LEFT JOIN users returner ON returner.id = ru.returned_by
    LEFT JOIN items i ON i.id = b.item_id
    WHERE DATE(ru.checked_out_at) BETWEEN ? AND ?
    ORDER BY ru.checked_out_at DESC
");
$usageStmt->execute($params);
$usageReports = $usageStmt->fetchAll();

if (isset($_GET['export']) && $_GET['export'] === 'usage_csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="campus_resource_usage_report.csv"');
    $output = fopen('php://output', 'w');
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, ['Usage ID', 'Booking ID', 'Resource', 'Booked By', 'Booking Date', 'Issued At', 'Issued By', 'Returned At', 'Returned By', 'Issue Remarks', 'Return Remarks']);
    foreach ($usageReports as $usage) {
        fputcsv($output, [$usage['id'], $usage['booking_id'], $usage['item_name'], $usage['borrower_name'],
            $usage['booking_date'], $usage['checked_out_at'], $usage['issuer_name'], $usage['checked_in_at'],
            $usage['returner_name'], $usage['issue_remarks'], $usage['return_remarks']]);
    }
    fclose($output);
    exit;
}

// CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="campus_booking_report.csv"');

    $output = fopen('php://output', 'w');

    // Excel UTF-8 support
    fwrite($output, "\xEF\xBB\xBF");

    fputcsv($output, [
        'Booking ID',
        'Student Name',
        'Username',
        'Resource',
        'Resource Type',
        'Booking Date',
        'Start Time',
        'End Time',
        'Purpose',
        'Status'
    ]);

    foreach ($bookings as $booking) {
        fputcsv($output, [
            $booking['id'],
            $booking['full_name'],
            $booking['username'],
            $booking['item_name'],
            $booking['item_type'],
            $booking['booking_date'],
            $booking['start_time'],
            $booking['end_time'],
            $booking['purpose'],
            $booking['status']
        ]);
    }

    fclose($output);
    exit;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Reports | Smart Campus</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<style>
body {
    background: #f3f7f8;
    font-family: Arial, sans-serif;
    color: #243746;
}

.topbar {
    background: #087f8c;
    color: white;
    padding: 18px 25px;
}

.container-main {
    max-width: 1450px;
    margin: 30px auto;
    padding: 0 18px;
}

.report-card {
    background: white;
    border: 1px solid #e5eeee;
    border-radius: 12px;
    padding: 22px;
    height: 100%;
    box-shadow: 0 3px 12px rgba(0,0,0,.04);
}

.stat-number {
    font-size: 29px;
    font-weight: bold;
    color: #087f8c;
}

.section-title {
    font-size: 19px;
    font-weight: bold;
    margin-bottom: 18px;
}

.btn-teal {
    background: #087f8c;
    color: white;
}

.btn-teal:hover {
    background: #066a75;
    color: white;
}

.table th {
    background: #edf5f5;
    white-space: nowrap;
}

.table td {
    vertical-align: middle;
}

.badge-approved {
    background: #d9f5e5;
    color: #146c43;
}

.badge-pending {
    background: #fff0cc;
    color: #885900;
}

.badge-rejected {
    background: #f8d7da;
    color: #842029;
}

.badge-cancelled {
    background: #e2e3e5;
    color: #41464b;
}
</style>
</head>

<body>

<header class="topbar">
    <div class="container-fluid d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h4 class="mb-0">
                <i class="bi bi-bar-chart-line"></i>
                Reports & Analytics
            </h4>
            <small>Smart Campus Resource Management System</small>
        </div>

        <a href="dashboard.php" class="btn btn-light btn-sm">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>
    </div>
</header>

<div class="container-main">

    <!-- Date Filter -->
    <div class="report-card mb-4">

        <h5 class="section-title">
            <i class="bi bi-calendar-range"></i>
            Select Report Period
        </h5>

        <form method="GET" class="row g-3 align-items-end">

            <div class="col-md-4">
                <label class="form-label">From Date</label>
                <input type="date" name="from"
                       value="<?= e($from) ?>"
                       class="form-control" required>
            </div>

            <div class="col-md-4">
                <label class="form-label">To Date</label>
                <input type="date" name="to"
                       value="<?= e($to) ?>"
                       class="form-control" required>
            </div>

            <div class="col-md-4">
                <button type="submit" class="btn btn-teal">
                    <i class="bi bi-search"></i> Generate Report
                </button>

                <a href="reports.php" class="btn btn-outline-secondary">
                    Reset
                </a>
            </div>

        </form>
    </div>

    <!-- Statistics -->
    <div class="row g-3 mb-4">

        <div class="col-md-4 col-6">
            <div class="report-card">
                <div class="text-muted">Total Bookings</div>
                <div class="stat-number"><?= (int)$stats['total'] ?></div>
            </div>
        </div>

        <div class="col-md-4 col-6">
            <div class="report-card">
                <div class="text-muted">Approved</div>
                <div class="stat-number"><?= (int)$stats['approved'] ?></div>
            </div>
        </div>

        <div class="col-md-4 col-6">
            <div class="report-card">
                <div class="text-muted">Pending</div>
                <div class="stat-number"><?= (int)$stats['pending'] ?></div>
            </div>
        </div>

        <div class="col-md-4 col-6">
            <div class="report-card">
                <div class="text-muted">Rejected</div>
                <div class="stat-number"><?= (int)$stats['rejected'] ?></div>
            </div>
        </div>

        <div class="col-md-4 col-6">
            <div class="report-card">
                <div class="text-muted">Cancelled</div>
                <div class="stat-number"><?= (int)$stats['cancelled'] ?></div>
            </div>
        </div>

        <div class="col-md-4 col-6">
            <div class="report-card">
                <div class="text-muted">Total Resources</div>
                <div class="stat-number"><?= $totalResources ?></div>
            </div>
        </div>

    </div>

    <!-- Resource Usage Statistics -->
    <div class="row g-3 mb-4">
        <div class="col-md-4 col-6"><div class="report-card"><div class="text-muted">Resources Issued</div><div class="stat-number"><?= (int)$usageStats['total_issues'] ?></div></div></div>
        <div class="col-md-4 col-6"><div class="report-card"><div class="text-muted">Currently Issued</div><div class="stat-number"><?= (int)$usageStats['currently_issued'] ?></div></div></div>
        <div class="col-md-4 col-6"><div class="report-card"><div class="text-muted">Returned</div><div class="stat-number"><?= (int)$usageStats['returned'] ?></div></div></div>
    </div>

    <!-- Resource Report -->
    <div class="report-card mb-4">

        <h5 class="section-title">
            <i class="bi bi-building"></i>
            Resource-wise Booking Report
        </h5>

        <div class="table-responsive">

            <table class="table table-bordered table-hover">

                <thead>
                    <tr>
                        <th>Resource</th>
                        <th>Type</th>
                        <th>Resource Status</th>
                        <th>Total Bookings</th>
                        <th>Approved</th>
                        <th>Pending</th>
                        <th>Rejected</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($resourceReports as $resource): ?>
                    <tr>
                        <td><?= e($resource['name']) ?></td>
                        <td><?= e(ucfirst($resource['type'])) ?></td>
                        <td><?= e(ucfirst($resource['resource_status'])) ?></td>
                        <td><?= (int)$resource['total_bookings'] ?></td>
                        <td><?= (int)$resource['approved_bookings'] ?></td>
                        <td><?= (int)$resource['pending_bookings'] ?></td>
                        <td><?= (int)$resource['rejected_bookings'] ?></td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$resourceReports): ?>
                    <tr><td colspan="7" class="text-center">No resource records found.</td></tr>
                <?php endif; ?>

                </tbody>
            </table>

        </div>
    </div>

    <!-- Student Report -->
    <div class="report-card mb-4">

        <h5 class="section-title">
            <i class="bi bi-people"></i>
            Student-wise Booking Report
        </h5>

        <div class="table-responsive">

            <table class="table table-bordered table-hover">

                <thead>
                    <tr>
                        <th>Student Name</th>
                        <th>Username</th>
                        <th>Total Bookings</th>
                        <th>Approved</th>
                        <th>Pending</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($studentReports as $student): ?>
                    <tr>
                        <td><?= e($student['full_name']) ?></td>
                        <td><?= e($student['username']) ?></td>
                        <td><?= (int)$student['total_bookings'] ?></td>
                        <td><?= (int)$student['approved_bookings'] ?></td>
                        <td><?= (int)$student['pending_bookings'] ?></td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$studentReports): ?>
                    <tr><td colspan="5" class="text-center">No student records found.</td></tr>
                <?php endif; ?>

                </tbody>
            </table>

        </div>
    </div>

    <!-- Resource Usage Report -->
    <div class="report-card mb-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h5 class="section-title mb-0"><i class="bi bi-arrow-left-right"></i> Resource Usage Report</h5>
            <a href="?from=<?= e($from) ?>&to=<?= e($to) ?>&export=usage_csv" class="btn btn-success"><i class="bi bi-filetype-csv"></i> Export Usage CSV</a>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead><tr><th>Usage ID</th><th>Booking</th><th>Resource</th><th>Booked By</th><th>Issued At / By</th><th>Returned At / By</th><th>Status</th><th>Remarks</th></tr></thead>
                <tbody>
                <?php foreach ($usageReports as $usage): ?>
                    <tr>
                        <td><?= (int)$usage['id'] ?></td>
                        <td>#<?= (int)$usage['booking_id'] ?><div class="small text-muted"><?= e($usage['booking_date']) ?></div></td>
                        <td><?= e($usage['item_name'] ?? 'Resource unavailable') ?></td>
                        <td><?= e($usage['borrower_name'] ?? 'Unknown') ?></td>
                        <td><?= e($usage['checked_out_at']) ?><div class="small text-muted"><?= e($usage['issuer_name'] ?? 'Unknown') ?></div></td>
                        <td><?php if ($usage['checked_in_at']): ?><?= e($usage['checked_in_at']) ?><div class="small text-muted"><?= e($usage['returner_name'] ?? 'Unknown') ?></div><?php else: ?><span class="text-muted">Not returned</span><?php endif; ?></td>
                        <td><?php if ($usage['checked_in_at']): ?><span class="badge bg-success">Returned</span><?php else: ?><span class="badge bg-warning text-dark">In Use</span><?php endif; ?></td>
                        <td>
                            <?php if (!empty($usage['issue_remarks'])): ?><div><strong>Issue:</strong> <?= e($usage['issue_remarks']) ?></div><?php endif; ?>
                            <?php if (!empty($usage['return_remarks'])): ?><div><strong>Return:</strong> <?= e($usage['return_remarks']) ?></div><?php endif; ?>
                            <?php if (empty($usage['issue_remarks']) && empty($usage['return_remarks'])): ?><span class="text-muted">—</span><?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$usageReports): ?><tr><td colspan="8" class="text-center text-muted">No resource usage records found for this period.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <small class="text-muted">Usage period is based on the resource issue date (<?= e($from) ?> to <?= e($to) ?>).</small>
    </div>

    <!-- Detailed Booking Report -->
    <div class="report-card">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">

            <h5 class="section-title mb-0">
                <i class="bi bi-file-earmark-text"></i>
                Detailed Booking Report
            </h5>

            <a href="?from=<?= e($from) ?>&to=<?= e($to) ?>&export=csv"
               class="btn btn-success">
                <i class="bi bi-filetype-csv"></i>
                Export CSV
            </a>

        </div>

        <div class="table-responsive">

            <table class="table table-bordered table-hover">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Student</th>
                        <th>Resource</th>
                        <th>Date</th>
                        <th>Start</th>
                        <th>End</th>
                        <th>Purpose</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($bookings as $booking): ?>

                    <tr>
                        <td><?= (int)$booking['id'] ?></td>
                        <td><?= e($booking['full_name'] ?? 'Unknown') ?></td>
                        <td><?= e($booking['item_name'] ?? 'Resource unavailable') ?></td>
                        <td><?= e($booking['booking_date']) ?></td>
                        <td><?= e($booking['start_time']) ?></td>
                        <td><?= e($booking['end_time']) ?></td>
                        <td><?= e($booking['purpose']) ?></td>

                        <td>
                            <span class="badge badge-<?= e($booking['status']) ?>">
                                <?= e(ucfirst($booking['status'])) ?>
                            </span>
                        </td>
                    </tr>

                <?php endforeach; ?>

                <?php if (!$bookings): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted">
                            No bookings found for this period.
                        </td>
                    </tr>
                <?php endif; ?>

                </tbody>
            </table>

        </div>

        <small class="text-muted">
            Report period: <?= e($from) ?> to <?= e($to) ?>
        </small>

    </div>

</div>

</body>
</html>

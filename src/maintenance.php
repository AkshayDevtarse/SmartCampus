
<?php
session_start();

require_once __DIR__ . '/config/db_config.php';

// Admin access only
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$adminId = (int) $_SESSION['user_id'];

if (empty($_SESSION['maintenance_csrf'])) {
    $_SESSION['maintenance_csrf'] = bin2hex(random_bytes(32));
}

$message = '';
$messageType = 'success';

// Escape output
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['maintenance_csrf'], $_POST['csrf_token'])
    ) {
        $message = "Invalid request. Please refresh the page.";
        $messageType = 'danger';
    } else {

        $action = $_POST['action'] ?? '';

        try {

            // Add maintenance record
            if ($action === 'add') {

                $itemId = (int)($_POST['item_id'] ?? 0);
                $description = trim($_POST['description'] ?? '');
                $startDate = $_POST['start_date'] ?? '';
                $endDate = $_POST['end_date'] ?? '';

                if ($itemId <= 0 || $description === '' || $startDate === '') {
                    throw new Exception("Please fill all required fields.");
                }

                $start = DateTime::createFromFormat('Y-m-d', $startDate);
                $end = $endDate !== ''
                    ? DateTime::createFromFormat('Y-m-d', $endDate)
                    : null;

                if (!$start || $start->format('Y-m-d') !== $startDate) {
                    throw new Exception("Invalid maintenance start date.");
                }

                if ($endDate !== '' && (!$end || $end->format('Y-m-d') !== $endDate)) {
                    throw new Exception("Invalid maintenance end date.");
                }

                if ($end && $end < $start) {
                    throw new Exception("End date cannot be before start date.");
                }

                $pdo->beginTransaction();

                // Lock resource
                $stmt = $pdo->prepare(
                    "SELECT id, name, status FROM items WHERE id = ? FOR UPDATE"
                );
                $stmt->execute([$itemId]);
                $item = $stmt->fetch();

                if (!$item) {
                    throw new Exception("Resource not found.");
                }

                if ($item['status'] === 'unavailable') {
                    throw new Exception(
                        "This resource is not available. Current status: " .
                        $item['status']
                    );
                }

                // Check approved bookings during maintenance period
                $bookingSql = "
                    SELECT COUNT(*)
                    FROM bookings
                    WHERE item_id = ?
                    AND status = 'approved'
                    AND booking_date >= ?
                ";

                $bookingParams = [$itemId, $startDate];

                if ($endDate !== '') {
                    $bookingSql .= " AND booking_date <= ?";
                    $bookingParams[] = $endDate;
                }

                $bookingStmt = $pdo->prepare($bookingSql);
                $bookingStmt->execute($bookingParams);

                if ((int)$bookingStmt->fetchColumn() > 0) {
                    throw new Exception(
                        "Approved bookings already exist during this maintenance period. " .
                        "Please check the booking schedule first."
                    );
                }

                // Insert maintenance record
                $insert = $pdo->prepare("
                    INSERT INTO resource_maintenance
                    (item_id, admin_id, description, start_date, end_date, status)
                    VALUES (?, ?, ?, ?, ?, 'ongoing')
                ");

                $insert->execute([
                    $itemId,
                    $adminId,
                    $description,
                    $startDate,
                    $endDate !== '' ? $endDate : null
                ]);

                // Mark the resource under maintenance only when the schedule has started.
                if ($startDate <= date('Y-m-d') && ($endDate === '' || $endDate >= date('Y-m-d'))) {
                    $update = $pdo->prepare("
                        UPDATE items SET status = 'maintenance' WHERE id = ?
                    ");
                    $update->execute([$itemId]);
                }

                $pdo->commit();

                $message = "Maintenance record added successfully.";
            }

            // Complete maintenance
            elseif ($action === 'complete') {

                $recordId = (int)($_POST['record_id'] ?? 0);

                if ($recordId <= 0) {
                    throw new Exception("Invalid maintenance record.");
                }

                $pdo->beginTransaction();

                $stmt = $pdo->prepare("
                    SELECT id, item_id, status
                    FROM resource_maintenance
                    WHERE id = ?
                    FOR UPDATE
                ");
                $stmt->execute([$recordId]);
                $record = $stmt->fetch();

                if (!$record || $record['status'] !== 'ongoing') {
                    throw new Exception("Maintenance record not found or already completed.");
                }

                // Complete the maintenance record
                $complete = $pdo->prepare("
                    UPDATE resource_maintenance
                    SET status = 'completed', completed_at = NOW()
                    WHERE id = ?
                ");
                $complete->execute([$recordId]);

                // Keep the resource under maintenance only if another schedule is active today.
                $activeMaintenance = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM resource_maintenance
                    WHERE item_id = ?
                    AND status = 'ongoing'
                    AND start_date <= CURDATE()
                    AND (end_date IS NULL OR end_date >= CURDATE())
                ");
                $activeMaintenance->execute([$record['item_id']]);

                $nextStatus = (int)$activeMaintenance->fetchColumn() > 0
                    ? 'maintenance'
                    : 'available';

                $updateItem = $pdo->prepare("
                    UPDATE items
                    SET status = ?
                    WHERE id = ? AND status = 'maintenance'
                ");
                $updateItem->execute([$nextStatus, $record['item_id']]);

                $pdo->commit();

                $message = "Maintenance completed successfully.";
            }

            else {
                throw new Exception("Invalid action.");
            }

        } catch (Throwable $ex) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $message = $ex->getMessage();
            $messageType = 'danger';
        }
    }
}

// Fetch resources
$items = $pdo->query("
    SELECT id, name, type, status
    FROM items
    ORDER BY name
")->fetchAll();

// Fetch maintenance history
$maintenance = $pdo->query("
    SELECT
        m.*,
        i.name AS item_name,
        u.full_name AS admin_name
    FROM resource_maintenance m
    JOIN items i ON m.item_id = i.id
    JOIN users u ON m.admin_id = u.id
    ORDER BY m.created_at DESC
")->fetchAll();

// Fetch approved booking / usage history
$usage = $pdo->query("
    SELECT
        b.id,
        b.booking_date,
        b.start_time,
        b.end_time,
        b.purpose,
        u.full_name,
        i.name AS item_name
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN items i ON b.item_id = i.id
    WHERE b.status = 'approved'
    AND b.booking_date <= CURDATE()
    ORDER BY b.booking_date DESC, b.start_time DESC
    LIMIT 50
")->fetchAll();

// Statistics
$totalResources = (int)$pdo->query(
    "SELECT COUNT(*) FROM items"
)->fetchColumn();

$maintenanceCount = (int)$pdo->query(
    "SELECT COUNT(*) FROM items WHERE status = 'maintenance'"
)->fetchColumn();

$ongoingCount = (int)$pdo->query(
    "SELECT COUNT(*) FROM resource_maintenance WHERE status = 'ongoing'"
)->fetchColumn();

$completedCount = (int)$pdo->query(
    "SELECT COUNT(*) FROM resource_maintenance WHERE status = 'completed'"
)->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resource Maintenance | Smart Campus</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
          rel="stylesheet">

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

        .page-container {
            max-width: 1450px;
            margin: 30px auto;
            padding: 0 18px;
        }

        .stat-card, .content-card {
            background: white;
            border-radius: 12px;
            padding: 22px;
            border: 1px solid #e5eeee;
            box-shadow: 0 3px 12px rgba(0,0,0,.04);
        }

        .stat-number {
            font-size: 28px;
            font-weight: bold;
            color: #087f8c;
        }

        .section-title {
            font-size: 19px;
            font-weight: 700;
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

        .badge-ongoing {
            background: #fff0cc;
            color: #885900;
        }

        .badge-completed {
            background: #d9f5e5;
            color: #146c43;
        }

        .form-control, .form-select {
            padding: 10px;
        }
    .sidebar{width:260px;height:100vh;position:fixed;top:0;left:0;background:#fff;border-right:1px solid #e5eeee;padding:22px 16px;z-index:1000;display:flex;flex-direction:column;transition:transform .3s}
.brand{display:flex;align-items:center;gap:11px;padding:5px 10px 28px;color:#087e83;font-size:17px;font-weight:800}
.brand-icon{width:40px;height:40px;border-radius:12px;display:grid;place-items:center;color:#fff;background:#087e83;font-size:21px}
.brand-sub{font-size:9px;color:#8b9aa5;font-weight:600;letter-spacing:1px}
.menu-label{color:#a3afb9;font-size:10px;font-weight:700;letter-spacing:1.3px;padding:13px 12px 9px}
.side-link{display:flex;align-items:center;gap:12px;padding:11px 13px;margin:3px 0;text-decoration:none;color:#697987;font-size:13px;font-weight:600;border-radius:9px;transition:.2s}
.side-link i{font-size:17px}.side-link:hover,.side-link.active{color:#087e83;background:#e8f5f4}
.side-bottom{margin-top:auto;border-top:1px solid #e9eef2;padding-top:15px}
.main{margin-left:260px;padding:0 28px 28px;min-height:100vh}
.mobile-toggle{display:none;border:0;background:#fff;border-radius:8px;padding:8px 12px;font-size:20px;color:#087e83}
.overlay{display:none}
@media(max-width:991px){.sidebar{transform:translateX(-100%)}.sidebar.show{transform:translateX(0)}.main{margin-left:0;padding:0 18px 22px}.mobile-toggle{display:inline-block}.overlay.show{display:block;position:fixed;inset:0;background:rgba(0,0,0,.35);z-index:999}}
.topbar{display:flex;align-items:center;gap:15px}
@media(max-width:991px){.topbar{padding:15px 18px}}
.sidebar{overflow-y:auto;box-sizing:border-box}
body{margin:0}
</style>
</head>

<body>

<div class="overlay" id="overlay" onclick="toggleSidebar()"></div>
<aside class="sidebar" id="sidebar">
 <div class="brand"><div class="brand-icon"><i class="bi bi-mortarboard-fill"></i></div><div>SMART CAMPUS<div class="brand-sub">RESOURCE MANAGEMENT</div></div></div>
 <div class="menu-label">MAIN MENU</div>
 <a href="dashboard.php" class="side-link"><i class="bi bi-grid-1x2-fill"></i>Dashboard</a>
 <a href="items.php" class="side-link"><i class="bi bi-building"></i>Campus Resources</a>
 <a href="availability.php" class="side-link"><i class="bi bi-calendar-check"></i>Availability</a>
 <a href="maintenance.php" class="side-link active"><i class="bi bi-tools"></i>Maintenance</a>
 <a href="reports.php" class="side-link"><i class="bi bi-bar-chart-line"></i>Reports</a>
 <a href="users.php" class="side-link"><i class="bi bi-people-fill"></i>Users Management</a>
 <a href="admin_requests.php" class="side-link"><i class="bi bi-clipboard-check"></i>Booking Requests</a>
 <a href="resource_usage.php" class="side-link "><i class="bi bi-arrow-left-right"></i>Resource Usage</a>
 <div class="menu-label mt-3">ACCOUNT</div>
 <a href="profile.php" class="side-link"><i class="bi bi-person-circle"></i>My Profile</a>
 <div class="side-bottom"><a href="logout.php" class="side-link text-danger"><i class="bi bi-box-arrow-right"></i>Logout</a></div>
</aside>
<main class="main">
<header class="topbar">
    <button class="mobile-toggle" type="button" onclick="toggleSidebar()" aria-label="Open navigation"><i class="bi bi-list"></i></button>
    <div class="container-fluid d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h4 class="mb-0">
                <i class="bi bi-tools"></i>
                Resource Usage & Maintenance
            </h4>
            <small>Smart Campus Resource Management System</small>
        </div>

        <a href="dashboard.php" class="btn btn-light btn-sm">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>
    </div>
</header>

<div class="page-container">

    <?php if ($message !== ''): ?>
        <div class="alert alert-<?= e($messageType) ?> alert-dismissible fade show">
            <?= e($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Statistics -->
    <div class="row g-3 mb-4">

        <div class="col-md-3 col-6">
            <div class="stat-card">
                <div class="text-muted">Total Resources</div>
                <div class="stat-number"><?= $totalResources ?></div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="stat-card">
                <div class="text-muted">Under Maintenance</div>
                <div class="stat-number"><?= $maintenanceCount ?></div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="stat-card">
                <div class="text-muted">Ongoing Records</div>
                <div class="stat-number"><?= $ongoingCount ?></div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="stat-card">
                <div class="text-muted">Completed Records</div>
                <div class="stat-number"><?= $completedCount ?></div>
            </div>
        </div>

    </div>

    <!-- Add Maintenance -->
    <div class="content-card mb-4">

        <h5 class="section-title">
            <i class="bi bi-plus-circle"></i>
            Add New Maintenance Record
        </h5>

        <form method="POST">

            <input type="hidden" name="csrf_token"
                   value="<?= e($_SESSION['maintenance_csrf']) ?>">

            <input type="hidden" name="action" value="add">

            <div class="row g-3">

                <div class="col-md-4">
                    <label class="form-label">Select Resource *</label>

                    <select name="item_id" class="form-select" required>
                        <option value="">Choose Resource</option>

                        <?php foreach ($items as $item): ?>
                            <option value="<?= (int)$item['id'] ?>"
                                <?= $item['status'] !== 'available' ? 'disabled' : '' ?>>
                                <?= e($item['name']) ?>
                                (<?= e(ucfirst($item['status'])) ?>)
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Maintenance Start Date *</label>
                    <input type="date" name="start_date"
                           class="form-control" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Expected Completion Date</label>
                    <input type="date" name="end_date"
                           class="form-control">
                </div>

                <div class="col-12">
                    <label class="form-label">Maintenance Description *</label>
                    <textarea name="description" class="form-control"
                              rows="3" maxlength="5000"
                              placeholder="Enter maintenance details..."
                              required></textarea>
                </div>

                <div class="col-12">
                    <button type="submit" class="btn btn-teal">
                        <i class="bi bi-save"></i>
                        Add Maintenance
                    </button>
                </div>

            </div>
        </form>
    </div>

    <!-- Maintenance History -->
    <div class="content-card mb-4">

        <h5 class="section-title">
            <i class="bi bi-clock-history"></i>
            Maintenance History
        </h5>

        <div class="table-responsive">
            <table class="table table-bordered table-hover">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Resource</th>
                        <th>Description</th>
                        <th>Start Date</th>
                        <th>Expected End</th>
                        <th>Admin</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($maintenance) > 0): ?>

                    <?php foreach ($maintenance as $record): ?>
                        <tr>
                            <td><?= (int)$record['id'] ?></td>

                            <td><?= e($record['item_name']) ?></td>

                            <td><?= e($record['description']) ?></td>

                            <td><?= e($record['start_date']) ?></td>

                            <td><?= e($record['end_date'] ?: 'Not specified') ?></td>

                            <td><?= e($record['admin_name']) ?></td>

                            <td>
                                <?php if ($record['status'] === 'ongoing'): ?>
                                    <span class="badge badge-ongoing">Ongoing</span>
                                <?php else: ?>
                                    <span class="badge badge-completed">Completed</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if ($record['status'] === 'ongoing'): ?>

                                    <form method="POST"
                                          onsubmit="return confirm('Mark this maintenance as completed?');">

                                        <input type="hidden" name="csrf_token"
                                               value="<?= e($_SESSION['maintenance_csrf']) ?>">

                                        <input type="hidden" name="action" value="complete">

                                        <input type="hidden" name="record_id"
                                               value="<?= (int)$record['id'] ?>">

                                        <button type="submit"
                                                class="btn btn-success btn-sm">
                                            <i class="bi bi-check-circle"></i>
                                            Complete
                                        </button>
                                    </form>

                                <?php else: ?>

                                    <span class="text-muted">Finished</span>

                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" class="text-center text-muted">
                            No maintenance records found.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>
        </div>
    </div>

    <!-- Resource Usage History -->
    <div class="content-card">

        <h5 class="section-title">
            <i class="bi bi-calendar-check"></i>
            Approved Booking / Usage History
        </h5>

        <div class="table-responsive">
            <table class="table table-bordered table-hover">

                <thead>
                    <tr>
                        <th>Booking ID</th>
                        <th>Resource</th>
                        <th>Booked By</th>
                        <th>Date</th>
                        <th>Start Time</th>
                        <th>End Time</th>
                        <th>Purpose</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($usage) > 0): ?>

                    <?php foreach ($usage as $row): ?>
                        <tr>
                            <td><?= (int)$row['id'] ?></td>
                            <td><?= e($row['item_name']) ?></td>
                            <td><?= e($row['full_name']) ?></td>
                            <td><?= e($row['booking_date']) ?></td>
                            <td><?= e($row['start_time']) ?></td>
                            <td><?= e($row['end_time']) ?></td>
                            <td><?= e($row['purpose']) ?></td>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="text-center text-muted">
                            No approved usage history found.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>
        </div>

        <small class="text-muted">
            This list shows approved bookings. Actual check-in and check-out records are available on the Resource Usage page.
        </small>

    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>function toggleSidebar(){document.getElementById('sidebar').classList.toggle('show');document.getElementById('overlay').classList.toggle('show');}</script>

</body>
</html>


<?php
session_start();

require_once 'config/db_config.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('../login.php');
}

if (($_SESSION['role'] ?? '') !== 'admin') {
    redirect('dashboard.php');
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['approval_csrf'])) {
    $_SESSION['approval_csrf'] = bin2hex(random_bytes(32));
}

$message = '';
$messageType = 'info';

// Process Approve / Reject
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $bookingId = (int)($_POST['booking_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $remark = trim($_POST['admin_remark'] ?? '');
    $csrf = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['approval_csrf'], $csrf)) {
        $message = "Invalid request. Please refresh the page.";
        $messageType = 'danger';

    } elseif ($bookingId <= 0 || !in_array($action, ['approved', 'rejected'], true)) {
        $message = "Invalid booking request.";
        $messageType = 'danger';

    } elseif (strlen($remark) > 2000) {
        $message = "Admin remark cannot exceed 2000 characters.";
        $messageType = 'danger';

    } else {

        try {
            $pdo->beginTransaction();

            // Find and lock the booking.
            $bookingStmt = $pdo->prepare(
                "SELECT id, item_id, booking_date, start_time, end_time, status
                 FROM bookings
                 WHERE id = ?
                 FOR UPDATE"
            );

            $bookingStmt->execute([$bookingId]);
            $booking = $bookingStmt->fetch();

            if (!$booking || $booking['status'] !== 'pending') {
                throw new Exception(
                    "This booking is no longer pending. Refresh the page."
                );
            }

            // Lock the resource row to serialize approvals.
            $resourceStmt = $pdo->prepare(
                "SELECT id FROM items WHERE id = ? FOR UPDATE"
            );

            $resourceStmt->execute([$booking['item_id']]);

            if (!$resourceStmt->fetch()) {
                throw new Exception("The selected resource does not exist.");
            }

            if ($action === 'approved') {

                // Do not approve a booking whose start time has already passed.
                $pastStmt = $pdo->prepare(
                    "SELECT TIMESTAMP(?, ?) <= NOW()"
                );
                $pastStmt->execute([$booking['booking_date'], $booking['start_time']]);
                if ((int)$pastStmt->fetchColumn() === 1) {
                    throw new Exception("Approval blocked: this booking has already started.");
                }

                // Check whether the requested date falls inside an ongoing maintenance period.
                $maintenanceStmt = $pdo->prepare(
                    "SELECT COUNT(*)
                     FROM resource_maintenance
                     WHERE item_id = ?
                     AND status = 'ongoing'
                     AND start_date <= ?
                     AND (end_date IS NULL OR end_date >= ?)"
                );
                $maintenanceStmt->execute([
                    $booking['item_id'],
                    $booking['booking_date'],
                    $booking['booking_date']
                ]);

                if ((int)$maintenanceStmt->fetchColumn() > 0) {
                    throw new Exception(
                        "Approval blocked: this resource is scheduled for maintenance on the requested date."
                    );
                }

                // Respect unavailable resources and manually marked maintenance resources.
                $statusStmt = $pdo->prepare(
                    "SELECT status FROM items WHERE id = ?"
                );
                $statusStmt->execute([$booking['item_id']]);
                $resourceStatus = $statusStmt->fetchColumn();

                if ($resourceStatus === 'unavailable') {
                    throw new Exception(
                        "Approval blocked: this resource is marked unavailable."
                    );
                }

                if ($resourceStatus === 'maintenance') {
                    $ongoingMaintenanceStmt = $pdo->prepare(
                        "SELECT COUNT(*)
                         FROM resource_maintenance
                         WHERE item_id = ? AND status = 'ongoing'"
                    );
                    $ongoingMaintenanceStmt->execute([$booking['item_id']]);

                    if ((int)$ongoingMaintenanceStmt->fetchColumn() === 0) {
                        throw new Exception(
                            "Approval blocked: this resource is marked for maintenance."
                        );
                    }
                }

                // Check for another approved overlapping booking.
                $conflictStmt = $pdo->prepare(
                    "SELECT COUNT(*)
                     FROM bookings
                     WHERE item_id = ?
                     AND booking_date = ?
                     AND status = 'approved'
                     AND id <> ?
                     AND start_time < ?
                     AND end_time > ?"
                );

                $conflictStmt->execute([
                    $booking['item_id'],
                    $booking['booking_date'],
                    $bookingId,
                    $booking['end_time'],
                    $booking['start_time']
                ]);

                if ((int)$conflictStmt->fetchColumn() > 0) {
                    throw new Exception(
                        "Approval blocked: another approved booking overlaps this time slot."
                    );
                }
            }

            $updateStmt = $pdo->prepare(
                "UPDATE bookings
                 SET status = ?, admin_remark = ?
                 WHERE id = ? AND status = 'pending'"
            );

            $updateStmt->execute([
                $action,
                $remark,
                $bookingId
            ]);

            if ($updateStmt->rowCount() !== 1) {
                throw new Exception("Unable to update this booking.");
            }

            $pdo->commit();

            $_SESSION['approval_csrf'] = bin2hex(random_bytes(32));

            $message = "Booking #" . $bookingId . " successfully " .
                ($action === 'approved' ? 'approved.' : 'rejected.');

            $messageType = 'success';

        } catch (PDOException $ex) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $message = "Database error. Please try again.";
            $messageType = 'danger';

        } catch (Exception $ex) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $message = $ex->getMessage();
            $messageType = 'danger';
        }
    }
}

// Selected filter
$filter = $_GET['status'] ?? 'all';

$allowedFilters = [
    'all', 'pending', 'approved', 'rejected', 'cancelled'
];

if (!in_array($filter, $allowedFilters, true)) {
    $filter = 'all';
}

// Statistics
$statsStmt = $pdo->query(
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'pending') AS pending,
        SUM(status = 'approved') AS approved,
        SUM(status = 'rejected') AS rejected,
        SUM(status = 'cancelled') AS cancelled
     FROM bookings"
);

$stats = $statsStmt->fetch();

// Booking list
$sql = "SELECT b.*, 
               u.full_name AS user_name,
               u.username,
               i.name AS item_name,
               i.type AS item_type
        FROM bookings b
        INNER JOIN users u ON b.user_id = u.id
        INNER JOIN items i ON b.item_id = i.id";

$params = [];

if ($filter !== 'all') {
    $sql .= " WHERE b.status = ?";
    $params[] = $filter;
}

$sql .= " ORDER BY
          CASE b.status
              WHEN 'pending' THEN 1
              WHEN 'approved' THEN 2
              WHEN 'rejected' THEN 3
              ELSE 4
          END,
          b.created_at DESC";

$listStmt = $pdo->prepare($sql);
$listStmt->execute($params);
$bookings = $listStmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Booking Management | Smart Campus</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        body {
            margin: 0;
            background: #f3f7f8;
            color: #263b40;
            font-family: Arial, sans-serif;
        }

        .sidebar {
            width: 245px;
            min-height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: white;
            padding: 25px 16px;
            border-right: 1px solid #e5eeee;
        }

        .brand {
            color: #087f8c;
            font-size: 20px;
            font-weight: 800;
            padding: 5px 12px 28px;
        }

        .nav-link {
            display: block;
            padding: 12px 14px;
            margin-bottom: 7px;
            color: #52666b;
            text-decoration: none;
            border-radius: 9px;
            font-weight: 600;
        }

        .nav-link:hover, .nav-link.active {
            background: #e4f4f4;
            color: #087f8c;
        }

        .main {
            margin-left: 245px;
            padding: 32px;
        }

        .stat-card, .content-card {
            background: white;
            border: 1px solid #e8eeee;
            border-radius: 14px;
            padding: 21px;
            box-shadow: 0 3px 12px rgba(0,0,0,.025);
        }

        .stat-number {
            font-size: 28px;
            font-weight: 800;
        }

        .stat-label {
            color: #718096;
            font-size: 13px;
        }

        .table th {
            background: #f7fafa;
            color: #61777c;
            font-size: 12px;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .table td {
            vertical-align: middle;
            padding-top: 15px;
            padding-bottom: 15px;
        }

        .status {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
        }

        .pending { background: #fff0cb; color: #946200; }
        .approved { background: #d9f5e6; color: #137547; }
        .rejected { background: #ffe1e1; color: #b42318; }
        .cancelled { background: #e9ecef; color: #495057; }

        .btn-teal {
            background: #087f8c;
            color: white;
            border: none;
        }

        .btn-teal:hover {
            background: #164e57;
            color: white;
        }

        .filter-link {
            text-decoration: none;
            color: #52666b;
            padding: 8px 13px;
            border-radius: 8px;
            font-size: 13px;
            display: inline-block;
        }

        .filter-link.active {
            background: #087f8c;
            color: white;
        }

        @media(max-width: 850px) {
            .sidebar {
                position: relative;
                width: 100%;
                min-height: auto;
            }

            .main {
                margin-left: 0;
                padding: 18px;
            }
        }
    </style>
</head>

<body>

<aside class="sidebar">

    <div class="brand">
        <i class="bi bi-buildings"></i> Smart Campus
    </div>

    <nav>
        <a href="dashboard.php" class="nav-link">
            <i class="bi bi-grid me-2"></i> Dashboard
        </a>

        <a href="items.php" class="nav-link">
            <i class="bi bi-box-seam me-2"></i> Resources
        </a>

        <a href="availability.php" class="nav-link">
            <i class="bi bi-calendar-check me-2"></i> Availability
        </a>

        <a href="admin_requests.php" class="nav-link active">
            <i class="bi bi-clipboard-check me-2"></i> Booking Management
        </a>

        <a href="users.php" class="nav-link">
            <i class="bi bi-people me-2"></i> Users
        </a>

        <a href="logout.php" class="nav-link">
            <i class="bi bi-box-arrow-right me-2"></i> Logout
        </a>
    </nav>

</aside>

<main class="main">

    <div class="mb-4">
        <h2 class="fw-bold mb-1">Booking Management</h2>
        <p class="text-secondary mb-0">
            Review, approve and manage campus resource booking requests.
        </p>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?php echo e($messageType); ?> alert-dismissible fade show">
            <?php echo e($message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Statistics -->
    <div class="row g-3 mb-4">

        <div class="col-6 col-lg-3">
            <div class="stat-card">
                <div class="stat-label">Total Bookings</div>
                <div class="stat-number text-dark">
                    <?php echo (int)$stats['total']; ?>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="stat-card">
                <div class="stat-label">Pending</div>
                <div class="stat-number text-warning">
                    <?php echo (int)$stats['pending']; ?>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="stat-card">
                <div class="stat-label">Approved</div>
                <div class="stat-number text-success">
                    <?php echo (int)$stats['approved']; ?>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="stat-card">
                <div class="stat-label">Rejected</div>
                <div class="stat-number text-danger">
                    <?php echo (int)$stats['rejected']; ?>
                </div>
            </div>
        </div>

    </div>

    <!-- Filters -->
    <div class="content-card mb-4">

        <h5 class="fw-bold mb-3">Filter Bookings</h5>

        <?php
        $filters = [
            'all' => 'All',
            'pending' => 'Pending',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'cancelled' => 'Cancelled'
        ];
        ?>

        <?php foreach ($filters as $key => $label): ?>

            <a href="?status=<?php echo e($key); ?>"
               class="filter-link <?php echo $filter === $key ? 'active' : ''; ?>">
                <?php echo e($label); ?>
            </a>

        <?php endforeach; ?>

    </div>

    <!-- Booking Table -->
    <div class="content-card">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0">Booking Records</h5>

            <span class="text-secondary small">
                <?php echo count($bookings); ?> Records
            </span>
        </div>

        <div class="table-responsive">

            <table class="table table-hover">

                <thead>
                    <tr>
                        <th>Booking ID</th>
                        <th>Resource</th>
                        <th>Requested By</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Purpose</th>
                        <th>Status</th>
                        <th>Admin Remark</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($bookings): ?>

                    <?php foreach ($bookings as $b): ?>

                        <tr>

                            <td>
                                <strong>#<?php echo (int)$b['id']; ?></strong>
                            </td>

                            <td>
                                <strong><?php echo e($b['item_name']); ?></strong>
                                <div class="small text-secondary">
                                    <?php echo e(ucfirst($b['item_type'])); ?>
                                </div>
                            </td>

                            <td>
                                <?php echo e($b['user_name']); ?>
                                <div class="small text-secondary">
                                    @<?php echo e($b['username']); ?>
                                </div>
                            </td>

                            <td>
                                <?php echo e(date('d M Y', strtotime($b['booking_date']))); ?>
                            </td>

                            <td>
                                <?php echo e(date('h:i A', strtotime($b['start_time']))); ?>
                                -
                                <?php echo e(date('h:i A', strtotime($b['end_time']))); ?>
                            </td>

                            <td>
                                <?php echo e($b['purpose']); ?>
                            </td>

                            <td>
                                <span class="status <?php echo e($b['status']); ?>">
                                    <?php echo e(ucfirst($b['status'])); ?>
                                </span>
                            </td>

                            <td>
                                <?php echo e($b['admin_remark'] ?: '-'); ?>
                            </td>

                            <td>

                                <?php if ($b['status'] === 'pending'): ?>

                                    <button
                                        type="button"
                                        class="btn btn-sm btn-teal mb-1"
                                        data-bs-toggle="modal"
                                        data-bs-target="#actionModal"
                                        data-id="<?php echo (int)$b['id']; ?>"
                                        data-action="approved"
                                    >
                                        <i class="bi bi-check-lg"></i> Approve
                                    </button>

                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-danger mb-1"
                                        data-bs-toggle="modal"
                                        data-bs-target="#actionModal"
                                        data-id="<?php echo (int)$b['id']; ?>"
                                        data-action="rejected"
                                    >
                                        <i class="bi bi-x-lg"></i> Reject
                                    </button>

                                <?php else: ?>

                                    <span class="text-secondary small">
                                        No Action
                                    </span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="9" class="text-center py-5 text-secondary">
                            <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                            No booking records found.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</main>

<!-- Approval / Rejection Modal -->
<div class="modal fade" id="actionModal" tabindex="-1">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">

            <form method="POST">

                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="modalTitle">
                        Confirm Booking Action
                    </h5>

                    <button type="button" class="btn-close"
                            data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <p id="modalDescription">
                        Confirm your decision for this booking.
                    </p>

                    <input type="hidden" name="booking_id" id="bookingId">

                    <input type="hidden" name="action" id="bookingAction">

                    <input type="hidden" name="csrf_token"
                           value="<?php echo e($_SESSION['approval_csrf']); ?>">

                    <label class="form-label fw-semibold">
                        Admin Remark
                    </label>

                    <textarea
                        name="admin_remark"
                        class="form-control"
                        rows="3"
                        maxlength="2000"
                        placeholder="Enter reason or instructions..."
                    ></textarea>

                </div>

                <div class="modal-footer">

                    <button type="button" class="btn btn-light"
                            data-bs-dismiss="modal">
                        Cancel
                    </button>

                    <button type="submit" class="btn btn-teal" id="confirmButton">
                        Confirm
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
const actionModal = document.getElementById('actionModal');

actionModal.addEventListener('show.bs.modal', function(event) {

    const button = event.relatedTarget;

    const bookingId = button.getAttribute('data-id');
    const action = button.getAttribute('data-action');

    document.getElementById('bookingId').value = bookingId;
    document.getElementById('bookingAction').value = action;

    const title = document.getElementById('modalTitle');
    const description = document.getElementById('modalDescription');
    const confirmButton = document.getElementById('confirmButton');

    if (action === 'approved') {
        title.textContent = 'Approve Booking #' + bookingId;
        description.textContent = 'Are you sure you want to approve this booking?';
        confirmButton.textContent = 'Approve Booking';
        confirmButton.className = 'btn btn-success';
    } else {
        title.textContent = 'Reject Booking #' + bookingId;
        description.textContent = 'Are you sure you want to reject this booking?';
        confirmButton.textContent = 'Reject Booking';
        confirmButton.className = 'btn btn-danger';
    }
});
</script>

</body>
</html>

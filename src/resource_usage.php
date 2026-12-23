<?php
session_start();
require_once __DIR__ . '/config/db_config.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$adminId = (int)$_SESSION['user_id'];
if (empty($_SESSION['usage_csrf'])) {
    $_SESSION['usage_csrf'] = bin2hex(random_bytes(32));
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$message = '';
$messageType = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $bookingId = (int)($_POST['booking_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $remarks = trim($_POST['remarks'] ?? '');

    if (!hash_equals($_SESSION['usage_csrf'], $token)) {
        $message = 'Invalid request. Please refresh the page.';
        $messageType = 'danger';
    } elseif ($bookingId <= 0 || !in_array($action, ['issue', 'return'], true) || strlen($remarks) > 2000) {
        $message = 'Invalid resource usage request.';
        $messageType = 'danger';
    } else {
        try {
            $pdo->beginTransaction();

            $bookingStmt = $pdo->prepare(
                "SELECT id, item_id, booking_date, start_time, end_time, status
                 FROM bookings WHERE id = ? FOR UPDATE"
            );
            $bookingStmt->execute([$bookingId]);
            $booking = $bookingStmt->fetch();

            if (!$booking || $booking['status'] !== 'approved') {
                throw new Exception('Only approved bookings can be issued or returned.');
            }

            if ($action === 'issue') {
                $timeStmt = $pdo->prepare(
                    "SELECT NOW() >= TIMESTAMP(?, ?) AND NOW() <= TIMESTAMP(?, ?)"
                );
                $timeStmt->execute([
                    $booking['booking_date'], $booking['start_time'],
                    $booking['booking_date'], $booking['end_time']
                ]);
                if (!(bool)$timeStmt->fetchColumn()) {
                    throw new Exception('Issue is allowed only during the approved booking time slot.');
                }

                $resourceStmt = $pdo->prepare("SELECT status FROM items WHERE id = ? FOR UPDATE");
                $resourceStmt->execute([$booking['item_id']]);
                $resourceStatus = $resourceStmt->fetchColumn();
                if ($resourceStatus !== 'available') {
                    throw new Exception('This resource is not currently available for issue.');
                }

                $existingStmt = $pdo->prepare("SELECT id FROM resource_usage WHERE booking_id = ? FOR UPDATE");
                $existingStmt->execute([$bookingId]);
                if ($existingStmt->fetch()) {
                    throw new Exception('This booking already has a resource usage record.');
                }

                $activeStmt = $pdo->prepare(
                    "SELECT COUNT(*)
                     FROM resource_usage ru
                     INNER JOIN bookings b ON b.id = ru.booking_id
                     WHERE b.item_id = ? AND ru.checked_in_at IS NULL"
                );
                $activeStmt->execute([$booking['item_id']]);
                if ((int)$activeStmt->fetchColumn() > 0) {
                    throw new Exception('This resource is already issued and has not been returned.');
                }

                $insert = $pdo->prepare(
                    "INSERT INTO resource_usage (booking_id, issued_by, issue_remarks)
                     VALUES (?, ?, ?)"
                );
                $insert->execute([$bookingId, $adminId, $remarks !== '' ? $remarks : null]);
                $message = 'Resource successfully marked as issued.';
            } else {
                $usageStmt = $pdo->prepare(
                    "SELECT id FROM resource_usage WHERE booking_id = ? AND checked_in_at IS NULL FOR UPDATE"
                );
                $usageStmt->execute([$bookingId]);
                $usage = $usageStmt->fetch();
                if (!$usage) {
                    throw new Exception('No active issue record was found for this booking.');
                }

                $update = $pdo->prepare(
                    "UPDATE resource_usage
                     SET returned_by = ?, checked_in_at = NOW(), return_remarks = ?
                     WHERE id = ? AND checked_in_at IS NULL"
                );
                $update->execute([$adminId, $remarks !== '' ? $remarks : null, $usage['id']]);
                if ($update->rowCount() !== 1) {
                    throw new Exception('Unable to complete the resource return.');
                }
                $message = 'Resource successfully marked as returned.';
            }

            $pdo->commit();
            $_SESSION['usage_csrf'] = bin2hex(random_bytes(32));
            $messageType = 'success';
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $message = 'Database error. Please verify that the resource_usage table has been created.';
            $messageType = 'danger';
        } catch (Exception $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $message = $ex->getMessage();
            $messageType = 'danger';
        }
    }
}

$stats = $pdo->query(
    "SELECT
        COUNT(*) AS total_issued,
        COALESCE(SUM(checked_in_at IS NULL), 0) AS currently_issued,
        COALESCE(SUM(checked_in_at IS NOT NULL), 0) AS returned
     FROM resource_usage"
)->fetch();

$listStmt = $pdo->query(
    "SELECT b.id AS booking_id, b.booking_date, b.start_time, b.end_time,
            b.purpose, u.full_name, i.name AS item_name,
            ru.id AS usage_id, ru.checked_out_at, ru.checked_in_at,
            ru.issue_remarks, ru.return_remarks
     FROM bookings b
     INNER JOIN users u ON u.id = b.user_id
     INNER JOIN items i ON i.id = b.item_id
     LEFT JOIN resource_usage ru ON ru.booking_id = b.id
     WHERE b.status = 'approved'
     ORDER BY b.booking_date DESC, b.start_time DESC
     LIMIT 250"
);
$records = $listStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Resource Usage | Smart Campus</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
body{margin:0;background:#f3f7f8;color:#263b40;font-family:Arial,sans-serif}
.sidebar{width:245px;min-height:100vh;position:fixed;inset:0 auto 0 0;background:#fff;padding:25px 16px;border-right:1px solid #e5eeee}
.brand{color:#087f8c;font-size:20px;font-weight:800;padding:5px 12px 28px}
.nav-link{display:block;padding:12px 14px;margin-bottom:7px;color:#52666b;text-decoration:none;border-radius:9px;font-weight:600}
.nav-link:hover,.nav-link.active{background:#e4f4f4;color:#087f8c}
.main{margin-left:245px;padding:32px}
.panel,.stat{background:#fff;border:1px solid #e8eeee;border-radius:14px;padding:21px;box-shadow:0 3px 12px rgba(0,0,0,.025)}
.stat strong{display:block;font-size:28px;margin-top:5px}
.muted{color:#718096;font-size:13px}
.table th{background:#f7fafa;color:#61777c;font-size:12px;text-transform:uppercase;white-space:nowrap}
.table td{vertical-align:middle}
@media(max-width:850px){.sidebar{position:relative;width:100%;min-height:auto}.main{margin-left:0;padding:18px}}
</style>
</head>
<body>
<aside class="sidebar">
 <div class="brand"><i class="bi bi-buildings"></i> Smart Campus</div>
 <nav>
  <a href="dashboard.php" class="nav-link"><i class="bi bi-grid me-2"></i>Dashboard</a>
  <a href="items.php" class="nav-link"><i class="bi bi-box-seam me-2"></i>Campus Resources</a>
  <a href="availability.php" class="nav-link"><i class="bi bi-calendar-check me-2"></i>Availability</a>
  <a href="admin_requests.php" class="nav-link"><i class="bi bi-clipboard-check me-2"></i>Booking Management</a>
  <a href="resource_usage.php" class="nav-link active"><i class="bi bi-arrow-left-right me-2"></i>Resource Usage</a>
  <a href="maintenance.php" class="nav-link"><i class="bi bi-tools me-2"></i>Maintenance</a>
  <a href="reports.php" class="nav-link"><i class="bi bi-bar-chart me-2"></i>Reports</a>
  <a href="users.php" class="nav-link"><i class="bi bi-people me-2"></i>Users</a>
  <a href="profile.php" class="nav-link"><i class="bi bi-person-circle me-2"></i>My Profile</a>
  <a href="logout.php" class="nav-link"><i class="bi bi-box-arrow-right me-2"></i>Logout</a>
 </nav>
</aside>
<main class="main">
 <div class="mb-4">
  <h2 class="fw-bold mb-1">Resource Usage Management</h2>
  <p class="text-secondary mb-0">Record resource handover (check-out) and return (check-in) for approved bookings.</p>
 </div>
 <?php if ($message !== ''): ?>
 <div class="alert alert-<?= e($messageType) ?> alert-dismissible fade show"><?= e($message) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
 <?php endif; ?>
 <div class="row g-3 mb-4">
  <div class="col-6 col-lg-4"><div class="stat"><div class="muted">Total Issued</div><strong><?= (int)$stats['total_issued'] ?></strong></div></div>
  <div class="col-6 col-lg-4"><div class="stat"><div class="muted">Currently Issued</div><strong class="text-warning"><?= (int)$stats['currently_issued'] ?></strong></div></div>
  <div class="col-6 col-lg-4"><div class="stat"><div class="muted">Returned</div><strong class="text-success"><?= (int)$stats['returned'] ?></strong></div></div>
 </div>
 <section class="panel">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
   <h5 class="fw-bold mb-0">Approved Booking Usage Records</h5>
   <span class="muted"><?= count($records) ?> records (latest 250)</span>
  </div>
  <div class="table-responsive">
   <table class="table table-hover">
    <thead><tr><th>Booking</th><th>Resource</th><th>Booked By</th><th>Booking Slot</th><th>Usage Status</th><th>Issue / Return</th></tr></thead>
    <tbody>
    <?php if ($records): foreach ($records as $record): ?>
     <tr>
      <td>#<?= (int)$record['booking_id'] ?><div class="muted"><?= e($record['booking_date']) ?></div></td>
      <td class="fw-semibold"><?= e($record['item_name']) ?></td>
      <td><?= e($record['full_name']) ?></td>
      <td><?= e(substr($record['start_time'],0,5)) ?> – <?= e(substr($record['end_time'],0,5)) ?></td>
      <td>
       <?php if (empty($record['usage_id'])): ?><span class="badge text-bg-secondary">Not Issued</span>
       <?php elseif (empty($record['checked_in_at'])): ?><span class="badge text-bg-warning">In Use</span>
       <?php else: ?><span class="badge text-bg-success">Returned</span><?php endif; ?>
       <?php if (!empty($record['checked_out_at'])): ?><div class="muted mt-1">Out: <?= e($record['checked_out_at']) ?></div><?php endif; ?>
       <?php if (!empty($record['checked_in_at'])): ?><div class="muted">In: <?= e($record['checked_in_at']) ?></div><?php endif; ?>
      </td>
      <td>
       <?php if (empty($record['usage_id'])): ?>
        <form method="post" class="d-flex flex-column gap-2" style="min-width:170px">
         <input type="hidden" name="csrf_token" value="<?= e($_SESSION['usage_csrf']) ?>">
         <input type="hidden" name="booking_id" value="<?= (int)$record['booking_id'] ?>">
         <input type="hidden" name="action" value="issue">
         <input type="text" name="remarks" class="form-control form-control-sm" maxlength="2000" placeholder="Issue remarks (optional)">
         <button class="btn btn-sm btn-primary" type="submit"><i class="bi bi-box-arrow-up-right me-1"></i>Mark Issued</button>
        </form>
       <?php elseif (empty($record['checked_in_at'])): ?>
        <form method="post" class="d-flex flex-column gap-2" style="min-width:170px">
         <input type="hidden" name="csrf_token" value="<?= e($_SESSION['usage_csrf']) ?>">
         <input type="hidden" name="booking_id" value="<?= (int)$record['booking_id'] ?>">
         <input type="hidden" name="action" value="return">
         <input type="text" name="remarks" class="form-control form-control-sm" maxlength="2000" placeholder="Return remarks (optional)">
         <button class="btn btn-sm btn-success" type="submit"><i class="bi bi-box-arrow-in-down-left me-1"></i>Mark Returned</button>
        </form>
       <?php else: ?><span class="text-success small"><i class="bi bi-check-circle-fill me-1"></i>Completed</span><?php endif; ?>
      </td>
     </tr>
    <?php endforeach; else: ?>
     <tr><td colspan="6" class="text-center text-muted py-4">No approved bookings found.</td></tr>
    <?php endif; ?>
    </tbody>
   </table>
  </div>
 </section>
 <footer class="text-center text-muted small mt-4">Smart Campus Resource Management System &copy; <?= date('Y') ?></footer>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

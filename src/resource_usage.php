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
.page-heading{display:flex;align-items:center;gap:15px;margin:0 0 24px;padding:20px 0 0}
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
 <a href="maintenance.php" class="side-link "><i class="bi bi-tools"></i>Maintenance</a>
 <a href="reports.php" class="side-link"><i class="bi bi-bar-chart-line"></i>Reports</a>
 <a href="users.php" class="side-link"><i class="bi bi-people-fill"></i>Users Management</a>
 <a href="admin_requests.php" class="side-link"><i class="bi bi-clipboard-check"></i>Booking Requests</a>
 <a href="resource_usage.php" class="side-link active"><i class="bi bi-arrow-left-right"></i>Resource Usage</a>
 <div class="menu-label mt-3">ACCOUNT</div>
 <a href="profile.php" class="side-link"><i class="bi bi-person-circle"></i>My Profile</a>
 <div class="side-bottom"><a href="logout.php" class="side-link text-danger"><i class="bi bi-box-arrow-right"></i>Logout</a></div>
</aside>
<main class="main">
 <div class="page-heading">
  <button class="mobile-toggle" type="button" onclick="toggleSidebar()" aria-label="Open navigation"><i class="bi bi-list"></i></button>
  <div><h2 class="fw-bold mb-1">Resource Usage Management</h2>
  <p class="text-secondary mb-0">Record resource handover (check-out) and return (check-in) for approved bookings.</p></div>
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
<script>function toggleSidebar(){document.getElementById('sidebar').classList.toggle('show');document.getElementById('overlay').classList.toggle('show');}</script>
</body>
</html>

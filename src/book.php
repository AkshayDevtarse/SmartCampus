
<?php
session_start();

require_once 'config/db_config.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('../login.php');
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$item_id = (int)($_GET['id'] ?? $_POST['item_id'] ?? 0);
$user_id = (int)($_SESSION['user_id'] ?? 0);

$error = '';
$success = '';

if (empty($_SESSION['booking_csrf'])) {
    $_SESSION['booking_csrf'] = bin2hex(random_bytes(32));
}

$stmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
$stmt->execute([$item_id]);
$item = $stmt->fetch();

if (!$item) {
    redirect('items.php');
}

// A resource marked maintenance may still accept requests outside its scheduled dates.
$scheduleCheck = $pdo->prepare("
    SELECT COUNT(*)
    FROM resource_maintenance
    WHERE item_id = ? AND status = 'ongoing'
");
$scheduleCheck->execute([$item_id]);
$hasOngoingMaintenanceSchedule = (int)$scheduleCheck->fetchColumn() > 0;
$canShowBookingForm = $item['status'] === 'available' ||
    ($item['status'] === 'maintenance' && $hasOngoingMaintenanceSchedule);

$date = '';
$start_time = '';
$end_time = '';
$purpose = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $date = trim($_POST['booking_date'] ?? '');
    $start_time = trim($_POST['start_time'] ?? '');
    $end_time = trim($_POST['end_time'] ?? '');
    $purpose = trim($_POST['purpose'] ?? '');

    $csrf = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['booking_csrf'], $csrf)) {
        $error = "Invalid request. Please refresh the page and try again.";
     } elseif (!$canShowBookingForm) {
        $error = "This resource is currently not available for booking.";
    } elseif (
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ||
        !preg_match('/^\d{2}:\d{2}$/', $start_time) ||
        !preg_match('/^\d{2}:\d{2}$/', $end_time)
    ) {
        $error = "Please enter a valid date and time.";
    } else {

        $dateObj = DateTime::createFromFormat('!Y-m-d', $date);
        $startObj = DateTime::createFromFormat('!H:i', $start_time);
        $endObj = DateTime::createFromFormat('!H:i', $end_time);

        if (
            !$dateObj || $dateObj->format('Y-m-d') !== $date ||
            !$startObj || $startObj->format('H:i') !== $start_time ||
            !$endObj || $endObj->format('H:i') !== $end_time
        ) {
            $error = "Invalid date or time.";
        } elseif ($date < date('Y-m-d')) {
            $error = "Past dates cannot be booked.";
        } elseif ($end_time <= $start_time) {
            $error = "End time must be later than start time.";
        } elseif (strlen($purpose) < 5 || strlen($purpose) > 2000) {
            $error = "Purpose must contain between 5 and 2000 characters.";
        } else {

            try {
                $pdo->beginTransaction();

                // Lock the resource row to reduce simultaneous booking conflicts.
                $lockStmt = $pdo->prepare(
                    "SELECT status FROM items WHERE id = ? FOR UPDATE"
                );
                $lockStmt->execute([$item_id]);
                $currentItem = $lockStmt->fetch();

                if (
                    !$currentItem ||
                    !in_array($currentItem['status'], ['available', 'maintenance'], true)
                ) {
                    throw new Exception(
                        "This resource is no longer available."
                    );
                }

                if ($currentItem['status'] === 'maintenance') {
                    $scheduleLock = $pdo->prepare("
                        SELECT COUNT(*)
                        FROM resource_maintenance
                        WHERE item_id = ? AND status = 'ongoing'
                    ");
                    $scheduleLock->execute([$item_id]);

                    if ((int)$scheduleLock->fetchColumn() === 0) {
                        throw new Exception(
                            "This resource is currently unavailable for booking."
                        );
                    }
                }

                // Block bookings that fall within an ongoing maintenance period.
                $maintenanceStmt = $pdo->prepare(
                    "SELECT COUNT(*)
                     FROM resource_maintenance
                     WHERE item_id = ?
                     AND status = 'ongoing'
                     AND start_date <= ?
                     AND (end_date IS NULL OR end_date >= ?)"
                );
                $maintenanceStmt->execute([
                    $item_id,
                    $date,
                    $date
                ]);

                if ((int)$maintenanceStmt->fetchColumn() > 0) {
                    throw new Exception(
                        "This resource is scheduled for maintenance on the selected date. Please choose another date."
                    );
                }

                // Check overlapping pending and approved bookings.
                $conflictStmt = $pdo->prepare(
                    "SELECT COUNT(*)
                     FROM bookings
                     WHERE item_id = ?
                     AND booking_date = ?
                     AND status IN ('pending', 'approved')
                     AND start_time < ?
                     AND end_time > ?"
                );

                $conflictStmt->execute([
                    $item_id,
                    $date,
                    $end_time,
                    $start_time
                ]);

                $conflicts = (int)$conflictStmt->fetchColumn();

                if ($conflicts > 0) {
                    throw new Exception(
                        "This resource is already requested or booked during the selected time slot. Please choose another time."
                    );
                }

                $insertStmt = $pdo->prepare(
                    "INSERT INTO bookings
                    (user_id, item_id, booking_date, start_time, end_time, purpose, status)
                    VALUES (?, ?, ?, ?, ?, ?, 'pending')"
                );

                $insertStmt->execute([
                    $user_id,
                    $item_id,
                    $date,
                    $start_time,
                    $end_time,
                    $purpose
                ]);

                $pdo->commit();

                $_SESSION['booking_csrf'] = bin2hex(random_bytes(32));

                $success = "Booking request submitted successfully! It is waiting for administrator approval.";

                $date = '';
                $start_time = '';
                $end_time = '';
                $purpose = '';

            } catch (PDOException $ex) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $error = "Unable to submit your booking right now. Please try again.";

            } catch (Exception $ex) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $error = $ex->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Resource Booking | Smart Campus</title>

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
            padding: 35px;
        }

        .booking-card {
            background: white;
            border: 1px solid #e7eeee;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 4px 18px rgba(0,0,0,.035);
        }

        .resource-header {
            background: #e8f6f6;
            border-radius: 12px;
            padding: 20px;
        }

        .resource-icon {
            width: 55px;
            height: 55px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: white;
            border-radius: 12px;
            color: #087f8c;
            font-size: 25px;
        }

        .form-control {
            padding: 12px;
            border-radius: 9px;
        }

        .btn-teal {
            background: #087f8c;
            color: white;
            padding: 12px;
            border: none;
            border-radius: 9px;
            font-weight: 700;
        }

        .btn-teal:hover {
            background: #164e57;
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

        <a href="items.php" class="nav-link active">
            <i class="bi bi-box-seam me-2"></i> Resources
        </a>

        <a href="my_bookings.php" class="nav-link">
            <i class="bi bi-clock-history me-2"></i> My Bookings
        </a>

        <a href="profile.php" class="nav-link">
            <i class="bi bi-person-circle me-2"></i> My Profile
        </a>

        <a href="logout.php" class="nav-link">
            <i class="bi bi-box-arrow-right me-2"></i> Logout
        </a>
    </nav>

</aside>

<main class="main">

    <div class="mb-4">
        <a href="items.php" class="text-decoration-none text-secondary">
            <i class="bi bi-arrow-left"></i> Back to Resources
        </a>

        <h2 class="fw-bold mt-3 mb-1">Request Resource Booking</h2>

        <p class="text-secondary">
            Select your preferred date and time to request a resource.
        </p>
    </div>

    <div class="row justify-content-center">

        <div class="col-xl-9">

            <div class="booking-card">

                <div class="resource-header d-flex align-items-center gap-3 mb-4">

                    <div class="resource-icon">
                        <i class="bi <?php echo $item['type'] === 'lab' ? 'bi-building' : 'bi-tools'; ?>"></i>
                    </div>

                    <div>
                        <h5 class="fw-bold mb-1">
                            <?php echo e($item['name']); ?>
                        </h5>

                        <span class="badge bg-white text-dark border">
                            <?php echo e(ucfirst($item['type'])); ?>
                        </span>
                    </div>

                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-circle me-2"></i>
                        <?php echo e($error); ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="bi bi-check-circle me-2"></i>
                        <?php echo e($success); ?>
                        <div class="mt-2">
                            <a href="my_bookings.php">View My Bookings</a>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!$canShowBookingForm): ?>

                    <div class="alert alert-warning">
                        This resource is currently
                        <strong><?php echo e($item['status']); ?></strong>
                        and cannot be booked.
                    </div>

                <?php else: ?>

                    <form method="POST">

                        <input type="hidden" name="item_id"
                               value="<?php echo $item_id; ?>">

                        <input type="hidden" name="csrf_token"
                               value="<?php echo e($_SESSION['booking_csrf']); ?>">

                        <div class="mb-3">

                            <label class="form-label fw-semibold">
                                Reservation Date
                            </label>

                            <input
                                type="date"
                                name="booking_date"
                                class="form-control"
                                min="<?php echo date('Y-m-d'); ?>"
                                value="<?php echo e($date); ?>"
                                required
                            >

                        </div>

                        <div class="row g-3 mb-3">

                            <div class="col-md-6">

                                <label class="form-label fw-semibold">
                                    Start Time
                                </label>

                                <input
                                    type="time"
                                    name="start_time"
                                    class="form-control"
                                    value="<?php echo e($start_time); ?>"
                                    required
                                >

                            </div>

                            <div class="col-md-6">

                                <label class="form-label fw-semibold">
                                    End Time
                                </label>

                                <input
                                    type="time"
                                    name="end_time"
                                    class="form-control"
                                    value="<?php echo e($end_time); ?>"
                                    required
                                >

                            </div>

                        </div>

                        <div class="mb-4">

                            <label class="form-label fw-semibold">
                                Purpose of Booking
                            </label>

                            <textarea
                                name="purpose"
                                class="form-control"
                                rows="4"
                                maxlength="2000"
                                required
                                placeholder="Explain why you need this resource..."
                            ><?php echo e($purpose); ?></textarea>

                        </div>

                        <div class="alert alert-info small">
                            <i class="bi bi-info-circle me-2"></i>
                            Booking requests remain Pending until approved by the administrator.
                            Overlapping Pending and Approved bookings are not permitted.
                        </div>

                        <button type="submit" class="btn btn-teal w-100">
                            <i class="bi bi-calendar-check me-2"></i>
                            Submit Booking Request
                        </button>

                    </form>

                <?php endif; ?>

            </div>

        </div>

    </div>

</main>

</body>
</html>

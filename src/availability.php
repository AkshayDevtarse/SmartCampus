
<?php
session_start();

require_once 'config/db_config.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('../login.php');
}

if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Access denied. Admin only.');
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$selectedDate = $_GET['date'] ?? date('Y-m-d');
$selectedItem = (int)($_GET['item_id'] ?? 0);

$dateCheck = DateTime::createFromFormat('Y-m-d', $selectedDate);
if (!$dateCheck || $dateCheck->format('Y-m-d') !== $selectedDate) {
    $selectedDate = date('Y-m-d');
}

$itemsStmt = $pdo->query(
    "SELECT id, name, type, status FROM items ORDER BY name"
);
$items = $itemsStmt->fetchAll();

$sql = "SELECT b.id, b.booking_date, b.start_time, b.end_time,
               b.status AS booking_status, b.purpose,
               u.full_name, u.username,
               i.name AS item_name, i.type AS item_type
        FROM bookings b
        INNER JOIN users u ON u.id = b.user_id
        INNER JOIN items i ON i.id = b.item_id
        WHERE b.booking_date = ?
        AND b.status IN ('pending', 'approved')";

$params = [$selectedDate];

if ($selectedItem > 0) {
    $sql .= " AND b.item_id = ?";
    $params[] = $selectedItem;
}

$sql .= " ORDER BY b.start_time ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

// Find maintenance schedules that overlap the selected date.
$maintenanceSql = "
    SELECT m.id, m.item_id, m.description, m.start_date, m.end_date,
           i.name AS item_name, i.type AS item_type
    FROM resource_maintenance m
    INNER JOIN items i ON i.id = m.item_id
    WHERE m.status = 'ongoing'
      AND m.start_date <= ?
      AND (m.end_date IS NULL OR m.end_date >= ?)
";
$maintenanceParams = [$selectedDate, $selectedDate];

if ($selectedItem > 0) {
    $maintenanceSql .= " AND m.item_id = ?";
    $maintenanceParams[] = $selectedItem;
}

$maintenanceSql .= " ORDER BY i.name ASC";
$maintenanceStmt = $pdo->prepare($maintenanceSql);
$maintenanceStmt->execute($maintenanceParams);
$maintenanceSchedules = $maintenanceStmt->fetchAll();

// Build date-aware resource statuses for the selected date.
$scheduledMaintenanceIds = [];
foreach ($maintenanceSchedules as $schedule) {
    $scheduledMaintenanceIds[(int)$schedule['id']] = true;
}
$scheduledItemIds = [];
foreach ($maintenanceSchedules as $schedule) {
    // Resource IDs are fetched separately below to keep the schedule display fields minimal.
    $scheduledItemIds[(int)$schedule['item_id']] = true;
}

$ongoingItemsStmt = $pdo->query("
    SELECT DISTINCT item_id
    FROM resource_maintenance
    WHERE status = 'ongoing'
");
$ongoingMaintenanceItemIds = [];
foreach ($ongoingItemsStmt->fetchAll(PDO::FETCH_COLUMN) as $ongoingItemId) {
    $ongoingMaintenanceItemIds[(int)$ongoingItemId] = true;
}

$totalResources = count($items);
$availableResources = 0;
$maintenanceResources = 0;
$unavailableResources = 0;

foreach ($items as &$item) {
    $itemId = (int)$item['id'];
    $displayStatus = $item['status'];

    if ($item['status'] !== 'unavailable' && isset($scheduledItemIds[$itemId])) {
        $displayStatus = 'maintenance';
    } elseif (
        $item['status'] === 'maintenance' &&
        isset($ongoingMaintenanceItemIds[$itemId])
    ) {
        // The resource is scheduled, but the selected date is outside its maintenance window.
        $displayStatus = 'available';
    }

    $item['display_status'] = $displayStatus;

    if ($displayStatus === 'available') {
        $availableResources++;
    } elseif ($displayStatus === 'maintenance') {
        $maintenanceResources++;
    } else {
        $unavailableResources++;
    }
}
unset($item);

$pendingCount = 0;
$approvedCount = 0;

foreach ($bookings as $booking) {
    if ($booking['booking_status'] === 'pending') {
        $pendingCount++;
    } else {
        $approvedCount++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resource Availability | Smart Campus</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        :root {
            --teal: #087f8c;
            --dark: #164e57;
            --light: #f3f7f8;
            --muted: #718096;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            background: var(--light);
            color: #263b40;
            font-family: Arial, sans-serif;
        }

        .sidebar {
            width: 245px;
            min-height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            background: white;
            padding: 25px 16px;
            border-right: 1px solid #e5eeee;
        }

        .brand {
            color: var(--teal);
            font-size: 20px;
            font-weight: 800;
            padding: 5px 12px 28px;
        }

        .nav-link {
            display: block;
            color: #52666b;
            padding: 12px 14px;
            margin-bottom: 7px;
            border-radius: 9px;
            text-decoration: none;
            font-weight: 600;
        }

        .nav-link:hover, .nav-link.active {
            background: #e4f4f4;
            color: var(--teal);
        }

        .main {
            margin-left: 245px;
            padding: 32px;
        }

        .card-box {
            background: white;
            border: 1px solid #e8eeee;
            border-radius: 14px;
            padding: 21px;
            height: 100%;
            box-shadow: 0 3px 12px rgba(0,0,0,.025);
        }

        .stat-number {
            font-size: 28px;
            font-weight: 800;
            color: var(--dark);
        }

        .stat-label {
            color: var(--muted);
            font-size: 13px;
        }

        .filter-box {
            background: white;
            border-radius: 14px;
            padding: 22px;
            border: 1px solid #e8eeee;
        }

        .btn-teal {
            background: var(--teal);
            color: white;
            border: none;
        }

        .btn-teal:hover {
            background: var(--dark);
            color: white;
        }

        .table th {
            color: #61777c;
            font-size: 12px;
            text-transform: uppercase;
            background: #f7fafa;
            white-space: nowrap;
        }

        .table td {
            vertical-align: middle;
            padding-top: 15px;
            padding-bottom: 15px;
        }

        .status {
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
        }

        .approved { background: #d9f5e6; color: #137547; }
        .pending { background: #fff0cb; color: #946200; }
        .available { background: #d9f5e6; color: #137547; }
        .maintenance { background: #fff0cb; color: #946200; }
        .unavailable { background: #ffe1e1; color: #b42318; }

        .resource-row {
            border-bottom: 1px solid #edf1f1;
            padding: 13px 0;
        }

        .resource-row:last-child { border-bottom: none; }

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
        <a class="nav-link" href="dashboard.php">
            <i class="bi bi-grid me-2"></i> Dashboard
        </a>

        <a class="nav-link" href="items.php">
            <i class="bi bi-box-seam me-2"></i> Resources
        </a>

        <a class="nav-link active" href="availability.php">
            <i class="bi bi-calendar-check me-2"></i> Availability
        </a>

        <a class="nav-link" href="admin_requests.php">
            <i class="bi bi-clipboard-check me-2"></i> Booking Requests
        </a>

        <a class="nav-link" href="users.php">
            <i class="bi bi-people me-2"></i> Users
        </a>

        <a class="nav-link" href="logout.php">
            <i class="bi bi-box-arrow-right me-2"></i> Logout
        </a>
    </nav>
</aside>

<main class="main">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="fw-bold mb-1">Resource Availability</h2>
            <p class="text-secondary mb-0">
                Monitor resource status and daily booking schedules.
            </p>
        </div>

        <div class="text-secondary">
            <i class="bi bi-calendar3 me-1"></i>
            <?php echo e(date('d M Y', strtotime($selectedDate))); ?>
        </div>
    </div>

    <!-- Statistics -->
    <div class="row g-3 mb-4">

        <div class="col-6 col-lg-3">
            <div class="card-box">
                <div class="stat-label">Total Resources</div>
                <div class="stat-number"><?php echo $totalResources; ?></div>
                <i class="bi bi-box-seam text-secondary"></i>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card-box">
                <div class="stat-label">Available</div>
                <div class="stat-number text-success"><?php echo $availableResources; ?></div>
                <i class="bi bi-check-circle text-success"></i>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card-box">
                <div class="stat-label">Maintenance</div>
                <div class="stat-number text-warning"><?php echo $maintenanceResources; ?></div>
                <i class="bi bi-tools text-warning"></i>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card-box">
                <div class="stat-label">Unavailable</div>
                <div class="stat-number text-danger"><?php echo $unavailableResources; ?></div>
                <i class="bi bi-x-circle text-danger"></i>
            </div>
        </div>

    </div>

    <!-- Filters -->
    <div class="filter-box mb-4">
        <h5 class="fw-bold mb-3">
            <i class="bi bi-funnel me-2 text-info"></i>Check Availability
        </h5>

        <form method="GET" class="row g-3 align-items-end">

            <div class="col-md-4">
                <label class="form-label fw-semibold">Select Date</label>
                <input
                    type="date"
                    name="date"
                    class="form-control"
                    value="<?php echo e($selectedDate); ?>"
                    required
                >
            </div>

            <div class="col-md-5">
                <label class="form-label fw-semibold">Select Resource</label>
                <select name="item_id" class="form-select">
                    <option value="0">All Resources</option>

                    <?php foreach ($items as $item): ?>
                        <option
                            value="<?php echo (int)$item['id']; ?>"
                            <?php echo $selectedItem === (int)$item['id'] ? 'selected' : ''; ?>
                        >
                            <?php echo e($item['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3">
                <button type="submit" class="btn btn-teal w-100">
                    <i class="bi bi-search me-1"></i> Check
                </button>
            </div>

        </form>
    </div>

    <!-- Booking Summary -->
    <div class="row g-3 mb-4">

        <div class="col-md-6">
            <div class="card-box">
                <div class="stat-label">Pending Requests for Selected Date</div>
                <div class="stat-number text-warning"><?php echo $pendingCount; ?></div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card-box">
                <div class="stat-label">Approved Bookings for Selected Date</div>
                <div class="stat-number text-success"><?php echo $approvedCount; ?></div>
            </div>
        </div>

    </div>

    <!-- Maintenance Schedule for selected date -->
    <div class="card-box mb-4">
        <h5 class="fw-bold mb-3">
            <i class="bi bi-tools me-2 text-warning"></i>
            Maintenance on Selected Date
        </h5>

        <?php if (count($maintenanceSchedules) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Resource</th>
                            <th>Maintenance Details</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($maintenanceSchedules as $schedule): ?>
                            <tr>
                                <td>
                                    <strong><?php echo e($schedule['item_name']); ?></strong>
                                    <div class="small text-secondary"><?php echo e(ucfirst($schedule['item_type'])); ?></div>
                                </td>
                                <td><?php echo e($schedule['description']); ?></td>
                                <td><?php echo e(date('d M Y', strtotime($schedule['start_date']))); ?></td>
                                <td>
                                    <?php echo $schedule['end_date']
                                        ? e(date('d M Y', strtotime($schedule['end_date'])))
                                        : 'Until completed'; ?>
                                </td>
                                <td><span class="status maintenance">Maintenance</span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="text-secondary mb-0">
                <i class="bi bi-check-circle text-success me-1"></i>
                No maintenance scheduled for this date.
            </p>
        <?php endif; ?>
    </div>

    <!-- Booking Schedule -->
    <div class="card-box mb-4">

        <h5 class="fw-bold mb-3">
            <i class="bi bi-clock-history me-2 text-info"></i>
            Booking Schedule
        </h5>

        <div class="table-responsive">
            <table class="table table-hover align-middle">

                <thead>
                    <tr>
                        <th>Resource</th>
                        <th>Booked By</th>
                        <th>Time Slot</th>
                        <th>Purpose</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($bookings) > 0): ?>

                    <?php foreach ($bookings as $booking): ?>

                        <tr>
                            <td>
                                <strong><?php echo e($booking['item_name']); ?></strong>
                                <div class="small text-secondary">
                                    <?php echo e(ucfirst($booking['item_type'])); ?>
                                </div>
                            </td>

                            <td>
                                <?php echo e($booking['full_name']); ?>
                                <div class="small text-secondary">
                                    @<?php echo e($booking['username']); ?>
                                </div>
                            </td>

                            <td>
                                <strong>
                                    <?php echo e(date('h:i A', strtotime($booking['start_time']))); ?>
                                    -
                                    <?php echo e(date('h:i A', strtotime($booking['end_time']))); ?>
                                </strong>
                            </td>

                            <td>
                                <?php echo e($booking['purpose']); ?>
                            </td>

                            <td>
                                <span class="status <?php echo e($booking['booking_status']); ?>">
                                    <?php echo e(ucfirst($booking['booking_status'])); ?>
                                </span>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="text-center text-secondary py-5">
                            <i class="bi bi-calendar-x fs-2 d-block mb-2"></i>
                            No booking requests found for this date.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>
        </div>
    </div>

    <!-- Resource Status -->
    <div class="card-box">

        <h5 class="fw-bold mb-3">
            <i class="bi bi-list-check me-2 text-info"></i>
            Resource Status on Selected Date
        </h5>

        <?php if (count($items) > 0): ?>

            <?php foreach ($items as $item): ?>

                <div class="resource-row d-flex justify-content-between align-items-center gap-2">

                    <div>
                        <strong><?php echo e($item['name']); ?></strong>
                        <div class="small text-secondary">
                            <?php echo e(ucfirst($item['type'])); ?>
                        </div>
                    </div>

                    <span class="status <?php echo e($item['status']); ?>">
                        <?php echo e(ucfirst($item['status'])); ?>
                    </span>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <p class="text-secondary mb-0">No resources available.</p>

        <?php endif; ?>

    </div>

    <p class="text-secondary small mt-4 text-center">
        Smart Campus Resource Management System
    </p>

</main>

</body>
</html>

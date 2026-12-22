<?php
session_start();
require_once 'config/db_config.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('../login.php');
}

$user_id = (int)$_SESSION['user_id'];

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
$stmt = $pdo->prepare("SELECT b.*, i.name as item_name, i.type as item_type 
                       FROM bookings b 
                       JOIN items i ON b.item_id = i.id 
                       WHERE b.user_id = ? 
                       ORDER BY b.booking_date DESC, b.start_time DESC");
$stmt->execute([$user_id]);
$bookings = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - Lab Booking System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <?php include 'includes/style.php'; ?>
</head>
<body>
    <div class="dashboard-wrapper">
        <aside class="modern-sidebar">
            <div class="mb-4 px-3">
                <a class="navbar-brand fw-bold fs-4 d-flex align-items-center" href="dashboard.php" style="color: var(--primary-color);">
                    <i class="bi bi-lightning-charge-fill me-2"></i>
                    <span>L&E Book</span>
                </a>
            </div>

            <nav class="flex-grow-1">
                <a href="dashboard.php" class="nav-item-modern">
                    <i class="bi bi-grid-1x2-fill"></i> Dashboard
                </a>
                <a href="items.php" class="nav-item-modern">
                    <i class="bi bi-box-seam"></i> Labs & Equipment
                </a>
                <a href="my_bookings.php" class="nav-item-modern active">
                    <i class="bi bi-clock-history"></i> My History
                </a>
            </nav>

            <div class="mt-auto pt-4 border-top">
                <a href="logout.php" class="nav-item-modern text-danger">
                    <i class="bi bi-box-arrow-left"></i> Logout
                </a>
            </div>
        </aside>

        <main class="main-content">
            <header class="d-flex justify-content-between align-items-center mb-5 animate-fade-up">
                <div>
                    <h2 class="mb-1">Booking History</h2>
                    <p class="text-muted small mb-0">Review your past and current reservation requests.</p>
                </div>
            </header>

            <div class="card border-0 shadow-sm animate-scale overflow-hidden" style="border-radius: 20px;">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="px-4 py-3 text-muted small fw-bold">RESOURCE</th>
                                <th class="py-3 text-muted small fw-bold">TYPE</th>
                                <th class="py-3 text-muted small fw-bold">DATE</th>
                                <th class="py-3 text-muted small fw-bold">TIME</th>
                                <th class="py-3 text-muted small fw-bold">STATUS</th>
                                <th class="px-4 py-3 text-muted small fw-bold">REMARK</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bookings as $b): ?>
                                <tr class="align-middle">
                                    <td class="px-4 py-3">
                                        <div class="d-flex align-items-center">
                                            <div class="icon-box bg-light mb-0 me-3" style="width: 36px; height: 36px; border-radius: 8px; color: var(--primary-color);">
                                                <i class="bi <?php echo $b['item_type'] === 'lab' ? 'bi-building' : 'bi-tools'; ?>"></i>
                                            </div>
                                            <span class="fw-semibold text-dark"><?= e($b['item_name'] ?? 'Resource unavailable') ?></span>
                                        </div>
                                    </td>
                                    <td class="py-3"><span class="badge bg-light text-dark border"><?= e(ucfirst($b['item_type'] ?? 'Unknown')) ?></span></td>
                                    <td class="py-3 text-muted small"><?= e($b['booking_date']) ?></td>
                                    <td class="py-3 text-muted small"><?= e($b['start_time']) ?> - <?= e($b['end_time']) ?></td>
                                    <td class="py-3">
                                        <span class="status-<?= e($b['status']) ?> small fw-bold" style="text-transform: capitalize;">
                                            <?php echo $b['status']; ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3"><small class="text-muted"><?= e($b['admin_remark'] ?: '-') ?></small></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($bookings)): ?>
                                <tr><td colspan="6" class="text-center py-5 text-muted">No reservations found in your history.</td></tr>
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

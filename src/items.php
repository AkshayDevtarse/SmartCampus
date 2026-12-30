
<?php
session_start();
require_once 'config/db_config.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('../login.php');
}

$role = $_SESSION['role'] ?? 'student';
$isAdmin = ($role === 'admin');

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function goBack() {
    header('Location: items.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = $_SESSION['flash_message'] ?? '';
$messageType = $_SESSION['flash_type'] ?? 'success';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

function flashRedirect($message, $type = 'success') {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
    goBack();
}

// ADMIN CRUD OPERATIONS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!$isAdmin) {
        http_response_code(403);
        exit('Access denied.');
    }

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        flashRedirect('Invalid request. Please try again.', 'danger');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'update') {

        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $type = $_POST['type'] ?? '';
        $description = trim($_POST['description'] ?? '');
        $imageUrl = trim($_POST['image_url'] ?? '');
        $status = $_POST['status'] ?? 'available';

        if ($name === '' || !in_array($type, ['lab', 'equipment'], true)) {
            flashRedirect('Please enter a valid resource name and type.', 'danger');
        }

        if (!in_array($status, ['available', 'maintenance', 'unavailable'], true)) {
            flashRedirect('Invalid resource status.', 'danger');
        }

        if (strlen($name) > 100 || strlen($imageUrl) > 255) {
            flashRedirect('Name or image URL is too long.', 'danger');
        }

        if ($imageUrl !== '' && !filter_var($imageUrl, FILTER_VALIDATE_URL)) {
            flashRedirect('Please enter a valid image URL.', 'danger');
        }

        if ($action === 'add') {
            $stmt = $pdo->prepare("
                INSERT INTO items (name, type, description, image_url, status)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$name, $type, $description, $imageUrl ?: null, $status]);

            flashRedirect('Resource added successfully!');
        }

        if ($id <= 0) {
            flashRedirect('Invalid resource ID.', 'danger');
        }

        $stmt = $pdo->prepare("
            UPDATE items
            SET name = ?, type = ?, description = ?, image_url = ?, status = ?
            WHERE id = ?
        ");
        $stmt->execute([$name, $type, $description, $imageUrl ?: null, $status, $id]);

        flashRedirect('Resource updated successfully!');
    }

    if ($action === 'delete') {

        $id = (int)($_POST['id'] ?? 0);

        if ($id <= 0) {
            flashRedirect('Invalid resource ID.', 'danger');
        }

        // Preserve booking history: do not delete a resource with bookings.
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE item_id = ?");
        $stmt->execute([$id]);
        $bookingCount = (int)$stmt->fetchColumn();

        if ($bookingCount > 0) {
            flashRedirect(
                'This resource has booking history. Mark it Unavailable instead of deleting it.',
                'warning'
            );
        }

        $stmt = $pdo->prepare("DELETE FROM items WHERE id = ?");
        $stmt->execute([$id]);

        flashRedirect('Resource deleted successfully!');
    }
}

// EDIT RECORD
$editItem = null;

if ($isAdmin && isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];

    $stmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
    $stmt->execute([$editId]);
    $editItem = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$editItem) {
        flashRedirect('Resource not found.', 'danger');
    }
}

// SEARCH AND FILTER
$search = trim($_GET['search'] ?? '');
$typeFilter = $_GET['type'] ?? 'all';
$statusFilter = $_GET['status'] ?? 'all';

$sql = "SELECT * FROM items WHERE 1=1";
$params = [];

if (!$isAdmin) {
    $sql .= " AND (status = 'available' OR (status = 'maintenance' AND EXISTS (
        SELECT 1 FROM resource_maintenance m WHERE m.item_id = items.id AND m.status = 'ongoing'
    )))";
}

if ($search !== '') {
    $sql .= " AND (name LIKE ? OR description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (in_array($typeFilter, ['lab', 'equipment'], true)) {
    $sql .= " AND type = ?";
    $params[] = $typeFilter;
}

if ($isAdmin && in_array($statusFilter, ['available', 'maintenance', 'unavailable'], true)) {
    $sql .= " AND status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ADMIN STATISTICS
if ($isAdmin) {
    $totalResources = (int)$pdo->query("SELECT COUNT(*) FROM items")->fetchColumn();
    $availableResources = (int)$pdo->query("SELECT COUNT(*) FROM items WHERE status='available'")->fetchColumn();
    $maintenanceResources = (int)$pdo->query("SELECT COUNT(*) FROM items WHERE status='maintenance'")->fetchColumn();
    $unavailableResources = (int)$pdo->query("SELECT COUNT(*) FROM items WHERE status='unavailable'")->fetchColumn();
}

$displayName = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'User';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Resource Management | Smart Campus</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<style>
:root {
    --teal:#087e83;
    --light:#e8f5f4;
    --bg:#f5f8fa;
    --border:#e9eef2;
}

body {
    margin:0;
    background:var(--bg);
    color:#263746;
    font-family:Arial,sans-serif;
}

.sidebar {
    position:fixed;
    left:0;
    top:0;
    width:245px;
    height:100vh;
    background:white;
    border-right:1px solid var(--border);
    padding:25px 17px;
}

.brand {
    color:var(--teal);
    font-size:19px;
    font-weight:800;
    margin-bottom:35px;
}

.side-link {
    display:block;
    text-decoration:none;
    color:#687987;
    padding:12px;
    border-radius:9px;
    margin:5px 0;
    font-size:13px;
    font-weight:600;
}

.side-link:hover,.side-link.active {
    background:var(--light);
    color:var(--teal);
}

.main {
    margin-left:245px;
    padding:30px;
}

.panel {
    background:white;
    border:1px solid var(--border);
    border-radius:14px;
    padding:21px;
    margin-bottom:20px;
}

.stat-card {
    background:white;
    border:1px solid var(--border);
    border-radius:13px;
    padding:19px;
    height:100%;
}

.stat-number {
    color:var(--teal);
    font-size:27px;
    font-weight:800;
}

.stat-label {
    color:#82909d;
    font-size:12px;
}

.resource-icon {
    width:45px;
    height:45px;
    display:grid;
    place-items:center;
    border-radius:12px;
    background:var(--light);
    color:var(--teal);
    font-size:21px;
}

.resource-card {
    background:white;
    border:1px solid var(--border);
    border-radius:14px;
    padding:20px;
    height:100%;
    transition:.2s;
}

.resource-card:hover {
    transform:translateY(-3px);
    box-shadow:0 8px 20px rgba(0,0,0,.06);
}

.status-badge {
    padding:6px 10px;
    border-radius:20px;
    font-size:10px;
    font-weight:700;
    text-transform:capitalize;
}

.available {background:#e2f6ec;color:#16834d}
.maintenance {background:#fff4dc;color:#a56b00}
.unavailable {background:#ffe8e8;color:#c23c3c}

.btn-teal {
    background:var(--teal);
    color:white;
    border:0;
}

.btn-teal:hover {
    background:#06666a;
    color:white;
}

@media(max-width:800px) {
    .sidebar {
        position:static;
        width:100%;
        height:auto;
    }
    .main {
        margin:0;
        padding:16px;
    }
}
</style>
</head>

<body>

<aside class="sidebar">

    <div class="brand">
        <i class="bi bi-mortarboard-fill"></i> SMART CAMPUS
    </div>

    <a href="dashboard.php" class="side-link">
        <i class="bi bi-grid me-2"></i> Dashboard
    </a>

    <?php if ($isAdmin): ?>
    <a href="users.php" class="side-link">
        <i class="bi bi-people me-2"></i> Users Management
    </a>
    <?php endif; ?>

    <a href="items.php" class="side-link active">
        <i class="bi bi-building me-2"></i> Resource Management
    </a>

    <?php if ($isAdmin): ?>
    <a href="admin_requests.php" class="side-link">
        <i class="bi bi-calendar-check me-2"></i> Booking Approvals
    </a>
    <?php else: ?>
    <a href="my_bookings.php" class="side-link">
        <i class="bi bi-clock-history me-2"></i> My Bookings
    </a>
    <?php endif; ?>

    <a href="profile.php" class="side-link">
        <i class="bi bi-person-circle me-2"></i> My Profile
    </a>

    <hr>

    <a href="logout.php" class="side-link text-danger">
        <i class="bi bi-box-arrow-right me-2"></i> Logout
    </a>

</aside>

<main class="main">

    <header class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h3 class="fw-bold mb-1">
                <?= $isAdmin ? 'Resource Management' : 'Campus Resources' ?>
            </h3>
            <div class="text-muted small">
                Manage and explore campus laboratories and equipment.
            </div>
        </div>

        <div class="text-end">
            <div class="fw-bold"><?= h($displayName) ?></div>
            <div class="text-muted small"><?= h(ucfirst($role)) ?></div>
        </div>
    </header>

    <?php if ($message): ?>
    <div class="alert alert-<?= h($messageType) ?> alert-dismissible fade show">
        <?= h($message) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <?php if ($isAdmin): ?>

    <!-- STATISTICS -->
    <div class="row g-3 mb-4">

        <div class="col-6 col-lg-3">
            <div class="stat-card">
                <div class="stat-label">Total Resources</div>
                <div class="stat-number"><?= $totalResources ?></div>
                <i class="bi bi-building text-muted"></i>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="stat-card">
                <div class="stat-label">Available</div>
                <div class="stat-number text-success"><?= $availableResources ?></div>
                <i class="bi bi-check-circle text-success"></i>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="stat-card">
                <div class="stat-label">Maintenance</div>
                <div class="stat-number text-warning"><?= $maintenanceResources ?></div>
                <i class="bi bi-tools text-warning"></i>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="stat-card">
                <div class="stat-label">Unavailable</div>
                <div class="stat-number text-danger"><?= $unavailableResources ?></div>
                <i class="bi bi-x-circle text-danger"></i>
            </div>
        </div>

    </div>

    <!-- ADD / EDIT FORM -->
    <div class="panel">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h5 class="fw-bold mb-1">
                    <?= $editItem ? 'Edit Resource' : 'Add New Resource' ?>
                </h5>
                <div class="text-muted small">Enter resource details below.</div>
            </div>

            <?php if ($editItem): ?>
            <a href="items.php" class="btn btn-outline-secondary btn-sm">Cancel Edit</a>
            <?php endif; ?>
        </div>

        <form method="POST" action="items.php" class="row g-3">

            <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="action" value="<?= $editItem ? 'update' : 'add' ?>">

            <?php if ($editItem): ?>
            <input type="hidden" name="id" value="<?= (int)$editItem['id'] ?>">
            <?php endif; ?>

            <div class="col-md-6">
                <label class="form-label small fw-bold">Resource Name *</label>
                <input type="text" name="name" class="form-control"
                    maxlength="100" required
                    placeholder="Example: Computer Lab 02"
                    value="<?= h($editItem['name'] ?? '') ?>">
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-bold">Resource Type *</label>
                <select name="type" class="form-select" required>
                    <option value="lab" <?= ($editItem['type'] ?? '')==='lab'?'selected':'' ?>>Laboratory</option>
                    <option value="equipment" <?= ($editItem['type'] ?? '')==='equipment'?'selected':'' ?>>Equipment</option>
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-bold">Status</label>
                <select name="status" class="form-select">
                    <option value="available" <?= ($editItem['status'] ?? 'available')==='available'?'selected':'' ?>>Available</option>
                    <option value="maintenance" <?= ($editItem['status'] ?? '')==='maintenance'?'selected':'' ?>>Maintenance</option>
                    <option value="unavailable" <?= ($editItem['status'] ?? '')==='unavailable'?'selected':'' ?>>Unavailable</option>
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label small fw-bold">Description</label>
                <textarea name="description" class="form-control" rows="2"
                    placeholder="Enter resource description"><?= h($editItem['description'] ?? '') ?></textarea>
            </div>

            <div class="col-md-6">
                <label class="form-label small fw-bold">Image URL (Optional)</label>
                <input type="url" name="image_url" class="form-control"
                    placeholder="https://example.com/image.jpg"
                    value="<?= h($editItem['image_url'] ?? '') ?>">
            </div>

            <div class="col-12">
                <button type="submit" class="btn btn-teal px-4">
                    <i class="bi bi-<?= $editItem ? 'save' : 'plus-circle' ?> me-1"></i>
                    <?= $editItem ? 'Update Resource' : 'Add Resource' ?>
                </button>
            </div>

        </form>
    </div>

    <?php endif; ?>

    <!-- SEARCH AND FILTER -->
    <div class="panel">

        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <div>
                <h5 class="fw-bold mb-1">Resource Catalogue</h5>
                <div class="text-muted small">Search and manage campus resources.</div>
            </div>
            <span class="badge bg-light text-dark"><?= count($items) ?> Resources</span>
        </div>

        <form method="GET" class="row g-2 mb-4">

            <div class="col-md-5">
                <input type="search" name="search" class="form-control"
                    placeholder="Search resource name or description..."
                    value="<?= h($search) ?>">
            </div>

            <div class="col-md-3">
                <select name="type" class="form-select">
                    <option value="all">All Types</option>
                    <option value="lab" <?= $typeFilter==='lab'?'selected':'' ?>>Laboratories</option>
                    <option value="equipment" <?= $typeFilter==='equipment'?'selected':'' ?>>Equipment</option>
                </select>
            </div>

            <?php if ($isAdmin): ?>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="all">All Status</option>
                    <option value="available" <?= $statusFilter==='available'?'selected':'' ?>>Available</option>
                    <option value="maintenance" <?= $statusFilter==='maintenance'?'selected':'' ?>>Maintenance</option>
                    <option value="unavailable" <?= $statusFilter==='unavailable'?'selected':'' ?>>Unavailable</option>
                </select>
            </div>
            <?php endif; ?>

            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-teal flex-grow-1">Filter</button>
                <a href="items.php" class="btn btn-outline-secondary">Reset</a>
            </div>

        </form>

        <!-- RESOURCE CARDS -->
        <div class="row g-3">

            <?php foreach ($items as $item): ?>

            <div class="col-md-6 col-xl-4">

                <div class="resource-card">

                    <div class="d-flex justify-content-between mb-3">

                        <div class="resource-icon">
                            <i class="bi <?= $item['type']==='lab'?'bi-building':'bi-tools' ?>"></i>
                        </div>

                        <span class="status-badge <?= h($item['status']) ?>">
                            <?= h($item['status']) ?>
                        </span>

                    </div>

                    <div class="small text-muted mb-1"><?= h(ucfirst($item['type'])) ?></div>

                    <h5 class="fw-bold"><?= h($item['name']) ?></h5>

                    <p class="text-muted small" style="min-height:45px">
                        <?= h($item['description'] ?: 'No description available.') ?>
                    </p>

                    <?php if (!empty($item['image_url'])): ?>
                    <a href="<?= h($item['image_url']) ?>" target="_blank" rel="noopener noreferrer"
                       class="small text-decoration-none">View Resource Image</a>
                    <?php endif; ?>

                    <hr>

                    <?php if ($isAdmin): ?>

                    <div class="d-flex gap-2">

                        <a href="items.php?edit=<?= (int)$item['id'] ?>"
                           class="btn btn-sm btn-outline-primary flex-grow-1">
                            <i class="bi bi-pencil-square"></i> Edit
                        </a>

                        <form method="POST" action="items.php"
                            onsubmit="return confirm('Are you sure you want to delete this resource?');">

                            <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">

                            <button class="btn btn-sm btn-outline-danger">
                                <i class="bi bi-trash"></i> Delete
                            </button>

                        </form>

                    </div>

                    <?php else: ?>

                    <a href="book.php?id=<?= (int)$item['id'] ?>"
                       class="btn btn-teal w-100">
                        <?= $item['status'] === 'maintenance' ? 'Book Outside Maintenance' : 'Book Now' ?> <i class="bi bi-arrow-right ms-1"></i>
                    </a>

                    <?php endif; ?>

                </div>

            </div>

            <?php endforeach; ?>

            <?php if (empty($items)): ?>
            <div class="col-12 text-center py-5">
                <i class="bi bi-inbox fs-1 text-muted"></i>
                <p class="text-muted mt-2">No resources found.</p>
            </div>
            <?php endif; ?>

        </div>

    </div>

    <footer class="text-center text-muted small py-3">
        Smart Campus Resource Management System &copy; <?= date('Y') ?>
    </footer>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>

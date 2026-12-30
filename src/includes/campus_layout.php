<?php
// Shared layout for the new campus tools. Include after authentication.
function campus_escape($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function campus_header($title) {
    $role = $_SESSION['role'] ?? 'student';
    $links = [
        ['dashboard.php','Dashboard'], ['items.php','Resources'],
        ['booking_calendar.php','Booking Calendar'], ['notifications.php','Notifications'],
        ['complaints.php','Feedback & Complaints'], ['fines.php','Resource Fines']
    ];
    if ($role === 'admin') {
        $links[] = ['admin_requests.php','Booking Requests'];
        $links[] = ['maintenance.php','Maintenance'];
        $links[] = ['resource_usage.php','Resource Usage'];
        $links[] = ['reports.php','Reports'];
        $links[] = ['users.php','Users'];
        $links[] = ['resource_qr.php','QR Labels'];
        $links[] = ['analytics.php','Advanced Analytics'];
    } else { $links[] = ['my_bookings.php','My Bookings']; }
    $links[] = ['profile.php','Profile'];
    $current = basename($_SERVER['PHP_SELF']);
    ?>
<!doctype html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= campus_escape($title) ?> | Smart Campus</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<style>body{font-family:system-ui,sans-serif} .campus-nav a{display:block;padding:.65rem .85rem;border-radius:.7rem;color:#475569;text-decoration:none}.campus-nav a:hover,.campus-nav a.active{background:#ccfbf1;color:#115e59}.campus-nav{display:flex;flex-direction:column;gap:.2rem}@media(max-width:767px){.campus-nav{display:none}.campus-nav.open{display:flex}}</style>
</head><body class="bg-slate-50 text-slate-800">
<div class="min-h-screen md:flex">
<aside class="bg-white border-b md:border-r md:border-b-0 border-slate-200 md:w-64 p-4 shrink-0">
<div class="flex items-center justify-between mb-4"><a href="dashboard.php" class="font-bold text-teal-700 text-xl no-underline"><i class="bi bi-mortarboard-fill"></i> Smart Campus</a>
<button type="button" class="md:hidden border rounded-lg px-3 py-2" onclick="document.getElementById('campusNav').classList.toggle('open')" aria-label="Toggle navigation"><i class="bi bi-list"></i></button></div>
<nav class="campus-nav" id="campusNav">
<?php foreach ($links as [$url,$label]): ?>
<a class="<?= $current === $url ? 'active' : '' ?>" href="<?= campus_escape($url) ?>"><?= campus_escape($label) ?></a>
<?php endforeach; ?>
<a href="logout.php">Logout</a></nav></aside>
<main class="flex-1 min-w-0 p-4 md:p-8"><header class="mb-6"><p class="text-xs uppercase tracking-widest text-teal-700 font-semibold">Campus workspace</p><h1 class="text-2xl md:text-3xl font-bold"><?= campus_escape($title) ?></h1></header>
<?php
}
function campus_footer() { echo '</main></div></body></html>'; }

<?php
session_start();
require_once 'config/db_config.php';
require_once 'includes/functions.php';
require_once 'includes/campus_layout.php';
if (!isLoggedIn()) redirect('../login.php');
$admin = ($_SESSION['role'] ?? '') === 'admin';
$month = $_GET['month'] ?? date('Y-m');
if (!is_string($month) || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) $month = date('Y-m');
$first = new DateTimeImmutable($month . '-01');
$next = $first->modify('+1 month');
$sql = "SELECT b.id,b.booking_date,b.start_time,b.end_time,b.status,i.name AS item_name FROM bookings b LEFT JOIN items i ON i.id=b.item_id WHERE b.booking_date >= ? AND b.booking_date < ?";
$args = [$first->format('Y-m-d'),$next->format('Y-m-d')];
if (!$admin) { $sql .= " AND b.user_id=?"; $args[] = (int)$_SESSION['user_id']; }
$sql .= " ORDER BY b.booking_date,b.start_time";
$stmt=$pdo->prepare($sql); $stmt->execute($args); $events=[];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) $events[$row['booking_date']][]=$row;
campus_header('Booking Calendar');
?>
<div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
<div class="flex flex-wrap items-center justify-between gap-3 mb-4">
<a class="text-teal-700 font-semibold" href="?month=<?= $first->modify('-1 month')->format('Y-m') ?>">← Previous</a>
<h2 class="text-xl font-bold"><?= campus_escape($first->format('F Y')) ?></h2>
<a class="text-teal-700 font-semibold" href="?month=<?= $next->format('Y-m') ?>">Next →</a>
</div>
<div class="grid grid-cols-7 gap-1">
<?php foreach (['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $day): ?>
<div class="text-center text-xs font-semibold text-slate-500 py-2"><?= $day ?></div>
<?php endforeach; ?>
<?php for ($i=1;$i<(int)$first->format('N');$i++): ?><div></div><?php endfor; ?>
<?php for ($d=1;$d<=(int)$first->format('t');$d++): $date=$month.'-'.str_pad((string)$d,2,'0',STR_PAD_LEFT); ?>
<div class="min-h-20 md:min-h-28 border rounded-lg p-1 md:p-2 <?= $date===date('Y-m-d')?'bg-teal-50 border-teal-400':'bg-slate-50 border-slate-200' ?>">
<div class="text-xs font-bold"><?= $d ?></div>
<?php foreach ($events[$date] ?? [] as $event): ?>
<div class="mt-1 rounded bg-teal-100 text-teal-900 p-1 text-xs break-words">
<?= campus_escape($event['item_name'] ?? 'Resource') ?><br>
<?= campus_escape(substr($event['start_time'],0,5)) ?> · <?= campus_escape($event['status']) ?>
</div>
<?php endforeach; ?>
</div>
<?php endfor; ?>
</div></div>
<?php campus_footer(); ?>

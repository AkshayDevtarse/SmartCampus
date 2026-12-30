<?php
session_start();
require_once 'config/db_config.php';
require_once 'includes/functions.php';
require_once 'includes/campus_layout.php';
if (!isLoggedIn()) redirect('../login.php');
if (($_SESSION['role'] ?? '')!=='admin') redirect('dashboard.php');
$monthly=$pdo->query("SELECT DATE_FORMAT(booking_date,'%Y-%m') AS label,COUNT(*) AS total FROM bookings WHERE booking_date >= DATE_SUB(CURDATE(),INTERVAL 12 MONTH) GROUP BY label ORDER BY label")->fetchAll(PDO::FETCH_ASSOC);
$resources=$pdo->query("SELECT i.name,COUNT(b.id) AS total FROM items i LEFT JOIN bookings b ON b.item_id=i.id GROUP BY i.id,i.name ORDER BY total DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
$roles=$pdo->query("SELECT u.role,COUNT(b.id) AS total FROM users u LEFT JOIN bookings b ON b.user_id=u.id GROUP BY u.role")->fetchAll(PDO::FETCH_ASSOC);
$maintenance=$pdo->query("SELECT status,COUNT(*) AS total FROM resource_maintenance GROUP BY status")->fetchAll(PDO::FETCH_ASSOC);
campus_header('Advanced Analytics');
?>
<div class="grid lg:grid-cols-2 gap-5">
<?php foreach ([['Monthly bookings',$monthly,'label'],['Most booked resources',$resources,'name'],['Bookings by role',$roles,'role'],['Maintenance status',$maintenance,'status']] as [$title,$rows,$field]): ?>
<section class="bg-white rounded-2xl border p-5 shadow-sm">
<h2 class="text-lg font-bold mb-4"><?= campus_escape($title) ?></h2>
<?php $max=max(array_merge([1],array_map('intval',array_column($rows,'total')))); ?>
<?php if (!$rows): ?><p class="text-slate-500">No data available.</p><?php endif; ?>
<?php foreach ($rows as $r): ?>
<div class="mb-3"><div class="flex justify-between gap-2 text-sm"><span><?= campus_escape($r[$field]) ?></span><strong><?= (int)$r['total'] ?></strong></div>
<div class="h-2 bg-slate-100 rounded-full mt-1"><div class="h-2 bg-teal-600 rounded-full" style="width:<?= round(100*(int)$r['total']/$max) ?>%"></div></div></div>
<?php endforeach; ?></section>
<?php endforeach; ?>
</div>
<?php campus_footer(); ?>

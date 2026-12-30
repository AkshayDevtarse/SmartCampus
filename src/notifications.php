<?php
session_start();
require_once 'config/db_config.php';
require_once 'includes/functions.php';
require_once 'includes/campus_layout.php';
if (!isLoggedIn()) redirect('../login.php');
$uid=(int)$_SESSION['user_id'];
$admin=($_SESSION['role'] ?? '')==='admin';
$sql="SELECT b.id,b.status,b.booking_date,b.start_time,i.name AS item_name FROM bookings b LEFT JOIN items i ON i.id=b.item_id";
$args=[];
if (!$admin) { $sql.=" WHERE b.user_id=?"; $args[]=$uid; }
$sql.=" ORDER BY b.created_at DESC LIMIT 100";
$stmt=$pdo->prepare($sql); $stmt->execute($args); $events=[];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $b) {
    if ($admin && $b['status']!=='pending') continue;
    $key='booking:'.$b['id'].':'.$b['status'];
    $events[$key]=['title'=>$admin?'Booking awaiting approval':'Booking '.ucfirst($b['status']), 'detail'=>($b['item_name'] ?? 'Resource').' · '.$b['booking_date'].' '.substr($b['start_time'],0,5), 'url'=>$admin?'admin_requests.php':'my_bookings.php'];
    if (!$admin && $b['status']==='approved' && $b['booking_date']===date('Y-m-d')) {
        $events['reminder:'.$b['id'].':'.date('Y-m-d')]=['title'=>'Booking today','detail'=>($b['item_name'] ?? 'Resource').' · '.substr($b['start_time'],0,5),'url'=>'my_bookings.php'];
    }
}
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $key=$_POST['event'] ?? '';
    if (is_string($key) && isset($events[$key])) {
        $stmt=$pdo->prepare("INSERT IGNORE INTO notification_reads (user_id,event_key) VALUES (?,?)");
        $stmt->execute([$uid,$key]);
    }
    redirect('notifications.php');
}
$stmt=$pdo->prepare("SELECT event_key FROM notification_reads WHERE user_id=?"); $stmt->execute([$uid]);
$read=array_flip($stmt->fetchAll(PDO::FETCH_COLUMN));
campus_header('Notifications');
?>
<p class="text-slate-600 mb-4">Recent booking updates and today's reminders.</p>
<div class="space-y-3">
<?php if (!$events): ?><div class="bg-white rounded-xl border p-5">No notifications yet.</div><?php endif; ?>
<?php foreach ($events as $key=>$event): ?>
<article class="bg-white border border-slate-200 rounded-xl p-4 shadow-sm">
<div class="flex flex-wrap items-center justify-between gap-2">
<h2 class="font-bold"><?= campus_escape($event['title']) ?></h2>
<span class="text-xs rounded-full px-3 py-1 <?= isset($read[$key])?'bg-slate-100 text-slate-600':'bg-teal-100 text-teal-800' ?>"><?= isset($read[$key])?'Read':'Unread' ?></span>
</div>
<p class="text-sm text-slate-600 my-2"><?= campus_escape($event['detail']) ?></p>
<div class="flex items-center gap-4">
<a class="text-teal-700 font-semibold text-sm" href="<?= campus_escape($event['url']) ?>">View bookings</a>
<?php if (!isset($read[$key])): ?>
<form method="post"><input type="hidden" name="event" value="<?= campus_escape($key) ?>"><button class="text-sm border rounded-lg px-3 py-1" type="submit">Mark read</button></form>
<?php endif; ?>
</div></article>
<?php endforeach; ?>
</div>
<?php campus_footer(); ?>

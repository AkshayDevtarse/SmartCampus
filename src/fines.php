<?php
session_start();
require_once 'config/db_config.php';
require_once 'includes/functions.php';
require_once 'includes/campus_layout.php';
if (!isLoggedIn()) redirect('../login.php');
$uid=(int)$_SESSION['user_id']; $admin=($_SESSION['role'] ?? '')==='admin'; $error='';
if ($_SERVER['REQUEST_METHOD']==='POST' && $admin) {
    $action=$_POST['action'] ?? '';
    if ($action==='assess') {
        $bid=(int)($_POST['booking_id'] ?? 0);
        $amount=$_POST['amount'] ?? ''; $reason=trim($_POST['reason'] ?? '');
        if (is_numeric($amount) && (float)$amount>0 && (float)$amount<=99999999 && $reason!=='' && strlen($reason)<=255) {
            $stmt=$pdo->prepare("INSERT INTO resource_fines (booking_id,amount,reason) SELECT b.id,?,? FROM bookings b JOIN resource_usage u ON u.booking_id=b.id WHERE b.id=? AND u.checked_in_at IS NOT NULL AND NOT EXISTS (SELECT 1 FROM resource_fines f WHERE f.booking_id=b.id)");
            $stmt->execute([$amount,$reason,$bid]);
            redirect('fines.php');
        }
        $error='Enter a valid amount and reason.';
    } elseif ($action==='status') {
        $status=$_POST['status'] ?? '';
        if (in_array($status,['paid','waived','pending'],true)) {
            $stmt=$pdo->prepare("UPDATE resource_fines SET status=? WHERE id=?");
            $stmt->execute([$status,(int)($_POST['id'] ?? 0)]); redirect('fines.php');
        }
    }
}
$sql="SELECT f.*,b.user_id,u.full_name,i.name AS item_name FROM resource_fines f JOIN bookings b ON b.id=f.booking_id JOIN users u ON u.id=b.user_id JOIN items i ON i.id=b.item_id";
$args=[]; if (!$admin) { $sql.=" WHERE b.user_id=?"; $args[]=$uid; }
$sql.=" ORDER BY f.created_at DESC";
$stmt=$pdo->prepare($sql); $stmt->execute($args); $rows=$stmt->fetchAll(PDO::FETCH_ASSOC);
$eligible=[];
if ($admin) $eligible=$pdo->query("SELECT b.id,b.booking_date,u.full_name,i.name AS item_name FROM bookings b JOIN resource_usage r ON r.booking_id=b.id JOIN users u ON u.id=b.user_id JOIN items i ON i.id=b.item_id LEFT JOIN resource_fines f ON f.booking_id=b.id WHERE r.checked_in_at IS NOT NULL AND f.id IS NULL ORDER BY b.id DESC")->fetchAll(PDO::FETCH_ASSOC);
campus_header('Return & Fine Management');
?>
<p class="text-slate-600 mb-4">Record fines for returned resources. Amounts are set by the administrator; payment is recorded manually.</p>
<?php if ($error): ?><p class="text-red-700"><?= campus_escape($error) ?></p><?php endif; ?>
<?php if ($admin && $eligible): ?>
<form method="post" class="bg-white border rounded-2xl p-5 space-y-3 mb-5">
<h2 class="font-bold text-lg">Assess a fine</h2><input type="hidden" name="action" value="assess">
<label class="block">Returned booking<select name="booking_id" class="block w-full border rounded p-2" required><?php foreach ($eligible as $e): ?><option value="<?= (int)$e['id'] ?>">#<?= (int)$e['id'] ?> · <?= campus_escape($e['full_name'].' / '.$e['item_name'].' / '.$e['booking_date']) ?></option><?php endforeach; ?></select></label>
<label class="block">Amount (INR)<input name="amount" type="number" min="0.01" max="99999999" step="0.01" required class="block w-full border rounded p-2"></label>
<label class="block">Reason<input name="reason" maxlength="255" required class="block w-full border rounded p-2"></label>
<button class="bg-teal-700 text-white rounded px-4 py-2">Record fine</button></form>
<?php endif; ?>
<div class="space-y-3">
<?php if (!$rows): ?><p>No fines recorded.</p><?php endif; ?>
<?php foreach ($rows as $r): ?>
<article class="bg-white border rounded-xl p-4"><h2 class="font-bold">#<?= (int)$r['booking_id'] ?> · INR <?= campus_escape(number_format((float)$r['amount'],2)) ?></h2>
<p><?= campus_escape($r['full_name'].' · '.$r['item_name']) ?></p><p><?= campus_escape($r['reason']) ?> · <?= campus_escape($r['status']) ?></p>
<?php if ($admin): ?><form method="post" class="flex gap-2 mt-2"><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><select name="status" class="border rounded p-2"><?php foreach (['pending','paid','waived'] as $s): ?><option <?= $s===$r['status']?'selected':'' ?>><?= $s ?></option><?php endforeach; ?></select><button class="border rounded px-3">Update</button></form><?php endif; ?>
</article><?php endforeach; ?></div>
<?php campus_footer(); ?>

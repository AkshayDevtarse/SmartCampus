<?php
session_start();
require_once 'config/db_config.php';
require_once 'includes/functions.php';
require_once 'includes/campus_layout.php';
if (!isLoggedIn()) redirect('../login.php');
$uid=(int)$_SESSION['user_id']; $admin=($_SESSION['role'] ?? '')==='admin';
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if ($admin && isset($_POST['update_id'])) {
        $status=$_POST['status'] ?? '';
        if (in_array($status,['open','in_progress','resolved'],true)) {
            $stmt=$pdo->prepare("UPDATE campus_complaints SET status=?,admin_reply=? WHERE id=?");
            $stmt->execute([$status,substr(trim($_POST['reply'] ?? ''),0,4000),(int)$_POST['update_id']]);
            redirect('complaints.php');
        }
        $error='Select a valid status.';
    } elseif (!$admin && isset($_POST['subject'])) {
        $subject=trim($_POST['subject']); $description=trim($_POST['description'] ?? '');
        if ($subject!=='' && strlen($subject)<=180 && $description!=='' && strlen($description)<=4000) {
            $item=(int)($_POST['item_id'] ?? 0);
            $stmt=$pdo->prepare("INSERT INTO campus_complaints (user_id,item_id,subject,description) VALUES (?,?,?,?)");
            $stmt->execute([$uid,$item>0?$item:null,$subject,$description]);
            redirect('complaints.php');
        }
        $error='Enter a subject and description within the allowed length.';
    }
}
$items=$pdo->query("SELECT id,name FROM items ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$sql="SELECT c.*,u.full_name,i.name AS item_name FROM campus_complaints c LEFT JOIN users u ON u.id=c.user_id LEFT JOIN items i ON i.id=c.item_id";
$args=[]; if (!$admin) { $sql.=" WHERE c.user_id=?"; $args[]=$uid; }
$sql.=" ORDER BY c.created_at DESC,c.id DESC";
$stmt=$pdo->prepare($sql); $stmt->execute($args); $rows=$stmt->fetchAll(PDO::FETCH_ASSOC);
campus_header('Feedback & Complaints');
?>
<?php if ($error): ?><p class="text-red-700 mb-4"><?= campus_escape($error) ?></p><?php endif; ?>
<?php if (!$admin): ?>
<form method="post" class="bg-white border rounded-2xl p-5 mb-6 space-y-3">
<h2 class="text-lg font-bold">Submit a complaint or feedback</h2>
<label class="block">Resource (optional)<select name="item_id" class="block w-full border rounded-lg p-2"><option value="">General feedback</option><?php foreach ($items as $i): ?><option value="<?= (int)$i['id'] ?>"><?= campus_escape($i['name']) ?></option><?php endforeach; ?></select></label>
<label class="block">Subject<input required maxlength="180" name="subject" class="block w-full border rounded-lg p-2"></label>
<label class="block">Description<textarea required maxlength="4000" name="description" rows="3" class="block w-full border rounded-lg p-2"></textarea></label>
<button class="bg-teal-700 text-white rounded-lg px-4 py-2">Submit</button>
</form>
<?php endif; ?>
<div class="space-y-3">
<?php if (!$rows): ?><p>No complaints or feedback yet.</p><?php endif; ?>
<?php foreach ($rows as $r): ?>
<article class="bg-white border rounded-2xl p-5">
<div class="flex flex-wrap justify-between gap-2"><h2 class="font-bold"><?= campus_escape($r['subject']) ?></h2><span class="text-sm text-teal-700"><?= campus_escape($r['status']) ?></span></div>
<p class="text-sm text-slate-500"><?= campus_escape($r['item_name'] ?? 'General') ?> · <?= campus_escape($r['created_at']) ?><?php if ($admin): ?> · <?= campus_escape($r['full_name']) ?><?php endif; ?></p>
<p class="my-2 whitespace-pre-wrap"><?= campus_escape($r['description']) ?></p>
<?php if ($admin): ?>
<form method="post" class="space-y-2"><input type="hidden" name="update_id" value="<?= (int)$r['id'] ?>">
<select name="status" class="border rounded p-2"><?php foreach (['open','in_progress','resolved'] as $s): ?><option <?= $s===$r['status']?'selected':'' ?>><?= $s ?></option><?php endforeach; ?></select>
<textarea name="reply" maxlength="4000" class="block w-full border rounded p-2" placeholder="Admin reply"><?= campus_escape($r['admin_reply'] ?? '') ?></textarea>
<button class="bg-teal-700 text-white rounded px-3 py-2">Update</button></form>
<?php elseif ($r['admin_reply']): ?><p class="text-sm text-teal-800">Admin: <?= campus_escape($r['admin_reply']) ?></p><?php endif; ?>
</article><?php endforeach; ?></div>
<?php campus_footer(); ?>

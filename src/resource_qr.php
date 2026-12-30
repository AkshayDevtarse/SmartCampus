<?php
session_start();
require_once 'config/db_config.php';
require_once 'includes/functions.php';
require_once 'includes/campus_layout.php';
if (!isLoggedIn()) redirect('../login.php');
$admin=($_SESSION['role'] ?? '')==='admin';
$id=(int)($_GET['id'] ?? 0);
if ($id>0) {
    $stmt=$pdo->prepare("SELECT id,name,type,description,status FROM items WHERE id=?");
    $stmt->execute([$id]); $item=$stmt->fetch(PDO::FETCH_ASSOC);
    if (!$item) { http_response_code(404); campus_header('Resource not found'); echo '<p>Resource not found.</p>'; campus_footer(); exit; }
    campus_header('Resource details');
    ?>
    <article class="bg-white rounded-2xl border p-6 space-y-3">
    <h2 class="text-xl font-bold"><?= campus_escape($item['name']) ?></h2>
    <p><?= campus_escape($item['type']) ?> · <?= campus_escape($item['status']) ?></p>
    <p class="whitespace-pre-wrap"><?= campus_escape($item['description']) ?></p>
    <a class="text-teal-700 font-semibold" href="items.php">Browse resources</a>
    </article>
    <?php campus_footer(); exit;
}
if (!$admin) { redirect('items.php'); }
$items=$pdo->query("SELECT id,name,type,status FROM items ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
campus_header('QR Resource Labels');
?>
<p class="text-slate-600 mb-4">Generate and print labels for resource details. Scanning opens the resource page after login.</p>
<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
<?php foreach ($items as $item): ?>
<article class="bg-white rounded-2xl border p-4 space-y-3">
<h2 class="font-bold"><?= campus_escape($item['name']) ?></h2>
<p class="text-sm text-slate-600"><?= campus_escape($item['type'].' · '.$item['status']) ?></p>
<div class="qr-label" data-id="<?= (int)$item['id'] ?>"></div>
<a class="text-teal-700 text-sm" href="?id=<?= (int)$item['id'] ?>">Open resource</a>
</article>
<?php endforeach; ?>
</div>
<button type="button" onclick="window.print()" class="mt-5 bg-teal-700 text-white px-4 py-2 rounded">Print labels</button>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
document.querySelectorAll('.qr-label').forEach(function(el) {
    if (typeof QRCode === 'undefined') { el.textContent='QR library unavailable. Check internet connection.'; return; }
    const url=new URL('resource_qr.php',window.location.href);
    url.searchParams.set('id',el.dataset.id);
    new QRCode(el,{text:url.href,width:128,height:128});
});
</script>
<style>@media print { aside,button,header {display:none!important} main{padding:0!important} .qr-label{break-inside:avoid} }</style>
<?php campus_footer(); ?>

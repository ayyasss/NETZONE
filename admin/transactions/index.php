<?php
require_once __DIR__.'/../../includes/admin_check.php';
$pageTitle='Transaksi';
if (is_post()) {
    verify_csrf(); $action=(string)($_POST['action']??''); $id=(int)($_POST['id']??0);
    if ($action==='mark_paid') {
        $stmt=$pdo->prepare("UPDATE transactions SET status='paid',paid_at=NOW() WHERE id=? AND status='pending' AND payment_method='qris' AND amount>0");
        $stmt->execute([$id]);
        flash($stmt->rowCount()?'success':'warning',$stmt->rowCount()?'Pembayaran QRIS berhasil dikonfirmasi lunas.':'Transaksi tidak dapat dikonfirmasi. Periksa status dan nominalnya.');
        redirect('/warnet-management/admin/transactions/');
    }
}
$search=trim((string)($_GET['q']??'')); $from=$_GET['from']??''; $to=$_GET['to']??'';
$sql="SELECT t.*,u.full_name,c.code FROM transactions t JOIN users u ON u.id=t.user_id LEFT JOIN sessions s ON s.id=t.session_id LEFT JOIN computers c ON c.id=s.computer_id WHERE 1=1"; $params=[];
if($search!==''){$sql.=" AND (t.invoice_no LIKE ? OR u.full_name LIKE ?)";$params[]="%$search%";$params[]="%$search%";}
if($from!==''){$sql.=" AND DATE(t.created_at)>=?";$params[]=$from;} if($to!==''){$sql.=" AND DATE(t.created_at)<=?";$params[]=$to;}
$sql.=" ORDER BY t.id DESC LIMIT 250"; $q=$pdo->prepare($sql);$q->execute($params);$rows=$q->fetchAll();
require __DIR__.'/../../includes/header.php';
?>
<div class="page-heading"><div><h2>Transaksi</h2><p>Invoice tercatat sejak sesi dimulai. Pembayaran QRIS perlu dikonfirmasi petugas.</p></div></div>
<div class="panel"><form class="row g-2 mb-3"><div class="col-md-4"><input class="form-control" name="q" placeholder="Cari invoice atau pelanggan" value="<?=e($search)?>"></div><div class="col-md-3"><input class="form-control" type="date" name="from" value="<?=e($from)?>"></div><div class="col-md-3"><input class="form-control" type="date" name="to" value="<?=e($to)?>"></div><div class="col-md-2"><button class="btn btn-primary w-100">Filter</button></div></form>
<div class="table-responsive"><table class="table"><thead><tr><th>Invoice</th><th>Pelanggan</th><th>Komputer</th><th>Total</th><th>Metode</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
<?php foreach($rows as $r): ?><tr><td><b><?=e($r['invoice_no'])?></b></td><td><?=e($r['full_name'])?></td><td><?=e($r['code']??'-')?></td><td><?=money($r['amount'])?></td><td><?=e(payment_label($r['payment_method']))?></td><td><?=e(dt($r['created_at']))?></td><td><span class="badge-soft status-<?=e($r['status'])?>"><?= $r['status']==='pending'?'Menunggu':($r['status']==='paid'?'Lunas':'Dibatalkan') ?></span></td><td><div class="d-flex gap-1">
<?php if($r['status']==='pending' && $r['payment_method']==='qris' && (float)$r['amount']>0): ?><form method="post" onsubmit="return confirm('Pastikan pembayaran QRIS sudah diterima sebelum mengonfirmasi.')"><?=csrf_field()?><input type="hidden" name="action" value="mark_paid"><input type="hidden" name="id" value="<?=$r['id']?>"><button class="btn btn-sm btn-success" title="Konfirmasi QRIS"><i class="bi bi-check2-circle"></i></button></form><?php endif; ?>
<a class="btn btn-sm btn-light" target="_blank" href="/warnet-management/admin/transactions/receipt.php?id=<?=$r['id']?>"><i class="bi bi-printer"></i></a></div></td></tr><?php endforeach; ?>
<?php if(!$rows): ?><tr><td colspan="8" class="text-center muted">Belum ada transaksi. Transaksi akan muncul ketika billing dimulai.</td></tr><?php endif; ?></tbody></table></div></div>
<?php require __DIR__.'/../../includes/footer.php'; ?>

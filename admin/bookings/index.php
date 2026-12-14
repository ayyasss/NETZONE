<?php
require_once __DIR__.'/../../includes/admin_check.php';
$pageTitle='Manajemen Booking';
if(is_post()){
 verify_csrf();$id=(int)($_POST['id']??0);$action=(string)($_POST['action']??'');
 $q=$pdo->prepare('SELECT * FROM bookings WHERE id=?');$q->execute([$id]);$b=$q->fetch();
 if($b && in_array($action,['approve','reject'],true) && $b['status']==='pending'){
  if($action==='approve' && booking_conflict($pdo,(int)$b['computer_id'],$b['starts_at'],$b['ends_at'],$id)){flash('danger','Jadwal bertabrakan dengan booking atau sesi komputer lain.');}
  else{$status=$action==='approve'?'approved':'rejected';$pdo->prepare('UPDATE bookings SET status=? WHERE id=?')->execute([$status,$id]);log_notification($pdo,(int)$b['user_id'],'Status booking diperbarui','Booking Anda '.$status.'.');flash('success','Status booking diperbarui.');}
 }redirect('/warnet-management/admin/bookings/');
}
$rows=$pdo->query("SELECT b.*,u.full_name,c.code FROM bookings b JOIN users u ON u.id=b.user_id JOIN computers c ON c.id=b.computer_id ORDER BY b.id DESC")->fetchAll();
require __DIR__.'/../../includes/header.php';
?>
<div class="page-heading"><div><h2>Booking Komputer</h2><p>Tinjau permintaan pelanggan dan pastikan jadwal tidak saling bertabrakan.</p></div><span class="badge text-bg-light p-2"><?=count($rows)?> booking</span></div>
<div class="panel"><div class="table-responsive"><table class="table"><thead><tr><th>Pelanggan</th><th>Komputer</th><th>Waktu</th><th>Catatan</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
<?php foreach($rows as $r): ?><tr><td><?=e($r['full_name'])?></td><td><b><?=e($r['code'])?></b></td><td><?=e(dt($r['starts_at']))?><small class="d-block muted">s.d. <?=e(dt($r['ends_at']))?></small></td><td><?=e($r['notes']?:'-')?></td><td><span class="badge-soft status-<?=e($r['status'])?>"><?=e(ucfirst($r['status']))?></span></td><td><?php if($r['status']==='pending'): ?><form method="post" class="d-flex gap-1"><?=csrf_field()?><input type="hidden" name="id" value="<?=$r['id']?>"><button class="btn btn-sm btn-success" name="action" value="approve">Setujui</button><button class="btn btn-sm btn-outline-danger" name="action" value="reject">Tolak</button></form><?php else: ?>-<?php endif; ?></td></tr><?php endforeach; ?>
<?php if(!$rows): ?><tr><td colspan="6" class="text-center muted">Belum ada booking.</td></tr><?php endif; ?></tbody></table></div></div>
<?php require __DIR__.'/../../includes/footer.php'; ?>

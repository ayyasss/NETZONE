<?php
require_once __DIR__.'/../../includes/admin_check.php';
$pageTitle='Billing dan Sesi Komputer'; $error='';
if (is_post()) {
    verify_csrf(); $action = $_POST['action'] ?? '';
    try {
        if ($action === 'start') {
            $computerId=(int)($_POST['computer_id']??0); $userId=(int)($_POST['user_id']??0); $packageId=(int)($_POST['package_id']??0); $method=(string)($_POST['payment_method']??'cash');
            if (!in_array($method,['cash','qris'],true)) throw new RuntimeException('Metode pembayaran tidak valid.');
            $pdo->beginTransaction();
            $q=$pdo->prepare('SELECT * FROM computers WHERE id=? FOR UPDATE'); $q->execute([$computerId]); $pc=$q->fetch();
            if(!$pc || $pc['status']!=='available') throw new RuntimeException('Komputer tidak tersedia.');
            $q=$pdo->prepare("SELECT id FROM users WHERE id=? AND role='customer' AND status='active'"); $q->execute([$userId]); if(!$q->fetch()) throw new RuntimeException('Pelanggan tidak valid.');
            $pkg=null; if($packageId){$q=$pdo->prepare("SELECT * FROM internet_packages WHERE id=? AND status='active'");$q->execute([$packageId]);$pkg=$q->fetch();if(!$pkg)throw new RuntimeException('Paket tidak aktif.');}
            $stmt=$pdo->prepare("INSERT INTO sessions(user_id,computer_id,package_id,started_at,hourly_rate,package_price,package_duration_minutes,billing_type,preferred_payment_method,status) VALUES(?,?,?,NOW(),?,?,?,?,?, 'running')");
            $stmt->execute([$userId,$computerId,$packageId?:null,$pc['hourly_rate'],$pkg['price']??null,$pkg['duration_minutes']??null,$pkg?'package':'hourly',$method]);
            $sessionId=(int)$pdo->lastInsertId(); create_session_transaction($pdo,$sessionId,$userId,$method);
            $bookingQ=$pdo->prepare("SELECT id FROM bookings WHERE user_id=? AND computer_id=? AND status='approved' AND starts_at<=NOW() AND ends_at>=NOW() ORDER BY id DESC LIMIT 1");
            $bookingQ->execute([$userId,$computerId]); $bookingId=$bookingQ->fetchColumn();
            if($bookingId){$pdo->prepare("UPDATE sessions SET booking_id=? WHERE id=?")->execute([(int)$bookingId,$sessionId]);$pdo->prepare("UPDATE bookings SET status='completed' WHERE id=?")->execute([(int)$bookingId]);}
            $pdo->prepare("UPDATE computers SET status='in_use' WHERE id=?")->execute([$computerId]); $pdo->commit(); flash('success','Sesi dimulai dan invoice sementara sudah dibuat.');
        } elseif ($action === 'stop') {
            $sessionId=(int)($_POST['session_id']??0); $pdo->beginTransaction();
            $q=$pdo->prepare("SELECT * FROM sessions WHERE id=? AND status='running' FOR UPDATE"); $q->execute([$sessionId]); $s=$q->fetch(); if(!$s) throw new RuntimeException('Sesi aktif tidak ditemukan.');
            $duration=max(0,time()-strtotime($s['started_at']));
            $amount=$s['billing_type']==='package'?(float)$s['package_price']:round((float)$s['hourly_rate']*$duration/3600);
            $method=$s['preferred_payment_method'] ?? 'cash';
            $newStatus=$method==='qris'?'pending':'paid';
            $pdo->prepare("UPDATE sessions SET ended_at=NOW(),duration_seconds=?,total_amount=?,status='completed' WHERE id=?")->execute([$duration,$amount,$sessionId]);
            $pdo->prepare("UPDATE computers SET status='available' WHERE id=?")->execute([$s['computer_id']]);
            $txUpdate=$pdo->prepare("UPDATE transactions SET amount=?,status=?,paid_at=? WHERE session_id=?");
            $txUpdate->execute([$amount,$newStatus,$newStatus==='paid'?date('Y-m-d H:i:s'):null,$sessionId]);
            if ($txUpdate->rowCount()===0) {
                $checkTx=$pdo->prepare("SELECT id FROM transactions WHERE session_id=? LIMIT 1");
                $checkTx->execute([$sessionId]);
                if (!$checkTx->fetchColumn()) {
                    $invoice='NZ-'.date('Ymd').'-'.str_pad((string)$sessionId,6,'0',STR_PAD_LEFT);
                    $pdo->prepare("INSERT INTO transactions(invoice_no,session_id,user_id,amount,payment_method,status,paid_at) VALUES(?,?,?,?,?,?,?)")
                        ->execute([$invoice,$sessionId,$s['user_id'],$amount,$method,$newStatus,$newStatus==='paid'?date('Y-m-d H:i:s'):null]);
                }
            }
            if ($s['booking_id']) $pdo->prepare("UPDATE bookings SET status='completed' WHERE id=? AND status='approved'")->execute([$s['booking_id']]);
            $pdo->commit(); flash('success','Sesi dihentikan. Total tagihan: '.money($amount).($method==='qris'?' · menunggu konfirmasi pembayaran QRIS.':' · pembayaran tunai dicatat lunas.'));
        }
    } catch(Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); $error=$e instanceof RuntimeException?$e->getMessage():'Terjadi kesalahan. Pastikan migrasi database sudah dijalankan.'; }
}
$computers=$pdo->query("SELECT * FROM computers WHERE status='available' ORDER BY code")->fetchAll();
$customers=$pdo->query("SELECT id,full_name,username,email FROM users WHERE role='customer' AND status='active' ORDER BY full_name")->fetchAll();
$packages=$pdo->query("SELECT * FROM internet_packages WHERE status='active' ORDER BY duration_minutes")->fetchAll();
$running=$pdo->query("SELECT s.*,c.code,u.full_name FROM sessions s JOIN computers c ON c.id=s.computer_id JOIN users u ON u.id=s.user_id WHERE s.status='running' ORDER BY s.started_at")->fetchAll();
$recent=$pdo->query("SELECT s.*,c.code,u.full_name FROM sessions s JOIN computers c ON c.id=s.computer_id JOIN users u ON u.id=s.user_id ORDER BY s.id DESC LIMIT 15")->fetchAll();
require __DIR__.'/../../includes/header.php';
?>
<div class="page-heading"><div><h2>Billing & Sesi</h2><p>Mulai dan hentikan sesi komputer. Invoice dibuat sejak billing dimulai.</p></div></div>
<?php if($error): ?><div class="alert alert-danger"><?=e($error)?></div><?php endif; ?>
<div class="row g-3"><div class="col-xl-4"><div class="panel"><h5 class="panel-title">Mulai Sesi Baru</h5><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="start">
<div class="mb-3"><label class="form-label">Komputer</label><select class="form-select" name="computer_id" required><option value="">Pilih komputer tersedia</option><?php foreach($computers as $pc): ?><option value="<?=$pc['id']?>"><?=e($pc['code'].' · '.$pc['name'].' · '.money($pc['hourly_rate']).'/jam')?></option><?php endforeach; ?></select></div>
<div class="mb-3"><label class="form-label">Pelanggan</label><select class="form-select" name="user_id" required><option value="">Pilih pelanggan</option><?php foreach($customers as $u): ?><option value="<?=$u['id']?>"><?=e($u['full_name'])?><?=str_ends_with((string)$u['email'],'@guest.netzone.local')?' · Walk-in':' · @'.e($u['username'])?></option><?php endforeach; ?></select></div>
<div class="mb-3"><label class="form-label">Paket (opsional)</label><select class="form-select" name="package_id"><option value="0">Tarif reguler per jam</option><?php foreach($packages as $p): ?><option value="<?=$p['id']?>"><?=e($p['name'].' · '.money($p['price']))?></option><?php endforeach; ?></select></div>
<div class="mb-3"><label class="form-label">Metode pembayaran</label><select class="form-select" name="payment_method"><option value="cash">Tunai</option><option value="qris">QRIS</option></select></div>
<button class="btn btn-primary w-100" <?=(!$computers||!$customers)?'disabled':''?>>Mulai Billing <i class="bi bi-play-fill"></i></button></form></div></div>
<div class="col-xl-8"><div class="panel"><h5 class="panel-title">Sesi Sedang Berlangsung <span class="badge text-bg-primary ms-1"><?=count($running)?></span></h5>
<?php foreach($running as $s): ?><div class="computer-card mb-2"><div class="d-flex justify-content-between align-items-center flex-wrap gap-2"><div><div class="d-flex align-items-center gap-2"><i class="bi bi-pc-display pc-icon"></i><b><?=e($s['code'])?></b><span class="badge-soft status-in_use">Sedang digunakan</span></div><div class="muted mt-1"><?=e($s['full_name'])?> · Mulai <?=e(dt($s['started_at']))?></div><div class="timer fs-5 mt-2" data-live-timer data-started-at="<?=e($s['started_at'])?>">00:00:00</div><small class="muted">Pembayaran: <?=e(payment_label($s['preferred_payment_method']??'cash'))?></small></div>
<form method="post" onsubmit="return confirm('Hentikan sesi ini dan hitung tagihan?')"><?=csrf_field()?><input type="hidden" name="action" value="stop"><input type="hidden" name="session_id" value="<?=$s['id']?>"><button class="btn btn-danger">Stop Sesi</button></form></div></div><?php endforeach; ?>
<?php if(!$running): ?><div class="empty-state"><i class="bi bi-stopwatch"></i>Belum ada sesi yang berjalan.</div><?php endif; ?></div></div></div>
<div class="panel"><h5 class="panel-title">Riwayat Sesi Terbaru</h5><div class="table-responsive"><table class="table"><thead><tr><th>Komputer</th><th>Pelanggan</th><th>Mulai</th><th>Selesai</th><th>Durasi</th><th>Biaya</th><th>Pembayaran</th><th>Status</th></tr></thead><tbody>
<?php foreach($recent as $s): ?><tr><td><?=e($s['code'])?></td><td><?=e($s['full_name'])?></td><td><?=e(dt($s['started_at']))?></td><td><?=e(dt($s['ended_at']))?></td><td><?=$s['duration_seconds']!==null?gmdate('H:i:s',(int)$s['duration_seconds']):'Berjalan'?></td><td><?=money($s['total_amount'])?></td><td><?=e(payment_label($s['preferred_payment_method']??'cash'))?></td><td><span class="badge-soft status-<?=e($s['status'])?>"><?=e(ucfirst($s['status']))?></span></td></tr><?php endforeach; ?>
<?php if(!$recent): ?><tr><td colspan="8" class="text-center muted">Belum ada riwayat sesi.</td></tr><?php endif; ?></tbody></table></div></div>
<?php require __DIR__.'/../../includes/footer.php'; ?>

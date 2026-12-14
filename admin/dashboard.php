<?php
require_once __DIR__ . '/../includes/admin_check.php';
$pageTitle = 'Dashboard Admin';
$stats = [
 'customers'=>(int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='customer' AND status='active'")->fetchColumn(),
 'available'=>(int)$pdo->query("SELECT COUNT(*) FROM computers WHERE status='available'")->fetchColumn(),
 'in_use'=>(int)$pdo->query("SELECT COUNT(*) FROM computers WHERE status='in_use'")->fetchColumn(),
 'maintenance'=>(int)$pdo->query("SELECT COUNT(*) FROM computers WHERE status='maintenance'")->fetchColumn(),
 'sessions'=>(int)$pdo->query("SELECT COUNT(*) FROM sessions WHERE DATE(started_at)=CURDATE()")->fetchColumn(),
 'today'=>(float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE status='paid' AND DATE(paid_at)=CURDATE()")->fetchColumn(),
 'month'=>(float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE status='paid' AND YEAR(paid_at)=YEAR(CURDATE()) AND MONTH(paid_at)=MONTH(CURDATE())")->fetchColumn(),
 'transactions'=>(int)$pdo->query("SELECT COUNT(*) FROM transactions")->fetchColumn()
];
$dailyRows = $pdo->query("SELECT DATE(COALESCE(paid_at,created_at)) day, SUM(amount) total FROM transactions WHERE status='paid' AND COALESCE(paid_at,created_at)>=DATE_SUB(CURDATE(),INTERVAL 6 DAY) GROUP BY DATE(COALESCE(paid_at,created_at))")->fetchAll();
$dailyMap = []; foreach ($dailyRows as $r) $dailyMap[$r['day']] = (float)$r['total'];
$dailyLabels=[]; $dailyValues=[];
for ($i=6; $i>=0; $i--) { $day=(new DateTimeImmutable('today'))->modify('-'.$i.' days'); $key=$day->format('Y-m-d'); $dailyLabels[]=$day->format('d M'); $dailyValues[]=$dailyMap[$key] ?? 0; }
$monthlyRows = $pdo->query("SELECT DATE_FORMAT(COALESCE(paid_at,created_at),'%Y-%m') month_key, SUM(amount) total FROM transactions WHERE status='paid' AND COALESCE(paid_at,created_at)>=DATE_FORMAT(DATE_SUB(CURDATE(),INTERVAL 5 MONTH),'%Y-%m-01') GROUP BY DATE_FORMAT(COALESCE(paid_at,created_at),'%Y-%m')")->fetchAll();
$monthlyMap=[]; foreach($monthlyRows as $r) $monthlyMap[$r['month_key']] = (float)$r['total'];
$monthlyLabels=[]; $monthlyValues=[];
for($i=5;$i>=0;$i--){$month=(new DateTimeImmutable('first day of this month'))->modify('-'.$i.' months');$key=$month->format('Y-m');$monthlyLabels[]=$month->format('M Y');$monthlyValues[]=$monthlyMap[$key]??0;}
$latest = $pdo->query("SELECT t.id,t.invoice_no,t.amount,t.status,t.payment_method,t.created_at,u.full_name FROM transactions t JOIN users u ON u.id=t.user_id ORDER BY t.id DESC LIMIT 8")->fetchAll();
$running = $pdo->query("SELECT s.id,s.started_at,s.preferred_payment_method,c.code,u.full_name FROM sessions s JOIN computers c ON c.id=s.computer_id JOIN users u ON u.id=s.user_id WHERE s.status='running' ORDER BY s.started_at")->fetchAll();
$pendingQris=(int)$pdo->query("SELECT COUNT(*) FROM transactions WHERE status='pending' AND payment_method='qris' AND amount>0")->fetchColumn();
require __DIR__.'/../includes/header.php';
?>
<div class="page-heading"><div><h2>Ringkasan Operasional</h2><p>Pantau kondisi komputer, billing aktif, dan transaksi NETZONE.</p></div><span class="badge text-bg-light p-2"><?= date('d F Y') ?></span></div>
<div class="row g-3 mb-4">
<?php foreach ([['Pelanggan',$stats['customers'],'bi-people',''],['Komputer Tersedia',$stats['available'],'bi-pc-display','green'],['Sedang Digunakan',$stats['in_use'],'bi-display','orange'],['Maintenance',$stats['maintenance'],'bi-tools','cyan'],['Sesi Hari Ini',$stats['sessions'],'bi-stopwatch','cyan'],['Pendapatan Hari Ini',money($stats['today']),'bi-cash-stack','green'],['Pendapatan Bulan Ini',money($stats['month']),'bi-graph-up-arrow',''],['Total Transaksi',$stats['transactions'],'bi-receipt','orange']] as $s): ?>
<div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-icon <?=e($s[3])?>"><i class="bi <?=e($s[2])?>"></i></div><div><small><?=e($s[0])?></small><strong><?=e($s[1])?></strong></div></div></div>
<?php endforeach; ?>
</div>
<div class="row g-3 mb-3">
 <div class="col-xl-7"><div class="panel dashboard-chart-panel"><div class="d-flex justify-content-between align-items-start"><div><h5 class="panel-title mb-1">Pendapatan 7 Hari Terakhir</h5><small class="muted">Berdasarkan transaksi berstatus lunas</small></div><span class="chart-chip"><i class="bi bi-calendar-week"></i> 7 hari</span></div><div class="chart-wrap mt-3"><canvas id="dailyChart"></canvas></div></div></div>
 <div class="col-xl-5"><div class="panel dashboard-chart-panel"><div class="d-flex justify-content-between align-items-start"><div><h5 class="panel-title mb-1">Pendapatan Bulanan</h5><small class="muted">Enam bulan terakhir</small></div><span class="chart-chip"><i class="bi bi-graph-up"></i> 6 bulan</span></div><div class="chart-wrap mt-3"><canvas id="monthlyChart"></canvas></div></div></div>
</div>
<div class="row g-3">
 <div class="col-xl-7"><div class="panel"><div class="d-flex justify-content-between align-items-center mb-3"><div><h5 class="panel-title mb-1">Sesi Komputer Berlangsung</h5><small class="muted">Timer berjalan otomatis</small></div><a class="small text-decoration-none" href="sessions/">Kelola billing <i class="bi bi-arrow-right"></i></a></div>
 <div class="table-responsive"><table class="table"><thead><tr><th>Komputer</th><th>Pelanggan</th><th>Mulai</th><th>Durasi</th></tr></thead><tbody>
 <?php foreach($running as $r): ?><tr><td><b><?=e($r['code'])?></b></td><td><?=e($r['full_name'])?></td><td><?=e(dt($r['started_at'],'H:i'))?></td><td><span class="timer" data-live-timer data-started-at="<?=e($r['started_at'])?>">00:00:00</span></td></tr><?php endforeach; ?>
 <?php if(!$running): ?><tr><td colspan="4" class="text-center muted py-4">Belum ada sesi aktif.</td></tr><?php endif; ?>
 </tbody></table></div></div></div>
 <div class="col-xl-5"><div class="panel"><div class="d-flex justify-content-between align-items-center mb-3"><div><h5 class="panel-title mb-1">Transaksi Terbaru</h5><small class="muted">Transaksi aktif dan pembayaran terbaru</small></div><a class="small text-decoration-none" href="transactions/">Lihat semua</a></div>
 <?php if($pendingQris): ?><div class="qris-reminder"><i class="bi bi-qr-code"></i><span><b><?= $pendingQris ?> pembayaran QRIS</b> menunggu konfirmasi petugas.</span></div><?php endif; ?>
 <div class="table-responsive"><table class="table"><thead><tr><th>Invoice / Pelanggan</th><th>Total</th><th>Status</th></tr></thead><tbody>
 <?php foreach($latest as $t): ?><tr><td><b><?=e($t['invoice_no'])?></b><small class="d-block muted"><?=e($t['full_name'])?> · <?=e(payment_label($t['payment_method']))?></small></td><td><?=money($t['amount'])?></td><td><span class="badge-soft status-<?=e($t['status'])?>"><?= $t['status']==='pending'?'Menunggu':($t['status']==='paid'?'Lunas':'Dibatalkan') ?></span></td></tr><?php endforeach; ?>
 <?php if(!$latest): ?><tr><td colspan="3" class="text-center muted py-4">Belum ada transaksi. Transaksi akan tercatat saat sesi dimulai.</td></tr><?php endif; ?>
 </tbody></table></div></div></div>
</div>
<script>
const rupiah = value => 'Rp' + new Intl.NumberFormat('id-ID').format(value || 0);
const commonOptions = {responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false},tooltip:{callbacks:{label:(ctx)=>' '+rupiah(ctx.parsed.y)}}},scales:{y:{beginAtZero:true,ticks:{callback:(v)=>rupiah(v),maxTicksLimit:5},grid:{color:'rgba(148,163,184,.15)'},border:{display:false}},x:{grid:{display:false},border:{display:false}}}};
new Chart(document.getElementById('dailyChart'),{type:'line',data:{labels:<?=json_encode($dailyLabels)?>,datasets:[{label:'Pendapatan',data:<?=json_encode($dailyValues)?>,borderColor:'#2563eb',backgroundColor:'rgba(37,99,235,.12)',fill:true,tension:.35,pointRadius:3,pointHoverRadius:5,borderWidth:3}]},options:commonOptions});
new Chart(document.getElementById('monthlyChart'),{type:'bar',data:{labels:<?=json_encode($monthlyLabels)?>,datasets:[{label:'Pendapatan',data:<?=json_encode($monthlyValues)?>,backgroundColor:'#22c7e8',hoverBackgroundColor:'#168bb8',borderRadius:7,maxBarThickness:34}]},options:commonOptions});
</script>
<?php require __DIR__.'/../includes/footer.php'; ?>

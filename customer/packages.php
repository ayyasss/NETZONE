<?php
require_once __DIR__.'/../includes/customer_check.php';
$pageTitle='Paket Internet';$rows=$pdo->query("SELECT * FROM internet_packages WHERE status='active' ORDER BY duration_minutes")->fetchAll();
require __DIR__.'/../includes/header.php';
?>
<div class="public-dashboard"><div class="page-heading"><div><h2>Paket Internet</h2><p>Pilih paket penggunaan sesuai kebutuhanmu.</p></div><a href="dashboard.php" class="btn btn-outline-primary">Kembali ke Dashboard</a></div>
<div class="row g-3"><?php foreach($rows as $p): ?><div class="col-md-6 col-xl-4"><div class="public-package-card"><span class="package-icon"><i class="bi bi-lightning-charge-fill"></i></span><span class="package-duration"><?= (int)$p['duration_minutes'] ?> MENIT</span><h3><?=e($p['name'])?></h3><strong><?=money($p['price'])?></strong><small>Harga per paket</small><a class="btn package-choose" href="dashboard.php#computer-section">Pilih komputer</a></div></div><?php endforeach; ?><?php if(!$rows): ?><div class="col-12"><div class="public-empty">Belum ada paket aktif.</div></div><?php endif; ?></div></div>
<?php require __DIR__.'/../includes/footer.php'; ?>

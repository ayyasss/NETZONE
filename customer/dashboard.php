<?php
require_once __DIR__ . '/../includes/customer_check.php';
$pageTitle = 'Dashboard Pelanggan';
$computers = $pdo->query("SELECT * FROM computers ORDER BY code")->fetchAll();
$packages = $pdo->query("SELECT * FROM internet_packages WHERE status='active' ORDER BY duration_minutes")->fetchAll();
$available = (int)$pdo->query("SELECT COUNT(*) FROM computers WHERE status='available'")->fetchColumn();
$inUse = (int)$pdo->query("SELECT COUNT(*) FROM computers WHERE status='in_use'")->fetchColumn();
$maintenance = (int)$pdo->query("SELECT COUNT(*) FROM computers WHERE status='maintenance'")->fetchColumn();
$bookingIds = array_values(array_unique(array_filter(array_map('intval', $_SESSION['public_booking_ids'] ?? []))));
$myBookings = [];
if ($bookingIds) {
    $marks = implode(',', array_fill(0, count($bookingIds), '?'));
    $stmt = $pdo->prepare("SELECT b.*,c.code,c.name computer_name FROM bookings b JOIN computers c ON c.id=b.computer_id WHERE b.id IN ($marks) ORDER BY b.id DESC LIMIT 10");
    $stmt->execute($bookingIds); $myBookings = $stmt->fetchAll();
}
require __DIR__ . '/../includes/header.php';
?>
<div class="public-dashboard">
  <section class="public-hero">
    <div class="hero-copy">
      <span class="hero-eyebrow"><i class="bi bi-lightning-charge-fill"></i> INTERNET CAFÉ EXPERIENCE</span>
      <h1>Waktunya <span>main tanpa batas.</span></h1>
      <p>Pilih komputer favoritmu, booking jadwal, atau langsung mulai sesi. Semua lebih mudah bersama NETZONE.</p>
      <div class="hero-actions">
        <a class="btn hero-primary" href="#computer-section"><i class="bi bi-pc-display me-2"></i>Pilih Komputer</a>
        <a class="btn hero-secondary" href="#booking-section"><i class="bi bi-calendar-check me-2"></i>Booking Jadwal</a>
      </div>
      <div class="hero-trust"><span><i class="bi bi-check-circle-fill"></i> Proses cepat</span><span><i class="bi bi-shield-check"></i> Harga transparan</span></div>
    </div>
    <div class="hero-art" aria-hidden="true">
      <div class="hero-orbit orbit-one"></div><div class="hero-orbit orbit-two"></div>
      <div class="hero-device"><i class="bi bi-pc-display-horizontal"></i><span>NETZONE</span><small>PLAY · CONNECT · ENJOY</small></div>
      <div class="hero-float float-top"><i class="bi bi-wifi"></i> Koneksi stabil</div>
      <div class="hero-float float-bottom"><i class="bi bi-controller"></i> Gaming ready</div>
    </div>
  </section>

  <div class="public-stats row g-3">
    <div class="col-4"><div class="public-stat"><span class="public-stat-icon available-icon"><i class="bi bi-pc-display"></i></span><div><small>Komputer tersedia</small><strong><?= $available ?></strong></div></div></div>
    <div class="col-4"><div class="public-stat"><span class="public-stat-icon busy-icon"><i class="bi bi-display"></i></span><div><small>Sedang digunakan</small><strong><?= $inUse ?></strong></div></div></div>
    <div class="col-4"><div class="public-stat"><span class="public-stat-icon repair-icon"><i class="bi bi-tools"></i></span><div><small>Maintenance</small><strong><?= $maintenance ?></strong></div></div></div>
  </div>

  <section class="public-section" id="computer-section">
    <div class="section-heading">
      <div><span class="section-kicker">PILIH TEMPATMU</span><h2>Komputer tersedia</h2><p>Pilih PC yang sesuai kebutuhanmu.</p></div>
      <div class="computer-search"><i class="bi bi-search"></i><input type="search" id="computerSearch" placeholder="Cari PC atau lokasi..."></div>
    </div>
    <div class="row g-3" id="computerGrid">
      <?php foreach ($computers as $pc):
        $statusLabel = $pc['status']==='available'?'Tersedia':($pc['status']==='in_use'?'Sedang digunakan':'Maintenance');
        $statusIcon = $pc['status']==='available'?'bi-check-circle-fill':($pc['status']==='in_use'?'bi-person-fill':'bi-tools');
      ?>
      <div class="col-6 col-md-4 col-xl-3 computer-item" data-search="<?= e(strtolower($pc['code'].' '.$pc['name'].' '.$pc['location'])) ?>">
        <article class="public-pc-card <?= $pc['status']==='available'?'pc-ready':'pc-unavailable' ?>">
          <div class="pc-card-top"><span class="pc-illustration"><i class="bi bi-pc-display-horizontal"></i></span><span class="pc-status <?= e($pc['status']) ?>"><i class="bi <?= $statusIcon ?>"></i><?= $statusLabel ?></span></div>
          <div class="pc-code"><?= e($pc['code']) ?></div><h3><?= e($pc['name']) ?></h3>
          <div class="pc-meta"><span><i class="bi bi-geo-alt"></i><?= e($pc['location'] ?: 'Area reguler') ?></span><?php if($pc['specs']): ?><span><i class="bi bi-cpu"></i><?= e($pc['specs']) ?></span><?php endif; ?></div>
          <div class="pc-card-bottom"><div><small>Mulai dari</small><strong><?= money($pc['hourly_rate']) ?><small>/jam</small></strong></div>
            <?php if ($pc['status']==='available'): ?><button class="btn pc-select-btn" data-bs-toggle="modal" data-bs-target="#billingModal" data-computer-id="<?= $pc['id'] ?>"><i class="bi bi-arrow-right-circle me-1"></i>Pilih</button><?php else: ?><button class="btn pc-disabled-btn" disabled>Tidak tersedia</button><?php endif; ?>
          </div>
        </article>
      </div>
      <?php endforeach; ?>
      <?php if (!$computers): ?><div class="col-12"><div class="public-empty"><i class="bi bi-pc-display"></i><strong>Belum ada komputer</strong><span>Komputer akan tampil setelah admin menambahkannya.</span></div></div><?php endif; ?>
    </div>
    <div class="public-empty d-none" id="computerNoResult"><i class="bi bi-search"></i><strong>Komputer tidak ditemukan</strong><span>Coba kata kunci lain.</span></div>
  </section>

  <section class="public-section" id="booking-section">
    <div class="section-heading"><div><span class="section-kicker">AMANKAN JADWALMU</span><h2>Booking komputer</h2><p>Pesan komputer untuk waktu yang kamu inginkan. Booking menunggu persetujuan petugas.</p></div><span class="booking-pill"><i class="bi bi-calendar2-check"></i> Reservasi jadwal</span></div>
    <div class="row g-3">
      <div class="col-xl-5"><div class="booking-form-card">
        <div class="booking-form-head"><span class="booking-form-icon"><i class="bi bi-calendar-plus"></i></span><div><h3>Buat booking baru</h3><p>Isi data dan pilih waktu penggunaan.</p></div></div>
        <form method="post" action="create_booking.php" class="booking-form"><?= csrf_field() ?>
          <div class="mb-3"><label class="form-label">Nama pelanggan</label><input class="form-control" name="full_name" maxlength="120" placeholder="Nama kamu" required></div>
          <div class="mb-3"><label class="form-label">Pilih komputer</label><select class="form-select" name="computer_id" required><option value="">Pilih komputer</option><?php foreach($computers as $pc): if($pc['status']!=='maintenance'): ?><option value="<?= $pc['id'] ?>"><?= e($pc['code'].' · '.$pc['name'].' · '.money($pc['hourly_rate']).'/jam') ?></option><?php endif; endforeach; ?></select></div>
          <div class="row g-2"><div class="col-6 mb-3"><label class="form-label">Waktu mulai</label><input class="form-control" type="datetime-local" name="starts_at" min="<?= date('Y-m-d\TH:i') ?>" required></div><div class="col-6 mb-3"><label class="form-label">Waktu selesai</label><input class="form-control" type="datetime-local" name="ends_at" required></div></div>
          <div class="mb-3"><label class="form-label">Catatan <span class="fw-normal text-muted">(opsional)</span></label><textarea class="form-control" name="notes" rows="2" maxlength="500" placeholder="Contoh: ingin duduk dekat teman"></textarea></div>
          <button class="btn booking-submit w-100"><i class="bi bi-calendar-check me-2"></i>Kirim Permintaan Booking</button>
          <small class="booking-note"><i class="bi bi-info-circle me-1"></i>Booking akan berstatus menunggu sampai disetujui admin.</small>
        </form>
      </div></div>
      <div class="col-xl-7"><div class="booking-list-card"><div class="booking-list-head"><div><h3>Booking saya</h3><p>Daftar booking dari browser ini.</p></div><span class="booking-count"><?= count($myBookings) ?> booking</span></div>
        <?php if ($myBookings): ?><div class="booking-list-table"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Komputer</th><th>Jadwal</th><th>Status</th><th></th></tr></thead><tbody>
        <?php foreach($myBookings as $b): ?><tr><td><strong><?= e($b['code']) ?></strong><small class="d-block text-muted"><?= e($b['computer_name']) ?></small></td><td><?= e(dt($b['starts_at'])) ?><small class="d-block text-muted">s.d. <?= e(dt($b['ends_at'])) ?></small></td><td><span class="booking-status status-<?= e($b['status']) ?>"><?= e(ucfirst($b['status'])) ?></span></td><td><?php if($b['status']==='pending'): ?><form method="post" action="cancel_booking.php" onsubmit="return confirm('Batalkan booking ini?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $b['id'] ?>"><button class="btn btn-sm btn-light text-danger">Batal</button></form><?php else: ?><span class="text-muted">—</span><?php endif; ?></td></tr><?php endforeach; ?>
        </tbody></table></div></div><?php else: ?><div class="booking-empty"><span><i class="bi bi-calendar2-week"></i></span><strong>Belum ada booking</strong><p>Booking yang kamu buat akan tampil di sini.</p></div><?php endif; ?>
      </div></div>
    </div>
  </section>

  <section class="public-section" id="package-section">
    <div class="section-heading"><div><span class="section-kicker">PILIH PAKET HEMAT</span><h2>Paket internet</h2><p>Lebih lama bermain, lebih hemat dengan paket pilihan.</p></div><a class="section-link" href="packages.php">Lihat semua paket <i class="bi bi-arrow-up-right"></i></a></div>
    <div class="row g-3">
      <?php foreach(array_slice($packages,0,4) as $i=>$p): ?><div class="col-6 col-lg-3"><article class="public-package-card <?= $i===1?'package-featured':'' ?>"><span class="package-icon"><i class="bi bi-lightning-charge-fill"></i></span><span class="package-duration"><?= (int)$p['duration_minutes'] ?> MENIT</span><h3><?= e($p['name']) ?></h3><strong><?= money($p['price']) ?></strong><small>Harga per paket</small><button class="btn package-choose" data-bs-toggle="modal" data-bs-target="#billingModal" data-package-id="<?= $p['id'] ?>">Pilih paket</button></article></div><?php endforeach; ?>
      <?php if(!$packages): ?><div class="col-12"><div class="public-empty"><i class="bi bi-box-seam"></i><strong>Belum ada paket aktif</strong><span>Paket akan ditampilkan setelah admin mengaktifkannya.</span></div></div><?php endif; ?>
    </div>
  </section>
  <div class="public-bottom-note"><i class="bi bi-headset"></i><span>Butuh bantuan? Silakan hubungi petugas NETZONE di area kasir.</span></div>
</div>

<div class="modal fade" id="billingModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content public-modal">
  <form method="post" action="start_billing.php"><?= csrf_field() ?>
    <div class="modal-header"><div><span class="section-kicker">MULAI SESI</span><h5 class="modal-title">Konfirmasi penggunaan</h5><p>Pastikan data dan pilihan pembayaran sudah benar.</p></div><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <div class="mb-3"><label class="form-label">Nama pelanggan</label><input class="form-control" name="full_name" maxlength="120" placeholder="Masukkan nama kamu" required></div>
      <div class="mb-3"><label class="form-label">Komputer yang digunakan</label><select class="form-select" name="computer_id" id="billingComputer" required><option value="">Pilih komputer tersedia</option><?php foreach($computers as $pc): if($pc['status']==='available'): ?><option value="<?= $pc['id'] ?>"><?= e($pc['code'].' · '.$pc['name'].' · '.money($pc['hourly_rate']).'/jam') ?></option><?php endif; endforeach; ?></select></div>
      <div class="mb-3"><label class="form-label">Paket internet</label><select class="form-select" name="package_id" id="billingPackage"><option value="0">Tarif reguler per jam</option><?php foreach($packages as $p): ?><option value="<?= $p['id'] ?>"><?= e($p['name'].' · '.money($p['price'])) ?></option><?php endforeach; ?></select></div>
      <div class="mb-2"><label class="form-label">Metode pembayaran</label><div class="payment-options">
        <label class="payment-option"><input type="radio" name="payment_method" value="cash" checked><span><i class="bi bi-cash-coin"></i><b>Tunai</b><small>Bayar ke petugas kasir</small></span></label>
        <label class="payment-option"><input type="radio" name="payment_method" value="qris"><span><i class="bi bi-qr-code-scan"></i><b>QRIS</b><small>Konfirmasi pembayaran ke petugas</small></span></label>
      </div></div>
      <div class="payment-hint"><i class="bi bi-info-circle"></i><span>Tagihan final dihitung saat sesi dihentikan. QRIS dicatat menunggu konfirmasi petugas; pembayaran online otomatis belum terhubung.</span></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary"><i class="bi bi-play-fill me-1"></i>Konfirmasi & Mulai</button></div>
  </form>
</div></div></div>
<script>
document.getElementById('billingModal')?.addEventListener('show.bs.modal', function(event) {
  const trigger = event.relatedTarget;
  const computerId = trigger?.getAttribute('data-computer-id');
  const packageId = trigger?.getAttribute('data-package-id');
  document.getElementById('billingComputer').value = computerId || '';
  document.getElementById('billingPackage').value = packageId || '0';
});
const search = document.getElementById('computerSearch');
search?.addEventListener('input', () => {
  const term = search.value.toLowerCase().trim(); let shown = 0;
  document.querySelectorAll('.computer-item').forEach(card => { const match = card.dataset.search.includes(term); card.classList.toggle('d-none', !match); if(match) shown++; });
  document.getElementById('computerNoResult')?.classList.toggle('d-none', shown > 0);
});
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>

<?php
require_once __DIR__ . '/../includes/customer_check.php';
if (!is_post()) redirect('/warnet-management/customer/dashboard.php');
verify_csrf();
$name = trim((string)($_POST['full_name'] ?? ''));
$computerId = (int)($_POST['computer_id'] ?? 0);
$packageId = (int)($_POST['package_id'] ?? 0);
$method = (string)($_POST['payment_method'] ?? 'cash');
if ($name === '' || mb_strlen($name) > 120 || $computerId < 1 || !in_array($method, ['cash','qris'], true)) {
    flash('danger', 'Nama pelanggan, komputer, dan metode pembayaran wajib dipilih dengan benar.');
    redirect('/warnet-management/customer/dashboard.php');
}
try {
    $pdo->beginTransaction();
    $q = $pdo->prepare('SELECT * FROM computers WHERE id=? FOR UPDATE'); $q->execute([$computerId]); $computer = $q->fetch();
    if (!$computer || $computer['status'] !== 'available') throw new RuntimeException('Komputer sudah tidak tersedia. Silakan pilih komputer lain.');
    $package = null;
    if ($packageId > 0) { $q=$pdo->prepare("SELECT * FROM internet_packages WHERE id=? AND status='active'"); $q->execute([$packageId]); $package=$q->fetch(); if(!$package) throw new RuntimeException('Paket yang dipilih sudah tidak aktif.'); }
    $userId = create_walkin_customer($pdo, $name);
    $stmt = $pdo->prepare("INSERT INTO sessions(user_id,computer_id,package_id,started_at,hourly_rate,package_price,package_duration_minutes,billing_type,preferred_payment_method,status) VALUES(?,?,?,NOW(),?,?,?,?,?, 'running')");
    $stmt->execute([$userId,$computerId,$packageId ?: null,$computer['hourly_rate'],$package['price'] ?? null,$package['duration_minutes'] ?? null,$package ? 'package' : 'hourly',$method]);
    $sessionId = (int)$pdo->lastInsertId();
    create_session_transaction($pdo, $sessionId, $userId, $method);
    $pdo->prepare("UPDATE computers SET status='in_use' WHERE id=?")->execute([$computerId]);
    $pdo->commit();
    flash('success', 'Billing berhasil dimulai untuk '.$name.' pada '.$computer['code'].'. Metode pembayaran: '.payment_label($method).'.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('danger', $e instanceof RuntimeException ? $e->getMessage() : 'Tidak dapat memulai billing. Pastikan migrasi database terbaru sudah dijalankan.');
}
redirect('/warnet-management/customer/dashboard.php');

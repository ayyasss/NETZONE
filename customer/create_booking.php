<?php
require_once __DIR__ . '/../includes/customer_check.php';
if (!is_post()) redirect('/warnet-management/customer/dashboard.php#booking-section');
verify_csrf();
$name = trim((string)($_POST['full_name'] ?? ''));
$computerId = (int)($_POST['computer_id'] ?? 0);
$startRaw = (string)($_POST['starts_at'] ?? '');
$endRaw = (string)($_POST['ends_at'] ?? '');
$notes = trim((string)($_POST['notes'] ?? ''));
try {
    if ($name === '' || mb_strlen($name) > 120 || $computerId < 1) throw new RuntimeException('Nama dan komputer wajib diisi.');
    $start = DateTime::createFromFormat('Y-m-d\\TH:i', $startRaw);
    $end = DateTime::createFromFormat('Y-m-d\\TH:i', $endRaw);
    if (!$start || !$end || $end <= $start || $start <= new DateTime()) throw new RuntimeException('Jadwal tidak valid. Waktu mulai harus di masa depan dan waktu selesai setelah waktu mulai.');
    $startSql = $start->format('Y-m-d H:i:s'); $endSql = $end->format('Y-m-d H:i:s');
    $pdo->beginTransaction();
    $q = $pdo->prepare('SELECT * FROM computers WHERE id=? FOR UPDATE'); $q->execute([$computerId]); $computer = $q->fetch();
    if (!$computer || $computer['status'] === 'maintenance') throw new RuntimeException('Komputer tidak dapat dipesan saat ini.');
    if (booking_conflict($pdo, $computerId, $startSql, $endSql)) throw new RuntimeException('Jadwal bertabrakan dengan booking atau sesi komputer lain. Silakan pilih waktu/komputer berbeda.');
    $userId = create_walkin_customer($pdo, $name);
    $stmt = $pdo->prepare("INSERT INTO bookings(user_id,computer_id,starts_at,ends_at,notes,status) VALUES(?,?,?,?,?,'pending')");
    $stmt->execute([$userId,$computerId,$startSql,$endSql,$notes ?: null]);
    $bookingId = (int)$pdo->lastInsertId();
    $admins = $pdo->query("SELECT id FROM users WHERE role='admin' AND status='active'")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($admins as $adminId) log_notification($pdo, (int)$adminId, 'Booking baru', $name.' mengajukan booking '.$computer['code'].'.');
    $pdo->commit();
    $_SESSION['public_booking_ids'] = array_values(array_unique(array_merge($_SESSION['public_booking_ids'] ?? [], [$bookingId])));
    flash('success', 'Permintaan booking berhasil dikirim. Status saat ini menunggu persetujuan admin.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('danger', $e instanceof RuntimeException ? $e->getMessage() : 'Booking gagal disimpan. Coba lagi.');
}
redirect('/warnet-management/customer/dashboard.php#booking-section');

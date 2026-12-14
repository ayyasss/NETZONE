<?php
require_once __DIR__ . '/../includes/customer_check.php';
if (!is_post()) redirect('/warnet-management/customer/dashboard.php#booking-section');
verify_csrf();
$id = (int)($_POST['id'] ?? 0);
$owned = array_map('intval', $_SESSION['public_booking_ids'] ?? []);
if (!$id || !in_array($id, $owned, true)) { flash('danger', 'Booking tidak ditemukan pada sesi browser ini.'); redirect('/warnet-management/customer/dashboard.php#booking-section'); }
$stmt = $pdo->prepare("UPDATE bookings SET status='cancelled' WHERE id=? AND status='pending'");
$stmt->execute([$id]);
flash($stmt->rowCount() ? 'success' : 'warning', $stmt->rowCount() ? 'Booking berhasil dibatalkan.' : 'Booking sudah diproses admin dan tidak dapat dibatalkan dari halaman ini.');
redirect('/warnet-management/customer/dashboard.php#booking-section');

<?php
declare(strict_types=1);

function e(mixed $value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8'); }
function redirect(string $url): never { header('Location: ' . $url); exit; }
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }
function csrf_token(): string { if (empty($_SESSION['_csrf'])) $_SESSION['_csrf'] = bin2hex(random_bytes(32)); return $_SESSION['_csrf']; }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function verify_csrf(): void {
    $token = $_POST['_csrf'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['_csrf'] ?? '', $token)) {
        http_response_code(419); exit('Permintaan tidak valid atau sesi formulir telah berakhir. Silakan muat ulang halaman.');
    }
}
function flash(string $type, string $message): void { $_SESSION['_flash'] = ['type'=>$type, 'message'=>$message]; }
function pull_flash(): ?array { $f = $_SESSION['_flash'] ?? null; unset($_SESSION['_flash']); return $f; }
function current_user(): ?array { return $_SESSION['user'] ?? null; }
function require_login(): void { if (!current_user()) redirect('/warnet-management/auth/login.php'); }
function require_role(string $role): void { require_login(); if ((current_user()['role'] ?? '') !== $role) { http_response_code(403); exit('Akses ditolak.'); } }
function money(mixed $amount): string { return 'Rp' . number_format((float)$amount, 0, ',', '.'); }
function dt(?string $value, string $format = 'd/m/Y H:i'): string { return $value ? date($format, strtotime($value)) : '-'; }
function setting(PDO $pdo, string $key, string $default = ''): string {
    $stmt = $pdo->prepare('SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1');
    $stmt->execute([$key]); return (string)($stmt->fetchColumn() ?: $default);
}
function log_notification(PDO $pdo, int $userId, string $title, string $message): void {
    $stmt = $pdo->prepare('INSERT INTO notifications (user_id,title,message) VALUES (?,?,?)'); $stmt->execute([$userId, $title, $message]);
}
function create_walkin_customer(PDO $pdo, string $name): int {
    $token = bin2hex(random_bytes(8));
    $username = 'walkin_' . $token;
    $email = 'walkin_' . $token . '@guest.netzone.local';
    $password = password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users(full_name,username,email,password_hash,role,status) VALUES(?,?,?,?,'customer','active')");
    $stmt->execute([$name, $username, $email, $password]);
    return (int)$pdo->lastInsertId();
}
function booking_conflict(PDO $pdo, int $computerId, string $start, string $end, ?int $excludeId = null): bool {
    $sql = "SELECT COUNT(*) FROM bookings WHERE computer_id = ? AND status IN ('pending','approved') AND starts_at < ? AND ends_at > ?";
    $params = [$computerId, $end, $start];
    if ($excludeId) { $sql .= ' AND id <> ?'; $params[] = $excludeId; }
    $stmt = $pdo->prepare($sql); $stmt->execute($params);
    if ((int)$stmt->fetchColumn() > 0) return true;
    // Sesi berjalan maupun sesi selesai juga menjadi blok waktu komputer.
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM sessions WHERE computer_id=? AND status IN ('running','completed') AND started_at < ? AND (ended_at IS NULL OR ended_at > ?)");
    $stmt->execute([$computerId, $end, $start]);
    return (int)$stmt->fetchColumn() > 0;
}
function create_session_transaction(PDO $pdo, int $sessionId, int $userId, string $method): void {
    $invoice = 'NZ-' . date('Ymd') . '-' . str_pad((string)$sessionId, 6, '0', STR_PAD_LEFT);
    $stmt = $pdo->prepare("INSERT INTO transactions(invoice_no,session_id,user_id,amount,payment_method,status) VALUES(?,?,?,0,?,'pending')");
    $stmt->execute([$invoice, $sessionId, $userId, $method]);
}
function payment_label(string $method): string {
    return match ($method) { 'cash' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer', 'balance' => 'Saldo', default => ucfirst($method) };
}
function safe_return(string $fallback): string {
    $candidate = $_POST['return_to'] ?? $fallback;
    return (is_string($candidate) && str_starts_with($candidate, '/') && !str_starts_with($candidate, '//')) ? $candidate : $fallback;
}

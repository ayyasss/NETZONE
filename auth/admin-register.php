<?php
require_once __DIR__ . '/../includes/bootstrap.php';

if (current_user() && current_user()['role'] === 'admin') {
    redirect('/warnet-management/admin/dashboard.php');
}

$error = '';
$adminCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();

if (is_post()) {
    verify_csrf();
    $lockName = 'netzone_first_admin_registration';
    $lockAcquired = (int)$pdo->query("SELECT GET_LOCK(" . $pdo->quote($lockName) . ", 10)")->fetchColumn();

    if ($lockAcquired !== 1) {
        $error = 'Sistem sedang memproses pendaftaran admin lain. Silakan coba kembali.';
    } else {
        try {
            $adminCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
            if ($adminCount > 0) {
                throw new RuntimeException('Akun administrator sudah terdaftar. Silakan masuk menggunakan akun admin yang ada.');
            }

            $fullName = trim((string)($_POST['full_name'] ?? ''));
            $username = trim((string)($_POST['username'] ?? ''));
            $email = trim((string)($_POST['email'] ?? ''));
            $phone = trim((string)($_POST['phone'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            $passwordConfirm = (string)($_POST['password_confirm'] ?? '');

            if ($fullName === '' || mb_strlen($fullName) > 120) {
                throw new RuntimeException('Nama lengkap wajib diisi (maksimal 120 karakter).');
            }
            if (!preg_match('/^[a-zA-Z0-9_.-]{4,40}$/', $username)) {
                throw new RuntimeException('Username harus 4–40 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.');
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Format email tidak valid.');
            }
            if (strlen($password) < 8) {
                throw new RuntimeException('Password minimal 8 karakter.');
            }
            if ($password !== $passwordConfirm) {
                throw new RuntimeException('Konfirmasi password tidak sama.');
            }

            $stmt = $pdo->prepare(
                "INSERT INTO users (full_name, username, email, phone, password_hash, role, status)
                 VALUES (?, ?, ?, ?, ?, 'admin', 'active')"
            );
            $stmt->execute([
                $fullName, $username, $email,
                $phone !== '' ? $phone : null,
                password_hash($password, PASSWORD_DEFAULT)
            ]);

            $adminId = (int)$pdo->lastInsertId();
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => $adminId, 'full_name' => $fullName, 'username' => $username,
                'email' => $email, 'role' => 'admin', 'status' => 'active'
            ];
            redirect('/warnet-management/admin/dashboard.php');
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        } catch (PDOException $e) {
            $error = 'Pendaftaran gagal. Username atau email mungkin sudah digunakan.';
        } finally {
            $pdo->query("SELECT RELEASE_LOCK(" . $pdo->quote($lockName) . ")");
        }
    }
}

$adminCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Daftar Admin NETZONE</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/css/app.css" rel="stylesheet">
</head>
<body>
<div class="auth-wrap">
  <div class="auth-card">
    <div class="auth-brand">NET<span style="color:#22bddd">ZONE</span></div>
    <div class="auth-sub">Pendaftaran administrator pertama NETZONE</div>
    <?php if ($adminCount > 0): ?>
      <div class="alert alert-warning small">
        Akun administrator sudah tersedia. Demi keamanan, pendaftaran admin publik telah ditutup.
        Silakan masuk menggunakan akun administrator yang sudah terdaftar.
      </div>
      <a class="btn btn-primary w-100" href="login.php">Kembali ke Login Admin</a>
    <?php else: ?>
      <?php if ($error): ?><div class="alert alert-danger small"><?= e($error) ?></div><?php endif; ?>
      <div class="alert alert-info small">
        Form ini hanya dapat digunakan untuk membuat akun admin pertama. Setelah admin pertama terdaftar, pendaftaran otomatis ditutup.
      </div>
      <form method="post" autocomplete="on">
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label">Nama Lengkap Administrator</label>
          <input class="form-control" name="full_name" maxlength="120" required value="<?= e($_POST['full_name'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Username Admin</label>
          <input class="form-control" name="username" minlength="4" maxlength="40" autocomplete="username" required value="<?= e($_POST['username'] ?? '') ?>">
          <div class="form-text">4–40 karakter: huruf, angka, titik, garis bawah, atau tanda hubung.</div>
        </div>
        <div class="mb-3">
          <label class="form-label">Email Admin</label>
          <input class="form-control" type="email" name="email" maxlength="150" autocomplete="email" required value="<?= e($_POST['email'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Nomor HP (opsional)</label>
          <input class="form-control" name="phone" maxlength="30" value="<?= e($_POST['phone'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Password Admin</label>
          <input class="form-control" type="password" name="password" minlength="8" autocomplete="new-password" required>
          <div class="form-text">Minimal 8 karakter.</div>
        </div>
        <div class="mb-3">
          <label class="form-label">Konfirmasi Password</label>
          <input class="form-control" type="password" name="password_confirm" minlength="8" autocomplete="new-password" required>
        </div>
        <button class="btn btn-primary w-100 mt-2">Daftarkan Admin <i class="bi bi-person-plus ms-1"></i></button>
      </form>
    <?php endif; ?>
    <div class="auth-foot"><a href="login.php">← Kembali ke Login Admin</a></div>
  </div>
</div>
</body>
</html>

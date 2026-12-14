<?php
require_once __DIR__ . '/../includes/bootstrap.php';

if (current_user() && current_user()['role'] === 'admin') {
    redirect('/warnet-management/admin/dashboard.php');
}

$adminCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
$error = '';

if (is_post()) {
    verify_csrf();
    $identity = trim((string)($_POST['identity'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    $stmt = $pdo->prepare("SELECT id,full_name,username,email,role,password_hash,status
                           FROM users
                           WHERE (username=? OR email=?) AND role='admin'
                           LIMIT 1");
    $stmt->execute([$identity, $identity]);
    $user = $stmt->fetch();

    if ($user && $user['status'] === 'active' && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        unset($user['password_hash']);
        $_SESSION['user'] = $user;
        redirect('/warnet-management/admin/dashboard.php');
    }
    $error = 'Login administrator tidak valid. Periksa username dan password admin.';
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login Admin NETZONE</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/css/app.css" rel="stylesheet">
</head>
<body>
<div class="auth-wrap">
  <div class="auth-card">
    <div class="auth-brand">NET<span style="color:#22bddd">ZONE</span></div>
    <div class="auth-sub">Login khusus administrator NETZONE</div>
    <?php if ($error): ?>
      <div class="alert alert-danger small"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post" autocomplete="on">
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label">Username Admin</label>
        <input class="form-control" name="identity" autocomplete="username" required autofocus>
      </div>
      <div class="mb-3">
        <label class="form-label">Password Admin</label>
        <input class="form-control" type="password" name="password" autocomplete="current-password" required>
      </div>
      <button class="btn btn-primary w-100 mt-2">Masuk Dashboard Admin <i class="bi bi-arrow-right ms-1"></i></button>
    </form>
    <div class="auth-register-prompt">
      Belum memiliki akun administrator?
      <a href="admin-register.php">Daftar Admin</a>
      <small class="d-block mt-1">Pendaftaran hanya aktif jika belum ada akun admin.</small>
    </div>
    <div class="auth-foot"><a href="/warnet-management/">← Kembali ke Dashboard Pelanggan</a></div>
  </div>
</div>
</body>
</html>

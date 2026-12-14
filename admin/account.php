<?php
require_once __DIR__ . '/../includes/admin_check.php';

$pageTitle = 'Pengaturan Akun Admin';
$adminId = (int) (current_user()['id'] ?? 0);
$error = '';

if ($adminId < 1) {
    http_response_code(403);
    exit('Sesi administrator tidak valid. Silakan login kembali.');
}

$loadAdmin = $pdo->prepare("SELECT id, full_name, username, password_hash, status, created_at
                            FROM users
                            WHERE id = ? AND role = 'admin'
                            LIMIT 1");
$loadAdmin->execute([$adminId]);
$admin = $loadAdmin->fetch();
$formUsername = $admin['username'] ?? '';

if (!$admin || $admin['status'] !== 'active') {
    $_SESSION = [];
    session_destroy();
    redirect('/warnet-management/auth/login.php');
}

if (is_post()) {
    verify_csrf();

    $currentPassword = (string) ($_POST['current_password'] ?? '');
    $newUsername = trim((string) ($_POST['username'] ?? ''));
    $newPassword = (string) ($_POST['new_password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    try {
        if ($currentPassword === '') {
            throw new RuntimeException('Masukkan password saat ini untuk mengonfirmasi perubahan.');
        }

        if (!password_verify($currentPassword, $admin['password_hash'])) {
            throw new RuntimeException('Password saat ini tidak sesuai. Perubahan tidak disimpan.');
        }

        if (!preg_match('/^[A-Za-z0-9._-]{4,40}$/', $newUsername)) {
            throw new RuntimeException('Username harus 4–40 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.');
        }

        if ($newPassword !== '' && strlen($newPassword) < 8) {
            throw new RuntimeException('Password baru minimal 8 karakter.');
        }

        if ($newPassword !== $confirmPassword) {
            throw new RuntimeException('Konfirmasi password baru tidak sama.');
        }

        $checkUsername = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ? AND id <> ?');
        $checkUsername->execute([$newUsername, $adminId]);
        if ((int) $checkUsername->fetchColumn() > 0) {
            throw new RuntimeException('Username tersebut sudah digunakan akun lain. Silakan pilih username berbeda.');
        }

        if ($newPassword !== '') {
            $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $update = $pdo->prepare("UPDATE users
                                     SET username = ?, password_hash = ?
                                     WHERE id = ? AND role = 'admin' AND status = 'active'");
            $update->execute([$newUsername, $passwordHash, $adminId]);
        } else {
            $update = $pdo->prepare("UPDATE users
                                     SET username = ?
                                     WHERE id = ? AND role = 'admin' AND status = 'active'");
            $update->execute([$newUsername, $adminId]);
        }

        // Keep the active session in sync with the updated account.
        $_SESSION['user']['username'] = $newUsername;
        session_regenerate_id(true);

        flash('success', $newPassword !== ''
            ? 'Username dan password admin berhasil diperbarui.'
            : 'Username admin berhasil diperbarui. Password tetap seperti sebelumnya.');
        redirect('/warnet-management/admin/account.php');
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            $error = 'Username tersebut sudah digunakan. Silakan pilih username lain.';
        } else {
            $error = 'Pengaturan akun gagal disimpan. Silakan coba kembali.';
        }
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    }

    // Preserve the submitted username in the form, but never refill passwords.
    $formUsername = $newUsername;
}

require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
  <div>
    <h2>Pengaturan Akun Admin</h2>
    <p>Perbarui username dan password yang digunakan untuk masuk ke dashboard NETZONE.</p>
  </div>
  <span class="badge text-bg-light p-2"><i class="bi bi-shield-lock me-1"></i> Akun Administrator</span>
</div>

<?php if ($error): ?>
  <div class="alert alert-danger" role="alert"><i class="bi bi-exclamation-circle me-2"></i><?= e($error) ?></div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-xl-7">
    <div class="panel account-panel">
      <div class="account-panel-heading">
        <div class="account-icon"><i class="bi bi-person-gear"></i></div>
        <div>
          <h5 class="panel-title mb-1">Ubah Username dan Password</h5>
          <p class="muted mb-0">Isi password saat ini untuk mengonfirmasi setiap perubahan.</p>
        </div>
      </div>

      <form method="post" autocomplete="off">
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label" for="username">Username Admin</label>
          <input class="form-control" id="username" name="username" type="text"
                 value="<?= e($formUsername) ?>" minlength="4" maxlength="40"
                 pattern="[A-Za-z0-9._-]{3,40}" autocomplete="username" required>
          <div class="form-text">4–40 karakter. Gunakan huruf, angka, titik, _ atau -.</div>
        </div>

        <div class="account-divider"><span>Verifikasi Keamanan</span></div>
        <div class="mb-3">
          <label class="form-label" for="current_password">Password Saat Ini</label>
          <input class="form-control" id="current_password" name="current_password" type="password"
                 autocomplete="current-password" required>
        </div>

        <div class="account-divider"><span>Password Baru (Opsional)</span></div>
        <div class="mb-3">
          <label class="form-label" for="new_password">Password Baru</label>
          <input class="form-control" id="new_password" name="new_password" type="password"
                 minlength="8" autocomplete="new-password">
          <div class="form-text">Kosongkan jika hanya ingin mengganti username. Minimal 8 karakter jika diubah.</div>
        </div>
        <div class="mb-4">
          <label class="form-label" for="confirm_password">Konfirmasi Password Baru</label>
          <input class="form-control" id="confirm_password" name="confirm_password" type="password"
                 minlength="8" autocomplete="new-password">
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
          <button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle me-1"></i> Simpan Perubahan</button>
          <a class="btn btn-light" href="dashboard.php">Kembali ke Dashboard</a>
        </div>
      </form>
    </div>
  </div>

  <div class="col-xl-5">
    <div class="panel account-info-panel">
      <div class="account-info-top">
        <div class="account-avatar"><i class="bi bi-person-fill"></i></div>
        <div>
          <span class="account-role">ADMINISTRATOR</span>
          <h5><?= e($admin['full_name']) ?></h5>
          <span class="badge-soft status-active">Akun Aktif</span>
        </div>
      </div>
      <div class="account-info-list">
        <div><small>Username saat ini</small><strong><?= e($admin['username']) ?></strong></div>
        <div><small>Terdaftar sejak</small><strong><?= e(dt($admin['created_at'], 'd F Y')) ?></strong></div>
      </div>
    </div>

    <div class="account-security-note">
      <i class="bi bi-shield-check"></i>
      <div>
        <strong>Tips keamanan akun</strong>
        <ul>
          <li>Gunakan password minimal 8 karakter.</li>
          <li>Jangan gunakan password yang sama dengan akun lain.</li>
          <li>Jangan bagikan username dan password kepada pelanggan.</li>
          <li>Setelah perubahan berhasil, gunakan kredensial baru pada login berikutnya.</li>
        </ul>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

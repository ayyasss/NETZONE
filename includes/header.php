<?php
$pageTitle = $pageTitle ?? 'NETZONE';
$user = current_user();
$isPublicPage = str_contains(str_replace('\\', '/', $_SERVER['PHP_SELF'] ?? ''), '/customer/');
$isAdmin = !$isPublicPage && ($user['role'] ?? '') === 'admin';
$publicMode = !$isAdmin;
$flashMessage = pull_flash();
$base = '/warnet-management';
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> | NETZONE</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= $base ?>/assets/css/app.css?v=20261208-2" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
</head>
<body class="<?= $publicMode ? 'public-body' : 'admin-body' ?>">
<div class="app-shell <?= $publicMode ? 'public-shell' : '' ?>">
  <aside class="sidebar <?= $publicMode ? 'public-sidebar' : '' ?>" id="sidebar">
    <a class="brand" href="<?= $isAdmin ? "$base/admin/dashboard.php" : "$base/customer/dashboard.php" ?>">
      <span class="brand-mark"><i class="bi bi-wifi"></i></span>
      <span>NET<span class="brand-accent">ZONE</span><small>INTERNET CAFÉ SYSTEM</small></span>
    </a>
    <div class="sidebar-caption"><?= $publicMode ? 'LAYANAN PELANGGAN' : 'MENU UTAMA' ?></div>
    <nav class="side-nav">
      <?php if ($isAdmin): ?>
        <a class="nav-link <?= str_contains($_SERVER['PHP_SELF'],'dashboard')?'active':'' ?>" href="<?= $base ?>/admin/dashboard.php"><i class="bi bi-grid-1x2"></i> Dashboard</a>
        <a class="nav-link <?= str_contains($_SERVER['PHP_SELF'],'computers')?'active':'' ?>" href="<?= $base ?>/admin/computers/"><i class="bi bi-pc-display"></i> Komputer</a>
        <a class="nav-link <?= str_contains($_SERVER['PHP_SELF'],'customers')?'active':'' ?>" href="<?= $base ?>/admin/customers/"><i class="bi bi-people"></i> Pelanggan</a>
        <a class="nav-link <?= str_contains($_SERVER['PHP_SELF'],'packages')?'active':'' ?>" href="<?= $base ?>/admin/packages/"><i class="bi bi-box-seam"></i> Paket Internet</a>
        <a class="nav-link <?= str_contains($_SERVER['PHP_SELF'],'bookings')?'active':'' ?>" href="<?= $base ?>/admin/bookings/"><i class="bi bi-calendar-check"></i> Booking</a>
        <a class="nav-link <?= str_contains($_SERVER['PHP_SELF'],'sessions')?'active':'' ?>" href="<?= $base ?>/admin/sessions/"><i class="bi bi-stopwatch"></i> Billing / Sesi</a>
        <a class="nav-link <?= str_contains($_SERVER['PHP_SELF'],'transactions')?'active':'' ?>" href="<?= $base ?>/admin/transactions/"><i class="bi bi-receipt"></i> Transaksi</a>
        <a class="nav-link <?= str_contains($_SERVER['PHP_SELF'],'reports')?'active':'' ?>" href="<?= $base ?>/admin/reports/"><i class="bi bi-bar-chart-line"></i> Laporan</a>
        <a class="nav-link <?= str_contains($_SERVER['PHP_SELF'],'account')?'active':'' ?>" href="<?= $base ?>/admin/account.php"><i class="bi bi-person-gear"></i> Akun Admin</a>
      <?php else: ?>
        <a class="nav-link <?= str_contains($_SERVER['PHP_SELF'],'dashboard')?'active':'' ?>" href="<?= $base ?>/customer/dashboard.php"><i class="bi bi-grid-1x2"></i> Beranda</a>
        <a class="nav-link" href="<?= $base ?>/customer/dashboard.php#booking-section"><i class="bi bi-calendar-check"></i> Booking Komputer</a>
        <a class="nav-link <?= str_contains($_SERVER['PHP_SELF'],'packages')?'active':'' ?>" href="<?= $base ?>/customer/packages.php"><i class="bi bi-box-seam"></i> Paket Internet</a>
      <?php endif; ?>
    </nav>
    <div class="sidebar-bottom">
      <div class="support-card"><i class="bi bi-shield-check"></i><strong><?= $publicMode ? 'Internet nyaman, tanpa ribet' : 'NETZONE Secure' ?></strong><span><?= $publicMode ? 'Pilih komputer, booking jadwal, dan mulai bermain.' : 'Kelola operasional warnet dengan lebih mudah.' ?></span></div>
      <?php if ($isAdmin): ?>
        <a class="nav-link logout-link" href="<?= $base ?>/auth/logout.php"><i class="bi bi-box-arrow-left"></i> Keluar</a>
      <?php endif; ?>
    </div>
  </aside>
  <main class="main-area">
    <header class="topbar <?= $publicMode ? 'public-topbar' : '' ?>">
      <button class="btn-icon d-lg-none" id="sidebarToggle" aria-label="Buka menu"><i class="bi bi-list"></i></button>
      <div class="topbar-title"><?= e($pageTitle) ?><span><?= $publicMode ? 'Nikmati layanan internet dan gaming NETZONE.' : 'Selamat datang kembali di NETZONE' ?></span></div>
      <div class="topbar-user">
        <?php if ($isAdmin): ?>
          <div class="avatar"><?= e(strtoupper(substr($user['full_name'] ?? 'A',0,1))) ?></div>
          <div><strong><?= e($user['full_name'] ?? 'Administrator') ?></strong><small>Administrator</small></div>
        <?php else: ?>
          <a class="admin-login-link" href="<?= $base ?>/auth/login.php"><i class="bi bi-shield-lock"></i><span>Login Admin</span></a>
        <?php endif; ?>
      </div>
    </header>
    <section class="content-area <?= $publicMode ? 'public-content' : '' ?>">
      <?php if ($flashMessage): ?>
        <div class="alert alert-<?= e($flashMessage['type']) ?> alert-dismissible fade show" role="alert">
          <?= e($flashMessage['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>

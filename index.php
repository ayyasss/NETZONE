<?php
require_once __DIR__ . '/includes/bootstrap.php';
// Halaman utama selalu menampilkan dashboard publik. Login admin hanya melalui tombol Login Admin.
redirect('/warnet-management/customer/dashboard.php');

<?php
require_once __DIR__ . '/../includes/bootstrap.php';
flash('info', 'Pelanggan tidak perlu mendaftar atau login. Silakan gunakan dashboard pelanggan untuk memulai billing.');
redirect('/warnet-management/customer/dashboard.php');

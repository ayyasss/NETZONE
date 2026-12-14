<?php
require_once __DIR__ . '/includes/bootstrap.php';

$adminCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();

if ($adminCount > 0) {
    redirect('/warnet-management/auth/login.php');
}

redirect('/warnet-management/auth/admin-register.php');

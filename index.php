<?php
// index.php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    verifyAccountStatus($pdo);
    $role = getCurrentUserRole();
    if ($role === 'employee') header("Location: employee/dashboard.php");
    elseif ($role === 'agent') header("Location: agent/dashboard.php");
    elseif ($role === 'admin') header("Location: admin/dashboard.php");
    exit();
} else {
    header("Location: auth/login.php");
    exit();
}
?>

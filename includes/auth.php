<?php
session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function redirectIfNotLoggedIn() {
    if (!isLoggedIn()) {
        header("Location: ../auth/login.php");
        exit();
    }
}

function requireRole($role) {
    redirectIfNotLoggedIn();
    if ($_SESSION['role'] !== $role) {
        die("Access denied. You must be a(n) " . htmlspecialchars($role) . " to view this page.");
    }
}

function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

function getCurrentUserRole() {
    return $_SESSION['role'] ?? null;
}

// Ensure the user hasn't been disabled
function verifyAccountStatus($pdo) {
    if (isLoggedIn()) {
        $stmt = $pdo->prepare("SELECT status FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $status = $stmt->fetchColumn();
        
        if ($status !== 'active') {
            session_destroy();
            header("Location: ../auth/login.php?error=Account disabled");
            exit();
        }
    }
}
?>

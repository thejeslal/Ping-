<?php
// includes/header.php
require_once __DIR__ . '/auth.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PING - IT Service Desk</title>
    <link rel="stylesheet" href="/ping/assets/css/style.css">
</head>
<body>
    <header>
        <a href="/ping/" class="logo">PING</a>
        <nav>
            <?php if (isLoggedIn()): ?>
                <span style="margin-right:20px; color:#666;">Welcome, <?= htmlspecialchars($_SESSION['name']) ?> (<?= htmlspecialchars(ucfirst($_SESSION['role'])) ?>)</span>
                <?php if ($_SESSION['role'] === 'employee'): ?>
                    <a href="/ping/employee/dashboard.php">Dashboard</a>
                    <a href="/ping/employee/create_request.php">Create Request</a>
                <?php elseif ($_SESSION['role'] === 'agent'): ?>
                    <a href="/ping/agent/dashboard.php">Dashboard</a>
                    <a href="/ping/agent/my_requests.php">My Tickets</a>
                    <a href="/ping/agent/new_requests.php">New Requests</a>
                    <a href="/ping/agent/search.php">Search</a>
                <?php elseif ($_SESSION['role'] === 'admin'): ?>
                    <a href="/ping/admin/dashboard.php">Dashboard</a>
                    <a href="/ping/admin/assignment.php">Assignments</a>
                    <a href="/ping/admin/escalation.php">Escalation</a>
                    <a href="/ping/admin/users.php">Users</a>
                    <a href="/ping/admin/agents.php">Agents</a>
                    <a href="/ping/admin/services.php">Services</a>
                    <a href="/ping/admin/reports.php">Reports</a>
                <?php endif; ?>
                <a href="/ping/auth/logout.php" class="btn btn-secondary" style="margin-left:15px; color:white;">Logout</a>
            <?php else: ?>
                <a href="/ping/auth/login.php">Login</a>
                <a href="/ping/auth/register.php">Register</a>
            <?php endif; ?>
        </nav>
    </header>
    <main class="container">

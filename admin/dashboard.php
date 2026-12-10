<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
requireRole('admin');

$stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'employee'");
$empCount = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'agent'");
$agentCount = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT status, COUNT(*) as count FROM requests GROUP BY status");
$reqCounts = [];
$totalReqs = 0;
while($r = $stmt->fetch()) {
    $reqCounts[$r['status']] = $r['count'];
    $totalReqs += $r['count'];
}

$new = $reqCounts['New'] ?? 0;
$inProgress = $reqCounts['In Progress'] ?? 0;
$waiting = $reqCounts['Waiting for Employee'] ?? 0;
$resolved = $reqCounts['Resolved'] ?? 0;
$closed = $reqCounts['Closed'] ?? 0;

// Requests by service
$stmt = $pdo->query("SELECT s.name, COUNT(r.id) as count FROM services s LEFT JOIN requests r ON s.id = r.service_id GROUP BY s.id");
$serviceCounts = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<h2>Admin Dashboard</h2>
<hr style="margin-bottom: 20px; border: 0; border-top: 1px solid var(--border-color);">

<div class="dashboard-stats">
    <div class="stat-card">
        <h3>Total Employees</h3>
        <div class="number"><?= $empCount ?></div>
    </div>
    <div class="stat-card">
        <h3>Total Agents</h3>
        <div class="number"><?= $agentCount ?></div>
    </div>
    <div class="stat-card">
        <h3>Total Requests</h3>
        <div class="number"><?= $totalReqs ?></div>
    </div>
</div>

<div class="dashboard-stats">
    <div class="stat-card" style="background:#e0f2fe;">
        <h3>Open Requests</h3>
        <div class="number"><?= $new + $inProgress + $waiting ?></div>
    </div>
    <div class="stat-card" style="background:#fef3c7;">
        <h3>In Progress</h3>
        <div class="number"><?= $inProgress ?></div>
    </div>
    <div class="stat-card" style="background:#d1fae5;">
        <h3>Resolved / Closed</h3>
        <div class="number"><?= $resolved + $closed ?></div>
    </div>
</div>

<h3>Requests by Service</h3>
<table style="margin-top: 15px;">
    <thead>
        <tr>
            <th>Service</th>
            <th>Total Requests</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach($serviceCounts as $sc): ?>
        <tr>
            <td><?= htmlspecialchars($sc['name']) ?></td>
            <td><?= $sc['count'] ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php require_once '../includes/footer.php'; ?>

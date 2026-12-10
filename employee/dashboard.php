<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
requireRole('employee');
verifyAccountStatus($pdo);

$user_id = getCurrentUserId();

// Fetch counts
$stmt = $pdo->prepare("SELECT status, COUNT(*) as count FROM requests WHERE user_id = ? GROUP BY status");
$stmt->execute([$user_id]);
$statusCounts = [];
$totalRequests = 0;
while ($row = $stmt->fetch()) {
    $statusCounts[$row['status']] = $row['count'];
    $totalRequests += $row['count'];
}

$new = $statusCounts['New'] ?? 0;
$inProgress = ($statusCounts['In Progress'] ?? 0) + ($statusCounts['Assigned'] ?? 0) + ($statusCounts['Waiting for Employee'] ?? 0);
$resolved = $statusCounts['Resolved'] ?? 0;
$closed = $statusCounts['Closed'] ?? 0;

// Fetch recent requests (limit 5)
$stmt = $pdo->prepare("SELECT r.*, s.name as service_name FROM requests r JOIN services s ON r.service_id = s.id WHERE r.user_id = ? ORDER BY r.created_at DESC LIMIT 5");
$stmt->execute([$user_id]);
$recentRequests = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<h2>My Dashboard</h2>
<hr style="margin-bottom: 20px; border: 0; border-top: 1px solid var(--border-color);">

<div class="dashboard-stats">
    <div class="stat-card">
        <h3>Total Requests</h3>
        <div class="number"><?= $totalRequests ?></div>
    </div>
    <div class="stat-card">
        <h3>New</h3>
        <div class="number"><?= $new ?></div>
    </div>
    <div class="stat-card">
        <h3>In Progress</h3>
        <div class="number"><?= $inProgress ?></div>
    </div>
    <div class="stat-card">
        <h3>Resolved / Closed</h3>
        <div class="number"><?= $resolved + $closed ?></div>
    </div>
</div>

<div style="margin-bottom: 20px;">
    <a href="create_request.php" class="btn">Create New Request</a>
    <a href="my_requests.php" class="btn btn-secondary" style="margin-left:10px;">View All Requests</a>
</div>

<h3>Recent Requests</h3>
<table>
    <thead>
        <tr>
            <th>Request No.</th>
            <th>Subject</th>
            <th>Service</th>
            <th>Priority</th>
            <th>Status</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($recentRequests as $req): ?>
        <tr>
            <td><?= htmlspecialchars($req['request_number']) ?></td>
            <td><?= htmlspecialchars($req['subject']) ?></td>
            <td><?= htmlspecialchars($req['service_name']) ?></td>
            <td><span class="badge badge-<?= str_replace(' ', '', $req['current_priority']) ?>"><?= htmlspecialchars($req['current_priority']) ?></span></td>
            <td><span class="badge badge-<?= str_replace(' ', '', $req['status']) ?>"><?= htmlspecialchars($req['status']) ?></span></td>
            <td><a href="request_details.php?id=<?= $req['id'] ?>">View</a></td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($recentRequests)): ?>
        <tr><td colspan="6">No requests found.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once '../includes/footer.php'; ?>

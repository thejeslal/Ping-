<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/dsa_classes.php';
requireRole('agent');
verifyAccountStatus($pdo);

$agent_id = getCurrentUserId();
$sort_by = $_GET['sort'] ?? 'date';

// Counts
$stmt = $pdo->prepare("SELECT COUNT(*) FROM requests WHERE status = 'New'");
$stmt->execute();
$newRequestsCount = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT status, COUNT(*) as count FROM requests WHERE assigned_agent_id = ? GROUP BY status");
$stmt->execute([$agent_id]);
$counts = [];
while($row = $stmt->fetch()) $counts[$row['status']] = $row['count'];

$active = ($counts['Assigned'] ?? 0) + ($counts['In Progress'] ?? 0);
$waiting = $counts['Waiting for Employee'] ?? 0;
$resolved = $counts['Resolved'] ?? 0;

// Active assigned requests
$stmt = $pdo->prepare("SELECT r.*, s.name as service_name FROM requests r JOIN services s ON r.service_id = s.id WHERE r.assigned_agent_id = ? AND r.status IN ('Assigned', 'In Progress', 'Waiting for Employee')");
$stmt->execute([$agent_id]);
$workloadRequests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Apply sorting algorithm
if ($sort_by === 'priority') {
    // Phase 3: Insertion Sort for priority ordering (Critical -> High -> Medium -> Low)
    $sortedWorkload = SearchSort::insertionSortPriority($workloadRequests);
} else {
    // Phase 3: Merge Sort for chronological order (Newest first)
    $sortedWorkload = SearchSort::mergeSortDateDesc($workloadRequests);
}

require_once '../includes/header.php';
?>

<h2>Agent Dashboard</h2>
<hr style="margin-bottom: 20px; border: 0; border-top: 1px solid var(--border-color);">

<div class="dashboard-stats">
    <div class="stat-card">
        <h3>New Unassigned</h3>
        <div class="number"><?= $newRequestsCount ?></div>
        <a href="new_requests.php" style="font-size: 12px;">View Queue</a>
    </div>
    <div class="stat-card">
        <h3>My Active Requests</h3>
        <div class="number"><?= $active ?></div>
        <a href="my_requests.php" style="font-size: 12px;">View All</a>
    </div>
    <div class="stat-card">
        <h3>Waiting for Employee</h3>
        <div class="number"><?= $waiting ?></div>
    </div>
    <div class="stat-card">
        <h3>Resolved / Closed</h3>
        <div class="number"><?= $resolved + ($counts['Closed'] ?? 0) ?></div>
    </div>
</div>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; margin-top: 25px;">
    <h3 style="margin: 0;">My Active Workload</h3>
    <form method="GET" style="margin: 0; display: flex; align-items: center; gap: 10px;">
        <label for="sort" style="font-size: 14px; font-weight: bold; margin: 0;">Sort By:</label>
        <select name="sort" id="sort" onchange="this.form.submit()" style="padding: 6px 12px; border-radius: 4px; border: 1px solid var(--border-color); background: white;">
            <option value="date" <?= $sort_by === 'date' ? 'selected' : '' ?>>Date Created (Newest)</option>
            <option value="priority" <?= $sort_by === 'priority' ? 'selected' : '' ?>>Priority (Highest)</option>
        </select>
    </form>
</div>

<table>
    <thead>
        <tr>
            <th>Request No.</th>
            <th>Subject</th>
            <th>Service</th>
            <th>Priority</th>
            <th>Status</th>
            <th>Created</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($sortedWorkload as $req): ?>
        <tr>
            <td><strong><?= htmlspecialchars($req['request_number']) ?></strong></td>
            <td><?= htmlspecialchars($req['subject']) ?></td>
            <td><?= htmlspecialchars($req['service_name']) ?></td>
            <td><span class="badge badge-<?= str_replace(' ', '', $req['current_priority']) ?>"><?= htmlspecialchars($req['current_priority']) ?></span></td>
            <td><span class="badge badge-<?= str_replace(' ', '', $req['status']) ?>"><?= htmlspecialchars($req['status']) ?></span></td>
            <td><?= date('d-m-Y H:i', strtotime($req['created_at'])) ?></td>
            <td><a href="request_details.php?id=<?= $req['id'] ?>" class="btn" style="padding: 5px 12px; font-size: 12px;">Work</a></td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($sortedWorkload)): ?>
        <tr><td colspan="7">No active requests assigned to you.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once '../includes/footer.php'; ?>

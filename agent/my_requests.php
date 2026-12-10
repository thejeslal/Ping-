<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/dsa_classes.php';
requireRole('agent');

$agent_id = getCurrentUserId();
$sort_by = $_GET['sort'] ?? 'date';

// Fetch all agent's requests
$stmt = $pdo->prepare("SELECT r.*, s.name as service_name FROM requests r JOIN services s ON r.service_id = s.id WHERE r.assigned_agent_id = ?");
$stmt->execute([$agent_id]);
$requests = $stmt->fetchAll();

// Apply sorting based on user selection
if ($sort_by === 'priority') {
    // Phase 3: Insertion Sort for priority ordering
    $sortedRequests = SearchSort::insertionSortPriority($requests);
} else {
    // Phase 3: Merge Sort for chronological order (Newest first)
    $sortedRequests = SearchSort::mergeSortDateDesc($requests);
}

require_once '../includes/header.php';
?>

<div style="display: flex; justify-content: space-between; align-items: center;">
    <h2>My Assigned Tickets</h2>
    <form method="GET" style="margin: 0; display: flex; align-items: center; gap: 10px;">
        <label for="sort" style="font-size: 14px; font-weight: bold; margin: 0;">Sort By:</label>
        <select name="sort" id="sort" onchange="this.form.submit()" style="padding: 6px 12px; border-radius: 4px; border: 1px solid var(--border-color); background: white;">
            <option value="date" <?= $sort_by === 'date' ? 'selected' : '' ?>>Date Created (Newest)</option>
            <option value="priority" <?= $sort_by === 'priority' ? 'selected' : '' ?>>Priority (Highest)</option>
        </select>
    </form>
</div>
<hr style="margin-bottom: 20px; border: 0; border-top: 1px solid var(--border-color);">

<table>
    <thead>
        <tr>
            <th>Request No.</th>
            <th>Subject</th>
            <th>Service</th>
            <th>Priority</th>
            <th>Status</th>
            <th>Updated</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($sortedRequests as $req): ?>
        <tr>
            <td><?= htmlspecialchars($req['request_number']) ?></td>
            <td><?= htmlspecialchars($req['subject']) ?></td>
            <td><?= htmlspecialchars($req['service_name']) ?></td>
            <td><span class="badge badge-<?= str_replace(' ', '', $req['current_priority']) ?>"><?= htmlspecialchars($req['current_priority']) ?></span></td>
            <td><span class="badge badge-<?= str_replace(' ', '', $req['status']) ?>"><?= htmlspecialchars($req['status']) ?></span></td>
            <td><?= date('d-m-Y H:i', strtotime($req['updated_at'])) ?></td>
            <td><a href="request_details.php?id=<?= $req['id'] ?>">View</a></td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($sortedRequests)): ?>
        <tr><td colspan="7">No requests found.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once '../includes/footer.php'; ?>

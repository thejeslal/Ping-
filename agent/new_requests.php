<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/dsa_workflows.php';
requireRole('agent');

$agent_id = getCurrentUserId();

// Handle accept request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accept_request'])) {
    $req_id = filter_input(INPUT_POST, 'request_id', FILTER_VALIDATE_INT) ?: 0;
    $graph = pingBuildSupportGraph($pdo);
    try {
        $pdo->beginTransaction();
        $requestStmt = $pdo->prepare("SELECT service_id FROM requests WHERE id = ? AND status = 'New' FOR UPDATE");
        $requestStmt->execute([$req_id]);
        $serviceId = (int)$requestStmt->fetchColumn();
        if (!$serviceId || !pingAgentSupportsService($graph, (int)$agent_id, $serviceId)) {
            throw new RuntimeException('This request is not available or your account is not assigned to support this service.');
        }
        $stmt = $pdo->prepare("UPDATE requests SET assigned_agent_id = ?, status = 'Assigned' WHERE id = ? AND status = 'New'");
        $stmt->execute([$agent_id, $req_id]);
        if ($stmt->rowCount() !== 1) throw new RuntimeException('This request has already been accepted.');
        $history = $pdo->prepare("INSERT INTO request_history (request_id, user_id, action, old_value, new_value) VALUES (?, ?, 'Assigned Agent', 'Not Assigned', ?)");
        $history->execute([$req_id, $agent_id, $_SESSION['name']]);
        $history = $pdo->prepare("INSERT INTO request_history (request_id, user_id, action, old_value, new_value) VALUES (?, ?, 'Status Changed', 'New', 'Assigned')");
        $history->execute([$req_id, $agent_id]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('PING agent acceptance: ' . $e->getMessage());
    }
    header('Location: request_details.php?id=' . $req_id);
    exit();
}

// Fetch all unassigned new requests ordered by creation time (FIFO incoming queue)
$stmt = $pdo->prepare("SELECT r.*, s.name as service_name FROM requests r JOIN services s ON r.service_id = s.id WHERE r.status = 'New' ORDER BY r.created_at ASC");
$stmt->execute();
$newRequests = $stmt->fetchAll();

// Enqueue into our LinkedListQueue structure to simulate FIFO ticket processing
$requestQueue = new LinkedListQueue();
foreach ($newRequests as $req) {
    $requestQueue->enqueue($req);
}

// Dequeue elements in FIFO order for table presentation
$fifoRequests = [];
while (!$requestQueue->isEmpty()) {
    $fifoRequests[] = $requestQueue->dequeue();
}

require_once '../includes/header.php';
?>

<div style="display: flex; justify-content: space-between; align-items: center;">
    <div>
        <h2>New Requests Queue (FIFO)</h2>
        <p style="margin: 4px 0 0 0; color: #64748b; font-size: 13px;">Incoming unassigned tickets processed in First-In, First-Out order via LinkedListQueue.</p>
    </div>
    <span class="badge" style="background: #e0f2fe; color: #0369a1; font-size: 13px; padding: 6px 14px;">Queue Length: <?= count($fifoRequests) ?></span>
</div>
<hr style="margin-bottom: 20px; border: 0; border-top: 1px solid var(--border-color);">

<table>
    <thead>
        <tr>
            <th>Queue Position</th>
            <th>Request No.</th>
            <th>Subject</th>
            <th>Service</th>
            <th>Priority</th>
            <th>Submitted At</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($fifoRequests as $idx => $req): ?>
        <tr>
            <td><strong style="color: var(--primary-color);">#<?= $idx + 1 ?></strong></td>
            <td><?= htmlspecialchars($req['request_number']) ?></td>
            <td><?= htmlspecialchars($req['subject']) ?></td>
            <td><?= htmlspecialchars($req['service_name']) ?></td>
            <td><span class="badge badge-<?= str_replace(' ', '', $req['current_priority']) ?>"><?= htmlspecialchars($req['current_priority']) ?></span></td>
            <td><?= date('d-m-Y H:i', strtotime($req['created_at'])) ?></td>
            <td>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="request_id" value="<?= $req['id'] ?>">
                    <button type="submit" name="accept_request" class="btn">Accept</button>
                </form>
                <a href="request_details.php?id=<?= $req['id'] ?>" class="btn btn-secondary">View</a>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($fifoRequests)): ?>
        <tr><td colspan="7">No new requests in the queue.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once '../includes/footer.php'; ?>

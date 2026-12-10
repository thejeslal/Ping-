<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/dsa_workflows.php';
requireRole('admin');

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_agent'])) {
    $req_id = filter_input(INPUT_POST, 'request_id', FILTER_VALIDATE_INT) ?: 0;
    $agent_id = filter_input(INPUT_POST, 'agent_id', FILTER_VALIDATE_INT) ?: 0;
    $graph = pingBuildSupportGraph($pdo);

    try {
        $pdo->beginTransaction();
        $requestStmt = $pdo->prepare("SELECT service_id FROM requests WHERE id = ? AND status = 'New' FOR UPDATE");
        $requestStmt->execute([$req_id]);
        $serviceId = (int)$requestStmt->fetchColumn();

        $agentStmt = $pdo->prepare("SELECT name FROM users WHERE id = ? AND role = 'agent' AND status = 'active'");
        $agentStmt->execute([$agent_id]);
        $agentName = $agentStmt->fetchColumn();

        if (!$serviceId || !$agentName || !pingAgentSupportsService($graph, $agent_id, $serviceId)) {
            throw new RuntimeException('The selected agent is not active, qualified for this service, or the request is no longer unassigned.');
        }

        $update = $pdo->prepare("UPDATE requests SET assigned_agent_id = ?, status = 'Assigned' WHERE id = ? AND status = 'New'");
        $update->execute([$agent_id, $req_id]);
        if ($update->rowCount() !== 1) throw new RuntimeException('The request has already been assigned. Refresh and try again.');

        $history = $pdo->prepare("INSERT INTO request_history (request_id, user_id, action, new_value) VALUES (?, ?, 'Assigned Agent', ?)");
        $history->execute([$req_id, getCurrentUserId(), $agentName]);
        $history = $pdo->prepare("INSERT INTO request_history (request_id, user_id, action, old_value, new_value) VALUES (?, ?, 'Status Changed', 'New', 'Assigned')");
        $history->execute([$req_id, getCurrentUserId()]);
        $pdo->commit();
        $success = 'Request assigned successfully.';
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = $e instanceof RuntimeException ? $e->getMessage() : 'Assignment failed. Please try again.';
        if (!($e instanceof RuntimeException)) error_log('PING admin assignment failed: ' . $e->getMessage());
    }
}

// Fetch all unassigned requests
$stmt = $pdo->query("SELECT r.*, s.name as service_name FROM requests r JOIN services s ON r.service_id = s.id WHERE r.status = 'New' ORDER BY r.created_at ASC");
$unassigned = $stmt->fetchAll();

// Fetch agents and their active workloads
$stmt = $pdo->query("
    SELECT u.id, u.name, 
           (SELECT COUNT(*) FROM requests WHERE assigned_agent_id = u.id AND status IN ('Assigned', 'In Progress', 'Waiting for Employee')) as active_requests
    FROM users u WHERE u.role = 'agent' AND u.status = 'active'
");
$allAgents = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Load services for each agent for the Greedy Algorithm
foreach ($allAgents as &$agent) {
    $stmt = $pdo->prepare("SELECT service_id FROM agent_services WHERE agent_id = ?");
    $stmt->execute([$agent['id']]);
    $agent['services'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
}

require_once '../includes/header.php';
?>

<h2>Request Assignment (Admin)</h2>
<hr style="margin-bottom: 20px; border: 0; border-top: 1px solid var(--border-color);">

<?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<table>
    <thead>
        <tr>
            <th>Request No.</th>
            <th>Subject</th>
            <th>Service</th>
            <th>Priority</th>
            <th>Recommended Agent</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($unassigned as $req): ?>
        <?php
            // Phase 4: Greedy Assignment Recommendation
            $recommended = AssignmentEngine::recommendAgent($allAgents, $req['service_id']);
        ?>
        <tr>
            <td><?= htmlspecialchars($req['request_number']) ?></td>
            <td><?= htmlspecialchars($req['subject']) ?></td>
            <td><?= htmlspecialchars($req['service_name']) ?></td>
            <td><span class="badge badge-<?= str_replace(' ', '', $req['current_priority']) ?>"><?= htmlspecialchars($req['current_priority']) ?></span></td>
            <td>
                <?php if ($recommended): ?>
                    <strong><?= htmlspecialchars($recommended['name']) ?></strong><br>
                    <small><?= $recommended['active_requests'] ?> Active Requests</small>
                <?php else: ?>
                    <span style="color:red;">No suitable agent</span>
                <?php endif; ?>
            </td>
            <td>
                <?php if ($recommended): ?>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="request_id" value="<?= $req['id'] ?>">
                    <input type="hidden" name="agent_id" value="<?= $recommended['id'] ?>">
                    <button type="submit" name="assign_agent" class="btn">Assign Recommended</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($unassigned)): ?>
        <tr><td colspan="6">No unassigned requests.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once '../includes/footer.php'; ?>

<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/dsa_workflows.php';
requireRole('employee');

$user_id = getCurrentUserId();
$success = '';
$error = '';

// Retrieve active service catalog categories
$stmt = $pdo->query("SELECT * FROM services WHERE status = 'active' ORDER BY name ASC");
$services = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $service_id = filter_input(INPUT_POST, 'service_id', FILTER_VALIDATE_INT) ?: 0;
    $request_type_id = filter_input(INPUT_POST, 'request_type_id', FILTER_VALIDATE_INT) ?: 0;
    $subject = trim($_POST['subject'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $priority = $_POST['priority'] ?? '';

    $allowedPriorities = ['Low', 'Medium', 'High', 'Critical'];
    $serviceTree = pingBuildActiveServiceTree($pdo);
    $validService = $service_id > 0 && pingServiceIsActiveInTree($serviceTree, $service_id);
    $typeStmt = $pdo->prepare("SELECT id FROM request_types WHERE id = ? AND service_id = ? AND status = 'active'");
    $typeStmt->execute([$request_type_id, $service_id]);
    $validType = (bool)$typeStmt->fetchColumn();

    if (!$validService || !$validType || $subject === '' || $description === '' || !in_array($priority, $allowedPriorities, true)) {
        $error = 'Please provide valid request details and select an active service and request type.';
    } else {
        // Phase I: stack-based priority weight, using the unchanged PriorityStack implementation.
        $priorityWeights = ['Critical' => 100, 'High' => 75, 'Medium' => 50, 'Low' => 25];
        $priorityStack = new PriorityStack();
        foreach (['Critical', 'High', 'Medium', 'Low'] as $level) {
            $priorityStack->push($priority === $level ? $priorityWeights[$level] : 0);
        }
        $calculatedWeight = 0;
        while (!$priorityStack->isEmpty()) {
            $value = $priorityStack->pop();
            if ($value > 0) { $calculatedWeight = $value; break; }
        }

        try {
            $pdo->beginTransaction();
            // Random suffix plus the UNIQUE constraint avoids COUNT(*) race conditions.
            $request_number = 'PING-' . date('Y') . '-' . str_pad((string)random_int(0, 99999), 5, '0', STR_PAD_LEFT);
            $stmt = $pdo->prepare("INSERT INTO requests (request_number, user_id, service_id, request_type_id, subject, description, requested_priority, current_priority, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'New')");
            $stmt->execute([$request_number, $user_id, $service_id, $request_type_id, $subject, $description, $priority, $priority]);
            $request_id = (int)$pdo->lastInsertId();

            $history = $pdo->prepare("INSERT INTO request_history (request_id, user_id, action, new_value) VALUES (?, ?, 'Created', 'Request submitted')");
            $history->execute([$request_id, $user_id]);
            $pdo->commit();

            $success = 'Request created successfully. Ticket Number: ' . htmlspecialchars($request_number) . ' (Priority Weight: ' . $calculatedWeight . ' pts)';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('PING request creation failed: ' . $e->getMessage());
            $error = 'Failed to create request. Please try again.';
        }
    }
}

require_once '../includes/header.php';
?>

<div class="auth-container" style="max-width: 600px;">
    <h2>Create Request</h2>
    <hr style="margin-bottom: 20px; border: 0; border-top: 1px solid var(--border-color);">
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <label>Service</label>
            <select name="service_id" id="service_id" required onchange="fetchRequestTypes(this.value)">
                <option value="">Select Service...</option>
                <?php foreach($services as $s): ?>
                    <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label>Request Type</label>
            <select name="request_type_id" id="request_type_id" required>
                <option value="">Select Request Type...</option>
            </select>
        </div>

        <div class="form-group">
            <label>Subject</label>
            <input type="text" name="subject" required>
        </div>

        <div class="form-group">
            <label>Description</label>
            <textarea name="description" rows="5" required></textarea>
        </div>

        <div class="form-group">
            <label>Requested Priority</label>
            <select name="priority" required>
                <option value="Low">Low</option>
                <option value="Medium">Medium</option>
                <option value="High">High</option>
                <option value="Critical">Critical</option>
            </select>
        </div>

        <button type="submit">Submit Request</button>
    </form>
</div>

<script>
function fetchRequestTypes(serviceId) {
    const typeSelect = document.getElementById('request_type_id');
    typeSelect.innerHTML = '<option value="">Loading...</option>';
    
    if(!serviceId) {
        typeSelect.innerHTML = '<option value="">Select Request Type...</option>';
        return;
    }
    
    fetch('get_request_types.php?service_id=' + serviceId)
        .then(response => response.json())
        .then(data => {
            typeSelect.innerHTML = '<option value="">Select Request Type...</option>';
            data.forEach(item => {
                const opt = document.createElement('option');
                opt.value = item.id;
                opt.textContent = item.name;
                typeSelect.appendChild(opt);
            });
        });
}
</script>

<?php require_once '../includes/footer.php'; ?>

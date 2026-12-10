<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
requireRole('employee');

$user_id = getCurrentUserId();
$req_id = $_GET['id'] ?? 0;

$stmt = $pdo->prepare("SELECT r.*, s.name as service_name, rt.name as type_name, u.name as agent_name 
                       FROM requests r 
                       JOIN services s ON r.service_id = s.id 
                       JOIN request_types rt ON r.request_type_id = rt.id 
                       LEFT JOIN users u ON r.assigned_agent_id = u.id 
                       WHERE r.id = ? AND r.user_id = ?");
$stmt->execute([$req_id, $user_id]);
$request = $stmt->fetch();

if (!$request) {
    die("Request not found or access denied.");
}

// Handle adding comment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_comment'])) {
    $comment = trim($_POST['comment']);
    if (!empty($comment)) {
        $stmt = $pdo->prepare("INSERT INTO request_comments (request_id, user_id, comment) VALUES (?, ?, ?)");
        $stmt->execute([$req_id, $user_id, $comment]);
        header("Location: request_details.php?id=$req_id");
        exit();
    }
}

// Handle confirm resolution
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['close_request'])) {
    $stmt = $pdo->prepare("UPDATE requests SET status = 'Closed', closed_at = NOW() WHERE id = ?");
    $stmt->execute([$req_id]);
    
    $stmt = $pdo->prepare("INSERT INTO request_history (request_id, user_id, action, old_value, new_value) VALUES (?, ?, 'Status Changed', 'Resolved', 'Closed')");
    $stmt->execute([$req_id, $user_id]);
    header("Location: request_details.php?id=$req_id");
    exit();
}

// Fetch comments
$stmt = $pdo->prepare("SELECT c.*, u.name as user_name, u.role FROM request_comments c JOIN users u ON c.user_id = u.id WHERE request_id = ? ORDER BY created_at ASC");
$stmt->execute([$req_id]);
$comments = $stmt->fetchAll();

// Fetch history
$stmt = $pdo->prepare("SELECT h.*, u.name as user_name FROM request_history h JOIN users u ON h.user_id = u.id WHERE request_id = ? ORDER BY created_at ASC");
$stmt->execute([$req_id]);
$history = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<div style="display: flex; justify-content: space-between; align-items: flex-start;">
    <div style="flex: 2; margin-right: 20px;">
        <h2><?= htmlspecialchars($request['request_number']) ?> - <?= htmlspecialchars($request['subject']) ?></h2>
        
        <div style="background: white; padding: 20px; border-radius: 8px; margin-top: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:15px;">
                <div><strong>Service:</strong> <?= htmlspecialchars($request['service_name']) ?></div>
                <div><strong>Request Type:</strong> <?= htmlspecialchars($request['type_name']) ?></div>
                <div><strong>Priority:</strong> <span class="badge badge-<?= str_replace(' ', '', $request['current_priority']) ?>"><?= $request['current_priority'] ?></span></div>
                <div><strong>Status:</strong> <span class="badge badge-<?= str_replace(' ', '', $request['status']) ?>"><?= $request['status'] ?></span></div>
                <div><strong>Assigned Agent:</strong> <?= htmlspecialchars($request['agent_name'] ?? 'Not Assigned') ?></div>
                <div><strong>Created:</strong> <?= $request['created_at'] ?></div>
            </div>
            
            <div style="margin-top: 20px;">
                <strong>Description:</strong><br>
                <div style="margin-top:5px; padding: 15px; background: #f8f9fa; border-radius: 4px; border: 1px solid var(--border-color);">
                    <?= nl2br(htmlspecialchars($request['description'])) ?>
                </div>
            </div>
            
            <?php if ($request['status'] === 'Resolved'): ?>
                <div style="margin-top: 20px; padding: 15px; background: #d1fae5; border: 1px solid #059669; border-radius: 4px;">
                    <strong>This request has been marked as Resolved.</strong>
                    <form method="POST" style="margin-top: 10px;">
                        <button type="submit" name="close_request" class="btn">Confirm Resolution & Close</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>

        <h3 style="margin-top: 30px;">Comments</h3>
        <div class="chat-box">
            <?php foreach ($comments as $c): ?>
                <div class="comment">
                    <div class="comment-meta">
                        <strong><?= htmlspecialchars($c['user_name']) ?> (<?= ucfirst($c['role']) ?>)</strong> - <?= $c['created_at'] ?>
                    </div>
                    <div><?= nl2br(htmlspecialchars($c['comment'])) ?></div>
                </div>
            <?php endforeach; ?>
            
            <?php if ($request['status'] !== 'Closed'): ?>
                <form method="POST" style="margin-top: 20px;">
                    <textarea name="comment" rows="3" placeholder="Add a comment..." required></textarea>
                    <button type="submit" name="add_comment" style="margin-top: 10px;">Add Comment</button>
                </form>
            <?php else: ?>
                <p><em>This request is closed. No further comments can be added.</em></p>
            <?php endif; ?>
        </div>
    </div>
    
    <div style="flex: 1;">
        <div style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
            <h3>Request History</h3>
            <ul style="list-style-type: none; padding-top:15px; font-size:13px;">
                <?php foreach ($history as $h): ?>
                    <li style="margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid var(--border-color);">
                        <strong><?= date('d M H:i', strtotime($h['created_at'])) ?></strong><br>
                        <?= htmlspecialchars($h['action']) ?> by <?= htmlspecialchars($h['user_name']) ?><br>
                        <?php if ($h['new_value']): ?>
                            <span style="color:var(--secondary-color);"><?= htmlspecialchars($h['old_value']) ?> &rarr; <?= htmlspecialchars($h['new_value']) ?></span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/dsa_classes.php';
requireRole('agent');

$agent_id = getCurrentUserId();
$req_id = $_GET['id'] ?? 0;

$stmt = $pdo->prepare("SELECT r.*, s.name as service_name, rt.name as type_name, u.name as employee_name, a.name as agent_name 
                       FROM requests r 
                       JOIN services s ON r.service_id = s.id 
                       JOIN request_types rt ON r.request_type_id = rt.id 
                       JOIN users u ON r.user_id = u.id
                       LEFT JOIN users a ON r.assigned_agent_id = a.id 
                       WHERE r.id = ?");
$stmt->execute([$req_id]);
$request = $stmt->fetch();

if (!$request) die("Request not found.");

// Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo->beginTransaction();
    
    if (isset($_POST['update_status'])) {
        $new_status = $_POST['status'];
        $new_priority = $_POST['priority'];
        
        if ($new_status != $request['status']) {
            $stmt = $pdo->prepare("UPDATE requests SET status = ? WHERE id = ?");
            $stmt->execute([$new_status, $req_id]);
            
            $stmt = $pdo->prepare("INSERT INTO request_history (request_id, user_id, action, old_value, new_value) VALUES (?, ?, 'Status Changed', ?, ?)");
            $stmt->execute([$req_id, $agent_id, $request['status'], $new_status]);
        }
        
        if ($new_priority != $request['current_priority']) {
            $stmt = $pdo->prepare("UPDATE requests SET current_priority = ? WHERE id = ?");
            $stmt->execute([$new_priority, $req_id]);
            
            $stmt = $pdo->prepare("INSERT INTO request_history (request_id, user_id, action, old_value, new_value) VALUES (?, ?, 'Priority Changed', ?, ?)");
            $stmt->execute([$req_id, $agent_id, $request['current_priority'], $new_priority]);
        }
        
        if ($new_status === 'Resolved') {
            $stmt = $pdo->prepare("UPDATE requests SET resolved_at = NOW() WHERE id = ?");
            $stmt->execute([$req_id]);
        }
    }
    
    if (isset($_POST['add_work_note']) && !empty(trim($_POST['work_note']))) {
        $note = trim($_POST['work_note']);
        $stmt = $pdo->prepare("INSERT INTO request_work_notes (request_id, agent_id, note) VALUES (?, ?, ?)");
        $stmt->execute([$req_id, $agent_id, $note]);
        
        $stmt = $pdo->prepare("INSERT INTO request_history (request_id, user_id, action, new_value) VALUES (?, ?, 'Work Note Added', ?)");
        $stmt->execute([$req_id, $agent_id, 'Added a work note for internal troubleshooting.']);
    }
    
    if (isset($_POST['add_comment']) && !empty(trim($_POST['comment']))) {
        $comment = trim($_POST['comment']);
        $stmt = $pdo->prepare("INSERT INTO request_comments (request_id, user_id, comment) VALUES (?, ?, ?)");
        $stmt->execute([$req_id, $agent_id, $comment]);
    }
    
    $pdo->commit();
    header("Location: request_details.php?id=$req_id");
    exit();
}

$stmt = $pdo->prepare("SELECT c.*, u.name as user_name, u.role FROM request_comments c JOIN users u ON c.user_id = u.id WHERE request_id = ? ORDER BY created_at ASC");
$stmt->execute([$req_id]);
$comments = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT w.*, u.name as agent_name FROM request_work_notes w JOIN users u ON w.agent_id = u.id WHERE request_id = ? ORDER BY created_at ASC");
$stmt->execute([$req_id]);
$work_notes = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT h.*, u.name as user_name FROM request_history h JOIN users u ON h.user_id = u.id WHERE request_id = ? ORDER BY created_at ASC");
$stmt->execute([$req_id]);
$history = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<div style="display: flex; gap: 20px;">
    <div style="flex: 2;">
        <h2><?= htmlspecialchars($request['request_number']) ?> - <?= htmlspecialchars($request['subject']) ?></h2>
        
        <div style="background: white; padding: 20px; border-radius: 8px; margin-top: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:15px;">
                <div><strong>Employee:</strong> <?= htmlspecialchars($request['employee_name']) ?></div>
                <div><strong>Created:</strong> <?= $request['created_at'] ?></div>
                <div><strong>Service:</strong> <?= htmlspecialchars($request['service_name']) ?></div>
                <div><strong>Request Type:</strong> <?= htmlspecialchars($request['type_name']) ?></div>
            </div>
            
            <div style="margin-top: 20px;">
                <strong>Description:</strong>
                <div style="margin-top:5px; padding: 15px; background: #f8f9fa; border-radius: 4px; border: 1px solid var(--border-color);">
                    <?= nl2br(htmlspecialchars($request['description'])) ?>
                </div>
            </div>
        </div>
        
        <?php if ($request['assigned_agent_id'] == $agent_id && $request['status'] !== 'Closed'): ?>
        <div style="background: white; padding: 20px; border-radius: 8px; margin-top: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
            <h3>Update Request</h3>
            <form method="POST" style="margin-top: 15px;">
                <div style="display:flex; gap:15px; margin-bottom: 15px;">
                    <div style="flex:1;">
                        <label>Status</label>
                        <select name="status">
                            <?php 
                            $statuses = ['Assigned', 'In Progress', 'Waiting for Employee', 'Resolved'];
                            foreach($statuses as $s) {
                                $sel = ($s == $request['status']) ? 'selected' : '';
                                echo "<option value='$s' $sel>$s</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div style="flex:1;">
                        <label>Priority</label>
                        <select name="priority">
                            <?php 
                            $priorities = ['Low', 'Medium', 'High', 'Critical'];
                            foreach($priorities as $p) {
                                $sel = ($p == $request['current_priority']) ? 'selected' : '';
                                echo "<option value='$p' $sel>$p</option>";
                            }
                            ?>
                        </select>
                    </div>
                </div>
                <button type="submit" name="update_status">Save Update</button>
            </form>
        </div>
        <?php endif; ?>
        
        <h3 style="margin-top: 30px;">Work Notes (Internal)</h3>
        <div class="chat-box" style="background:#fef3c7;">
            <?php foreach ($work_notes as $w): ?>
                <div class="work-note" style="margin-bottom:10px;">
                    <div class="comment-meta"><strong><?= htmlspecialchars($w['agent_name']) ?></strong> - <?= $w['created_at'] ?></div>
                    <div><?= nl2br(htmlspecialchars($w['note'])) ?></div>
                </div>
            <?php endforeach; ?>
            
            <?php if ($request['assigned_agent_id'] == $agent_id && $request['status'] !== 'Closed'): ?>
                <form method="POST">
                    <textarea name="work_note" rows="3" placeholder="Add a work note..." required></textarea>
                    <button type="submit" name="add_work_note" class="btn-secondary" style="margin-top: 10px;">Add Work Note</button>
                </form>
            <?php endif; ?>
        </div>

        <h3 style="margin-top: 30px;">Comments (Visible to Employee)</h3>
        <div class="chat-box">
            <?php foreach ($comments as $c): ?>
                <div class="comment">
                    <div class="comment-meta">
                        <strong><?= htmlspecialchars($c['user_name']) ?> (<?= ucfirst($c['role']) ?>)</strong> - <?= $c['created_at'] ?>
                    </div>
                    <div><?= nl2br(htmlspecialchars($c['comment'])) ?></div>
                </div>
            <?php endforeach; ?>
            
            <?php if ($request['assigned_agent_id'] == $agent_id && $request['status'] !== 'Closed'): ?>
                <form method="POST" style="margin-top: 20px;">
                    <textarea name="comment" rows="3" placeholder="Add a comment..." required></textarea>
                    <button type="submit" name="add_comment" style="margin-top: 10px;">Add Comment</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
    
    <div style="flex: 1;">
        <div style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
            <h3>Request Info</h3>
            <div style="margin-top:15px; font-size: 14px;">
                <p><strong>Status:</strong> <span class="badge badge-<?= str_replace(' ', '', $request['status']) ?>"><?= $request['status'] ?></span></p>
                <p><strong>Priority:</strong> <span class="badge badge-<?= str_replace(' ', '', $request['current_priority']) ?>"><?= $request['current_priority'] ?></span></p>
                <p><strong>Agent:</strong> <?= htmlspecialchars($request['agent_name'] ?? 'Unassigned') ?></p>
            </div>
            
            <h3 style="margin-top: 20px;">History</h3>
            <ul style="list-style-type: none; padding-top:10px; font-size:12px;">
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

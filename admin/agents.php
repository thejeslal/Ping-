<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
requireRole('admin');

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_agent'])) {
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $department = trim($_POST['department']);
        $services = $_POST['services'] ?? []; // Array of service IDs
        $password = trim($_POST['password']);
        
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = "Email already in use.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $pdo->beginTransaction();
            try {
                $level      = (int)($_POST['escalation_level'] ?? 1);
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, department, escalation_level) VALUES (?, ?, ?, 'agent', ?, ?)");
                $stmt->execute([$name, $email, $hashed, $department, $level]);
                $agent_id = $pdo->lastInsertId();
                
                $stmt = $pdo->prepare("INSERT INTO agent_services (agent_id, service_id) VALUES (?, ?)");
                foreach ($services as $srv_id) {
                    $stmt->execute([$agent_id, $srv_id]);
                }
                
                $pdo->commit();
                $success = "Agent created successfully. Temp Password: " . htmlspecialchars($password);
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Failed to create agent.";
            }
        }
    }
}

$stmt = $pdo->query("SELECT * FROM services WHERE status = 'active'");
$allServices = $stmt->fetchAll();

$stmt = $pdo->query("SELECT u.*, 
    GROUP_CONCAT(s.name ORDER BY s.name SEPARATOR ', ') AS service_names
    FROM users u
    LEFT JOIN agent_services asv ON u.id = asv.agent_id
    LEFT JOIN services s ON asv.service_id = s.id
    WHERE u.role = 'agent' 
    GROUP BY u.id
    ORDER BY u.escalation_level, u.name ASC");
$agents = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<h2>Agent Management</h2>
<hr style="margin-bottom: 20px; border: 0; border-top: 1px solid var(--border-color);">

<?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>

<div style="display: flex; gap: 20px;">
    <div style="flex: 2;">
        <h3>Current Agents</h3>
        <?php
        $levelColors = [
            1 => ['bg'=>'#dcfce7','color'=>'#166534','label'=>'L1 – First Response'],
            2 => ['bg'=>'#dbeafe','color'=>'#1e40af','label'=>'L2 – Technical'],
            3 => ['bg'=>'#fef3c7','color'=>'#92400e','label'=>'L3 – Senior'],
            4 => ['bg'=>'#fee2e2','color'=>'#991b1b','label'=>'L4 – Specialist'],
            5 => ['bg'=>'#ede9fe','color'=>'#6d28d9','label'=>'L5 – Admin'],
        ];
        ?>
        <table style="margin-top: 15px;">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Level</th>
                    <th>Services Handled</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($agents as $agent):
                    $lvl = $agent['escalation_level'] ?? 1;
                    $lc  = $levelColors[$lvl] ?? $levelColors[1];
                ?>
                <tr>
                    <td><?= htmlspecialchars($agent['name']) ?></td>
                    <td><?= htmlspecialchars($agent['email']) ?></td>
                    <td>
                        <span style="background:<?= $lc['bg'] ?>;color:<?= $lc['color'] ?>;padding:3px 10px;border-radius:10px;font-size:11px;font-weight:700;">
                            <?= $lc['label'] ?>
                        </span>
                    </td>
                    <td><?= htmlspecialchars($agent['service_names'] ?? '—') ?></td>
                    <td>
                        <?php if($agent['status'] == 'active'): ?>
                            <span class="badge badge-Resolved">Active</span>
                        <?php else: ?>
                            <span class="badge badge-High">Disabled</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div style="flex: 1; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
        <h3>Add Service Desk Agent</h3>
        <form method="POST" style="margin-top: 15px;">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="name" required>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" required>
            </div>
            <div class="form-group">
                <label>Department</label>
                <input type="text" name="department" required>
            </div>
            <div class="form-group">
                <label>Escalation Level</label>
                <select name="escalation_level" required style="width:100%;padding:8px 10px;border:1px solid var(--border-color);border-radius:4px;font-size:14px;">
                    <option value="1">L1 – First Response (Basic issues, password resets)</option>
                    <option value="2">L2 – Technical Support (Software, network issues)</option>
                    <option value="3">L3 – Senior Support (Complex/multi-system issues)</option>
                    <option value="4">L4 – Specialist / Escalation (Critical incidents)</option>
                </select>
            </div>
            <div class="form-group">
                <label>Temporary Password</label>
                <input type="text" name="password" required>
            </div>
            <div class="form-group">
                <label>Services Handled</label>
                <div style="max-height: 150px; overflow-y: auto; border: 1px solid var(--border-color); padding: 10px; border-radius: 4px;">
                    <?php foreach ($allServices as $srv): ?>
                        <div>
                            <label style="font-weight: normal; display: inline-block;">
                                <input type="checkbox" name="services[]" value="<?= $srv['id'] ?>"> <?= htmlspecialchars($srv['name']) ?>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <button type="submit" name="add_agent" style="width: 100%;">Create Agent</button>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

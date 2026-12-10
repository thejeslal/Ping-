<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['toggle_status'])) {
        $user_id = $_POST['user_id'];
        $new_status = $_POST['new_status'];
        $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
        $stmt->execute([$new_status, $user_id]);
        header("Location: users.php");
        exit();
    }
}

$stmt = $pdo->query("SELECT * FROM users WHERE role = 'employee' ORDER BY name ASC");
$employees = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<h2>Employee Management</h2>
<hr style="margin-bottom: 20px; border: 0; border-top: 1px solid var(--border-color);">

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Email</th>
            <th>Department</th>
            <th>Status</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($employees as $emp): ?>
        <tr>
            <td><?= $emp['id'] ?></td>
            <td><?= htmlspecialchars($emp['name']) ?></td>
            <td><?= htmlspecialchars($emp['email']) ?></td>
            <td><?= htmlspecialchars($emp['department']) ?></td>
            <td>
                <?php if($emp['status'] == 'active'): ?>
                    <span class="badge badge-Resolved">Active</span>
                <?php else: ?>
                    <span class="badge badge-High">Disabled</span>
                <?php endif; ?>
            </td>
            <td>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="user_id" value="<?= $emp['id'] ?>">
                    <?php if($emp['status'] == 'active'): ?>
                        <input type="hidden" name="new_status" value="inactive">
                        <button type="submit" name="toggle_status" class="btn-secondary" style="padding: 5px 10px; font-size:12px;">Disable</button>
                    <?php else: ?>
                        <input type="hidden" name="new_status" value="active">
                        <button type="submit" name="toggle_status" style="padding: 5px 10px; font-size:12px;">Enable</button>
                    <?php endif; ?>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php require_once '../includes/footer.php'; ?>

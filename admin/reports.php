<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/dsa_classes.php';
requireRole('admin');

// 1. Report: Requests by Service
$stmt = $pdo->query("SELECT s.name, COUNT(r.id) as count FROM services s LEFT JOIN requests r ON s.id = r.service_id GROUP BY s.id");
$reportService = $stmt->fetchAll();

// 2. Report: Requests by Status
$stmt = $pdo->query("SELECT status, COUNT(id) as count FROM requests GROUP BY status");
$reportStatus = $stmt->fetchAll();

// 3. Report: Requests by Priority
$stmt = $pdo->query("SELECT current_priority, COUNT(id) as count FROM requests GROUP BY current_priority");
$reportPriority = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<h2>System Reports</h2>
<hr style="margin-bottom: 20px; border: 0; border-top: 1px solid var(--border-color);">

<div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px;">
    
    <div style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
        <h3>Report 1 – Requests by Service</h3>
        <table style="margin-top: 15px;">
            <?php foreach ($reportService as $row): ?>
            <tr>
                <td><?= htmlspecialchars($row['name']) ?></td>
                <td style="text-align: right; font-weight: bold;"><?= $row['count'] ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
    
    <div style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
        <h3>Report 2 – Requests by Status</h3>
        <table style="margin-top: 15px;">
            <?php foreach ($reportStatus as $row): ?>
            <tr>
                <td><span class="badge badge-<?= str_replace(' ', '', $row['status']) ?>"><?= $row['status'] ?></span></td>
                <td style="text-align: right; font-weight: bold;"><?= $row['count'] ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>

    <div style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
        <h3>Report 3 – Requests by Priority</h3>
        <table style="margin-top: 15px;">
            <?php foreach ($reportPriority as $row): ?>
            <tr>
                <td><span class="badge badge-<?= str_replace(' ', '', $row['current_priority']) ?>"><?= $row['current_priority'] ?></span></td>
                <td style="text-align: right; font-weight: bold;"><?= $row['count'] ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>

</div>

<?php require_once '../includes/footer.php'; ?>

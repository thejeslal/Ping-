<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/dsa_classes.php';
requireRole('admin');

$success = '';
$error = '';

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Add New Service
    if (isset($_POST['add_service'])) {
        $name = trim($_POST['service_name']);
        $description = trim($_POST['service_description'] ?? '');
        if (!empty($name)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO services (name, description, status) VALUES (?, ?, 'active')");
                $stmt->execute([$name, $description]);
                $success = "Service category '" . htmlspecialchars($name) . "' created successfully.";
            } catch (PDOException $e) {
                $error = "Service with this name already exists or could not be added.";
            }
        } else {
            $error = "Please enter a valid service name.";
        }
    }
    
    // 2. Add Request Type to a Service
    elseif (isset($_POST['add_request_type'])) {
        $service_id = intval($_POST['service_id']);
        $type_name = trim($_POST['request_type_name']);
        $type_desc = trim($_POST['request_type_description'] ?? '');
        if ($service_id > 0 && !empty($type_name)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO request_types (service_id, name, description, status) VALUES (?, ?, ?, 'active')");
                $stmt->execute([$service_id, $type_name, $type_desc]);
                $success = "Request type '" . htmlspecialchars($type_name) . "' added successfully.";
            } catch (PDOException $e) {
                $error = "This request type already exists under the selected service.";
            }
        } else {
            $error = "Please select a service and provide a request type name.";
        }
    }
    
    // 3. Toggle Service Status (Active / Inactive)
    elseif (isset($_POST['toggle_service_status'])) {
        $service_id = intval($_POST['service_id']);
        $new_status = $_POST['new_status'] === 'active' ? 'active' : 'inactive';
        $stmt = $pdo->prepare("UPDATE services SET status = ? WHERE id = ?");
        $stmt->execute([$new_status, $service_id]);
        $success = "Service status updated to " . ucfirst($new_status) . ".";
    }
    
    // 4. Delete Service
    elseif (isset($_POST['delete_service'])) {
        $service_id = intval($_POST['service_id']);
        try {
            $stmt = $pdo->prepare("DELETE FROM services WHERE id = ?");
            $stmt->execute([$service_id]);
            $success = "Service and its associated request types have been removed.";
        } catch (PDOException $e) {
            $error = "Could not delete service. It may be linked to existing active tickets.";
        }
    }
    
    // 5. Delete Request Type
    elseif (isset($_POST['delete_request_type'])) {
        $type_id = intval($_POST['type_id']);
        try {
            $stmt = $pdo->prepare("DELETE FROM request_types WHERE id = ?");
            $stmt->execute([$type_id]);
            $success = "Request type removed successfully.";
        } catch (PDOException $e) {
            $error = "Could not delete request type.";
        }
    }
}

// Fetch all services with counts
$stmt = $pdo->query("SELECT s.*, (SELECT COUNT(*) FROM request_types WHERE service_id = s.id) as type_count FROM services s ORDER BY s.name ASC");
$services = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate stats
$totalServices = count($services);
$activeServices = 0;
$totalTypes = 0;
foreach ($services as $s) {
    if ($s['status'] === 'active') $activeServices++;
    $totalTypes += $s['type_count'];
}

require_once '../includes/header.php';
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <div>
        <h2 style="margin: 0; color: #1e293b;">IT Service Catalog Management</h2>
        <p style="margin: 4px 0 0 0; color: #64748b; font-size: 14px;">Manage corporate IT services, issue categories, and support routing hierarchies.</p>
    </div>
</div>

<hr style="margin-bottom: 25px; border: 0; border-top: 1px solid var(--border-color);">

<?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<!-- Quick Stats Banner -->
<div class="dashboard-stats" style="margin-bottom: 25px;">
    <div class="stat-card">
        <h3>Total Service Categories</h3>
        <div class="number"><?= $totalServices ?></div>
    </div>
    <div class="stat-card">
        <h3>Active Offerings</h3>
        <div class="number" style="color: #059669;"><?= $activeServices ?></div>
    </div>
    <div class="stat-card">
        <h3>Available Request Types</h3>
        <div class="number" style="color: var(--primary-color);"><?= $totalTypes ?></div>
    </div>
</div>

<div style="display: flex; gap: 25px; flex-wrap: wrap;">
    <!-- Left Column: Service Catalog Hierarchy List -->
    <div style="flex: 2; min-width: 480px;">
        <div style="background: white; padding: 22px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px;">
                <h3 style="margin: 0; color: #1e293b;">Configured IT Services</h3>
                <span style="font-size: 13px; color: #64748b;"><?= $totalServices ?> categories configured</span>
            </div>

            <?php if (empty($services)): ?>
                <div style="padding: 30px; text-align: center; color: #64748b;">
                    No services configured. Use the form on the right to create your first service.
                </div>
            <?php endif; ?>

            <?php foreach ($services as $srv): ?>
                <?php
                    // Fetch request types for this service
                    $stmt = $pdo->prepare("SELECT * FROM request_types WHERE service_id = ? ORDER BY name ASC");
                    $stmt->execute([$srv['id']]);
                    $types = $stmt->fetchAll(PDO::FETCH_ASSOC);
                ?>
                <div style="border: 1px solid var(--border-color); border-radius: 6px; margin-bottom: 16px; overflow: hidden; background: <?= $srv['status'] === 'active' ? '#ffffff' : '#f8fafc' ?>;">
                    <!-- Service Header Bar -->
                    <div style="padding: 14px 18px; background: <?= $srv['status'] === 'active' ? '#f8fafc' : '#f1f5f9' ?>; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <strong style="font-size: 16px; color: <?= $srv['status'] === 'active' ? '#0f172a' : '#64748b' ?>;">
                                <?= htmlspecialchars($srv['name']) ?>
                            </strong>
                            <span class="badge" style="font-size: 11px; padding: 3px 8px; <?= $srv['status'] === 'active' ? 'background: #d1fae5; color: #065f46;' : 'background: #e2e8f0; color: #475569;' ?>">
                                <?= ucfirst($srv['status']) ?>
                            </span>
                        </div>
                        
                        <!-- Service Actions -->
                        <div style="display: flex; gap: 8px;">
                            <form method="POST" style="margin: 0; display: inline;">
                                <input type="hidden" name="service_id" value="<?= $srv['id'] ?>">
                                <input type="hidden" name="new_status" value="<?= $srv['status'] === 'active' ? 'inactive' : 'active' ?>">
                                <button type="submit" name="toggle_service_status" class="btn" style="padding: 5px 12px; font-size: 12px; background: <?= $srv['status'] === 'active' ? '#64748b' : '#059669' ?>;">
                                    <?= $srv['status'] === 'active' ? 'Disable' : 'Enable' ?>
                                </button>
                            </form>
                            <form method="POST" style="margin: 0; display: inline;" onsubmit="return confirm('Are you sure you want to delete this service and all its request types?');">
                                <input type="hidden" name="service_id" value="<?= $srv['id'] ?>">
                                <button type="submit" name="delete_service" class="btn" style="padding: 5px 12px; font-size: 12px; background: #dc2626;">
                                    Delete
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Request Types Under This Service -->
                    <div style="padding: 15px 18px;">
                        <div style="font-size: 12px; font-weight: 600; color: #64748b; text-transform: uppercase; margin-bottom: 10px; letter-spacing: 0.5px;">
                            Sub-Request Types (<?= count($types) ?>)
                        </div>
                        <?php if (empty($types)): ?>
                            <div style="font-size: 13px; color: #94a3b8; font-style: italic;">
                                No request types assigned yet. Add one using the form on the right.
                            </div>
                        <?php else: ?>
                            <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                                <?php foreach ($types as $t): ?>
                                    <span style="display: inline-flex; align-items: center; gap: 6px; background: #f1f5f9; border: 1px solid #e2e8f0; color: #1e293b; padding: 5px 10px; border-radius: 4px; font-size: 13px;">
                                        <?= htmlspecialchars($t['name']) ?>
                                        <form method="POST" style="margin: 0; display: inline;" onsubmit="return confirm('Remove request type \'<?= htmlspecialchars($t['name']) ?>\'?');">
                                            <input type="hidden" name="type_id" value="<?= $t['id'] ?>">
                                            <button type="submit" name="delete_request_type" style="background: none; border: none; color: #94a3b8; cursor: pointer; padding: 0 2px; font-size: 14px; line-height: 1;" title="Delete request type">&times;</button>
                                        </form>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Right Column: Add Service & Add Request Type Forms -->
    <div style="flex: 1; min-width: 320px;">
        <!-- Card 1: Add New Service -->
        <div style="background: white; padding: 22px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-bottom: 25px;">
            <h3 style="margin-top: 0; color: #1e293b; margin-bottom: 14px;">Add New Service Category</h3>
            <form method="POST" action="">
                <div class="form-group">
                    <label>Category Name <span style="color:red;">*</span></label>
                    <input type="text" name="service_name" placeholder="e.g. Cloud Infrastructure, HR Systems" required>
                </div>
                <div class="form-group">
                    <label>Description (Optional)</label>
                    <textarea name="service_description" rows="2" placeholder="Brief scope of support..."></textarea>
                </div>
                <button type="submit" name="add_service" style="width: 100%;">Create Service</button>
            </form>
        </div>

        <!-- Card 2: Add Sub-Request Type -->
        <div style="background: white; padding: 22px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
            <h3 style="margin-top: 0; color: #1e293b; margin-bottom: 14px;">Add Sub-Request Type</h3>
            <form method="POST" action="">
                <div class="form-group">
                    <label>Parent Service Category <span style="color:red;">*</span></label>
                    <select name="service_id" required>
                        <option value="">Select Service...</option>
                        <?php foreach ($services as $srv): ?>
                            <option value="<?= $srv['id'] ?>"><?= htmlspecialchars($srv['name']) ?> (<?= ucfirst($srv['status']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Request Type Name <span style="color:red;">*</span></label>
                    <input type="text" name="request_type_name" placeholder="e.g. Monitor Replacement, SSL Cert" required>
                </div>
                <button type="submit" name="add_request_type" style="width: 100%; background: #059669;">Add Request Type</button>
            </form>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/dsa_classes.php';
requireRole('agent');

$results = [];
$search = trim($_GET['q'] ?? '');
$algorithmUsed = '';
$searchTime = 0;

if (!empty($search)) {
    $startTime = microtime(true);
    
    // Fetch all requests
    $stmt = $pdo->query("SELECT r.*, s.name as service_name FROM requests r JOIN services s ON r.service_id = s.id");
    $allRequests = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Check if the query is an exact request number pattern
    if (strpos(strtoupper($search), 'PING-') === 0) {
        // Algorithm: Binary Search Tree (BST) for O(log n) exact key lookup
        $bst = new RequestBST();
        foreach ($allRequests as $req) {
            $bst->insert($req['request_number'], $req);
        }
        $exactMatch = $bst->search(strtoupper($search));
        if ($exactMatch) {
            $results = [$exactMatch];
            $algorithmUsed = 'Binary Search Tree (BST) - Logarithmic Lookup O(log n)';
        } else {
            $results = [];
            $algorithmUsed = 'Binary Search Tree (BST) - Key Not Found';
        }
    } else {
        // Algorithm: Linear Search for free-text scanning across fields O(n)
        $results = SearchSort::linearSearch($allRequests, $search);
        $algorithmUsed = 'Linear Search - Full Sequential Field Scanning O(n)';
    }
    
    $searchTime = round((microtime(true) - $startTime) * 1000, 2);
}

require_once '../includes/header.php';
?>

<div style="display: flex; justify-content: space-between; align-items: center;">
    <div>
        <h2>Search Requests</h2>
        <p style="margin: 4px 0 0 0; color: #64748b; font-size: 13px;">Instant lookups powered by Binary Search Tree (ticket keys) & Linear Search (keyword scan).</p>
    </div>
</div>
<hr style="margin-bottom: 20px; border: 0; border-top: 1px solid var(--border-color);">

<form method="GET" style="margin-bottom: 25px; display: flex; gap: 10px;">
    <input type="text" name="q" placeholder="Enter keyword (e.g. wifi, vpn) or exact Request No. (e.g. PING-2026-00001)" value="<?= htmlspecialchars($search) ?>" style="flex: 1;" required>
    <button type="submit">Search</button>
</form>

<?php if (!empty($search)): ?>
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; flex-wrap: wrap; gap: 10px;">
        <h3 style="margin: 0;">Search Results for "<?= htmlspecialchars($search) ?>"</h3>
        <div style="font-size: 13px;">
            <span class="badge" style="background: #e0e7ff; color: #3730a3; padding: 5px 12px; font-weight: 600;">
                Engine: <?= htmlspecialchars($algorithmUsed) ?>
            </span>
            <span style="color: #64748b; margin-left: 8px;">(<?= count($results) ?> results in <?= $searchTime ?>ms)</span>
        </div>
    </div>
    <table>
        <thead>
            <tr>
                <th>Request No.</th>
                <th>Subject</th>
                <th>Service</th>
                <th>Priority</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($results as $req): ?>
            <tr>
                <td><strong><?= htmlspecialchars($req['request_number']) ?></strong></td>
                <td><?= htmlspecialchars($req['subject']) ?></td>
                <td><?= htmlspecialchars($req['service_name']) ?></td>
                <td><span class="badge badge-<?= str_replace(' ', '', $req['current_priority']) ?>"><?= htmlspecialchars($req['current_priority']) ?></span></td>
                <td><span class="badge badge-<?= str_replace(' ', '', $req['status']) ?>"><?= htmlspecialchars($req['status']) ?></span></td>
                <td><a href="request_details.php?id=<?= $req['id'] ?>" class="btn" style="padding: 5px 12px; font-size: 12px;">View</a></td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($results)): ?>
            <tr><td colspan="6" style="text-align: center; color: #64748b; padding: 25px;">No matching requests found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>

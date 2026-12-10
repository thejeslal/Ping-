<?php
require_once '../config/db.php';
require_once '../includes/auth.php';

if (!isLoggedIn()) {
    echo json_encode([]);
    exit;
}

$service_id = filter_input(INPUT_GET, 'service_id', FILTER_VALIDATE_INT) ?: 0;
header('Content-Type: application/json; charset=utf-8');
if ($service_id < 1) { echo json_encode([]); exit; }

$stmt = $pdo->prepare("SELECT id, name FROM request_types WHERE service_id = ? AND status = 'active' ORDER BY name ASC");
$stmt->execute([$service_id]);
$types = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($types);
?>

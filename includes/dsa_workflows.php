<?php
/**
 * Database-backed workflow adapters for the existing PING DSA classes.
 * The algorithm implementations in dsa_classes.php are intentionally unchanged.
 */
require_once __DIR__ . '/dsa_classes.php';

function pingBuildActiveServiceTree(PDO $pdo): ServiceTree {
    $rows = $pdo->query("SELECT id, name FROM services WHERE status = 'active' ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
    $tree = new ServiceTree();
    if ($rows) {
        $tree->root = $tree->insertLevelOrder($rows, 0, count($rows));
    }
    return $tree;
}

function pingServiceIsActiveInTree(ServiceTree $tree, int $serviceId): bool {
    $ordered = [];
    $tree->inOrder($tree->root, $ordered);
    foreach ($ordered as $service) {
        if ((int)$service['id'] === $serviceId) return true;
    }
    return false;
}

function pingBuildSupportGraph(PDO $pdo): SupportGraph {
    $graph = new SupportGraph();
    $stmt = $pdo->query("SELECT ag.agent_id, ag.service_id FROM agent_services ag INNER JOIN users u ON u.id = ag.agent_id WHERE u.role = 'agent' AND u.status = 'active'");
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $edge) {
        $graph->addEdge('service:' . (int)$edge['service_id'], 'agent:' . (int)$edge['agent_id']);
    }
    return $graph;
}

function pingAgentSupportsService(SupportGraph $graph, int $agentId, int $serviceId): bool {
    $path = $graph->findEscalationPath('service:' . $serviceId, 'agent:' . $agentId);
    return count($path) === 2;
}
?>

<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/dsa_classes.php';
requireRole('admin');

// ── Level metadata ──
$levelMeta = [
    1 => ['label' => 'L1 – First Response',       'color' => '#22c55e', 'bg' => '#dcfce7', 'border' => '#16a34a'],
    2 => ['label' => 'L2 – Technical Support',    'color' => '#3b82f6', 'bg' => '#dbeafe', 'border' => '#2563eb'],
    3 => ['label' => 'L3 – Senior Support',        'color' => '#f59e0b', 'bg' => '#fef3c7', 'border' => '#d97706'],
    4 => ['label' => 'L4 – Specialist/Escalation','color' => '#ef4444', 'bg' => '#fee2e2', 'border' => '#dc2626'],
    5 => ['label' => 'L5 – Admin',                 'color' => '#7c3aed', 'bg' => '#ede9fe', 'border' => '#6d28d9'],
];

// ── Escalation rules per priority ──
$escalationRules = [
    'Low'      => [1],
    'Medium'   => [1, 2],
    'High'     => [2, 3],
    'Critical' => [4, 5],
];

// ── Load all agents with levels ──
$stmt = $pdo->query("SELECT id, name, email, escalation_level, status FROM users 
                     WHERE role IN ('agent','admin') AND escalation_level IS NOT NULL 
                     ORDER BY escalation_level, name");
$allAgents = $stmt->fetchAll();

// Group by level
$agentsByLevel = [];
foreach ($allAgents as $a) {
    $agentsByLevel[$a['escalation_level']][] = $a;
}

// ── Build BFS SupportGraph ──
// Nodes: each agent. Edges: level N → level N+1 agents (escalation links)
$graph = new SupportGraph();
foreach ($allAgents as $a) {
    $graph->addEdge('L' . $a['escalation_level'], 'agent_' . $a['id']);
}
// Level-to-level escalation edges
for ($lvl = 1; $lvl <= 4; $lvl++) {
    $graph->addEdge('L' . $lvl, 'L' . ($lvl + 1));
}

// ── Load overdue tickets (no update in 2h and not resolved/closed) ──
$stmt = $pdo->query("
    SELECT r.id, r.request_number AS ticket_number, r.subject, 
           r.requested_priority AS priority, r.status,
           r.assigned_agent_id, r.created_at,
           u.name AS agent_name, u.escalation_level AS agent_level,
           TIMESTAMPDIFF(MINUTE, 
               COALESCE(
                   (SELECT MAX(created_at) FROM request_comments WHERE request_id = r.id),
                   (SELECT MAX(created_at) FROM request_history WHERE request_id = r.id),
                   r.created_at
               ), 
               NOW()) AS minutes_since_update
    FROM requests r
    LEFT JOIN users u ON r.assigned_agent_id = u.id
    WHERE r.status NOT IN ('Resolved','Closed')
    ORDER BY r.requested_priority DESC, minutes_since_update DESC
");
$tickets = $stmt->fetchAll();

// Mark overdue (>120 min no update) and compute BFS path
$overdueTickets = [];
foreach ($tickets as $t) {
    $isOverdue = $t['minutes_since_update'] >= 120;
    $priority  = $t['priority'];
    $chain     = $escalationRules[$priority] ?? [1];

    // BFS: find escalation path using level nodes
    $startLevel  = $chain[0];
    $targetLevel = end($chain);
    $bfsPath = [];
    if (count($chain) > 1) {
        $bfsPath = $graph->findEscalationPath('L' . $startLevel, 'L' . $targetLevel);
    }

    $overdueTickets[] = [
        'ticket'    => $t,
        'isOverdue' => $isOverdue,
        'chain'     => $chain,
        'bfsPath'   => $bfsPath,
    ];
}

require_once '../includes/header.php';
?>

<style>
/* ── Page layout ── */
.esc-wrap   { max-width: 1200px; margin: 0 auto; }
.page-title { font-size: 20px; font-weight: 700; color: #1e3a8a; margin-bottom: 4px; }
.page-sub   { color: #64748b; font-size: 13px; margin-bottom: 24px; }

/* ── Graph container ── */
.graph-card { background: #0f172a; border-radius: 12px; padding: 24px; margin-bottom: 28px; box-shadow: 0 4px 20px rgba(0,0,0,0.15); }
.graph-title { color: #7dd3fc; font-size: 15px; font-weight: 600; margin-bottom: 16px; display:flex; align-items:center; gap:8px; }

/* ── Level rows ── */
.level-row   { display: flex; align-items: center; margin-bottom: 18px; gap: 14px; }
.level-badge { min-width: 190px; padding: 8px 14px; border-radius: 8px; font-size: 12px; font-weight: 700; border: 2px solid; text-align: center; }
.agents-row  { display: flex; flex-wrap: wrap; gap: 10px; flex: 1; }
.agent-node  { padding: 7px 14px; border-radius: 20px; font-size: 12px; font-weight: 600; border: 2px solid #334155; background: #1e293b; color: #cbd5e1; display: flex; align-items:center; gap:6px; transition: all .2s; }
.agent-node.overdue  { animation: pulse 1.5s infinite; }
.agent-node .dot { width:8px; height:8px; border-radius:50%; display:inline-block; }
@keyframes pulse { 0%,100%{box-shadow:0 0 0 0 rgba(239,68,68,.4)} 50%{box-shadow:0 0 0 6px rgba(239,68,68,0)} }

/* ── Arrow between levels ── */
.esc-arrow { text-align: left; padding-left: 204px; color: #475569; font-size: 18px; margin: -10px 0; }

/* ── Legend ── */
.legend { display:flex; flex-wrap:wrap; gap:12px; margin-top:14px; }
.leg-item { display:flex; align-items:center; gap:6px; font-size:11px; color:#94a3b8; }
.leg-dot  { width:12px; height:12px; border-radius:3px; }

/* ── BFS Path display ── */
.bfs-path-display { background: #0f172a; border: 1px solid #1e40af; border-radius: 8px; padding: 10px 14px; margin-top: 10px; display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
.bfs-node { padding: 4px 12px; border-radius: 12px; font-size: 12px; font-weight:600; }
.bfs-arrow { color: #38bdf8; font-size: 16px; }

/* ── Ticket table ── */
.ticket-section { background: white; border-radius: 10px; padding: 20px; box-shadow: 0 2px 8px rgba(0,0,0,.06); }
.ticket-section h3 { font-size:16px; color:#1e3a8a; margin-bottom:16px; border-bottom:2px solid #e2e8f0; padding-bottom:8px; }
table { width:100%; border-collapse:collapse; font-size:13px; }
th { background:#f8fafc; color:#374151; padding:10px 12px; text-align:left; border-bottom:2px solid #e2e8f0; font-size:12px; text-transform:uppercase; letter-spacing:.5px; }
td { padding:10px 12px; border-bottom:1px solid #f1f5f9; vertical-align:top; }
tr:hover td { background:#fafafa; }

.badge-critical { background:#fee2e2; color:#991b1b; padding:3px 10px; border-radius:10px; font-size:11px; font-weight:700; }
.badge-high     { background:#fef3c7; color:#92400e; padding:3px 10px; border-radius:10px; font-size:11px; font-weight:700; }
.badge-medium   { background:#dbeafe; color:#1e40af; padding:3px 10px; border-radius:10px; font-size:11px; font-weight:700; }
.badge-low      { background:#dcfce7; color:#166534; padding:3px 10px; border-radius:10px; font-size:11px; font-weight:700; }

.overdue-row td { background:#fff5f5 !important; }
.overdue-tag { background:#fca5a5; color:#7f1d1d; padding:2px 8px; border-radius:8px; font-size:10px; font-weight:700; }
.ok-tag { background:#bbf7d0; color:#14532d; padding:2px 8px; border-radius:8px; font-size:10px; font-weight:700; }

/* ── Stats bar ── */
.stats-bar { display:grid; grid-template-columns:repeat(5,1fr); gap:14px; margin-bottom:24px; }
.stat-card { background:white; border-radius:10px; padding:16px; text-align:center; box-shadow:0 2px 6px rgba(0,0,0,.06); border-top:3px solid; }
.stat-card .num { font-size:28px; font-weight:800; }
.stat-card .lbl { font-size:11px; color:#64748b; margin-top:4px; }
</style>

<div class="esc-wrap">
  <div class="page-title">Escalation Management</div>
  <div class="page-sub">
    Trigger: No ticket update for <strong>≥ 2 hours</strong>
  </div>

  <!-- Stats -->
  <div class="stats-bar">
    <?php
    $counts = [1=>0,2=>0,3=>0,4=>0,5=>0];
    foreach ($allAgents as $a) $counts[$a['escalation_level']] = ($counts[$a['escalation_level']] ?? 0) + 1;
    $overdueCount = count(array_filter($overdueTickets, fn($t) => $t['isOverdue']));
    ?>
    <?php foreach ($levelMeta as $lvl => $meta): ?>
    <div class="stat-card" style="border-color:<?= $meta['color'] ?>;">
      <div class="num" style="color:<?= $meta['color'] ?>"><?= $counts[$lvl] ?? 0 ?></div>
      <div class="lbl"><?= $meta['label'] ?></div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- BFS Graph Visual -->
  <div class="graph-card">
    <div class="graph-title">
      📊 Support Escalation Graph &nbsp;
      <span style="font-size:11px; color:#64748b; font-weight:400;">
        Nodes = Agents · Edges = Escalation paths
      </span>
    </div>

    <?php foreach ($levelMeta as $lvl => $meta): ?>
      <div class="level-row">
        <div class="level-badge" style="background:<?= $meta['bg'] ?>; color:<?= $meta['color'] ?>; border-color:<?= $meta['border'] ?>;">
          <?= $meta['label'] ?>
        </div>
        <div class="agents-row">
          <?php if (isset($agentsByLevel[$lvl])): ?>
            <?php foreach ($agentsByLevel[$lvl] as $agent): ?>
              <?php
                // Check if any overdue ticket is routed through this agent's level
                $isInPath = false;
                foreach ($overdueTickets as $ot) {
                    if ($ot['isOverdue'] && in_array($lvl, $ot['chain'])) {
                        $isInPath = true; break;
                    }
                }
              ?>
              <div class="agent-node <?= $isInPath ? 'overdue' : '' ?>"
                   style="<?= $isInPath ? "border-color:{$meta['color']}; background:{$meta['bg']}; color:{$meta['color']};" : '' ?>">
                <span class="dot" style="background:<?= $isInPath ? $meta['color'] : '#475569' ?>"></span>
                <?= htmlspecialchars($agent['name']) ?>
                <?php if ($isInPath): ?><span style="font-size:10px; opacity:.8;">⚡</span><?php endif; ?>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
      <?php if ($lvl < 5): ?>
      <div class="esc-arrow">↓ escalate</div>
      <?php endif; ?>
    <?php endforeach; ?>

    <!-- Legend -->
    <div class="legend">
      <div class="leg-item"><div class="leg-dot" style="background:#1e293b; border:2px solid #475569;"></div> Normal agent</div>
      <div class="leg-item"><div class="leg-dot" style="background:#dcfce7; border:2px solid #16a34a;"></div> On active BFS path</div>
      <div class="leg-item"><span style="color:#ef4444">⚡</span> Overdue ticket routed here</div>
      <div class="leg-item" style="margin-left:auto; color:#64748b; font-size:11px;">
        Escalation goes from L1 to L5 level by level (queue-based, shortest path)
      </div>
    </div>
  </div>

  <!-- Escalation Rules Reference -->
  <div style="background:white; border-radius:10px; padding:18px; margin-bottom:24px; box-shadow:0 2px 6px rgba(0,0,0,.06);">
    <h3 style="font-size:14px; color:#1e3a8a; margin-bottom:12px;">📋 Escalation Rules</h3>
    <table>
      <tr><th>Priority</th><th>Assigned To</th><th>Escalation Path (if overdue &gt;2h)</th><th>Path Length</th></tr>
      <tr>
        <td><span class="badge-low">Low</span></td>
        <td>L1 – First Response</td>
        <td><span style="color:#94a3b8;">No escalation (stays at L1)</span></td>
        <td>1 hop</td>
      </tr>
      <tr>
        <td><span class="badge-medium">Medium</span></td>
        <td>L1 – First Response</td>
        <td>
          <div class="bfs-path-display" style="padding:5px 10px;">
            <span class="bfs-node" style="background:#dcfce7;color:#166534;">L1</span>
            <span class="bfs-arrow">→</span>
            <span class="bfs-node" style="background:#dbeafe;color:#1e40af;">L2</span>
          </div>
        </td>
        <td>2 hops</td>
      </tr>
      <tr>
        <td><span class="badge-high">High</span></td>
        <td>L2 – Technical Support</td>
        <td>
          <div class="bfs-path-display" style="padding:5px 10px;">
            <span class="bfs-node" style="background:#dbeafe;color:#1e40af;">L2</span>
            <span class="bfs-arrow">→</span>
            <span class="bfs-node" style="background:#fef3c7;color:#92400e;">L3</span>
          </div>
        </td>
        <td>2 hops</td>
      </tr>
      <tr>
        <td><span class="badge-critical">Critical</span></td>
        <td>L4 – Specialist</td>
        <td>
          <div class="bfs-path-display" style="padding:5px 10px;">
            <span class="bfs-node" style="background:#fee2e2;color:#991b1b;">L4</span>
            <span class="bfs-arrow">→</span>
            <span class="bfs-node" style="background:#ede9fe;color:#6d28d9;">L5 Admin</span>
          </div>
        </td>
        <td>2 hops</td>
      </tr>
    </table>
  </div>

  <!-- Ticket Status Table -->
  <div class="ticket-section">
    <h3>
      🎫 Active Tickets — Escalation Status
      <?php if ($overdueCount > 0): ?>
        <span style="background:#fee2e2;color:#991b1b;padding:3px 10px;border-radius:10px;font-size:12px;margin-left:10px;">
          ⚠ <?= $overdueCount ?> overdue
        </span>
      <?php endif; ?>
    </h3>

    <table>
      <tr>
        <th>Ticket</th><th>Subject</th><th>Priority</th><th>Assigned Agent</th>
        <th>Level</th><th>Last Update</th><th>Status</th><th>Escalation Path</th>
      </tr>
      <?php foreach ($overdueTickets as $row):
        $t       = $row['ticket'];
        $overdue = $row['isOverdue'];
        $chain   = $row['chain'];
        $bfsPath = $row['bfsPath'];
        $mins    = (int)$t['minutes_since_update'];
        $hrs     = floor($mins / 60); $rem = $mins % 60;
        $timeStr = $hrs > 0 ? "{$hrs}h {$rem}m ago" : "{$mins}m ago";
      ?>
      <tr class="<?= $overdue ? 'overdue-row' : '' ?>">
        <td><strong style="color:#1e3a8a;"><?= htmlspecialchars($t['ticket_number']) ?></strong></td>
        <td style="max-width:200px;"><?= htmlspecialchars(substr($t['subject'] ?? '-', 0, 50)) ?></td>
        <td><span class="badge-<?= strtolower($t['priority']) ?>"><?= $t['priority'] ?></span></td>
        <td><?= $t['agent_name'] ? htmlspecialchars($t['agent_name']) : '<span style="color:#94a3b8;">Unassigned</span>' ?></td>
        <td>
          <?php if ($t['agent_level']): ?>
            <span style="background:<?= $levelMeta[$t['agent_level']]['bg'] ?>;color:<?= $levelMeta[$t['agent_level']]['color'] ?>;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">
              L<?= $t['agent_level'] ?>
            </span>
          <?php else: echo '—'; endif; ?>
        </td>
        <td style="font-size:12px;<?= $overdue ? 'color:#dc2626;font-weight:600;' : 'color:#64748b;' ?>"><?= $timeStr ?></td>
        <td>
          <?php if ($overdue): ?>
            <span class="overdue-tag">⚡ OVERDUE</span>
          <?php else: ?>
            <span class="ok-tag">✓ On Time</span>
          <?php endif; ?>
        </td>
        <td>
          <?php if ($overdue && count($chain) > 1): ?>
            <!-- BFS Path visualization -->
            <div style="display:flex;align-items:center;gap:5px;flex-wrap:wrap;">
              <?php foreach ($chain as $i => $lvl): ?>
                <span class="bfs-node" style="background:<?= $levelMeta[$lvl]['bg'] ?>;color:<?= $levelMeta[$lvl]['color'] ?>;border:1px solid <?= $levelMeta[$lvl]['border'] ?>;">
                  L<?= $lvl ?>
                </span>
                <?php if ($i < count($chain) - 1): ?>
                  <span class="bfs-arrow" style="color:#ef4444;">→</span>
                <?php endif; ?>
              <?php endforeach; ?>
            </div>
          <?php elseif (!$overdue && count($chain) > 1): ?>
            <div style="display:flex;align-items:center;gap:5px;flex-wrap:wrap;">
              <?php foreach ($chain as $i => $lvl): ?>
                <span class="bfs-node" style="background:#f8fafc;color:#94a3b8;border:1px solid #e2e8f0;">
                  L<?= $lvl ?>
                </span>
                <?php if ($i < count($chain) - 1): ?>
                  <span style="color:#cbd5e1;">→</span>
                <?php endif; ?>
              <?php endforeach; ?>
              <span style="font-size:10px;color:#94a3b8;display:block;width:100%;">Escalation ready if overdue</span>
            </div>
          <?php else: ?>
            <span style="color:#94a3b8;font-size:12px;">No escalation needed</span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (empty($overdueTickets)): ?>
        <tr><td colspan="8" style="text-align:center;color:#94a3b8;padding:30px;">No active tickets</td></tr>
      <?php endif; ?>
    </table>
  </div>

</div>

<?php require_once '../includes/footer.php'; ?>

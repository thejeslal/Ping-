<?php
// ============================================================
//  PING – BFS & DFS Live Graph Demo Page
//  Access: http://localhost/Ping/demo_graph.php
// ============================================================
require_once __DIR__ . '/includes/dsa_classes.php';

// ── Build the Support Graph (same logic as the real app) ──
$graph = new SupportGraph();

// Agents as nodes
$agents = ['Ravi Kumar', 'Meena Raj', 'Arjun Menon'];

// Service departments as nodes
$services = [
    'Access & Security',
    'Network & Internet',
    'Software & Apps',
    'Email & Comms',
    'Computer & Device',
    'Files & Printing',
];

// Edges: agent → service (directed, based on expertise)
$edges = [
    ['Ravi Kumar',  'Access & Security'],
    ['Ravi Kumar',  'Network & Internet'],
    ['Meena Raj',   'Software & Apps'],
    ['Meena Raj',   'Email & Comms'],
    ['Arjun Menon', 'Computer & Device'],
    ['Arjun Menon', 'Files & Printing'],
    // Cross-skill edges (escalation paths)
    ['Ravi Kumar',  'Meena Raj'],
    ['Meena Raj',   'Arjun Menon'],
    ['Arjun Menon', 'Ravi Kumar'],
];

foreach ($edges as [$u, $v]) {
    $graph->addEdge($u, $v);
}

// ── BFS Demo ──
$bfsStart  = 'Ravi Kumar';
$bfsTarget = 'Arjun Menon';
$bfsPath   = $graph->findEscalationPath($bfsStart, $bfsTarget);

// ── DFS Demo ──
$dfsStart   = 'Ravi Kumar';
$dfsVisited = [];
$dfsResult  = [];
$graph->dfs($dfsStart, $dfsVisited, $dfsResult);

// adjacency list for display
$adjList = $graph->getAdjacencyList();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>PING – BFS & DFS Graph Demo</title>
<style>
  body { font-family: 'Segoe UI', sans-serif; background: #0f172a; color: #e2e8f0; margin: 0; padding: 20px; }
  h1   { color: #38bdf8; font-size: 22px; border-bottom: 2px solid #1e40af; padding-bottom: 8px; }
  h2   { color: #7dd3fc; font-size: 16px; margin-top: 28px; }
  .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 20px; }
  .card { background: #1e293b; border: 1px solid #334155; border-radius: 10px; padding: 18px; }
  .card h3 { margin: 0 0 12px; font-size: 15px; }
  .bfs-card { border-color: #3b82f6; }
  .bfs-card h3 { color: #60a5fa; }
  .dfs-card { border-color: #22c55e; }
  .dfs-card h3 { color: #4ade80; }

  /* Graph visual */
  .adj-list { font-family: monospace; font-size: 13px; line-height: 1.8; }
  .node-agent   { color: #fbbf24; font-weight: bold; }
  .node-service { color: #a78bfa; }
  .arrow { color: #94a3b8; }

  /* Traversal steps */
  .steps { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 12px; }
  .step { padding: 6px 14px; border-radius: 20px; font-size: 13px; font-weight: bold; opacity: 0; transform: translateX(-20px); animation: slideIn 0.4s forwards; }
  .step.agent-node   { background: #1d4ed8; border: 2px solid #60a5fa; color: #bfdbfe; }
  .step.service-node { background: #6d28d9; border: 2px solid #a78bfa; color: #ede9fe; }
  .arrow-step { color: #64748b; align-self: center; font-size: 20px; opacity: 0; animation: slideIn 0.4s forwards; }

  @keyframes slideIn { to { opacity: 1; transform: translateX(0); } }

  .path-box { background: #0f172a; border: 1px solid #3b82f6; border-radius: 8px; padding: 12px; margin-top: 14px; font-size: 13px; }
  .path-box .label { color: #94a3b8; font-size: 11px; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 6px; }
  .path-highlight { color: #38bdf8; font-weight: bold; }

  .complexity { margin-top: 14px; font-size: 12px; color: #64748b; }
  .complexity span { color: #fbbf24; }

  /* Full adjacency table */
  .adj-table { width: 100%; border-collapse: collapse; margin-top: 16px; font-size: 13px; }
  .adj-table th { background: #1e3a5f; color: #93c5fd; padding: 8px 12px; text-align: left; }
  .adj-table td { padding: 7px 12px; border-bottom: 1px solid #1e293b; }
  .adj-table tr:hover td { background: #1e293b; }

  .badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 11px; margin: 2px; }
  .badge-agent   { background: #1d4ed8; color: #bfdbfe; }
  .badge-service { background: #5b21b6; color: #ede9fe; }

  .how-to { background: #1e293b; border-left: 4px solid #f59e0b; padding: 14px 18px; border-radius: 0 8px 8px 0; margin-top: 24px; font-size: 13px; line-height: 1.8; }
  .how-to h3 { color: #fbbf24; margin: 0 0 10px; }
  .how-to ol { margin: 0 0 0 18px; color: #cbd5e1; }

  canvas { display: block; margin: 20px auto; }
  .legend { display: flex; gap: 20px; justify-content: center; font-size: 12px; margin-top: 6px; }
  .leg { display: flex; align-items: center; gap: 6px; }
  .dot { width: 14px; height: 14px; border-radius: 50%; }
</style>
</head>
<body>

<h1>🔗 PING – Support Graph: BFS &amp; DFS Live Demo</h1>
<p style="color:#94a3b8; font-size:13px;">
  Real traversal output from <code>SupportGraph</code> class in <code>includes/dsa_classes.php</code>.
  Graph nodes = Agents &amp; Service Departments. Edges = expertise / escalation links.
</p>

<!-- ── Graph Visual (Canvas) ── -->
<canvas id="graphCanvas" width="900" height="320"></canvas>
<div class="legend">
  <div class="leg"><div class="dot" style="background:#fbbf24"></div> Agent Node</div>
  <div class="leg"><div class="dot" style="background:#a78bfa"></div> Service Node</div>
  <div class="leg"><div class="dot" style="background:#38bdf8"></div> BFS Path</div>
  <div class="leg"><div class="dot" style="background:#4ade80"></div> DFS Visited</div>
</div>

<!-- ── Adjacency List ── -->
<h2>📋 Adjacency List (Graph Structure)</h2>
<table class="adj-table">
  <tr><th>From (Node)</th><th>→ Connected To (Neighbours)</th><th>Type</th></tr>
  <?php foreach ($adjList as $node => $neighbours): ?>
  <tr>
    <td class="node-agent"><?= htmlspecialchars($node) ?></td>
    <td>
      <?php foreach ($neighbours as $n): ?>
        <span class="badge <?= in_array($n, $agents) ? 'badge-agent' : 'badge-service' ?>">
          <?= htmlspecialchars($n) ?>
        </span>
      <?php endforeach; ?>
    </td>
    <td style="color:#94a3b8"><?= in_array($node, $agents) ? '🧑 Agent' : '🛠 Service' ?></td>
  </tr>
  <?php endforeach; ?>
</table>

<!-- ── BFS & DFS Cards ── -->
<div class="grid">

  <!-- BFS -->
  <div class="card bfs-card">
    <h3>🔵 BFS — Breadth-First Search</h3>
    <p style="font-size:13px; color:#94a3b8;">
      <strong>Use in PING:</strong> Find shortest escalation path between agents.<br>
      <strong>Method:</strong> <code>findEscalationPath("<?= $bfsStart ?>", "<?= $bfsTarget ?>")</code>
    </p>
    <p style="font-size:12px; color:#64748b; margin-top:6px;">
      BFS explores all neighbours at the current depth before moving deeper.
      Uses a <strong>Queue</strong> (FIFO) to track paths.
    </p>

    <div class="path-box">
      <div class="label">BFS Traversal Path Found</div>
      <div class="steps" id="bfs-steps">
        <?php
        $delay = 0;
        foreach ($bfsPath as $i => $step):
            $isAgent = in_array($step, $agents);
        ?>
        <span class="step <?= $isAgent ? 'agent-node' : 'service-node' ?>"
              style="animation-delay:<?= $delay ?>s">
          <?= htmlspecialchars($step) ?>
        </span>
        <?php if ($i < count($bfsPath) - 1): ?>
        <span class="arrow-step" style="animation-delay:<?= $delay + 0.2 ?>s">→</span>
        <?php endif; ?>
        <?php $delay += 0.5; endforeach; ?>
      </div>
      <div style="margin-top:10px; font-size:12px; color:#60a5fa;">
        ✅ Shortest path length: <strong><?= count($bfsPath) ?> hops</strong>
        (<?= implode(' → ', array_map('htmlspecialchars', $bfsPath)) ?>)
      </div>
    </div>

    <div class="complexity">
      Time: <span>O(V + E)</span> &nbsp;|&nbsp; Space: <span>O(V)</span> &nbsp;|&nbsp;
      Guarantees: <span>Shortest path</span>
    </div>

    <div style="margin-top:14px; background:#0f172a; border-radius:6px; padding:10px; font-family:monospace; font-size:11px; color:#7dd3fc;">
      QUEUE STATE (BFS step-by-step):<br>
      Enqueue: [<?= $bfsStart ?>]<br>
      Dequeue: <?= $bfsStart ?> → enqueue neighbours → [<?= implode('], [', array_map('htmlspecialchars', array_slice($bfsPath, 1))) ?>]<br>
      Target "<?= $bfsTarget ?>" found → return path
    </div>
  </div>

  <!-- DFS -->
  <div class="card dfs-card">
    <h3>🟢 DFS — Depth-First Search</h3>
    <p style="font-size:13px; color:#94a3b8;">
      <strong>Use in PING:</strong> Deep department/service reachability inspection.<br>
      <strong>Method:</strong> <code>dfs("<?= $dfsStart ?>")</code>
    </p>
    <p style="font-size:12px; color:#64748b; margin-top:6px;">
      DFS goes as deep as possible along each branch before backtracking.
      Uses <strong>Recursion</strong> (implicit call stack).
    </p>

    <div class="path-box" style="border-color:#22c55e;">
      <div class="label">DFS Traversal Order (from "<?= $dfsStart ?>")</div>
      <div class="steps" id="dfs-steps">
        <?php
        $delay = 0;
        foreach ($dfsResult as $i => $step):
            $isAgent = in_array($step, $agents);
        ?>
        <span class="step <?= $isAgent ? 'agent-node' : 'service-node' ?>"
              style="animation-delay:<?= $delay ?>s; border-color:<?= $isAgent ? '#22c55e' : '#a78bfa' ?>">
          <?= ($i + 1) ?>. <?= htmlspecialchars($step) ?>
        </span>
        <?php $delay += 0.4; endforeach; ?>
      </div>
      <div style="margin-top:10px; font-size:12px; color:#4ade80;">
        ✅ Total nodes visited: <strong><?= count($dfsResult) ?></strong>
      </div>
    </div>

    <div class="complexity">
      Time: <span>O(V + E)</span> &nbsp;|&nbsp; Space: <span>O(V)</span> recursion stack &nbsp;|&nbsp;
      Guarantees: <span>All reachable nodes</span>
    </div>

    <div style="margin-top:14px; background:#0f172a; border-radius:6px; padding:10px; font-family:monospace; font-size:11px; color:#4ade80;">
      CALL STACK (DFS recursion):<br>
      dfs("<?= $dfsStart ?>") → mark visited → recurse into neighbours<br>
      <?php foreach (array_slice($dfsResult, 1) as $n): ?>
        &nbsp;&nbsp;→ dfs("<?= htmlspecialchars($n) ?>")<br>
      <?php endforeach; ?>
      Backtrack → all nodes visited
    </div>
  </div>
</div>

<!-- ── How to Demo ── -->
<div class="how-to">
  <h3>🎯 How to Demo BFS &amp; DFS to Your Examiner</h3>
  <ol>
    <li><strong>Open this page</strong> → <code>http://localhost/Ping/demo_graph.php</code></li>
    <li>Point to the <strong>Adjacency List table</strong> — explain how agents connect to services and each other (the graph structure).</li>
    <li>Show the <strong>BFS card</strong> — explain: <em>"When a ticket needs escalation, BFS finds the shortest path between agents. Here, <?= $bfsStart ?> reaches <?= $bfsTarget ?> in <?= count($bfsPath) - 1 ?> hop(s)."</em></li>
    <li>Show the <strong>DFS card</strong> — explain: <em>"DFS inspects all reachable services from an agent. Starting at <?= $dfsStart ?>, it visits <?= count($dfsResult) ?> nodes total — going deep before backtracking."</em></li>
    <li>Show the <strong>canvas diagram</strong> at the top — blue path = BFS route, green nodes = DFS visited.</li>
    <li>Open <code>includes/dsa_classes.php</code> → scroll to line 352 (BFS) and line 381 (DFS) — show the actual code.</li>
  </ol>
</div>

<!-- ── Canvas Graph Drawing ── -->
<script>
const canvas = document.getElementById('graphCanvas');
const ctx    = canvas.getContext('2d');

const nodes = {
  'Ravi Kumar':       { x: 150, y: 160, type: 'agent' },
  'Meena Raj':        { x: 450, y: 160, type: 'agent' },
  'Arjun Menon':      { x: 750, y: 160, type: 'agent' },
  'Access & Security':{ x: 80,  y: 50,  type: 'service' },
  'Network & Internet':{x: 220, y: 50,  type: 'service' },
  'Software & Apps':  { x: 380, y: 50,  type: 'service' },
  'Email & Comms':    { x: 520, y: 50,  type: 'service' },
  'Computer & Device':{ x: 680, y: 50,  type: 'service' },
  'Files & Printing': { x: 820, y: 50,  type: 'service' },
};

const edges = <?= json_encode($edges) ?>;
const bfsPath = <?= json_encode($bfsPath) ?>;
const dfsVisited = <?= json_encode($dfsResult) ?>;

// Draw edges
edges.forEach(([u, v]) => {
  if (!nodes[u] || !nodes[v]) return;
  const isBFS = bfsPath.includes(u) && bfsPath.includes(v) &&
    Math.abs(bfsPath.indexOf(u) - bfsPath.indexOf(v)) === 1;
  ctx.beginPath();
  ctx.moveTo(nodes[u].x, nodes[u].y);
  ctx.lineTo(nodes[v].x, nodes[v].y);
  ctx.strokeStyle = isBFS ? '#38bdf8' : '#334155';
  ctx.lineWidth   = isBFS ? 3 : 1.5;
  ctx.stroke();

  // Arrow head
  const angle = Math.atan2(nodes[v].y - nodes[u].y, nodes[v].x - nodes[u].x);
  const ex = nodes[v].x - 18 * Math.cos(angle);
  const ey = nodes[v].y - 18 * Math.sin(angle);
  ctx.beginPath();
  ctx.moveTo(ex, ey);
  ctx.lineTo(ex - 10 * Math.cos(angle - 0.4), ey - 10 * Math.sin(angle - 0.4));
  ctx.lineTo(ex - 10 * Math.cos(angle + 0.4), ey - 10 * Math.sin(angle + 0.4));
  ctx.closePath();
  ctx.fillStyle = isBFS ? '#38bdf8' : '#475569';
  ctx.fill();
});

// Draw nodes
Object.entries(nodes).forEach(([label, n]) => {
  const isAgent   = n.type === 'agent';
  const inBFS     = bfsPath.includes(label);
  const inDFS     = dfsVisited.includes(label);
  const r         = isAgent ? 32 : 20;

  // Glow for highlighted nodes
  if (inBFS || inDFS) {
    ctx.beginPath();
    ctx.arc(n.x, n.y, r + 6, 0, Math.PI * 2);
    ctx.fillStyle = inBFS ? 'rgba(56,189,248,0.2)' : 'rgba(74,222,128,0.2)';
    ctx.fill();
  }

  ctx.beginPath();
  ctx.arc(n.x, n.y, r, 0, Math.PI * 2);
  ctx.fillStyle = isAgent
    ? (inBFS ? '#1d4ed8' : '#78350f')
    : (inDFS ? '#5b21b6' : '#1e293b');
  ctx.strokeStyle = inBFS ? '#38bdf8' : (inDFS ? '#4ade80' : (isAgent ? '#fbbf24' : '#a78bfa'));
  ctx.lineWidth = inBFS || inDFS ? 3 : 2;
  ctx.fill();
  ctx.stroke();

  // Label
  ctx.fillStyle = '#e2e8f0';
  ctx.font      = isAgent ? 'bold 11px Segoe UI' : '10px Segoe UI';
  ctx.textAlign = 'center';
  ctx.textBaseline = 'middle';
  const words = label.split(' ');
  if (words.length <= 2) {
    ctx.fillText(label.length > 10 ? label.substring(0,10)+'…' : label, n.x, n.y);
  } else {
    ctx.fillText(words[0], n.x, n.y - 6);
    ctx.fillText(words.slice(1).join(' '), n.x, n.y + 6);
  }
});

// BFS label
ctx.fillStyle = '#38bdf8'; ctx.font = 'bold 12px Segoe UI'; ctx.textAlign = 'left';
ctx.fillText('← BFS path highlighted in blue', 20, 290);
ctx.fillStyle = '#4ade80';
ctx.fillText('← DFS visited nodes outlined in green', 20, 308);
</script>

</body>
</html>

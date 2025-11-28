<?php
session_start();
if (!isset($_SESSION['email']) || ($_SESSION['role'] ?? '') !== 'admin') {
  header('Location: ../auth/index.php');
  exit();
}
require __DIR__ . '/../../database/config.php';

// Pagination params
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;
$offset = ($page - 1) * $perPage;

$currentPage = basename($_SERVER['PHP_SELF']);

// Fetch logs
$stmt = $conn->prepare("SELECT l.id, l.user_id, l.action, l.details, l.ip_address, l.action_date, u.name AS user_name
  FROM activity_log l
  LEFT JOIN users u ON u.id = l.user_id
  ORDER BY l.action_date DESC
  LIMIT ? OFFSET ?");
if ($stmt) {
  $stmt->bind_param('ii', $perPage, $offset);
  $stmt->execute();
  $res = $stmt->get_result();
  $logs = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
  $stmt->close();
} else {
  $logs = [];
}

// Count total
$total = 0;
if ($cstmt = $conn->prepare('SELECT COUNT(*) AS total FROM activity_log')) {
  $cstmt->execute();
  $cres = $cstmt->get_result();
  $total = ($cres && ($r = $cres->fetch_assoc())) ? (int)$r['total'] : 0;
  $cstmt->close();
}

// Helper to pretty details (JSON)
function prettyDetails($d) {
  if (empty($d)) return '';
  $decoded = json_decode($d, true);
  if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
    return htmlspecialchars(print_r($decoded, true));
  }
  return htmlspecialchars($d);
}

?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Reports / Logs — Admin</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons">
  <link rel="stylesheet" href="dashboard-design.css">
  <style>
    /* Reports table improvements */
    .table-wrap { border-radius: 12px; overflow: hidden; box-shadow: 0 8px 24px rgba(12,34,56,0.04); background: #fff; }
    .data-table { width:100%; border-collapse: collapse; font-size:14px; }
    .data-table thead th { padding:12px 16px; text-align:left; color:var(--muted); font-weight:700; background: #fbfdff; }
    .data-table tbody td { padding:12px 16px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
    .data-table tbody tr:hover { background: #fbfcff; transform: translateY(-1px); }
    pre { background: #fff; padding:8px 10px; border-radius:8px; border:1px solid #eef2f7; max-width:420px; overflow:auto; font-family: Menlo, Monaco, Consolas, monospace; font-size:13px; }
    .pagination { display:flex; gap:8px; margin-top:8px; align-items:center; }
    .pagination .btn-sm { border-radius:8px; padding:6px 10px; background:transparent; border:1px solid #eef2f7; color:var(--muted); }
    .pagination .btn-sm[aria-current="true"], .pagination .btn-sm.active { background: linear-gradient(90deg,var(--accent),var(--accent-2)); color:#fff; border-color:transparent; font-weight:700; }
    @media (max-width:800px) { .data-table th, .data-table td { padding:8px 10px; font-size:13px; } pre{ max-width:100%; } }
  </style>
</head>
<body>
  <div class="layout-wrap">
    <?php include __DIR__ . '/admin_dashboard_sidebar.php'; ?>
    <main class="panel">
      <div class="header">
        <button class="sidebar-toggle" aria-label="Toggle sidebar" aria-expanded="false" onclick="toggleSidebar()">☰</button>
        <div class="brand"><strong>Reports / Logs</strong></div>
         <!-- header-actions removed: logout now lives in sidebar footer -->
      </div>

      <section class="content">
        <div style="display:flex;justify-content:space-between;align-items:center">
          <h2>Activity Log</h2>
          <div style="display:flex;gap:8px;align-items:center">
            <form method="post" action="reports_export.php" style="margin:0">
              <button class="btn-sm" type="submit">Export CSV</button>
            </form>
            <form method="post" action="reports_purge.php" style="margin:0" onsubmit="return confirm('Purge logs older than 90 days?')">
              <button class="btn-sm danger" type="submit">Purge Old</button>
            </form>
          </div>
        </div>

        <?php if (!empty($_SESSION['reports_message'])): ?>
          <div style="margin-top:8px;color:var(--muted)"><?= htmlspecialchars($_SESSION['reports_message']) ?></div>
          <?php unset($_SESSION['reports_message']); ?>
        <?php endif; ?>

        <div class="table-wrap" style="margin-top:12px">
          <table class="data-table">
            <thead><tr><th>#</th><th>User</th><th>Action</th><th>Details</th><th>IP</th><th>Date</th></tr></thead>
            <tbody>
              <?php if (empty($logs)): ?>
                <tr><td colspan="6">No logs found.</td></tr>
              <?php else: ?>
                <?php foreach ($logs as $row): ?>
                  <tr>
                    <td><?= (int)$row['id'] ?></td>
                    <td><?= htmlspecialchars($row['user_name'] ?? 'System') ?></td>
                    <td><?= htmlspecialchars($row['action']) ?></td>
                    <td><pre style="white-space:pre-wrap;max-width:420px;overflow:auto;margin:0"><?= prettyDetails($row['details']) ?></pre></td>
                    <td><?= htmlspecialchars($row['ip_address']) ?></td>
                    <td><?= htmlspecialchars($row['action_date']) ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <div style="margin-top:12px">
          <?php $pages = max(1, ceil($total / $perPage)); ?>
          <div style="display:flex;gap:8px">
            <?php for ($p=1;$p<=$pages;$p++): ?>
              <a class="btn-sm" href="?page=<?= $p ?>" style="<?= $p===$page ? 'font-weight:700;' : '' ?>"><?= $p ?></a>
            <?php endfor; ?>
          </div>
        </div>

      </section>
    </main>
  </div>

  <div class="sidebar-overlay" onclick="toggleSidebar()" aria-hidden="true"></div>
  <script>
    function toggleSidebar() { document.body.classList.toggle('sidebar-open'); }
  </script>
</body>
</html>

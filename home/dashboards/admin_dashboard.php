<?php

session_start();

// Redirect if not logged in
if (!isset($_SESSION['email'])) {
    header('Location: ../../auth/index.php');
    exit();
}

// Redirect if not admin
if (isset($_SESSION['role']) && $_SESSION['role'] !== 'admin') {
    header('Location: user_dashboard.php');
    exit();
}

// Include database connection (use relative path so it works on other environments)
require __DIR__ . '/../../database/config.php';

$currentPage = basename($_SERVER['PHP_SELF']);

// --- Overview counts (use prepared statements and fallbacks) ---
function fetch_count($conn, $sql) {
  if ($stmt = $conn->prepare($sql)) {
    $stmt->execute();
    $res = $stmt->get_result();
    $val = 0;
    if ($res) {
      $row = $res->fetch_assoc();
      $val = isset($row['total']) ? (int)$row['total'] : 0;
    }
    $stmt->close();
    return $val;
  }
  return 0;
}

$totalUsers = fetch_count($conn, 'SELECT COUNT(*) AS total FROM users');
$totalFiles = fetch_count($conn, 'SELECT COUNT(*) AS total FROM files');

// Storage used: try common column names (file_size, size)
function fetch_sum_columns($conn, $candidates = []){
  foreach ($candidates as $col) {
    $sql = "SELECT COALESCE(SUM($col),0) AS total FROM files";
    if ($stmt = $conn->prepare($sql)) {
      $stmt->execute();
      $res = $stmt->get_result();
      if ($res) {
        $row = $res->fetch_assoc();
        $val = $row['total'] ?? null;
        $stmt->close();
        if ($val !== null) return (float)$val;
      }
      $stmt->close();
    }
  }
  return 0;
}

$totalStorageBytes = fetch_sum_columns($conn, ['file_size','size']);
function formatBytes($bytes){
  if (!$bytes) return '0 B';
  $sizes = ['B','KB','MB','GB','TB'];
  $i = 0;
  while($bytes >= 1024 && $i < count($sizes) - 1){
    $bytes /= 1024;
    $i++;
  }
  return round($bytes, 2) . ' ' . $sizes[$i];
}
$totalStorage = formatBytes($totalStorageBytes);

// Recent Activity (last 7 days) - using a safe column name fallback
$recentActivity = 0;
if ($stmt = $conn->prepare("SELECT COUNT(*) AS total FROM activity_log WHERE action_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)")) {
  $stmt->execute();
  $res = $stmt->get_result();
  if ($res) {
    $recentActivity = (int)($res->fetch_assoc()['total'] ?? 0);
  }
  $stmt->close();
}


?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin Dashboard — Files Inventory</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons">
  <link rel="stylesheet" href="dashboard-design.css">
</head>
<body>
  <?php include __DIR__ . '/dashboard_container_start.php'; ?>
      <!-- Header -->
      <div class="header">
        <button class="sidebar-toggle" aria-label="Toggle sidebar" aria-expanded="false" onclick="toggleSidebar()">☰</button>
        <div class="brand"></div>
        <!-- header-actions removed: logout now in sidebar footer -->

        <?php
        // --- Enhanced overview data ---
        // Recent uploads
        $recentUploads = [];
        if ($rstmt = $conn->prepare('SELECT f.id, f.original_name, f.mime_type, f.size, f.created_at, COALESCE(u.name, "Unknown") AS owner_name FROM files f LEFT JOIN users u ON u.id = f.user_id ORDER BY f.created_at DESC LIMIT 6')) {
          $rstmt->execute();
          $rres = $rstmt->get_result();
          if ($rres) while ($row = $rres->fetch_assoc()) $recentUploads[] = $row;
          $rstmt->close();
        }

        // File size by type (group by top-level mime)
        $typeStats = [];
        $totalByType = 0;
        $tq = "SELECT SUBSTRING_INDEX(mime_type, '/', 1) AS type_group, COALESCE(SUM(size),0) AS total FROM files GROUP BY type_group ORDER BY total DESC LIMIT 5";
        if ($tres = $conn->query($tq)) {
          while ($tr = $tres->fetch_assoc()) {
            $typeStats[] = $tr;
            $totalByType += (int)$tr['total'];
          }
        }
        ?>

        <!-- header ends here -->
      </div>

      <!-- Content -->
      <section class="content">

        <!-- Overview Cards -->
          <!-- Redesigned Overview Grid: left stats, center summary, right recent uploads -->
          <div class="overview-grid">
            <aside class="left-stats">
              <div class="stat-card">
                <div class="stat-icon"><i class="material-icons">groups</i></div>
                <div class="stat-body">
                  <div class="stat-title">Total Users</div>
                  <div class="stat-value"><?= number_format($totalUsers) ?></div>
                </div>
              </div>
              <div class="stat-card">
                <div class="stat-icon"><i class="material-icons">insert_drive_file</i></div>
                <div class="stat-body">
                  <div class="stat-title">Total Files</div>
                  <div class="stat-value"><?= number_format($totalFiles) ?></div>
                </div>
              </div>
              <div class="stat-card">
                <div class="stat-icon"><i class="material-icons">history</i></div>
                <div class="stat-body">
                  <div class="stat-title">Recent Activity</div>
                  <div class="stat-value"><?= number_format($recentActivity) ?></div>
                </div>
              </div>
            </aside>

            <section class="center-summary">
              <div class="summary-card">
                <h1 class="overview-title">Overview</h1>
                <p class="overview-subtitle muted">A quick summary of system activity and storage usage</p>

                <div class="storage-card">
                  <div class="storage-head">
                    <div>
                      <div class="storage-label">Storage Used</div>
                      <div class="storage-value"><?= $totalStorage ?></div>
                    </div>
                    <div class="storage-meta muted">By file type</div>
                  </div>

                  <div class="storage-breakdown">
                    <?php if (empty($typeStats)): ?>
                      <div class="muted">No files yet.</div>
                    <?php else:
                      foreach ($typeStats as $t):
                        $pct = $totalByType ? round(((int)$t['total'] / $totalByType) * 100) : 0;
                        $label = htmlspecialchars($t['type_group']);
                        $sizeText = htmlspecialchars((function($bytes){ if (!$bytes) return '0 B'; $sizes=['B','KB','MB','GB']; $i=0; while($bytes>=1024 && $i<count($sizes)-1){$bytes/=1024;$i++;} return round($bytes,2).' '.$sizes[$i]; })((int)$t['total']));
                    ?>
                      <div class="sb-row">
                        <div class="sb-left"><strong><?= $label ?></strong><div class="muted small"><?= $sizeText ?></div></div>
                        <div class="sb-right"><div class="progress"><div class="progress-fill" style="width:<?= $pct ?>%"></div></div></div>
                      </div>
                    <?php endforeach; endif; ?>
                  </div>
                </div>
              </div>
            </section>

            <aside class="right-activity">
              <div class="recent-card">
                <h3>Recent Uploads</h3>
                <div class="muted">Latest files uploaded to the system</div>
                <ul class="recent-list">
                  <?php if (empty($recentUploads)): ?>
                    <li class="muted">No recent uploads.</li>
                  <?php else:
                    foreach ($recentUploads as $u): ?>
                      <li>
                        <div class="item-left">
                          <div class="item-title"><?= htmlspecialchars($u['original_name']) ?></div>
                          <div class="item-meta muted">by <?= htmlspecialchars($u['owner_name']) ?> · <?= htmlspecialchars($u['mime_type']) ?></div>
                        </div>
                        <div class="item-right muted small"><?= htmlspecialchars($u['created_at']) ?></div>
                      </li>
                  <?php endforeach; endif; ?>
                </ul>
              </div>
            </aside>
          </div>
        <div class="overview-cards">
            <div class="card">
              <div class="card-header"><i class="material-icons">groups</i> Total Users</div>
              <div class="big"><?= number_format($totalUsers) ?></div>
            </div>
            <div class="card">
              <div class="card-header"><i class="material-icons">insert_drive_file</i> Total Files</div>
              <div class="big"><?= number_format($totalFiles) ?></div>
            </div>
            <div class="card">
              <div class="card-header"><i class="material-icons">storage</i> Storage Used</div>
              <div class="big"><?= $totalStorage ?></div>
            </div>
            <div class="card">
              <div class="card-header"><i class="material-icons">history</i> Recent Activity</div>
              <div class="big"><?= number_format($recentActivity) ?></div>
            </div>
        </div>

        <!-- Footer -->
        <footer class="panel-footer">
          <div>System v1.0.0 • Support: support@example.com</div>
        </footer>

      </section>
    </main>
  <?php include __DIR__ . '/dashboard_container_end.php'; ?>
</body>
</html>

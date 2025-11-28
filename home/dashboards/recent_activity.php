<?php
session_start();
if (!isset($_SESSION['email'])) {
  header('Location: ../../auth/index.php');
  exit();
}
if (isset($_SESSION['role']) && $_SESSION['role'] !== 'user') {
  header('Location: admin_dashboard.php');
  exit();
}

require __DIR__ . '/../../database/config.php';

$currentPage = basename($_SERVER['PHP_SELF']);
$userId = (int)($_SESSION['user_id'] ?? 0);
$recentActivity = 0;
$recentActions = [];

if ($userId) {
  if ($cstmt = $conn->prepare('SELECT COUNT(*) AS total FROM activity_log WHERE user_id = ? AND action_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)')) {
    $cstmt->bind_param('i', $userId);
    $cstmt->execute();
    $cres = $cstmt->get_result();
    if ($cres) $recentActivity = (int)($cres->fetch_assoc()['total'] ?? 0);
    $cstmt->close();
  }

  if ($rstmt = $conn->prepare('SELECT action, details, ip_address, action_date FROM activity_log WHERE user_id = ? ORDER BY action_date DESC LIMIT 50')) {
    $rstmt->bind_param('i', $userId);
    $rstmt->execute();
    $rres = $rstmt->get_result();
    if ($rres) while ($row = $rres->fetch_assoc()) $recentActions[] = $row;
    $rstmt->close();
  }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Recent Activity — User Dashboard</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons">
  <link rel="stylesheet" href="dashboard-design.css">
</head>
<body>
  <div class="layout-wrap">
    <?php include __DIR__ . '/user_dashboard_sidebar.php'; ?>

    <main class="panel">
      <div class="header">
        <div class="brand"><strong>NCMF CDO</strong></div>
      </div>

      <section class="content">
        <div style="max-width:900px;">
          <div style="margin-bottom:32px;">
            <h1 style="margin:0 0 4px 0; font-size:28px; font-weight:700; color:#0f172a; display:flex; align-items:center; gap:12px;"><i class="material-icons" style="color:#0ea5e9; font-size:32px;">history</i>Recent Activity</h1>
            <p style="margin:0; font-size:14px; color:#64748b;">Track all your file operations and activities</p>
          </div>
          
          <div class="recent-card" style="padding:24px; border-radius:12px; background: linear-gradient(135deg,#ffffff,#f8fbfc); box-shadow: 0 6px 18px rgba(16,24,40,0.04); border-left:4px solid #0ea5e9;">
            <div style="margin-bottom:24px; padding-bottom:16px; border-bottom:1px solid rgba(14,165,164,0.1);">
              <div style="font-size:14px; color:#64748b;">
                Last 7 days: <strong style="font-size:18px; color:#0f172a; font-weight:700;"><?= number_format($recentActivity) ?></strong>
                <span style="margin-left:4px; text-transform:capitalize;"><?= $recentActivity === 1 ? 'activity' : 'activities' ?></span>
              </div>
            </div>
            
            <ul class="recent-list" style="max-height:650px;">
              <?php if (empty($recentActions)): ?>
                <li style="padding:60px 20px; text-align:center; color:#64748b;">
                  <div style="font-size:48px; opacity:0.2; margin-bottom:12px;"><i class="material-icons" style="font-size:48px;">inbox</i></div>
                  <div style="font-size:14px;">No recent activity yet.</div>
                </li>
              <?php else:
                foreach ($recentActions as $a):
                  $detail = $a['details'];
                  $label = htmlspecialchars($a['action']);
                  $parsed = null;
                  if ($detail) {
                    $d = json_decode($detail, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($d)) {
                      $parts = [];
                      foreach ($d as $k => $v) {
                        if (is_scalar($v)) {
                          $parts[] = htmlspecialchars($k . ': ' . (string)$v);
                        }
                      }
                      $parsed = implode(' · ', $parts);
                    }
                  }
              ?>
                <li style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px; padding:14px 16px; border-radius:10px; background:#fbfdff; border:1px solid rgba(14,165,164,0.08); transition:all 0.12s ease; margin-bottom:8px;" onmouseover="this.style.background='#f0fbf9'; this.style.borderColor='rgba(14,165,164,0.15)'; this.style.boxShadow='0 4px 12px rgba(14,165,164,0.06)';" onmouseout="this.style.background='#fbfdff'; this.style.borderColor='rgba(14,165,164,0.08)'; this.style.boxShadow='none';">
                  <div style="flex:1; min-width:0;">
                    <div style="font-weight:600; font-size:13px; color:#0f172a; margin-bottom:4px; text-transform:capitalize; display:flex; align-items:center; gap:8px;">
                      <i class="material-icons" style="font-size:16px; color:#0ea5e9; flex-shrink:0;">
                        <?php
                          $action = strtolower($label);
                          if (strpos($action, 'upload') !== false) echo 'cloud_upload';
                          elseif (strpos($action, 'download') !== false) echo 'download';
                          elseif (strpos($action, 'delete') !== false) echo 'delete_outline';
                          elseif (strpos($action, 'restore') !== false) echo 'restore';
                          elseif (strpos($action, 'folder') !== false) echo 'folder_open';
                          else echo 'description';
                        ?>
                      </i>
                      <?= str_replace('_', ' ', $label) ?>
                    </div>
                    <div style="font-size:12px; color:#64748b; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?= $parsed ? $parsed : htmlspecialchars($a['ip_address'] ?? 'N/A') ?></div>
                  </div>
                  <div style="font-size:11px; color:#94a3b8; white-space:nowrap; flex-shrink:0;"><?= htmlspecialchars($a['action_date']) ?></div>
                </li>
              <?php endforeach; endif; ?>
            </ul>
          </div>
        </div>

        <footer class="panel-footer">
          <div style="color:#64748b; font-size:13px;">Activity Log</div>
        </footer>
      </section>
    </main>
  </div>
</body>
</html>

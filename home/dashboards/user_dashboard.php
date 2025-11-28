<?php
session_start();
if (!isset($_SESSION['email'])) {
  header('Location: ../../auth/index.php');
  exit();
}
// Optional: ensure role is 'user' (if roles used)
if (isset($_SESSION['role']) && $_SESSION['role'] !== 'user') {
  // redirect admins to admin area
  header('Location: admin_dashboard.php');
  exit();
}

// Include DB connection
require __DIR__ . '/../../database/config.php';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>User Dashboard — Files Inventory</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons">
  <link rel="stylesheet" href="dashboard-design.css">
</head>
<body>
  <div class="layout-wrap">
    <?php include __DIR__ . '/user_dashboard_sidebar.php'; ?>

    <main class="panel">
      <div class="header">
        <div class="brand"><strong>NCMF CDO</strong></div>
        <!-- header profile removed: profile now shown in sidebar -->
      </div>

      <section class="content">
        <div class="controls">
          <div class="search">
            <input type="search" placeholder="Search files by name or type...">
            <button class="btn">Search</button>
          </div>
          <div class="filters">
            <select><option>All types</option><option>PDF</option><option>Image</option></select>
            <select><option>Any time</option><option>Last 7 days</option></select>
          </div>
        </div>

        <!-- Upload card removed as requested -->

        <div class="table-wrap" id="files">
          <table class="data-table">
            <thead>
              <tr><th>File Name</th><th>Type</th><th>Uploaded</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
              <?php
              // Fetch files for the logged-in user
              $userId = $_SESSION['user_id'] ?? null;
              $files = [];
              if ($userId && ($stmt = $conn->prepare('SELECT id, original_name, mime_type, created_at, status FROM files WHERE user_id = ? ORDER BY created_at DESC'))) {
                $stmt->bind_param('i', $userId);
                $stmt->execute();
                $res = $stmt->get_result();
                if ($res) while ($row = $res->fetch_assoc()) $files[] = $row;
                $stmt->close();
              }

              if (empty($files)):
              ?>
                <tr><td colspan="5">No files found.</td></tr>
              <?php else:
                foreach ($files as $f): ?>
                <tr>
                  <td><?= htmlspecialchars($f['original_name']) ?></td>
                  <td><?= htmlspecialchars($f['mime_type']) ?></td>
                  <td><?= htmlspecialchars($f['created_at']) ?></td>
                  <td><span class="status ok"><?= htmlspecialchars($f['status'] ?? 'available') ?></span></td>
                  <td>
                    <div class="action-group">
                      <a class="btn-sm" href="download.php?id=<?= (int)$f['id'] ?>">Download</a>
                      <form method="post" action="file_delete.php" style="margin:0">
                        <input type="hidden" name="file_id" value="<?= (int)$f['id'] ?>">
                        <button type="submit" class="btn-sm danger" onclick="return confirm('Delete this file?')">Delete</button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php
                endforeach;
              endif;
              ?>
            </tbody>
          </table>
        </div>

        <footer class="panel-footer" id="activity">
          <div class="storage">Used: <strong>3.4GB</strong> of 10GB</div>
        </footer>
      </section>
    </main>
  </div>
</body>
</html>

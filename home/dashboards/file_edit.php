<?php
session_start();
if (!isset($_SESSION['email']) || !in_array(($_SESSION['role'] ?? ''), ['admin', 'user'])) {
    header('Location: ../auth/index.php');
    exit();
}
require __DIR__ . '/../../database/config.php';

$currentUserId = (int)($_SESSION['user_id'] ?? 0);
$isAdmin = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');

$file_id = (int)($_POST['file_id'] ?? $_GET['file_id'] ?? 0);

if ($file_id <= 0) {
    $_SESSION['error'] = 'Invalid file ID.';
    $redirect = $isAdmin ? 'all_files.php' : 'all_files_user.php';
    header('Location: ' . $redirect);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $original_name = trim($_POST['original_name'] ?? '');
    
    if (empty($original_name)) {
        $_SESSION['error'] = 'File name is required.';
        $redirect = $isAdmin ? 'all_files.php' : 'all_files_user.php';
        header('Location: ' . $redirect);
        exit();
    }
    
    // Check ownership for non-admins before allowing update
    if (!$isAdmin) {
        $stmt = $conn->prepare('SELECT user_id FROM files WHERE id = ?');
        if ($stmt) {
            $stmt->bind_param('i', $file_id);
            $stmt->execute();
            $res = $stmt->get_result();
            $fileOwner = $res->fetch_assoc();
            $stmt->close();
            
            if (!$fileOwner || (int)$fileOwner['user_id'] !== $currentUserId) {
                $_SESSION['error'] = 'You do not have permission to edit this file.';
                header('Location: all_files_user.php');
                exit();
            }
        }
    }
    
    $stmt = $conn->prepare('UPDATE files SET original_name = ? WHERE id = ?');
    if ($stmt) {
        $stmt->bind_param('si', $original_name, $file_id);
        if ($stmt->execute()) {
            $_SESSION['success'] = 'File updated successfully.';
        } else {
            $_SESSION['error'] = 'Database error: ' . htmlspecialchars($conn->error);
        }
        $stmt->close();
    } else {
        $_SESSION['error'] = 'Database error: ' . htmlspecialchars($conn->error);
    }
    
    $redirect = $isAdmin ? 'all_files.php' : 'all_files_user.php';
    header('Location: ' . $redirect);
    exit();
} else {
    $stmt = $conn->prepare('SELECT id, original_name, mime_type, size, created_at FROM files WHERE id = ?');
    if ($stmt) {
        $stmt->bind_param('i', $file_id);
        $stmt->execute();
        $res = $stmt->get_result();
        $file = $res->fetch_assoc();
        $stmt->close();
        
        if (!$file) {
            $_SESSION['error'] = 'File not found.';
            $redirect = $isAdmin ? 'all_files.php' : 'all_files_user.php';
            header('Location: ' . $redirect);
            exit();
        }
        
        // Check ownership for non-admins
        if (!$isAdmin) {
            $stmt = $conn->prepare('SELECT user_id FROM files WHERE id = ?');
            if ($stmt) {
                $stmt->bind_param('i', $file_id);
                $stmt->execute();
                $res = $stmt->get_result();
                $fileOwner = $res->fetch_assoc();
                $stmt->close();
                
                if (!$fileOwner || (int)$fileOwner['user_id'] !== $currentUserId) {
                    $_SESSION['error'] = 'You do not have permission to edit this file.';
                    header('Location: all_files_user.php');
                    exit();
                }
            }
        }
    }
}

function formatBytes($bytes) {
    if (!$bytes) return '0 B';
    $sizes = ['B','KB','MB','GB','TB'];
    $i = 0;
    while($bytes >= 1024 && $i < count($sizes) - 1){
        $bytes /= 1024;
        $i++;
    }
    return round($bytes, 2) . ' ' . $sizes[$i];
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edit File — Admin</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons">
  <link rel="stylesheet" href="dashboard-design.css">
</head>
<body>
  <div class="layout-wrap">
    <?php include __DIR__ . ($isAdmin ? '/admin_dashboard_sidebar.php' : '/user_dashboard_sidebar.php'); ?>
    <main class="panel">
      <div class="header">
        <button class="sidebar-toggle" aria-label="Toggle sidebar" aria-expanded="false" onclick="toggleSidebar()">☰</button>
        <div class="brand"><strong>Edit File<?= $isAdmin ? ' (Admin)' : '' ?></strong></div>
      </div>

      <section class="content">
        <form method="post" style="max-width: 500px;">
          <label style="display: block; margin-bottom: 12px;">
            <span style="display: block; margin-bottom: 4px; font-weight: 600;">File Name</span>
            <input type="text" name="original_name" value="<?= htmlspecialchars($file['original_name']) ?>" required style="width: 100%; padding: 10px; border: 1px solid #e6edf3; border-radius: 8px;">
          </label>
          <label style="display: block; margin-bottom: 12px;">
            <span style="display: block; margin-bottom: 4px; font-weight: 600;">MIME Type</span>
            <input type="text" value="<?= htmlspecialchars($file['mime_type']) ?>" disabled style="width: 100%; padding: 10px; border: 1px solid #e6edf3; border-radius: 8px; background: #f5f5f5;">
          </label>
          <label style="display: block; margin-bottom: 12px;">
            <span style="display: block; margin-bottom: 4px; font-weight: 600;">Size</span>
            <input type="text" value="<?= htmlspecialchars(formatBytes($file['size'])) ?>" disabled style="width: 100%; padding: 10px; border: 1px solid #e6edf3; border-radius: 8px; background: #f5f5f5;">
          </label>
          <label style="display: block; margin-bottom: 12px;">
            <span style="display: block; margin-bottom: 4px; font-weight: 600;">Created</span>
            <input type="text" value="<?= htmlspecialchars($file['created_at']) ?>" disabled style="width: 100%; padding: 10px; border: 1px solid #e6edf3; border-radius: 8px; background: #f5f5f5;">
          </label>
          <div style="display: flex; gap: 8px; margin-top: 16px;">
            <button type="submit" class="btn">Save Changes</button>
            <a href="all_files.php" class="btn-ghost" style="padding: 10px 16px; border-radius: 8px; text-decoration: none; display: inline-block;">Cancel</a>
          </div>
        </form>
      </section>
    </main>
  </div>

  <div class="sidebar-overlay" onclick="toggleSidebar()" aria-hidden="true"></div>
  <script>
    function toggleSidebar(){document.body.classList.toggle('sidebar-open');}
  </script>
</body>
</html>

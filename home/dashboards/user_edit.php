<?php
session_start();
if (!isset($_SESSION['email']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../auth/index.php');
    exit();
}
require __DIR__ . '/../../database/config.php';

$user_id = (int)($_POST['user_id'] ?? $_GET['user_id'] ?? 0);

if ($user_id <= 0) {
    $_SESSION['error'] = 'Invalid user ID.';
    header('Location: all_users.php');
    exit();
}

$user = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? 'user';
    
    if (empty($name) || empty($email)) {
        $_SESSION['error'] = 'Name and email are required.';
        header('Location: all_users.php');
        exit();
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = 'Invalid email format.';
        header('Location: all_users.php');
        exit();
    }
    
    if ($role !== 'user' && $role !== 'admin') {
        $role = 'user';
    }
    
    $stmt = $conn->prepare('UPDATE users SET name = ?, email = ?, role = ? WHERE id = ?');
    if ($stmt) {
        $stmt->bind_param('sssi', $name, $email, $role, $user_id);
        if ($stmt->execute()) {
            $_SESSION['success'] = 'User updated successfully.';
        } else {
            if (strpos($conn->error, 'Duplicate') !== false) {
                $_SESSION['error'] = 'Email already exists.';
            } else {
                $_SESSION['error'] = 'Database error: ' . htmlspecialchars($conn->error);
            }
        }
        $stmt->close();
    } else {
        $_SESSION['error'] = 'Database error: ' . htmlspecialchars($conn->error);
    }
    
    header('Location: all_users.php');
    exit();
}

$stmt = $conn->prepare('SELECT id, name, email, role FROM users WHERE id = ?');
if ($stmt) {
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $user = $res->fetch_assoc();
    $stmt->close();
    
    if (!$user) {
        $_SESSION['error'] = 'User not found.';
        header('Location: all_users.php');
        exit();
    }
}
?>
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edit User — Admin</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons">
  <link rel="stylesheet" href="dashboard-design.css">
</head>
<body>
  <div class="layout-wrap">
    <?php include __DIR__ . '/admin_dashboard_sidebar.php'; ?>
    <main class="panel">
      <div class="header">
        <button class="sidebar-toggle" aria-label="Toggle sidebar" aria-expanded="false" onclick="toggleSidebar()">☰</button>
        <div class="brand"><strong>Edit User</strong></div>
      </div>

      <section class="content">
        <form method="post" style="max-width: 500px;">
          <label style="display: block; margin-bottom: 12px;">
            <span style="display: block; margin-bottom: 4px; font-weight: 600;">Name</span>
            <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" required style="width: 100%; padding: 10px; border: 1px solid #e6edf3; border-radius: 8px;">
          </label>
          <label style="display: block; margin-bottom: 12px;">
            <span style="display: block; margin-bottom: 4px; font-weight: 600;">Email</span>
            <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required style="width: 100%; padding: 10px; border: 1px solid #e6edf3; border-radius: 8px;">
          </label>
          <label style="display: block; margin-bottom: 12px;">
            <span style="display: block; margin-bottom: 4px; font-weight: 600;">Role</span>
            <select name="role" style="width: 100%; padding: 10px; border: 1px solid #e6edf3; border-radius: 8px;">
              <option value="user" <?= $user['role'] === 'user' ? 'selected' : '' ?>>User</option>
              <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
            </select>
          </label>
          <div style="display: flex; gap: 8px; margin-top: 16px;">
            <button type="submit" class="btn">Save Changes</button>
            <a href="all_users.php" class="btn-ghost" style="padding: 10px 16px; border-radius: 8px; text-decoration: none; display: inline-block;">Cancel</a>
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

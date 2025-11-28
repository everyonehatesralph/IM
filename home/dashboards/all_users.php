<?php
session_start();
if (!isset($_SESSION['email']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../auth/index.php');
    exit();
}
require __DIR__ . '/../../database/config.php';

$currentPage = basename($_SERVER['PHP_SELF']);

?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>All Users — Admin</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons">
  <link rel="stylesheet" href="dashboard-design.css">
  </head>
<body>
  <div class="layout-wrap">
    <?php include __DIR__ . '/admin_dashboard_sidebar.php' ?? ''; ?>
    <main class="panel">
      <div class="header">
        <button class="sidebar-toggle" aria-label="Toggle sidebar" aria-expanded="false" onclick="toggleSidebar()">☰</button>
        <div class="brand"><strong>All Users</strong></div>
        <!-- header profile/logout removed; using sidebar profile + logout -->
      </div>

      <section class="content">
        <?php if (!empty($_SESSION['success'])): ?>
          <div style="background: #d1fae5; color: #065f46; padding: 12px; border-radius: 8px; margin-bottom: 12px;">
            ✓ <?= htmlspecialchars($_SESSION['success']) ?>
          </div>
          <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        
        <?php if (!empty($_SESSION['error'])): ?>
          <div style="background: #fee2e2; color: #991b1b; padding: 12px; border-radius: 8px; margin-bottom: 12px;">
            ✗ <?= htmlspecialchars($_SESSION['error']) ?>
          </div>
          <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
        </div>

        <div class="table-wrap">
          <table class="data-table">
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Created</th><th>Actions</th></tr></thead>
            <tbody>
              <?php
              // Ensure users table exists
              $createUsersTable = "CREATE TABLE IF NOT EXISTS users (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(191) NOT NULL,
                email VARCHAR(191) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                role ENUM('user','admin') NOT NULL DEFAULT 'user',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                last_login DATETIME DEFAULT NULL,
                status TINYINT(1) DEFAULT 1,
                INDEX (role),
                INDEX (created_at)
              ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
              
              if (!$conn->query($createUsersTable)) {
                echo '<tr><td colspan="5">Database error: ' . htmlspecialchars($conn->error) . '</td></tr>';
              } else {
                $stmt = $conn->prepare('SELECT id, name, email, role, created_at FROM users ORDER BY created_at DESC');
                if ($stmt && $stmt->execute()) {
                  $res = $stmt->get_result();
                  $hasRows = false;
                  while ($u = $res->fetch_assoc()) {
                    $hasRows = true;
                    $isCurrentUser = ($u['email'] === $_SESSION['email']);
                    echo '<tr>';
                    echo '<td>' . htmlspecialchars($u['name']) . '</td>';
                    echo '<td>' . htmlspecialchars($u['email']) . '</td>';
                    echo '<td><span class="status ' . ($u['role'] === 'admin' ? 'warn' : 'ok') . '">' . htmlspecialchars($u['role']) . '</span></td>';
                    echo '<td>' . htmlspecialchars($u['created_at']) . '</td>';                    echo '<td><div class="action-group">';
                    if (!$isCurrentUser) {
                      echo '<button class="btn-action" onclick="openChangeRoleModal(' . (int)$u['id'] . ', \'' . htmlspecialchars($u['name']) . '\', \'' . htmlspecialchars($u['role']) . '\')"><i class="material-icons">security</i><span>Change Role</span></button>';
                    } else {
                      echo '<button class="btn-action" style="opacity:0.5;cursor:not-allowed;" disabled title="Cannot change your own role"><i class="material-icons">security</i><span>Change Role</span></button>';
                    }
                    echo '<a class="btn-action" href="user_edit.php?user_id=' . (int)$u['id'] . '"><i class="material-icons">edit</i><span>Edit</span></a>';
                    if (!$isCurrentUser) {
                      echo '<form method="post" action="user_delete.php" style="margin:0"><input type="hidden" name="user_id" value="' . (int)$u['id'] . '"><button class="btn-action danger" onclick="return confirm(\'Delete ' . htmlspecialchars($u['name']) . '?\')"><i class="material-icons">delete</i><span>Delete</span></button></form>';
                    } else {
                      echo '<button class="btn-action danger" style="opacity:0.5;cursor:not-allowed;" disabled title="Cannot delete your own account"><i class="material-icons">delete</i><span>Delete</span></button>';
                    }
                    echo '</div></td>';
                    echo '</tr>';
                  }
                  if (!$hasRows) {
                    echo '<tr><td colspan="5">No users found. Start by registering a user.</td></tr>';
                  }
                } else {
                  echo '<tr><td colspan="5">Query error: ' . htmlspecialchars($conn->error) . '</td></tr>';
                }
              }
              ?>
            </tbody>
          </table>
        </div>
      </section>
    </main>
  </div>

  <div class="sidebar-overlay" onclick="toggleSidebar()" aria-hidden="true"></div>

  <!-- Transfer to Folder Modal -->
  <div id="transferFolderModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; z-index: 2000; animation: fadeIn 0.2s ease;">
    <div style="background: #fff; border-radius: 14px; padding: 28px; max-width: 480px; width: 90%; box-shadow: 0 25px 70px rgba(16,24,40,0.15); animation: slideUp 0.3s ease; max-height: 80vh; overflow-y: auto;">
      <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 16px;">
        <i class="material-icons" style="color: var(--accent); font-size: 24px;">folder_move</i>
        <h3 style="margin: 0; font-size: 18px; font-weight: 700;">Transfer User to Folder</h3>
      </div>
      <p id="transferUserName" style="color: var(--muted); margin: 0 0 20px 0; font-size: 14px; padding-left: 34px;"></p>
      <form method="post" action="user_transfer_folder.php">
        <input type="hidden" id="transferUserId" name="user_id" value="">
        <label style="display: block; margin-bottom: 20px;">
          <span style="display: block; margin-bottom: 6px; font-weight: 600; font-size: 13px; text-transform: uppercase; letter-spacing: 0.05em; color: var(--muted);">Select Folder</span>
          <select id="transferFolderSelect" name="folder_id" required style="width: 100%; padding: 12px 14px; border: 1px solid #e6edf3; border-radius: 10px; font-size: 14px; background: #fff; color: #0f172a; font-weight: 500; cursor: pointer; transition: border-color 0.2s ease, box-shadow 0.2s ease;" onfocus="this.style.boxShadow='0 0 0 3px rgba(25,157,71,0.1)'; this.style.borderColor='var(--accent)'" onblur="this.style.boxShadow='none'; this.style.borderColor='#e6edf3'">
            <option value="">-- Select a folder --</option>
          </select>
        </label>
        <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 24px;">
          <button type="button" onclick="document.getElementById('transferFolderModal').style.display='none'" style="padding: 10px 18px; border-radius: 10px; cursor: pointer; background: #f5f5f5; border: 1px solid #e6edf3; font-weight: 500; font-size: 14px; color: var(--muted); transition: all 0.2s ease;" onmouseover="this.style.background='#efefef'" onmouseout="this.style.background='#f5f5f5'">Cancel</button>
          <button type="submit" class="btn" style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; font-weight: 600; font-size: 14px; min-height: auto;"><i class="material-icons" style="font-size: 18px;">check</i>Transfer</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Change Role Modal -->
  <div id="changeRoleModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; z-index: 2000; animation: fadeIn 0.2s ease;">
    <div style="background: #fff; border-radius: 14px; padding: 28px; max-width: 420px; width: 90%; box-shadow: 0 25px 70px rgba(16,24,40,0.15); animation: slideUp 0.3s ease;">
      <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 16px;">
        <i class="material-icons" style="color: var(--accent); font-size: 24px;">security</i>
        <h3 style="margin: 0; font-size: 18px; font-weight: 700;">Change User Role</h3>
      </div>
      <p id="changeRoleUserName" style="color: var(--muted); margin: 0 0 20px 0; font-size: 14px; padding-left: 34px;"></p>
      <form method="post" action="user_change_role.php">
        <input type="hidden" id="changeRoleUserId" name="user_id" value="">
        <label style="display: block; margin-bottom: 20px;">
          <span style="display: block; margin-bottom: 6px; font-weight: 600; font-size: 13px; text-transform: uppercase; letter-spacing: 0.05em; color: var(--muted);">New Role</span>
          <select id="changeRoleSelect" name="new_role" style="width: 100%; padding: 12px 14px; border: 1px solid #e6edf3; border-radius: 10px; font-size: 14px; background: #fff; color: #0f172a; font-weight: 500; cursor: pointer; transition: border-color 0.2s ease, box-shadow 0.2s ease;" onchange="this.style.borderColor='var(--accent)'; this.style.boxShadow='0 0 0 3px rgba(25,157,71,0.1)'" onfocus="this.style.boxShadow='0 0 0 3px rgba(25,157,71,0.1)'" onblur="this.style.boxShadow='none'; this.style.borderColor='#e6edf3'">
            <option value="user">👤 User</option>
            <option value="admin">👑 Admin</option>
          </select>
        </label>
        <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 24px;">
          <button type="button" onclick="document.getElementById('changeRoleModal').style.display='none'" style="padding: 10px 18px; border-radius: 10px; cursor: pointer; background: #f5f5f5; border: 1px solid #e6edf3; font-weight: 500; font-size: 14px; color: var(--muted); transition: all 0.2s ease;" onmouseover="this.style.background='#efefef'" onmouseout="this.style.background='#f5f5f5'">Cancel</button>
          <button type="submit" class="btn" style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; font-weight: 600; font-size: 14px; min-height: auto;"><i class="material-icons" style="font-size: 18px;">check</i>Apply Change</button>
        </div>
      </form>
    </div>
  </div>

  <style>
    @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
    @keyframes slideUp { from { transform: translateY(20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
    .btn-action { display: inline-flex; align-items: center; gap: 6px; padding: 8px 12px; border-radius: 8px; border: 1px solid #e6edf3; background: #fff; color: var(--muted); font-size: 13px; font-weight: 500; cursor: pointer; transition: all 0.2s ease; text-decoration: none; }
    .btn-action:hover { background: rgba(25,157,71,0.08); color: var(--accent); border-color: rgba(25,157,71,0.2); transform: translateY(-1px); }
    .btn-action.danger { color: var(--danger); border-color: rgba(239,68,68,0.2); }
    .btn-action.danger:hover { background: rgba(239,68,68,0.08); border-color: rgba(239,68,68,0.3); }
    .btn-action i { font-size: 16px; }
  </style>

  <script>
    function toggleSidebar(){document.body.classList.toggle('sidebar-open');}
    
    function openChangeRoleModal(userId, userName, currentRole) {
      document.getElementById('changeRoleUserId').value = userId;
      document.getElementById('changeRoleUserName').textContent = 'User: ' + userName;
      document.getElementById('changeRoleSelect').value = currentRole;
      document.getElementById('changeRoleModal').style.display = 'flex';
    }
    
    function openTransferModal(userId, userName) {
      document.getElementById('transferUserId').value = userId;
      document.getElementById('transferUserName').textContent = 'Transfer user: ' + userName;
      document.getElementById('transferFolderModal').style.display = 'flex';
      loadFolders();
    }
    
    function loadFolders() {
      fetch('get_folders.php')
        .then(res => res.json())
        .then(folders => {
          const select = document.getElementById('transferFolderSelect');
          select.innerHTML = '<option value="">-- Select a folder --</option>';
          folders.forEach(f => {
            const opt = document.createElement('option');
            opt.value = f.id;
            opt.textContent = '📁 ' + f.name;
            select.appendChild(opt);
          });
        })
        .catch(err => console.error('Error loading folders:', err));
    }
    
    document.getElementById('changeRoleModal').addEventListener('click', function(e) {
      if (e.target === this) this.style.display = 'none';
    });
    
    document.getElementById('transferFolderModal').addEventListener('click', function(e) {
      if (e.target === this) this.style.display = 'none';
    });
  </script>
</body>
</html>

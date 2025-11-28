<?php
// Sidebar partial — expects $currentPage to be defined in the including file
?>
<aside class="sidebar panel" aria-label="Main sidebar">
  <div class="sidebar-card">
    <div class="brand">
      <img class="logo" src="NCMF_logo.png" alt="NCMF logo" onerror="this.onerror=null;this.src='../../auth/logo-admin.svg'">
      <span>NCMF CDO</span>
    </div>
    <nav aria-label="Admin navigation">
      <ul class="nav-list">
        <li><a href="admin_dashboard.php" class="<?= ($currentPage ?? '') === 'admin_dashboard.php' ? 'active' : '' ?>"><i class="material-icons">dashboard</i><span>Overview</span></a></li>
        <li><a href="all_users.php" class="<?= ($currentPage ?? '') === 'all_users.php' ? 'active' : '' ?>"><i class="material-icons">groups</i><span>All Users</span></a></li>
        <li><a href="all_files.php" class="<?= ($currentPage ?? '') === 'all_files.php' ? 'active' : '' ?>"><i class="material-icons">folder</i><span>All Files</span></a></li>
        <li><a href="upload_file.php" class="<?= ($currentPage ?? '') === 'upload_file.php' ? 'active' : '' ?>"><i class="material-icons">cloud_upload</i><span>Upload File</span></a></li>
        <li><a href="reports.php" class="<?= ($currentPage ?? '') === 'reports.php' ? 'active' : '' ?>"><i class="material-icons">assignment</i><span>Reports</span></a></li>
        <li><a href="settings.php" class="<?= ($currentPage ?? '') === 'settings.php' ? 'active' : '' ?>"><i class="material-icons">settings</i><span>Settings</span></a></li>
      </ul>
    </nav>
  </div>

  <?php
    $sidebar_name = $_SESSION['name'] ?? '';
    $sidebar_role = $_SESSION['role'] ?? '';
    $initials = '';
    if ($sidebar_name) {
      $parts = preg_split('/\s+/', trim($sidebar_name));
      foreach ($parts as $p) { if ($p) $initials .= strtoupper($p[0]); }
      $initials = substr($initials, 0, 2);
    }
  ?>
  <div class="sidebar-profile">
    <div class="avatar-initials"><?= htmlspecialchars($initials) ?></div>
    <div class="profile-info">
      <div class="profile-hello">Hello, <span><?= htmlspecialchars($sidebar_role ? ucfirst($sidebar_role) : 'User') ?></span></div>
      <div class="profile-name"><?= htmlspecialchars($sidebar_name) ?></div>
    </div>
  </div>
  <div class="sidebar-footer">
    <a class="btn-ghost" href="logout.php">Logout</a>
  </div>
</aside>

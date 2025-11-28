<?php
// User Sidebar partial — expects $currentPage to be defined in the including file
?>
<aside class="sidebar panel" aria-label="User sidebar">
  <div class="sidebar-card">
    <div class="brand">
      <img class="logo" src="NCMF_logo.png" alt="NCMF logo" onerror="this.onerror=null;this.src='../../auth/logo-admin.svg'">
      <span>NCMF CDO</span>
    </div>
    <nav aria-label="User navigation">
      <ul class="nav-list">
        <li><a href="all_files.php" class="<?= ($currentPage ?? '') === 'all_files.php' ? 'active' : '' ?>"><i class="material-icons">folder</i><span>All Files</span></a></li>
        <li><a href="upload_file_user.php" class="<?= ($currentPage ?? '') === 'upload_file_user.php' ? 'active' : '' ?>"><i class="material-icons">cloud_upload</i><span>Upload New File</span></a></li>
        <li><a href="recent_activity.php" class="<?= ($currentPage ?? '') === 'recent_activity.php' ? 'active' : '' ?>"><i class="material-icons">history</i><span>Recent Activity</span></a></li>
        <li><a href="help_support.php" class="<?= ($currentPage ?? '') === 'help_support.php' ? 'active' : '' ?>"><i class="material-icons">help_outline</i><span>Help / Support</span></a></li>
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
      <div class="profile-hello">Hello, <span><?= htmlspecialchars($sidebar_name ? 'User' : 'User') ?></span></div>
      <div class="profile-name"><?= htmlspecialchars($sidebar_name) ?></div>
    </div>
  </div>
  <div class="sidebar-footer">
    <a class="btn-ghost" href="logout.php">Logout</a>
  </div>
</aside>

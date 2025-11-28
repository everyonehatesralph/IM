<?php
// Container start: opens layout and includes the sidebar menu partial
// Expects `$currentPage` to be set in the including file so the sidebar can mark active links
?>
<div class="layout-wrap">
  <?php include __DIR__ . '/admin_dashboard_sidebar.php'; ?>

  <!-- Main Panel -->
  <main class="panel">

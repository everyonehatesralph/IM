<?php
// Container end: closes main/layout and adds overlay + sidebar script
?>
  </main>
</div>

<!-- Sidebar overlay for small screens -->
<div class="sidebar-overlay" onclick="toggleSidebar()" aria-hidden="true"></div>

<!-- Optional JS for interactivity (sidebar toggle + active link handling) -->
<script>
  // Sidebar toggle and active link handling
  function toggleSidebar() {
    const open = document.body.classList.toggle('sidebar-open');
    const btn = document.querySelector('.sidebar-toggle');
    if (btn) btn.setAttribute('aria-expanded', open ? 'true' : 'false');
  }

  // Close sidebar when viewport becomes wide
  function ensureSidebarOnResize() {
    if (window.innerWidth > 1100 && document.body.classList.contains('sidebar-open')) {
      document.body.classList.remove('sidebar-open');
      const btn = document.querySelector('.sidebar-toggle');
      if (btn) btn.setAttribute('aria-expanded', 'false');
    }
  }
  window.addEventListener('resize', ensureSidebarOnResize, { passive: true });

  // Active link behavior (client-side fallback for single-page interactions)
  document.querySelectorAll('.sidebar .nav-list a').forEach(link => {
    link.addEventListener('click', () => {
      document.querySelectorAll('.sidebar .nav-list a').forEach(l => l.classList.remove('active'));
      link.classList.add('active');
      // close on mobile after navigating
      if (window.innerWidth <= 1100) toggleSidebar();
    });
  });
</script>

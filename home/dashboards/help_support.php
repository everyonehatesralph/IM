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
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Help / Support — User Dashboard</title>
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
            <h1 style="margin:0 0 4px 0; font-size:28px; font-weight:700; color:#0f172a; display:flex; align-items:center; gap:12px;"><i class="material-icons" style="color:#199d47; font-size:32px;">help_outline</i>Help & Support</h1>
            <p style="margin:0; font-size:14px; color:#64748b;">Learn how to use the file management system</p>
          </div>

          <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:24px;">
            <!-- Getting Started -->
            <div style="padding:20px; border-radius:12px; background: linear-gradient(135deg,#ffffff,#f8fbfc); box-shadow: 0 6px 18px rgba(16,24,40,0.04); border-left:4px solid #199d47; transition:all 0.18s ease; cursor:default;" onmouseover="this.style.boxShadow='0 12px 30px rgba(16,24,40,0.08)'; this.style.transform='translateY(-2px)';" onmouseout="this.style.boxShadow='0 6px 18px rgba(16,24,40,0.04)'; this.style.transform='translateY(0)';">
              <h3 style="margin:0 0 12px 0; font-size:16px; font-weight:700; color:#0f172a;"><i class="material-icons" style="vertical-align:middle; margin-right:8px; color:#199d47; font-size:20px;">play_circle</i>Getting Started</h3>
              <ul style="list-style:none; margin:0; padding:0; color:#64748b; font-size:13px; line-height:1.6;">
                <li style="padding:8px 0;"><strong style="color:#0f172a;">Upload Files:</strong> Use "Upload New File" to add files to the system.</li>
                <li style="padding:8px 0;"><strong style="color:#0f172a;">View Files:</strong> Click "All Files" to see all your uploaded files.</li>
                <li style="padding:8px 0;"><strong style="color:#0f172a;">Organize:</strong> Create folders and move files to keep things organized.</li>
              </ul>
            </div>

            <!-- File Management -->
            <div style="padding:20px; border-radius:12px; background: linear-gradient(135deg,#ffffff,#f8fbfc); box-shadow: 0 6px 18px rgba(16,24,40,0.04); border-left:4px solid #0ea5e9; transition:all 0.18s ease; cursor:default;" onmouseover="this.style.boxShadow='0 12px 30px rgba(16,24,40,0.08)'; this.style.transform='translateY(-2px)';" onmouseout="this.style.boxShadow='0 6px 18px rgba(16,24,40,0.04)'; this.style.transform='translateY(0)';">
              <h3 style="margin:0 0 12px 0; font-size:16px; font-weight:700; color:#0f172a;"><i class="material-icons" style="vertical-align:middle; margin-right:8px; color:#0ea5e9; font-size:20px;">folder_open</i>File Management</h3>
              <ul style="list-style:none; margin:0; padding:0; color:#64748b; font-size:13px; line-height:1.6;">
                <li style="padding:8px 0;"><strong style="color:#0f172a;">Download:</strong> Download any file to your device.</li>
                <li style="padding:8px 0;"><strong style="color:#0f172a;">Delete:</strong> Move unwanted files to Recently Deleted.</li>
                <li style="padding:8px 0;"><strong style="color:#0f172a;">Restore:</strong> Recover deleted files from Recently Deleted.</li>
              </ul>
            </div>

            <!-- Folders & Organization -->
            <div style="padding:20px; border-radius:12px; background: linear-gradient(135deg,#ffffff,#f8fbfc); box-shadow: 0 6px 18px rgba(16,24,40,0.04); border-left:4px solid #f59e0b; transition:all 0.18s ease; cursor:default;" onmouseover="this.style.boxShadow='0 12px 30px rgba(16,24,40,0.08)'; this.style.transform='translateY(-2px)';" onmouseout="this.style.boxShadow='0 6px 18px rgba(16,24,40,0.04)'; this.style.transform='translateY(0)';">
              <h3 style="margin:0 0 12px 0; font-size:16px; font-weight:700; color:#0f172a;"><i class="material-icons" style="vertical-align:middle; margin-right:8px; color:#f59e0b; font-size:20px;">folder_special</i>Folders & Organization</h3>
              <ul style="list-style:none; margin:0; padding:0; color:#64748b; font-size:13px; line-height:1.6;">
                <li style="padding:8px 0;"><strong style="color:#0f172a;">Create Folder:</strong> Organize files into custom folders.</li>
                <li style="padding:8px 0;"><strong style="color:#0f172a;">Move Files:</strong> Transfer files between folders.</li>
                <li style="padding:8px 0;"><strong style="color:#0f172a;">Nested Folders:</strong> Create subfolders for better organization.</li>
              </ul>
            </div>

            <!-- Activity & Security -->
            <div style="padding:20px; border-radius:12px; background: linear-gradient(135deg,#ffffff,#f8fbfc); box-shadow: 0 6px 18px rgba(16,24,40,0.04); border-left:4px solid #ef4444; transition:all 0.18s ease; cursor:default;" onmouseover="this.style.boxShadow='0 12px 30px rgba(16,24,40,0.08)'; this.style.transform='translateY(-2px)';" onmouseout="this.style.boxShadow='0 6px 18px rgba(16,24,40,0.04)'; this.style.transform='translateY(0)';">
              <h3 style="margin:0 0 12px 0; font-size:16px; font-weight:700; color:#0f172a;"><i class="material-icons" style="vertical-align:middle; margin-right:8px; color:#ef4444; font-size:20px;">history</i>Activity & Security</h3>
              <ul style="list-style:none; margin:0; padding:0; color:#64748b; font-size:13px; line-height:1.6;">
                <li style="padding:8px 0;"><strong style="color:#0f172a;">Recent Activity:</strong> Track all your file operations.</li>
                <li style="padding:8px 0;"><strong style="color:#0f172a;">Timestamps:</strong> See when files were uploaded/modified.</li>
                <li style="padding:8px 0;"><strong style="color:#0f172a;">Privacy:</strong> Only view your own files and activities.</li>
              </ul>
            </div>
          </div>

          <!-- FAQ Section -->
          <div style="padding:24px; border-radius:12px; background: linear-gradient(135deg,#ffffff,#f8fbfc); box-shadow: 0 6px 18px rgba(16,24,40,0.04);">
            <h2 style="margin:0 0 20px 0; font-size:18px; font-weight:700; color:#0f172a; display:flex; align-items:center; gap:10px;"><i class="material-icons" style="color:#0ea5e9; font-size:22px;">help</i>Frequently Asked Questions</h2>
            
            <div style="display:grid; gap:16px;">
              <div style="padding:16px; border-radius:10px; background:#fbfdff; border-left:3px solid #199d47; transition:all 0.12s ease;" onmouseover="this.style.borderLeftColor='#199d47'; this.style.boxShadow='0 4px 12px rgba(25,157,71,0.1)';" onmouseout="this.style.boxShadow='none';">
                <h4 style="margin:0 0 8px 0; font-size:14px; font-weight:600; color:#0f172a;">Can I access admin files?</h4>
                <p style="margin:0; font-size:13px; color:#64748b; line-height:1.5;">Yes, you can view files and folders created by administrators, but you can only modify your own items.</p>
              </div>

              <div style="padding:16px; border-radius:10px; background:#fbfdff; border-left:3px solid #0ea5e9; transition:all 0.12s ease;" onmouseover="this.style.borderLeftColor='#0ea5e9'; this.style.boxShadow='0 4px 12px rgba(14,165,233,0.1)';" onmouseout="this.style.boxShadow='none';">
                <h4 style="margin:0 0 8px 0; font-size:14px; font-weight:600; color:#0f172a;">How do I recover deleted files?</h4>
                <p style="margin:0; font-size:13px; color:#64748b; line-height:1.5;">Go to the All Files view and look for the Recently Deleted section. Select the file and click Restore.</p>
              </div>

              <div style="padding:16px; border-radius:10px; background:#fbfdff; border-left:3px solid #f59e0b; transition:all 0.12s ease;" onmouseover="this.style.borderLeftColor='#f59e0b'; this.style.boxShadow='0 4px 12px rgba(245,158,11,0.1)';" onmouseout="this.style.boxShadow='none';">
                <h4 style="margin:0 0 8px 0; font-size:14px; font-weight:600; color:#0f172a;">What file types are supported?</h4>
                <p style="margin:0; font-size:13px; color:#64748b; line-height:1.5;">PDF, Word documents, images (JPG, PNG, GIF), Excel files, ZIP archives, and text files are supported.</p>
              </div>

              <div style="padding:16px; border-radius:10px; background:#fbfdff; border-left:3px solid #ef4444; transition:all 0.12s ease;" onmouseover="this.style.borderLeftColor='#ef4444'; this.style.boxShadow='0 4px 12px rgba(239,68,68,0.1)';" onmouseout="this.style.boxShadow='none';">
                <h4 style="margin:0 0 8px 0; font-size:14px; font-weight:600; color:#0f172a;">Is there a file size limit?</h4>
                <p style="margin:0; font-size:13px; color:#64748b; line-height:1.5;">Yes, individual files are limited to 20MB. Your total storage quota is 10GB.</p>
              </div>

              <div style="padding:16px; border-radius:10px; background:#fbfdff; border-left:3px solid #8b5cf6; transition:all 0.12s ease;" onmouseover="this.style.borderLeftColor='#8b5cf6'; this.style.boxShadow='0 4px 12px rgba(139,92,246,0.1)';" onmouseout="this.style.boxShadow='none';">
                <h4 style="margin:0 0 8px 0; font-size:14px; font-weight:600; color:#0f172a;">Need more help?</h4>
                <p style="margin:0; font-size:13px; color:#64748b; line-height:1.5;">Contact system administrator at <strong>support@ralphgwapo.com</strong> for additional assistance.</p>
              </div>
            </div>
          </div>
        </div>

        <footer class="panel-footer">
          <div style="color:#64748b; font-size:13px;">Help & Support Center</div>
        </footer>
      </section>
    </main>
  </div>
</body>
</html>

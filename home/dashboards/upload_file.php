<?php
session_start();
if (!isset($_SESSION['email'])) {
  header('Location: ../../auth/index.php');
  exit();
}
// Only admins should reach here
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
  header('Location: user_dashboard.php');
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
  <title>Admin — Upload File</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons">
  <link rel="stylesheet" href="dashboard-design.css">
  <style>
    /* Upload card overrides for a cleaner modern look */
    .upload-card{background:linear-gradient(180deg,#ffffffcc,#f7fbff);border:1px solid rgba(0,0,0,0.06);padding:22px;border-radius:12px;box-shadow:0 6px 18px rgba(20,40,60,0.04);}
    .dropzone{display:flex;align-items:center;gap:14px;padding:22px;border:2px dashed #e6eef8;border-radius:10px;background:#fbfdff;color:var(--muted);cursor:pointer;transition:all .18s ease}
    .dropzone:hover{background:#f4fbff;border-color:#cfe8ff}
    .dropzone .material-icons{font-size:36px;color:#2b7be4}
    .dropzone .dz-text{font-size:15px}
    .file-meta{display:flex;align-items:center;gap:12px}
    .file-meta .file-name{font-size:14px;color:#0f1724}
    .btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:8px 12px;border-radius:8px;border:0;cursor:pointer;background:#2b7be4;color:#fff;font-weight:600}
    .btn:disabled{opacity:.55;cursor:not-allowed}
    .btn-outline{background:transparent;color:#2b7be4;border:1px solid rgba(43,123,228,0.15);padding:8px 12px;border-radius:8px}
    .btn-icon{width:42px;height:38px;border-radius:8px;background:#eef6ff;border:1px solid #d8eafd;display:inline-flex;align-items:center;justify-content:center;color:#2b7be4}
    /* small helper for screen-reader only text */
    .sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
    #uploadProgress{width:100%;height:10px;border-radius:6px;overflow:hidden;appearance:none}
    @media (min-width:900px){ .upload-card{max-width:880px;margin:8px 0} }
  </style>
</head>
<body>
  <div class="layout-wrap">
    <?php include __DIR__ . '/admin_dashboard_sidebar.php'; ?>

    <main class="panel">
      <div class="header">
        <button class="sidebar-toggle" aria-label="Toggle sidebar" aria-expanded="false" onclick="toggleSidebar()">☰</button>
        <div class="brand"><strong>Upload File (Admin)</strong></div>
        <!-- header-actions removed: logout moved to sidebar footer -->
      </div>

      <section class="content">
        <p>Use this page to upload files on behalf of users. Choose a file and then optionally assign to a user after upload.</p>

        <div class="upload-card" id="upload">
          <form id="uploadForm" enctype="multipart/form-data" method="post" action="upload.php">
            <div class="dropzone" id="dropzone" tabindex="0">
              <i class="material-icons">cloud_upload</i>
              <div>
                <div class="dz-text"><strong>Drag & drop files here</strong> or <button type="button" id="browseBtn" class="btn-outline" style="display:inline-block;padding:6px 8px;margin-left:6px">Browse</button></div>
                <div style="margin-top:6px;color:var(--muted);font-size:13px">You can upload PDF, images, Office files and archives. Max 20MB.</div>
              </div>
              <input id="fileInput" name="file" type="file" hidden>
            </div>

            <div style="display:flex;flex-direction:row;gap:12px;align-items:center;margin-top:14px;">
              <div class="file-meta" style="flex:1">
                <span id="fileName" class="file-name">No file selected</span>
              </div>
              <div style="display:flex;gap:10px;align-items:center">
                <button type="submit" id="uploadBtn" class="btn" disabled title="Upload">
                  <i class="material-icons">cloud_upload</i>
                  <span class="sr-only">Upload</span>
                </button>
                <button type="button" id="clearBtn" class="btn-icon" title="Clear selection" aria-label="Clear selection">
                  <i class="material-icons">close</i>
                </button>
              </div>
            </div>

            <div style="margin-top:12px">
              <progress id="uploadProgress" value="0" max="100">0%</progress>
              <div id="uploadStatus" style="font-size:13px;color:var(--muted);min-height:18px;margin-top:6px"></div>
            </div>
          </form>
        </div>

      </section>
    </main>
  </div>

  <div class="sidebar-overlay" onclick="toggleSidebar()" aria-hidden="true"></div>
  <script>
    function toggleSidebar() {
      const open = document.body.classList.toggle('sidebar-open');
      const btn = document.querySelector('.sidebar-toggle');
      if (btn) btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    function ensureSidebarOnResize() {
      if (window.innerWidth > 1100 && document.body.classList.contains('sidebar-open')) {
        document.body.classList.remove('sidebar-open');
        const btn = document.querySelector('.sidebar-toggle');
        if (btn) btn.setAttribute('aria-expanded', 'false');
      }
    }
    window.addEventListener('resize', ensureSidebarOnResize, { passive: true });
  </script>
  <script>
    // Small UI helpers for the upload area
    (function(){
      const fileInput = document.getElementById('fileInput');
      const browseBtn = document.getElementById('browseBtn');
      const dropzone = document.getElementById('dropzone');
      const fileName = document.getElementById('fileName');
      const uploadBtn = document.getElementById('uploadBtn');
      const clearBtn = document.getElementById('clearBtn');
      const uploadForm = document.getElementById('uploadForm');

      function setSelectedFiles(files){
        if (!files || files.length === 0){
          fileName.textContent = 'No file selected';
          uploadBtn.disabled = true;
          return;
        }
        const f = files[0];
        fileName.textContent = f.name + ' (' + Math.round(f.size/1024) + ' KB)';
        uploadBtn.disabled = false;
      }

      browseBtn && browseBtn.addEventListener('click', function(){ fileInput.click(); });
      fileInput && fileInput.addEventListener('change', function(e){ setSelectedFiles(e.target.files); });

      dropzone && dropzone.addEventListener('dragover', function(e){ e.preventDefault(); dropzone.style.borderColor = '#9fd0ff'; dropzone.style.background = '#f7fbff'; });
      dropzone && dropzone.addEventListener('dragleave', function(){ dropzone.style.borderColor = ''; dropzone.style.background = ''; });
      dropzone && dropzone.addEventListener('drop', function(e){
        e.preventDefault(); dropzone.style.borderColor = ''; dropzone.style.background = '';
        const dt = e.dataTransfer;
        if (!dt) return;
        const files = dt.files;
        if (!files || files.length === 0) return;
        // assign to file input via DataTransfer for compatibility
        try{
          const newDT = new DataTransfer();
          for (let i=0;i<files.length;i++) newDT.items.add(files[i]);
          fileInput.files = newDT.files;
        }catch(err){
          // fallback: can't assign files programmatically on some browsers
        }
        setSelectedFiles(files);
      });

      clearBtn && clearBtn.addEventListener('click', function(){ fileInput.value = ''; setSelectedFiles(null); });

      // Prevent double-submit: disable upload button after submit
      uploadForm && uploadForm.addEventListener('submit', function(){ uploadBtn.disabled = true; uploadBtn.textContent = 'Uploading...'; });
    })();
  </script>
  <script src="upload_script.js"></script>
</body>
</html>

<?php
session_start();
if (!isset($_SESSION['email'])) {
  header('Location: ../../auth/index.php');
  exit();
}
// Allow both users and admins to upload
if (!isset($_SESSION['role']) || !in_array(($_SESSION['role'] ?? ''), ['admin','user'])) {
  header('Location: user_dashboard.php');
  exit();
}

require __DIR__ . '/../../database/config.php';

$currentPage = basename($_SERVER['PHP_SELF']);
$isAdmin = ($_SESSION['role'] === 'admin');
$pageTitle = $isAdmin ? 'Upload File (Admin)' : 'Upload New File';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo $pageTitle; ?></title>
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
    <?php 
      if ($isAdmin) {
        include __DIR__ . '/admin_dashboard_sidebar.php'; 
      } else {
        include __DIR__ . '/user_dashboard_sidebar.php';
      }
    ?>

    <main class="panel">
      <div class="header">
        <button class="sidebar-toggle" aria-label="Toggle sidebar" aria-expanded="false" onclick="toggleSidebar()">☰</button>
        <div class="brand"><strong><?php echo $pageTitle; ?></strong></div>
        <!-- header-actions removed: logout moved to sidebar footer -->
      </div>

      <section class="content">
        <?php if ($isAdmin): ?>
          <p>Use this page to upload files on behalf of users. Choose a file and then optionally assign to a user after upload.</p>
        <?php else: ?>
          <p>Upload your files here. You can upload PDF, images, Office files and archives. Max 20MB per file.</p>
        <?php endif; ?>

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
    document.addEventListener('DOMContentLoaded', () => {
      const fileInput = document.getElementById('fileInput');
      const fileNameEl = document.getElementById('fileName');
      const uploadBtn = document.getElementById('uploadBtn');
      const clearBtn = document.getElementById('clearBtn');
      const browseBtn = document.getElementById('browseBtn');
      const dropzone = document.getElementById('dropzone');
      const uploadForm = document.getElementById('uploadForm');
      const uploadStatus = document.getElementById('uploadStatus');
      const uploadProgress = document.getElementById('uploadProgress');
      browseBtn.addEventListener('click', (e) => {
        e.preventDefault();
        fileInput.click();
      });
      fileInput.addEventListener('change', (e) => {
        updateFileDisplay(e.target.files[0]);
      });
      dropzone.addEventListener('dragover', (e) => {
        e.preventDefault();
        e.stopPropagation();
        dropzone.style.background = '#f4fbff';
        dropzone.style.borderColor = '#cfe8ff';
      });
      dropzone.addEventListener('dragleave', (e) => {
        e.preventDefault();
        e.stopPropagation();
        dropzone.style.background = '';
        dropzone.style.borderColor = '';
      });
      dropzone.addEventListener('drop', (e) => {
        e.preventDefault();
        e.stopPropagation();
        dropzone.style.background = '';
        dropzone.style.borderColor = '';
        const files = e.dataTransfer.files;
        if (files.length > 0) {
          fileInput.files = files;
          updateFileDisplay(files[0]);
        }
      });
      clearBtn.addEventListener('click', (e) => {
        e.preventDefault();
        fileInput.value = '';
        fileNameEl.textContent = 'No file selected';
        uploadBtn.disabled = true;
        uploadStatus.textContent = '';
        uploadProgress.value = 0;
      });
      uploadForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!fileInput.files[0]) {
          uploadStatus.textContent = 'Please select a file first.';
          uploadStatus.style.color = 'red';
          return;
        }
        uploadBtn.disabled = true;
        uploadProgress.value = 0;
        uploadStatus.textContent = 'Uploading...';
        uploadStatus.style.color = 'var(--muted)';
        const formData = new FormData(uploadForm);
        try {
          const xhr = new XMLHttpRequest();
          xhr.upload.addEventListener('progress', (e) => {
            if (e.lengthComputable) {
              const pct = Math.round((e.loaded / e.total) * 100);
              uploadProgress.value = pct;
            }
          });
          xhr.addEventListener('load', () => {
            try {
              const resp = JSON.parse(xhr.responseText);
              if (resp.ok) {
                uploadStatus.textContent = '✓ Upload successful! File: ' + resp.file.original_name;
                uploadStatus.style.color = 'green';
                fileInput.value = '';
                fileNameEl.textContent = 'No file selected';
                uploadProgress.value = 100;
                setTimeout(() => {
                  uploadProgress.value = 0;
                  uploadStatus.textContent = '';
                }, 2000);
              } else {
                uploadStatus.textContent = '✗ Upload failed: ' + (resp.error || 'Unknown error');
                uploadStatus.style.color = 'red';
              }
            } catch (e) {
              uploadStatus.textContent = '✗ Error parsing response: ' + e.message;
              uploadStatus.style.color = 'red';
            }
            uploadBtn.disabled = false;
          });
          xhr.addEventListener('error', () => {
            uploadStatus.textContent = '✗ Network error during upload';
            uploadStatus.style.color = 'red';
            uploadBtn.disabled = false;
          });
          xhr.open('POST', 'upload.php', true);
          xhr.send(formData);
        } catch (err) {
          uploadStatus.textContent = '✗ Error: ' + err.message;
          uploadStatus.style.color = 'red';
          uploadBtn.disabled = false;
        }
      });
      function updateFileDisplay(file) {
        if (!file) return;
        fileNameEl.textContent = file.name + ' (' + (file.size > 1024 * 1024 ? (file.size / 1024 / 1024).toFixed(2) + ' MB' : (file.size / 1024).toFixed(2) + ' KB') + ')';
        uploadBtn.disabled = false;
      }
    });
  </script>
</body>
</html>
 

<?php
session_start();
if (!isset($_SESSION['email']) || !in_array(($_SESSION['role'] ?? ''), ['admin','user'])) {
  header('Location: ../auth/index.php');
  exit();
}
require __DIR__ . '/../../database/config.php';

$currentPage = basename($_SERVER['PHP_SELF']);
$currentUserId = (int)($_SESSION['user_id'] ?? 0);
$isAdmin = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');

// Get search and filter parameters
$search = trim($_GET['search'] ?? '');
$filter_type = trim($_GET['filter_type'] ?? '');

// Check if we just deleted a file and should show Recently Deleted
$showRecentlyDeleted = isset($_SESSION['show_recently_deleted']) && $_SESSION['show_recently_deleted'];
unset($_SESSION['show_recently_deleted']); // Clear the flag
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>All Files — Admin</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons">
  <link rel="stylesheet" href="dashboard-design.css">
  </head>
<body>
  <div class="layout-wrap">
    <?php if ($isAdmin) { include __DIR__ . '/admin_dashboard_sidebar.php'; } else { include __DIR__ . '/user_dashboard_sidebar.php'; } ?>
    <main class="panel">
      <div class="header">
        <button class="sidebar-toggle" aria-label="Toggle sidebar" aria-expanded="false" onclick="toggleSidebar()">☰</button>
        <div class="brand"><strong>All Files</strong></div>
        <!-- header profile/logout removed; sidebar contains profile + logout -->
      </div>

      <section class="content">
        <?php 
          // Check if soft-delete columns exist; if not, show setup notice
          $checkStmt = $conn->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = 'files' AND TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = 'status'");
          $needsMigration = false;
          if ($checkStmt) {
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();
            $needsMigration = $checkResult->num_rows === 0;
            $checkStmt->close();
          }
        ?>
        <?php if ($needsMigration): ?>
          <div style="background: #fef08a; color: #78350f; padding: 12px 16px; border-radius: 8px; margin-bottom: 12px; border-left: 4px solid #f59e0b; display: flex; justify-content: space-between; align-items: center;">
            <span><strong>Setup Required:</strong> Database migration needed for Recently Deleted feature. <a href="setup_schema.php" style="color: #78350f; text-decoration: underline; font-weight: 600;">Run setup now</a></span>
          </div>
        <?php endif; ?>
        
        <div style="margin-bottom: 12px; display: none;">
          <a href="debug_deleted.php" style="font-size:12px;color:#666;text-decoration:underline;padding:4px 8px;">Debug: Check deleted files</a>
        </div>
        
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

        <!-- Drag-Drop Container -->
        <div class="files-container" style="display: grid; grid-template-columns: 260px 1fr; gap: 16px; height: calc(100vh - 180px);">
          
          <!-- Folder Tree (Left Panel) -->
          <div class="folder-panel" style="background: #fff; border-radius: 12px; border: 1px solid #e6edf3; padding: 16px; overflow-y: auto; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
              <h4 style="margin: 0; font-size: 13px; text-transform: uppercase; letter-spacing: 0.05em; color: var(--muted); font-weight: 600;">Folders</h4>
              <button class="btn" onclick="document.getElementById('createFolderModal').style.display='flex'" style="display: inline-flex; align-items: center; gap: 4px; padding: 4px 8px; font-size: 12px;"><i class="material-icons" style="font-size: 16px;">add</i></button>
            </div>
            <button id="recentlyDeletedBtn" onclick="showDeletedFiles()" style="width: 100%; padding: 8px 10px; margin-bottom: 8px; border-radius: 6px; border: 1px solid #e6edf3; background: #fff; color: var(--muted); font-size: 13px; font-weight: 500; cursor: pointer; transition: all 0.2s ease;" onmouseover="this.style.background='rgba(249,250,251,1)'" onmouseout="this.style.background='#fff'">
              <i class="material-icons" style="font-size: 16px; vertical-align: middle; margin-right: 4px;">delete_outline</i>Recently Deleted
            </button>
            <button onclick="showAllFiles()" style="width: 100%; padding: 8px 10px; margin-bottom: 8px; border-radius: 6px; border: 1px solid #e6edf3; background: rgba(25,157,71,0.08); color: var(--accent); font-size: 13px; font-weight: 500; cursor: pointer; transition: all 0.2s ease;" onmouseover="this.style.background='rgba(25,157,71,0.12)'" onmouseout="this.style.background='rgba(25,157,71,0.08)'">
              <i class="material-icons" style="font-size: 16px; vertical-align: middle; margin-right: 4px;">folder_open</i>All Files
            </button>
            <div id="folderTree" style="font-size: 13px; line-height: 1.8;">
              <div style="text-align: center; padding: 20px; color: var(--muted);">Loading folders...</div>
            </div>
          </div>

          <!-- Files Table (Right Panel) -->
          <div class="files-panel" style="background: #fff; border-radius: 12px; border: 1px solid #e6edf3; overflow: hidden; display: flex; flex-direction: column; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
            <div style="padding: 16px; border-bottom: 1px solid #e6edf3; flex-shrink: 0;">
              <p style="margin: 0; font-size: 13px; color: var(--muted);"><i class="material-icons" style="font-size: 16px; vertical-align: middle; margin-right: 6px;">info</i><span id="folderStatus">Drag files to folders to organize them</span></p>
            </div>
            <div class="search-controls search-row" style="padding: 12px 16px; border-bottom: 1px solid #e6edf3; flex-shrink: 0;">
              <div class="search-left" style="flex:1; min-width:280px;">
                <div class="search-box">
                  <input type="text" id="searchInput" class="search-input" placeholder="Search files..." onkeyup="debouncedSearch()" onkeydown="if(event.key==='Enter') { if(_searchTimeout) clearTimeout(_searchTimeout); searchFiles(); return false; }">
                  <button id="searchBtn" class="btn btn-ghost" onclick="if(_searchTimeout) clearTimeout(_searchTimeout); searchFiles();" title="Search"><i class="material-icons">search</i></button>
                </div>
              </div>

              <div class="search-actions" style="display:flex;gap:8px;align-items:center;margin-left:12px;">
                <select id="filterDropdown" class="filter-select" onchange="filterFilesByType(this.value)">
                  <option value="">All Types</option>
                  <option value="image">Images</option>
                  <option value="pdf">PDF</option>
                  <option value="document">Documents</option>
                  <option value="archive">Archives</option>
                  <option value="video">Videos</option>
                </select>
                <button id="deleteSelectedBtn" class="btn btn-danger" onclick="deleteSelectedFiles()">Delete Selected</button>
              </div>
            </div>
            <div class="table-wrap" style="overflow-y: auto; flex: 1;">
              <div id="deletedJsonContainer" style="display:none;padding:12px;border:1px dashed #e6edf3;margin:12px;background:#fafafa;overflow:auto;max-height:180px;white-space:pre-wrap;font-size:12px;color:#111"></div>
              <table class="data-table">
                <thead>
                  <tr>
                    <th style="width:40px;text-align:center"><input id="selectAllCheckbox" type="checkbox" onchange="toggleSelectAll(this)"></th>
                    <th>File</th>
                    <th>User</th>
                    <th>Type</th>
                    <th>Date</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody id="filesTableBody">
              <?php
              $files = [];
              
              // Build query with search and filter; exclude soft-deleted files
              $query = 'SELECT f.id, f.original_name, f.mime_type, f.created_at, COALESCE(u.name, "Unknown") AS owner_name FROM files f LEFT JOIN users u ON u.id = f.user_id WHERE (f.status IS NULL OR f.status != "deleted")';
              $params = [];
              $types = '';
              
              if (!empty($search)) {
                $query .= ' AND f.original_name LIKE ?';
                $params[] = '%' . $search . '%';
                $types .= 's';
              }
              
              if (!empty($filter_type)) {
                switch($filter_type) {
                  case 'image':
                    $query .= ' AND f.mime_type LIKE ?';
                    $params[] = 'image/%';
                    $types .= 's';
                    break;
                  case 'pdf':
                    $query .= ' AND f.mime_type = ?';
                    $params[] = 'application/pdf';
                    $types .= 's';
                    break;
                  case 'document':
                    $query .= ' AND (f.mime_type LIKE ? OR f.mime_type LIKE ?)';
                    $params[] = 'application/msword';
                    $params[] = 'application/vnd.openxmlformats%';
                    $types .= 'ss';
                    break;
                  case 'archive':
                    $query .= ' AND (f.mime_type LIKE ? OR f.mime_type = ? OR f.mime_type = ?)';
                    $params[] = 'application/x-rar%';
                    $params[] = 'application/zip';
                    $params[] = 'application/x-7z-compressed';
                    $types .= 'sss';
                    break;
                  case 'video':
                    $query .= ' AND f.mime_type LIKE ?';
                    $params[] = 'video/%';
                    $types .= 's';
                    break;
                }
              }
              
              // If not admin, restrict to files owned by current user
              if (!($isAdmin ?? false)) {
                $query .= ' AND f.user_id = ?';
                $params[] = $currentUserId;
                $types .= 'i';
              }

              $query .= ' ORDER BY f.created_at DESC';
              
              $stmt = $conn->prepare($query);
              if ($stmt && !empty($types)) {
                $stmt->bind_param($types, ...$params);
              }
              
              if ($stmt && $stmt->execute()) {
                $res = $stmt->get_result();
                $files = [];
                while ($f = $res->fetch_assoc()) {
                  $files[] = $f;
                }
                $stmt->close();
                
                if (empty($files)) {
                  echo '<tr><td colspan="6" style="text-align: center; padding: 24px; color: var(--muted);">No files found matching your search.</td></tr>';
                } else {
                  foreach ($files as $f) {
                    echo '<tr draggable="true" data-file-id="' . (int)$f['id'] . '" data-file-name="' . htmlspecialchars($f['original_name']) . '" class="draggable-file">';
                    echo '<td data-label="Select" style="width:40px;text-align:center"><input type="checkbox" class="select-file-checkbox" data-file-id="' . (int)$f['id'] . '" onchange="onFileCheckboxChange(this)"></td>';
                    echo '<td data-label="File">' . htmlspecialchars($f['original_name']) . '</td>';
                    echo '<td data-label="User">' . htmlspecialchars($f['owner_name']) . '</td>';
                    echo '<td data-label="Type">' . htmlspecialchars($f['mime_type']) . '</td>';
                    echo '<td data-label="Date">' . htmlspecialchars($f['created_at']) . '</td>';
                    echo '<td data-label="Actions"><div class="action-group">';
                    echo '<a class="btn-action" href="download.php?id=' . (int)$f['id'] . '" title="Download"><i class="material-icons">download</i></a>';
                    echo '<a class="btn-action" href="file_edit.php?file_id=' . (int)$f['id'] . '" title="Edit"><i class="material-icons">edit</i></a>';
                    echo '<button class="btn-action" onclick="openTransferModal(' . (int)$f['id'] . ', ' . json_encode($f['original_name']) . ')" title="Transfer to Folder"><i class="material-icons">move_to_inbox</i></button>';
                    echo '<button class="btn-action danger" onclick="if(confirm(\'Delete this file?\')) deleteFile(' . (int)$f['id'] . '); return false;" title="Delete"><i class="material-icons">delete</i></button>';
                    echo '</div></td>';
                    echo '</tr>';
                  }
                }
              } else {
                echo '<tr><td colspan="6">Query error: ' . htmlspecialchars($conn->error) . '</td></tr>';
              }
              ?>
                </tbody>
              </table>
            </div>
          </div>

        </div>
      </section>
    </main>
  </div>

  <div class="sidebar-overlay" onclick="toggleSidebar()" aria-hidden="true"></div>

  <!-- Create Folder Modal -->
  <div id="createFolderModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; z-index: 2000; animation: fadeIn 0.2s ease;">
    <div style="background: #fff; border-radius: 14px; padding: 28px; max-width: 420px; width: 90%; box-shadow: 0 25px 70px rgba(16,24,40,0.15); animation: slideUp 0.3s ease;">
      <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 16px;">
        <i class="material-icons" style="color: var(--accent); font-size: 24px;">create_new_folder</i>
        <h3 style="margin: 0; font-size: 18px; font-weight: 700;">Create New Folder</h3>
      </div>
      <p style="color: var(--muted); margin: 0 0 20px 0; font-size: 14px; padding-left: 34px;">Organize your files into folders</p>
      <form method="post" action="folder_create.php">
        <label style="display: block; margin-bottom: 20px;">
          <span style="display: block; margin-bottom: 6px; font-weight: 600; font-size: 13px; text-transform: uppercase; letter-spacing: 0.05em; color: var(--muted);">Folder Name</span>
          <input type="text" name="folder_name" required placeholder="e.g. Projects, Archives, etc." style="width: 100%; padding: 12px 14px; border: 1px solid #e6edf3; border-radius: 10px; font-size: 14px; background: #fff; color: #0f172a; font-weight: 500; transition: border-color 0.2s ease, box-shadow 0.2s ease;" onfocus="this.style.borderColor='var(--accent)'; this.style.boxShadow='0 0 0 3px rgba(25,157,71,0.1)'" onblur="this.style.boxShadow='none'; this.style.borderColor='#e6edf3'">
        </label>
        <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 24px;">
          <button type="button" onclick="document.getElementById('createFolderModal').style.display='none'" style="padding: 10px 18px; border-radius: 10px; cursor: pointer; background: #f5f5f5; border: 1px solid #e6edf3; font-weight: 500; font-size: 14px; color: var(--muted); transition: all 0.2s ease;" onmouseover="this.style.background='#efefef'" onmouseout="this.style.background='#f5f5f5'">Cancel</button>
          <button type="submit" class="btn" style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; font-weight: 600; font-size: 14px; min-height: auto;"><i class="material-icons" style="font-size: 18px;">folder_open</i>Create Folder</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Transfer to Folder Modal -->
  <div id="transferFolderModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; z-index: 2000; animation: fadeIn 0.2s ease;">
    <div style="background: #fff; border-radius: 14px; padding: 28px; max-width: 420px; width: 90%; box-shadow: 0 25px 70px rgba(16,24,40,0.15); animation: slideUp 0.3s ease;">
      <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 16px;">
        <i class="material-icons" style="color: var(--accent); font-size: 24px;">move_to_inbox</i>
        <h3 style="margin: 0; font-size: 18px; font-weight: 700;">Transfer File to Folder</h3>
      </div>
      <p style="color: var(--muted); margin: 0 0 20px 0; font-size: 14px; padding-left: 34px;">Choose destination folder</p>
      <div style="margin-bottom: 20px;">
        <label style="display: block; margin-bottom: 8px; font-size: 13px; font-weight: 600; color: var(--muted);">File: <span id="transferFileName" style="color: #000;"></span></label>
        <select id="transferFolderSelect" style="width: 100%; padding: 10px 12px; border: 1px solid #e6edf3; border-radius: 8px; font-size: 13px; cursor: pointer;">
          <option value="">-- Select Folder --</option>
        </select>
      </div>
      <div style="display: flex; gap: 10px; justify-content: flex-end;">
        <button type="button" onclick="document.getElementById('transferFolderModal').style.display='none'" style="padding: 10px 18px; border-radius: 10px; cursor: pointer; background: #f5f5f5; border: 1px solid #e6edf3; font-weight: 500; font-size: 14px; color: var(--muted); transition: all 0.2s ease;" onmouseover="this.style.background='#efefef'" onmouseout="this.style.background='#f5f5f5'">Cancel</button>
        <button type="button" onclick="submitTransfer()" class="btn" style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; font-weight: 600; font-size: 14px; min-height: auto;"><i class="material-icons" style="font-size: 18px;">check</i>Transfer</button>
      </div>
    </div>
  
      <!-- Recently Deleted Modal -->
      <div id="deletedModal" style="display:none; position: fixed; inset:0; background: rgba(0,0,0,0.45); justify-content:center; align-items:center; z-index:2500;">
        <div style="background:#fff;border-radius:12px;padding:20px;max-width:900px;width:94%;box-shadow:0 30px 80px rgba(2,6,23,0.2);">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
            <h3 style="margin:0;font-size:18px">Recently Deleted</h3>
            <button onclick="closeDeletedModal()" style="background:transparent;border:0;font-size:18px;cursor:pointer">✕</button>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
            <div style="border:1px solid #eef2f7;border-radius:8px;overflow:auto;max-height:420px">
              <div style="padding:10px;border-bottom:1px solid #f1f5f9;font-weight:600;color:var(--muted)">Deleted Files</div>
              <div id="deletedFilesList"></div>
            </div>
            <div style="border:1px solid #eef2f7;border-radius:8px;overflow:auto;max-height:420px">
              <div style="padding:10px;border-bottom:1px solid #f1f5f9;font-weight:600;color:var(--muted)">Deleted Folders</div>
              <div id="deletedFoldersList"></div>
            </div>
          </div>
          <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:12px">
            <button onclick="closeDeletedModal()" style="padding:8px 12px;border-radius:8px;border:1px solid #e6edf3;background:#fff;">Close</button>
          </div>
        </div>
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
    
    /* Drag-drop styles */
    .draggable-file { cursor: move; transition: all 0.2s ease; }
    .draggable-file.drag-active { opacity: 0.5; background: rgba(25,157,71,0.05); }
    .draggable-file.drag-over { background: rgba(25,157,71,0.1); border-left: 3px solid var(--accent); }
    .folder-item { padding: 8px 10px; margin-bottom: 4px; border-radius: 6px; cursor: pointer; user-select: none; transition: all 0.2s ease; position: relative; }
    .folder-item:hover { background: rgba(25,157,71,0.08); }
    .folder-item.drop-active { background: rgba(25,157,71,0.2); border: 2px dashed var(--accent); }
    .folder-item.drop-success { background: rgba(34,197,94,0.2); }
    .folder-indent-1 { padding-left: 28px; }
    .folder-indent-2 { padding-left: 48px; }
    .folder-indent-3 { padding-left: 68px; }
    .folder-toggle { display: inline-block; width: 16px; margin-right: 4px; cursor: pointer; font-size: 12px; transition: transform 0.2s ease; }
    .folder-tree-item { margin-bottom: 2px; }
    
    /* Responsive: stack layout on smaller screens */
    @media (max-width: 1024px) {
      .files-container {
        display: grid;
        grid-template-columns: 1fr;
        gap: 16px;
        height: auto;
      }
      .folder-panel, .files-panel {
        height: auto;
        max-height: 400px;
      }
    }
    
    @media (max-width: 768px) {
      .search-controls {
        flex-direction: column;
      }
      .search-controls form {
        flex-direction: column;
        min-width: 100%;
      }
      .search-controls input,
      .search-controls select,
      .search-controls button {
        width: 100%;
      }
      .search-row { gap: 8px; }
      .search-box { width: 100%; }
      .folder-panel, .files-panel {
        max-height: 350px;
      }
      .data-table th, .data-table td {
        padding: 8px 10px;
        font-size: 12px;
      }
      .btn-action {
        padding: 6px 10px;
        font-size: 12px;
      }
    }
  </style>
  <style>
    .search-highlight { background: rgba(250, 250, 0, 0.25); padding: 0 2px; border-radius: 2px; }
    .flash-row { animation: flashRow 1.2s ease; }
    @keyframes flashRow { 0% { background: rgba(6,182,212,0.08); } 50% { background: rgba(6,182,212,0.14); } 100% { background: transparent; } }
    /* Mark rows that are staged for deletion */
    .marked-for-delete { background: rgba(239,68,68,0.06) !important; border-left: 3px solid #ef4444; }
    input.select-file-checkbox.marked-checkbox { accent-color: #ef4444; }
    /* Modern search row styles */
    .search-row { display:flex; align-items:center; gap:12px; }
    /* Compact input container (matches provided InputContainer) */
    .search-box { height:40px; display:flex; align-items:center; justify-content:center; background-color:#ffffff; border-radius:10px; overflow:hidden; cursor:text; padding-left:15px; box-shadow: 2px 2px 10px rgba(0,0,0,0.075); border:1px solid #eef2f7; gap:8px; width:100%; }
    .search-box i.material-icons { color: rgb(114,114,114); font-size:18px; width:18px; flex:0 0 18px; margin-left:0; }
    .search-input { height:100%; border:none; outline:none; font-size:0.95em; caret-color: rgb(255,81,0); background:transparent; padding:0 8px; color:#0f172a; flex:1; min-width:120px; padding-right:56px; }
    .search-input::placeholder { color: #94a3b8; }
    .filter-select { padding:10px 12px; border-radius:10px; border:1px solid #e6edf3; background:#fff; font-weight:600; }
    .btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; padding:6px 10px; border-radius:10px; font-weight:600; cursor:pointer; border:1px solid transparent; transition:all 0.12s ease; }
    /* place the small search button inside the right edge of the search-box and style it */
    /* Transparent action button similar to .micButton in example */
    .search-box .btn-ghost { position: relative; background: transparent; border: none; padding: 0 15px 0 12px; height:40px; cursor: pointer; transition-duration: 0.3s; display:inline-flex; align-items:center; justify-content:center; }
    /* vertical divider to the left of the button */
    .search-box .btn-ghost::before { content: ''; position: absolute; left: -10px; top: 50%; transform: translateY(-50%); height:40%; width:1.3px; background-color: rgb(223,223,223); }
    .search-box .btn-ghost i.material-icons { color: rgb(255,81,0); font-size:16px; }
    .search-box .btn-ghost:hover { background-color: rgb(255,230,230); }
    .btn-danger { background:#ef4444; color:#fff; border-color:#ef4444; }
    .btn-danger:hover { filter:brightness(0.95); }
  </style>
  
  <script>
    let draggedFileData = null;
    let folderTree = [];
    let allFiles = []; // Store all files for filtering
    let lastFolderId = null; // track last opened folder for refresh
    // track which view is currently shown in the main panel: 'all' | 'folder' | 'deleted'
    let currentView = 'all';
    let currentFilterType = ''; // Track current filter
    
    function toggleSidebar(){document.body.classList.toggle('sidebar-open');}
    
    // Filter files by type
    function filterFilesByType(filterType) {
      currentFilterType = filterType;
      const tableBody = document.getElementById('filesTableBody');
      const statusEl = document.getElementById('folderStatus');
      tableBody.innerHTML = '';
      
      let filteredFiles = allFiles;
      
      if (filterType && filterType !== '') {
        filteredFiles = allFiles.filter(f => {
          const mimeType = f.mime_type.toLowerCase();
          
          if (filterType === 'image') {
            return mimeType.startsWith('image/');
          } else if (filterType === 'pdf') {
            return mimeType.includes('pdf');
          } else if (filterType === 'document') {
            return mimeType.includes('word') || mimeType.includes('document') || mimeType.includes('text') || mimeType.includes('presentation');
          } else if (filterType === 'archive') {
            return mimeType.includes('zip') || mimeType.includes('rar') || mimeType.includes('7z') || mimeType.includes('archive') || mimeType.includes('compressed');
          } else if (filterType === 'video') {
            return mimeType.startsWith('video/');
          }
          return true;
        });
      }
      
      if (!filteredFiles || filteredFiles.length === 0) {
        const typeLabel = filterType ? ' matching "' + filterType + '"' : '';
        statusEl.textContent = 'No files found' + typeLabel;
        tableBody.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:24px;color:var(--muted);">No files found' + typeLabel + '</td></tr>';
        return;
      }
      
      statusEl.textContent = `Showing ${filteredFiles.length} file${filteredFiles.length !== 1 ? 's' : ''} ${filterType ? '(' + filterType + ')' : ''}`;
      const btn = document.getElementById('deleteSelectedBtn'); if (btn) btn.textContent = 'Delete Selected';
      
      filteredFiles.forEach(f => {
        const row = document.createElement('tr');
        row.draggable = true;
        row.dataset.fileId = f.id;
        row.dataset.fileName = f.original_name;
        row.dataset.mimeType = f.mime_type;
        row.className = 'draggable-file';
        row.innerHTML = `
          <td data-label="Select" style="width:40px;text-align:center"><input type="checkbox" class="select-file-checkbox" data-file-id="${f.id}" onchange="onFileCheckboxChange(this)"></td>
          <td data-label="File">${escapeHtml(f.original_name)}</td>
          <td data-label="User">${escapeHtml(f.owner_name)}</td>
          <td data-label="Type">${escapeHtml(f.mime_type)}</td>
          <td data-label="Date">${escapeHtml(f.created_at)}</td>
          <td data-label="Actions"><div class="action-group">
            <a class="btn-action" href="download.php?id=${f.id}" title="Download"><i class="material-icons">download</i></a>
            <a class="btn-action" href="file_edit.php?file_id=${f.id}" title="Edit"><i class="material-icons">edit</i></a>
            <button class="btn-action" onclick="openTransferModal(${f.id}, ${JSON.stringify(f.original_name)})" title="Transfer to Folder"><i class="material-icons">move_to_inbox</i></button>
            <button class="btn-action danger" onclick="if(confirm('Delete this file?')) deleteFile(${f.id}); return false;" title="Delete"><i class="material-icons">delete</i></button>
          </div></td>
        `;
        tableBody.appendChild(row);
      });
      
      setupDragHandlers();
      const master = document.getElementById('selectAllCheckbox'); if (master) master.checked = false;
    }
    
    // Search files by name
    function searchFiles() {
      const rawTerm = document.getElementById('searchInput').value || '';
      const searchTerm = rawTerm.toLowerCase();
      const tableBody = document.getElementById('filesTableBody');
      const statusEl = document.getElementById('folderStatus');
      tableBody.innerHTML = '';
      
      let searchResults = allFiles.filter(f => {
        return f.original_name.toLowerCase().includes(searchTerm);
      });
      
      if (!searchResults || searchResults.length === 0) {
        statusEl.textContent = 'No files found';
        tableBody.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:24px;color:var(--muted);">No files found</td></tr>';
        return;
      }
      
      statusEl.textContent = `Showing ${searchResults.length} file${searchResults.length !== 1 ? 's' : ''}`;
      const btn = document.getElementById('deleteSelectedBtn'); if (btn) btn.textContent = 'Delete Selected';
      
      searchResults.forEach(f => {
        const row = document.createElement('tr');
        row.draggable = true;
        row.dataset.fileId = f.id;
        row.dataset.fileName = f.original_name;
        row.dataset.mimeType = f.mime_type;
        row.className = 'draggable-file';
        row.innerHTML = `
          <td data-label="Select" style="width:40px;text-align:center"><input type="checkbox" class="select-file-checkbox" data-file-id="${f.id}" onchange="onFileCheckboxChange(this)"></td>
          <td data-label="File">${highlightText(f.original_name, rawTerm)}</td>
          <td data-label="User">${escapeHtml(f.owner_name)}</td>
          <td data-label="Type">${escapeHtml(f.mime_type)}</td>
          <td data-label="Date">${escapeHtml(f.created_at)}</td>
          <td data-label="Actions"><div class="action-group">
            <a class="btn-action" href="download.php?id=${f.id}" title="Download"><i class="material-icons">download</i></a>
            <a class="btn-action" href="file_edit.php?file_id=${f.id}" title="Edit"><i class="material-icons">edit</i></a>
            <button class="btn-action" onclick="openTransferModal(${f.id}, ${JSON.stringify(f.original_name)})" title="Transfer to Folder"><i class="material-icons">move_to_inbox</i></button>
            <button class="btn-action danger" onclick="if(confirm('Delete this file?')) deleteFile(${f.id}); return false;" title="Delete"><i class="material-icons">delete</i></button>
          </div></td>
        `;
        tableBody.appendChild(row);
      });
      
      setupDragHandlers();
      // scroll to first match and flash
      const firstRow = tableBody.querySelector('.draggable-file');
      if (firstRow) {
        firstRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
        firstRow.classList.add('flash-row');
        setTimeout(() => firstRow.classList.remove('flash-row'), 1200);
      }
      const master = document.getElementById('selectAllCheckbox'); if (master) master.checked = false;
    }
    
    function toggleSidebar(){document.body.classList.toggle('sidebar-open');}

    // Debounced search helper
    let _searchTimeout = null;
    function debouncedSearch() {
      if (_searchTimeout) clearTimeout(_searchTimeout);
      _searchTimeout = setTimeout(() => { searchFiles(); _searchTimeout = null; }, 220);
    }

    function escapeRegExp(str) {
      return str.replace(/[.*+?^${}()|[\\]\\]/g, '\\$&');
    }

    function highlightText(text, term) {
      if (!term) return escapeHtml(text);
      const escTerm = escapeRegExp(term);
      const re = new RegExp('(' + escTerm + ')', 'ig');
      const escaped = escapeHtml(text);
      return escaped.replace(re, '<mark class="search-highlight">$1</mark>');
    }

    // Load folder tree and populate UI
    function loadFolderTree() {
      fetch('get_folder_tree.php', { credentials: 'same-origin' })
        .then(res => res.json())
        .then(tree => {
          folderTree = tree;
          renderFolderTree(tree, document.getElementById('folderTree'));
        })
        .catch(err => console.error('Error loading folder tree:', err));
    }
    
    // Render folder tree recursively
    function renderFolderTree(folders, container, depth = 0) {
      container.innerHTML = '';
      if (!folders || folders.length === 0) {
        container.innerHTML = '<p style="text-align: center; color: var(--muted); margin: 20px 0;">No folders yet</p>';
        return;
      }
      
      folders.forEach(folder => {
        const item = document.createElement('div');
        item.className = 'folder-tree-item';
        const hasChildren = folder.children && folder.children.length > 0;
        item.innerHTML = `
          <div class="folder-item" draggable="false" ondrop="handleFileDrop(event, ${folder.id})" ondragover="handleDragOver(event)" ondragleave="handleDragLeave(event)" onclick="toggleFolder(this, ${folder.id})" data-folder-id="${folder.id}" style="cursor: pointer;">
            <span class="folder-toggle" style="display: ${hasChildren ? 'inline-block' : 'none'};">▶</span>
            <i class="material-icons" style="font-size: 16px; vertical-align: middle; margin-right: 4px;">📁</i>
            <span style="font-weight: 500;">${escapeHtml(folder.name)}</span>
            ${hasChildren ? `<span style="font-size: 11px; color: var(--muted); margin-left: 6px;">(${folder.children.length})</span>` : ''}
          </div>
          ${hasChildren ? `<div class="subfolder-tree" style="display: none;"></div>` : ''}
        `;
        container.appendChild(item);
        if (hasChildren) {
          renderFolderTree(folder.children, item.querySelector('.subfolder-tree'), depth + 1);
        }
      });
    }
    
    function toggleFolder(folderElement, folderId) {
      // Get the parent folder-tree-item, then find subfolder-tree within it
      const parentItem = folderElement.closest('.folder-tree-item');
      const subfolderTree = parentItem ? parentItem.querySelector('.subfolder-tree') : null;
      const toggle = folderElement.querySelector('.folder-toggle');
      
      // Always load/reload files for this folder
      document.querySelectorAll('.folder-item').forEach(f => f.style.background = '');
      folderElement.style.background = 'rgba(25,157,71,0.12)';
      loadFolderFiles(folderId);
      
      // If there's a subfolder tree, toggle visibility
      if (subfolderTree) {
        const isVisible = subfolderTree.style.display !== 'none';
        if (isVisible) {
          subfolderTree.style.display = 'none';
          if (toggle) toggle.textContent = '▶';
        } else {
          subfolderTree.style.display = 'block';
          if (toggle) toggle.textContent = '▼';
        }
      }
    }
    
    function loadFolderFiles(folderId) {
      currentView = 'folder';
      lastFolderId = folderId;
      fetch('get_files_by_folder.php?folder_id=' + folderId, { credentials: 'same-origin' })
        .then(res => {
          if (!res.ok) {
            throw new Error('HTTP ' + res.status + ': ' + res.statusText);
          }
          return res.json();
        })
        .then(files => {
          console.log('Files loaded:', files);
          displayFolderFiles(files);
        })
        .catch(err => {
          console.error('Error loading folder files:', err);
          const tableBody = document.getElementById('filesTableBody');
          tableBody.innerHTML = '<tr><td colspan="6" style="text-align: center; padding: 24px; color: var(--danger);">Error: ' + err.message + '</td></tr>';
        });
    }
    
    function displayFolderFiles(files) {
      const tableBody = document.getElementById('filesTableBody');
      const statusEl = document.getElementById('folderStatus');
      tableBody.innerHTML = '';
      
      // Reset filter and search
      document.getElementById('filterDropdown').value = '';
      document.getElementById('searchInput').value = '';
      currentFilterType = '';
      
      // Check if response contains an error
      if (files.error) {
        statusEl.textContent = 'Error: ' + files.error;
        tableBody.innerHTML = '<tr><td colspan="6" style="text-align: center; padding: 24px; color: var(--danger);">Error: ' + files.error + '</td></tr>';
        return;
      }
      
      if (!files || files.length === 0) {
        statusEl.textContent = 'No files in this folder';
        tableBody.innerHTML = '<tr><td colspan="6" style="text-align: center; padding: 24px; color: var(--muted);">No files in this folder.</td></tr>';
        return;
      }
      
      // Store files for filtering
      allFiles = files || [];
      statusEl.textContent = `Showing ${files.length} file${files.length !== 1 ? 's' : ''} in folder`;
      const btn = document.getElementById('deleteSelectedBtn'); if (btn) btn.textContent = 'Delete Selected';
      
      files.forEach(f => {
        const row = document.createElement('tr');
        row.draggable = true;
        row.dataset.fileId = f.id;
        row.dataset.fileName = f.original_name;
        row.className = 'draggable-file';
        row.innerHTML = `
          <td data-label="Select" style="width:40px;text-align:center"><input type="checkbox" class="select-file-checkbox" data-file-id="${f.id}" onchange="onFileCheckboxChange(this)"></td>
          <td data-label="File">${escapeHtml(f.original_name)}</td>
          <td data-label="User">${escapeHtml(f.owner_name)}</td>
          <td data-label="Type">${escapeHtml(f.mime_type)}</td>
          <td data-label="Date">${escapeHtml(f.created_at)}</td>
          <td data-label="Actions"><div class="action-group">
            <a class="btn-action" href="download.php?id=${f.id}" title="Download"><i class="material-icons">download</i></a>
            <a class="btn-action" href="file_edit.php?file_id=${f.id}" title="Edit"><i class="material-icons">edit</i></a>
            <button class="btn-action" onclick="openTransferModal(${f.id}, ${JSON.stringify(f.original_name)})" title="Transfer to Folder"><i class="material-icons">move_to_inbox</i></button>
            <button class="btn-action danger" onclick="if(confirm('Delete this file?')) deleteFile(${f.id}); return false;" title="Delete"><i class="material-icons">delete</i></button>
          </div></td>
        `;
        tableBody.appendChild(row);
      });
      
      setupDragHandlers();
    }
    
    function showAllFiles() {
      const tableBody = document.getElementById('filesTableBody');
      const statusEl = document.getElementById('folderStatus');
      tableBody.innerHTML = '';
      
      // Reset filter and search
      document.getElementById('filterDropdown').value = '';
      document.getElementById('searchInput').value = '';
      currentFilterType = '';
      
      // Clear folder selection
      document.querySelectorAll('.folder-item').forEach(f => f.style.background = '');
      
      // Collect all files from all folders
      fetch('get_all_files.php', { credentials: 'same-origin' })
        .then(res => res.json())
        .then(files => {
          // Store all files for filtering
          allFiles = files || [];
          
          if (!files || files.length === 0) {
            statusEl.textContent = 'No files found';
            tableBody.innerHTML = '<tr><td colspan="6" style="text-align: center; padding: 24px; color: var(--muted);">No files found.</td></tr>';
            return;
          }
          
          statusEl.textContent = `Showing all ${files.length} file${files.length !== 1 ? 's' : ''}`;
          const btn = document.getElementById('deleteSelectedBtn'); if (btn) btn.textContent = 'Delete Selected';
          
          files.forEach(f => {
            const row = document.createElement('tr');
            row.draggable = true;
            row.dataset.fileId = f.id;
            row.dataset.fileName = f.original_name;
            row.className = 'draggable-file';
            row.innerHTML = `
              <td style="width:40px;text-align:center"><input type="checkbox" class="select-file-checkbox" data-file-id="${f.id}" onchange="onFileCheckboxChange(this)"></td>
              <td>${escapeHtml(f.original_name)}</td>
              <td>${escapeHtml(f.owner_name)}</td>
              <td>${escapeHtml(f.mime_type)}</td>
              <td>${escapeHtml(f.created_at)}</td>
              <td><div class="action-group">
                <a class="btn-action" href="download.php?id=${f.id}" title="Download"><i class="material-icons">download</i></a>
                <a class="btn-action" href="file_edit.php?file_id=${f.id}" title="Edit"><i class="material-icons">edit</i></a>
                <button class="btn-action" onclick="openTransferModal(${f.id}, ${JSON.stringify(f.original_name)})" title="Transfer to Folder"><i class="material-icons">move_to_inbox</i></button>
                <button class="btn-action danger" onclick="if(confirm('Delete this file?')) deleteFile(${f.id}); return false;" title="Delete"><i class="material-icons">delete</i></button>
              </div></td>
            `;
            tableBody.appendChild(row);
          });
          
          setupDragHandlers();
          const master = document.getElementById('selectAllCheckbox'); if (master) master.checked = false;
        })
        .catch(err => {
          console.error('Error loading files:', err);
          statusEl.textContent = 'Error loading files';
        });
      
      currentView = 'all';
    }
    
    // Drag-drop handlers
    function setupDragHandlers() {
      const fileRows = document.querySelectorAll('.draggable-file');
      fileRows.forEach(row => {
        row.addEventListener('dragstart', handleDragStart);
        row.addEventListener('dragend', handleDragEnd);
      });
      // Ensure master checkbox reflects current row selection state
      if (typeof toggleSelectAllState === 'function') toggleSelectAllState();
    }

    // Selection helpers for mass actions
    let deleteMode = false; // two-step delete confirmation state

    function toggleSelectAll(master) {
      const checkboxes = document.querySelectorAll('.select-file-checkbox');
      checkboxes.forEach(cb => cb.checked = !!master.checked);
      // Update marked rows if we're in delete mode
      if (deleteMode) updateMarkedRows();
    }

    function toggleSelectAllState() {
      const master = document.getElementById('selectAllCheckbox');
      const checkboxes = Array.from(document.querySelectorAll('.select-file-checkbox'));
      if (!master) return;
      master.checked = checkboxes.length > 0 && checkboxes.every(cb => cb.checked);
    }

    function getSelectedFileIds() {
      return Array.from(document.querySelectorAll('.select-file-checkbox:checked')).map(cb => cb.dataset.fileId).filter(Boolean);
    }

    function onFileCheckboxChange(cb) {
      // If in delete mode, visually mark/unmark the row
      if (deleteMode) {
        const row = cb.closest('tr');
        if (cb.checked) {
          row.classList.add('marked-for-delete');
          cb.classList.add('marked-checkbox');
        } else {
          row.classList.remove('marked-for-delete');
          cb.classList.remove('marked-checkbox');
        }
        updateDeleteButtonCount();
      }
      toggleSelectAllState();
    }

    function updateMarkedRows() {
      document.querySelectorAll('.select-file-checkbox').forEach(cb => {
        const row = cb.closest('tr');
        if (!row) return;
        if (cb.checked) {
          row.classList.add('marked-for-delete');
          cb.classList.add('marked-checkbox');
        } else {
          row.classList.remove('marked-for-delete');
          cb.classList.remove('marked-checkbox');
        }
      });
      updateDeleteButtonCount();
    }

    function enterDeleteMode() {
      deleteMode = true;
      const btn = document.getElementById('deleteSelectedBtn');
      if (btn) {
        btn.textContent = 'Confirm';
        btn.style.background = '#ef4444';
        btn.style.color = '#fff';
        btn.style.borderColor = '#ef4444';
      }
      // add cancel button
      let cancel = document.getElementById('cancelDeleteBtn');
      if (!cancel) {
        cancel = document.createElement('button');
        cancel.id = 'cancelDeleteBtn';
        cancel.textContent = 'Cancel';
        cancel.style.cssText = 'padding:8px 12px;border-radius:8px;border:1px solid #e6edf3;background:#fff;color:#333;cursor:pointer;font-weight:600;margin-left:6px;';
        cancel.onclick = exitDeleteMode;
        const refBtn = document.getElementById('deleteSelectedBtn');
        const parent = refBtn ? refBtn.parentNode : document.querySelector('.search-controls');
        if (parent) parent.appendChild(cancel);
      }
      updateMarkedRows();
    }

    function exitDeleteMode() {
      deleteMode = false;
      const btn = document.getElementById('deleteSelectedBtn');
      if (btn) {
        btn.textContent = 'Delete Selected';
        btn.style.background = '#fff';
        btn.style.color = '#ef4444';
        btn.style.borderColor = '#ef4444';
      }
      const cancel = document.getElementById('cancelDeleteBtn');
      if (cancel) cancel.remove();
      // remove visual marks
      document.querySelectorAll('.select-file-checkbox').forEach(cb => cb.classList.remove('marked-checkbox'));
      document.querySelectorAll('.marked-for-delete').forEach(r => r.classList.remove('marked-for-delete'));
    }

    function updateDeleteButtonCount() {
      const btn = document.getElementById('deleteSelectedBtn');
      if (!btn) return;
      const count = getSelectedFileIds().length;
      if (deleteMode) {
        btn.textContent = count ? ('Confirm (' + count + ')') : 'Confirm';
        btn.disabled = count === 0;
      } else {
        btn.textContent = 'Delete Selected';
        btn.disabled = false;
      }
    }

    async function deleteSelectedFiles() {
      const ids = getSelectedFileIds();
      if (!ids.length) {
        alert('No files selected');
        return;
      }

      // First click: enter delete mode (visual review)
      if (!deleteMode) {
        enterDeleteMode();
        return;
      }

      // Second click: perform deletion
      if (currentView === 'deleted') {
        if (!confirm('Permanently purge ' + ids.length + ' selected file(s)? This cannot be undone.')) return;
      } else {
        if (!confirm('Delete ' + ids.length + ' selected file(s)? This cannot be undone.')) return;
      }

      const btn = document.getElementById('deleteSelectedBtn');
      if (btn) { btn.disabled = true; btn.textContent = 'Deleting...'; }
      try {
        if (currentView === 'deleted') {
          // Permanently purge each selected file
          const results = await Promise.all(ids.map(id => {
            const fd = new FormData(); fd.append('type', 'file'); fd.append('id', id);
            return fetch('purge_deleted.php', { method: 'POST', body: fd, credentials: 'same-origin' }).catch(e => ({ ok: false }));
          }));
          const failed = [];
          results.forEach((r,i) => { if (!r || !r.ok) failed.push(ids[i]); });
          if (failed.length) alert('Failed to purge ' + failed.length + ' file(s). Refreshing list.');
          // Refresh deleted view
          showDeletedFiles();
        } else {
          const results = await Promise.all(ids.map(id => {
            const fd = new FormData(); fd.append('file_id', id);
            return fetch('file_delete.php', { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } }).catch(e => ({ ok: false }));
          }));
          const failed = [];
          results.forEach((r, i) => { if (!r || !r.ok) failed.push(ids[i]); });
          if (failed.length) {
            alert('Failed to delete ' + failed.length + ' file(s). Refreshing list.');
          }
          // Refresh current view
          if (currentView === 'folder' && lastFolderId) {
            loadFolderFiles(lastFolderId);
          } else {
            showAllFiles();
          }
        }
      } finally {
        if (btn) { btn.disabled = false; }
        // exit delete mode regardless
        exitDeleteMode();
      }
    }
    
    function handleDragStart(e) {
      draggedFileData = {
        id: this.dataset.fileId,
        name: this.dataset.fileName
      };
      this.classList.add('drag-active');
      e.dataTransfer.effectAllowed = 'move';
      e.dataTransfer.setData('text/plain', JSON.stringify(draggedFileData));
    }
    
    function handleDragEnd(e) {
      this.classList.remove('drag-active');
      document.querySelectorAll('.folder-item.drop-active').forEach(el => {
        el.classList.remove('drop-active');
      });
      draggedFileData = null;
    }
    
    function handleDragOver(e) {
      e.preventDefault();
      e.dataTransfer.dropEffect = 'move';
      const folderItem = e.target.closest('.folder-item');
      if (folderItem && draggedFileData) {
        folderItem.classList.add('drop-active');
      }
    }
    
    function handleDragLeave(e) {
      const folderItem = e.target.closest('.folder-item');
      if (folderItem && !folderItem.contains(e.relatedTarget)) {
        folderItem.classList.remove('drop-active');
      }
    }
    
    function handleFileDrop(e, folderId) {
      e.preventDefault();
      e.stopPropagation();
      const folderItem = e.target.closest('.folder-item');
      if (folderItem) {
        folderItem.classList.remove('drop-active');
      }
      
      if (draggedFileData) {
        transferFileToFolder(draggedFileData.id, folderId, draggedFileData.name);
      }
    }
    
    function transferFileToFolder(fileId, folderId, fileName) {
      console.log('Transfer request:', { fileId, folderId, fileName });
      const formData = new FormData();
      formData.append('file_id', fileId);
      formData.append('folder_id', folderId);

      fetch('file_transfer_folder.php', {
        method: 'POST',
        body: formData
      , credentials: 'same-origin' })
      .then(res => {
        if (!res.ok) throw new Error('HTTP ' + res.status + ' ' + res.statusText);
        return res.json();
      })
      .then(data => {
        console.log('Transfer response:', data);
        if (data && data.success) {
          showSuccessMessage(data.message || (fileName + ' moved to folder successfully!'));
          // Reload the current folder view
          const selectedFolder = document.querySelector('.folder-item[style*="background"]');
          if (selectedFolder) {
            const folderId = selectedFolder.getAttribute('data-folder-id');
            if (folderId) loadFolderFiles(folderId);
          }
        } else {
          showErrorMessage((data && data.message) ? data.message : 'Transfer failed');
        }
      })
      .catch(err => {
        console.error('Transfer error:', err);
        showErrorMessage('Transfer failed: ' + err.message);
      });
    }
    
    function showSuccessMessage(msg) {
      const div = document.createElement('div');
      div.style.cssText = 'position: fixed; top: 20px; right: 20px; background: #d1fae5; color: #065f46; padding: 16px 20px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); z-index: 3000; animation: slideUp 0.3s ease;';
      div.innerHTML = '✓ ' + msg;
      document.body.appendChild(div);
      setTimeout(() => div.remove(), 3000);
    }
    
    function showErrorMessage(msg) {
      const div = document.createElement('div');
      div.style.cssText = 'position: fixed; top: 20px; right: 20px; background: #fee2e2; color: #991b1b; padding: 16px 20px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); z-index: 3000; animation: slideUp 0.3s ease;';
      div.innerHTML = '✗ ' + msg;
      document.body.appendChild(div);
      setTimeout(() => div.remove(), 3000);
    }
    
    function escapeHtml(text) {
      const map = {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'};
      return text.replace(/[&<>"']/g, m => map[m]);
    }
    
    let currentTransferFileId = null;
    
    function openTransferModal(fileId, fileName) {
      currentTransferFileId = fileId;
      document.getElementById('transferFileName').textContent = fileName;
      
      // Populate folder list
      const folderSelect = document.getElementById('transferFolderSelect');
      folderSelect.innerHTML = '<option value="">-- Select Folder --</option>';
      
      fetch('get_folders.php', { credentials: 'same-origin' })
        .then(res => res.json())
        .then(folders => {
          folders.forEach(folder => {
            const option = document.createElement('option');
            option.value = folder.id;
            option.textContent = folder.name;
            folderSelect.appendChild(option);
          });
        })
        .catch(err => console.error('Error loading folders:', err));
      
      document.getElementById('transferFolderModal').style.display = 'flex';
    }
    
    function submitTransfer() {
      const folderSelect = document.getElementById('transferFolderSelect');
      const folderId = folderSelect.value;
      
      if (!folderId) {
        showErrorMessage('Please select a folder');
        return;
      }
      
      if (!currentTransferFileId) return;
      
      // Check if file already exists in this folder
      fetch('check_file_in_folder.php?file_id=' + currentTransferFileId + '&folder_id=' + folderId, { credentials: 'same-origin' })
        .then(res => res.json())
        .then(data => {
          if (data.exists) {
            // Show replace confirmation dialog
            const fileName = document.getElementById('transferFileName').textContent;
            if (confirm('A file with the same name already exists in this folder.\n\nDo you want to replace it?')) {
              performTransfer(currentTransferFileId, folderId);
            }
          } else {
            performTransfer(currentTransferFileId, folderId);
          }
        })
        .catch(err => {
          console.error('Check error:', err);
          performTransfer(currentTransferFileId, folderId);
        });
    }
    
    function performTransfer(fileId, folderId) {
      const formData = new FormData();
      formData.append('file_id', fileId);
      formData.append('folder_id', folderId);
      
      fetch('file_transfer_folder.php', {
        method: 'POST',
        body: formData
      , credentials: 'same-origin' })
      .then(res => {
        if (!res.ok) throw new Error('HTTP ' + res.status);
        return res.json();
      })
      .then(data => {
        console.log('Transfer response:', data);
        if (data.success) {
          showSuccessMessage(data.message || 'File transferred successfully');
          document.getElementById('transferFolderModal').style.display = 'none';
          // Reload folder tree in case structure changed
          loadFolderTree();
          // Reload current view
          const selectedFolder = document.querySelector('.folder-item[style*="background"]');
          if (selectedFolder) {
            const folderId = selectedFolder.getAttribute('data-folder-id');
            if (folderId) loadFolderFiles(folderId);
          }
        } else {
          showErrorMessage(data.message || 'Transfer failed');
        }
      })
      .catch(err => {
        console.error('Transfer error:', err);
        showErrorMessage('Transfer failed: ' + err.message);
      });
    }
    
    function deleteFile(fileId) {
      const fd = new FormData();
      fd.append('file_id', fileId);
      fetch('file_delete.php', {
        method: 'POST',
        body: fd,
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      })
      .then(r => r.json())
      .then(res => {
        if (res.success) {
          showSuccessMessage(res.message || 'Moved to Recently Deleted.');
          // remove table row if present
          const tr = document.querySelector('tr[data-file-id="' + fileId + '"]');
          if (tr) tr.remove();
          // refresh deleted list and folder tree
          loadFolderTree();
          showDeletedFiles();
        } else {
          showErrorMessage(res.message || 'Delete failed');
        }
      })
      .catch(err => { console.error('Delete error:', err); showErrorMessage('Delete failed'); });
    }

    document.getElementById('createFolderModal').addEventListener('click', function(e) {
      if (e.target === this) this.style.display = 'none';
    });
    
    document.getElementById('transferFolderModal').addEventListener('click', function(e) {
      if (e.target === this) this.style.display = 'none';
    });

    /* Recently Deleted modal handling */
    function openDeletedModal() {
      const modal = document.getElementById('deletedModal');
      modal.style.display = 'flex';
      loadDeletedItems();
    }

    function closeDeletedModal() { document.getElementById('deletedModal').style.display = 'none'; }

    function loadDeletedItems() {
      const filesList = document.getElementById('deletedFilesList');
      const foldersList = document.getElementById('deletedFoldersList');
      filesList.innerHTML = '<div style="color:var(--muted);padding:12px">Loading...</div>';
      foldersList.innerHTML = '<div style="color:var(--muted);padding:12px">Loading...</div>';

      fetch('get_deleted_items.php', { credentials: 'same-origin' })
        .then(r => {
          if (!r.ok) {
            throw new Error('Server returned ' + r.status + ' ' + r.statusText);
          }
          // try to parse JSON; this may throw if response is not valid JSON
          return r.json();
        })
        .then(data => {
          console.log('Deleted items response:', data);
          if (data && data.error) {
            const message = data.message || 'Migration required or error returned from server.';
            filesList.innerHTML = `<div style="color:var(--muted);padding:12px">${escapeHtml(message)}</div>`;
            foldersList.innerHTML = `<div style="color:var(--muted);padding:12px">${escapeHtml(message)}</div>`;
            return;
          }
          filesList.innerHTML = '';
          foldersList.innerHTML = '';
          if (data.files && data.files.length) {
            data.files.forEach(f => {
              const el = document.createElement('div');
              el.style.cssText = 'display:flex;justify-content:space-between;align-items:center;padding:8px 10px;border-bottom:1px solid #f1f5f9';
              el.innerHTML = `<div><strong>${escapeHtml(f.original_name)}</strong><div style="font-size:12px;color:var(--muted)">Deleted: ${escapeHtml(f.deleted_at || '')} · Owner: ${escapeHtml(f.owner_name || '')}</div></div><div style="display:flex;gap:8px"><button class="btn-sm" onclick="restoreItem('file', ${f.id})">Restore</button><button class="btn-sm" style="background:#fee2e2;color:#9f1239" onclick="purgeItem('file', ${f.id})">Purge</button></div>`;
              filesList.appendChild(el);
            });
          } else {
            filesList.innerHTML = '<div style="color:var(--muted);padding:12px">No recently deleted files.</div>';
          }

          if (data.folders && data.folders.length) {
            data.folders.forEach(f => {
              const el = document.createElement('div');
              el.style.cssText = 'display:flex;justify-content:space-between;align-items:center;padding:8px 10px;border-bottom:1px solid #f1f5f9';
              el.innerHTML = `<div><strong>${escapeHtml(f.name)}</strong><div style="font-size:12px;color:var(--muted)">Deleted: ${escapeHtml(f.deleted_at || '')}</div></div><div style="display:flex;gap:8px"><button class="btn-sm" onclick="restoreItem('folder', ${f.id})">Restore</button><button class="btn-sm" style="background:#fee2e2;color:#9f1239" onclick="purgeItem('folder', ${f.id})">Purge</button></div>`;
              foldersList.appendChild(el);
            });
          } else {
            foldersList.innerHTML = '<div style="color:var(--muted);padding:12px">No recently deleted folders.</div>';
          }
        })
        .catch(err => {
          console.error('Error loading deleted items:', err);
          filesList.innerHTML = '<div style="color:var(--danger);padding:12px">Error loading deleted items</div>';
          foldersList.innerHTML = '<div style="color:var(--danger);padding:12px">Error loading deleted items</div>';
          // if there's a parsing problem or server-side warning output, show details in console
        });
    }

    // Show recently deleted files in the main panel table so admin can restore/purge inline
    function showDeletedFiles() {
      currentView = 'deleted';
      const tableBody = document.getElementById('filesTableBody');
      const statusEl = document.getElementById('folderStatus');
      tableBody.innerHTML = '';
      statusEl.textContent = 'Loading recently deleted...';

      fetch('get_deleted_items.php?v=' + Date.now(), { credentials: 'same-origin' })
        .then(res => res.json())
        .then(data => {
          console.log('get_deleted_items response:', data);
          // Show raw JSON for debugging (temporary)
          const dbgEl = document.getElementById('deletedJsonContainer');
          if (dbgEl) {
            // Always show raw JSON for debugging so we can inspect server response
            try { dbgEl.textContent = JSON.stringify(data, null, 2); } catch(e){ dbgEl.textContent = String(data); }
            // dbgEl.style.display = 'block'; // Hidden for production
          }

          if (data.error) {
            statusEl.textContent = 'Error: ' + (data.message || data.error);
            tableBody.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:24px;color:var(--muted);">' + (data.message || 'Unable to load deleted items') + '</td></tr>';
            return;
          }
          const files = data.files || [];
          // If endpoint returns counts, show debug in status
          if (data.counts) {
            console.debug('Deleted counts:', data.counts);
          }
          if (!files.length) {
            // If server returned counts > 0 but files array is empty, show raw JSON for debugging
            if (data.counts && data.counts.files > 0) {
              statusEl.textContent = 'Server reports ' + data.counts.files + ' deleted file(s) — raw response shown below for debugging';
              if (dbgEl) dbgEl.style.display = 'block';
              tableBody.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:12px;color:var(--muted);">No parsed files to display — see raw response below.</td></tr>';
              return;
            }
            statusEl.textContent = 'No recently deleted files';
            tableBody.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:24px;color:var(--muted);">No recently deleted files.</td></tr>';
            return;
          }

          statusEl.textContent = `Showing ${files.length} recently deleted file${files.length !== 1 ? 's' : ''}`;
          const btn = document.getElementById('deleteSelectedBtn'); if (btn) btn.textContent = 'Purge Selected';

          files.forEach(f => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
              <td style="width:40px;text-align:center"><input type="checkbox" class="select-file-checkbox" data-file-id="${f.id}" onchange="toggleSelectAllState()"></td>
              <td>${escapeHtml(f.original_name)}</td>
              <td>${escapeHtml(f.owner_name || 'Unknown')}</td>
              <td>${escapeHtml(f.mime_type || '')}</td>
              <td>${escapeHtml(f.deleted_at || f.created_at || '')}</td>
              <td><div class="action-group">
                <button class="btn-action" onclick="restoreItem('file', ${f.id})" title="Restore"><i class="material-icons">undo</i></button>
                <button class="btn-action" style="background:#fee2e2;color:#9f1239" onclick="purgeItem('file', ${f.id})" title="Purge"><i class="material-icons">delete_forever</i></button>
              </div></td>
            `;
            tableBody.appendChild(tr);
          });
        })
        .catch(err => {
          console.error('Error loading deleted items for panel:', err);
          statusEl.textContent = 'Error loading deleted items';
          tableBody.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:24px;color:var(--danger);">Error loading deleted items</td></tr>';
        });
    }

    // Override restoreItem/purgeItem to refresh main panel depending on currentView
    function restoreItem(type, id) {
      if (!confirm('Restore this ' + type + '?')) return;
      const fd = new FormData(); fd.append('type', type); fd.append('id', id);
      fetch('restore_deleted.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
          if (res.success) {
            showSuccessMessage('Restored');
            // refresh views
            loadFolderTree();
            if (currentView === 'deleted') showDeletedFiles();
            else if (currentView === 'all') showAllFiles();
          } else {
            showErrorMessage(res.message || 'Restore failed');
          }
        })
        .catch(err => { showErrorMessage('Restore failed'); console.error(err); });
    }

    function purgeItem(type, id) {
      if (!confirm('Permanently delete this ' + type + '? This cannot be undone.')) return;
      const fd = new FormData(); fd.append('type', type); fd.append('id', id);
      fetch('purge_deleted.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
          if (res.success) {
            showSuccessMessage('Permanently deleted');
            loadFolderTree();
            if (currentView === 'deleted') showDeletedFiles();
            else if (currentView === 'all') showAllFiles();
          } else {
            showErrorMessage(res.message || 'Purge failed');
          }
        })
        .catch(err => { showErrorMessage('Purge failed'); console.error(err); });
    }

    function restoreItem(type, id) {
      if (!confirm('Restore this ' + type + '?')) return;
      const fd = new FormData(); fd.append('type', type); fd.append('id', id);
      fetch('restore_deleted.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
          if (res.success) { showSuccessMessage('Restored'); loadDeletedItems(); loadFolderTree(); showAllFiles(); }
          else showErrorMessage(res.message || 'Restore failed');
        })
        .catch(err => { showErrorMessage('Restore failed'); console.error(err); });
    }

    function purgeItem(type, id) {
      if (!confirm('Permanently delete this ' + type + '? This cannot be undone.')) return;
      const fd = new FormData(); fd.append('type', type); fd.append('id', id);
      fetch('purge_deleted.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
          if (res.success) { showSuccessMessage('Permanently deleted'); loadDeletedItems(); loadFolderTree(); showAllFiles(); }
          else showErrorMessage(res.message || 'Purge failed');
        })
        .catch(err => { showErrorMessage('Purge failed'); console.error(err); });
    }

    const __deletedModalEl = document.getElementById('deletedModal');
    if (__deletedModalEl) __deletedModalEl.addEventListener('click', function(e) { if (e.target === this) this.style.display = 'none'; });

    
    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
      loadFolderTree();
      // Check if we should show Recently Deleted after a delete action
      const showRecentlyDeleted = <?php echo $showRecentlyDeleted ? 'true' : 'false'; ?>;
      if (showRecentlyDeleted) {
        showDeletedFiles();
      } else {
        showAllFiles();  // Load all files by default
      }
    });
  </script>
</body>
</html>

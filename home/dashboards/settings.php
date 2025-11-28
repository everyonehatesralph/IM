<?php
session_start();
if (!isset($_SESSION['email']) || ($_SESSION['role'] ?? '') !== 'admin') {
  header('Location: ../auth/index.php');
  exit();
}
require __DIR__ . '/../../database/config.php';

// Ensure settings table exists
$create = "CREATE TABLE IF NOT EXISTS settings (
  `key` VARCHAR(100) PRIMARY KEY,
  `value` TEXT NOT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
$conn->query($create);

// Helper: get setting (with default)
function get_setting($conn, $key, $default = '') {
  $stmt = $conn->prepare('SELECT `value` FROM settings WHERE `key` = ? LIMIT 1');
  if (!$stmt) return $default;
  $stmt->bind_param('s', $key);
  $stmt->execute();
  $res = $stmt->get_result();
  $val = $default;
  if ($res && $row = $res->fetch_assoc()) $val = $row['value'];
  $stmt->close();
  return $val;
}

// Read current settings (provide typed defaults)
$site_name = get_setting($conn, 'site_name', 'NCMF');
$admin_email = get_setting($conn, 'admin_email', 'support@example.com');
$default_quota_gb = get_setting($conn, 'default_quota_gb', '10');
$max_upload_mb = get_setting($conn, 'max_upload_mb', '20');
$retention_days = get_setting($conn, 'retention_days', '90');
$allow_registration = get_setting($conn, 'allow_registration', '1');
$allow_user_uploads = get_setting($conn, 'allow_user_uploads', '1');

$currentPage = basename($_SERVER['PHP_SELF']);

// Messages
$msg = $_SESSION['settings_message'] ?? null; unset($_SESSION['settings_message']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Settings — Admin</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons">
  <link rel="stylesheet" href="dashboard-design.css">
  <style>
    :root{
      --card-bg: linear-gradient(180deg,#ffffff,#fbfdff);
      --muted:#64748b;
      --accent:#199d47;
      --accent-2:#0ea5e9;
      --panel-radius:14px;
      --input-radius:10px;
      --shadow-soft:0 8px 24px rgba(12,34,56,0.06);
    }

    h2 { font-size:20px; margin:0 0 14px 0; color:#062b1e; }

    .settings-card{
      background: var(--card-bg);
      border:1px solid rgba(18,66,110,0.04);
      padding:22px;
      border-radius:var(--panel-radius);
      box-shadow:var(--shadow-soft);
      width:100%;
    }

    .settings-grid{
      display:grid;
      grid-template-columns: 1fr 1fr;
      gap:18px;
      align-items:start;
    }

    label{display:block;font-size:13px;color:#0f172a;margin-bottom:8px;font-weight:600}

    input[type="text"], input[type="email"], input[type="number"], select{
      width:100%;
      padding:12px 14px;
      border:1px solid #eef2f7;
      border-radius:var(--input-radius);
      background:#fff;
      box-shadow: inset 0 1px 0 rgba(16,24,40,0.02);
      font-size:14px;
      color:#0f172a;
      transition: box-shadow .12s ease, border-color .12s ease, transform .08s ease;
    }

    input:focus, select:focus { outline:none; border-color:var(--accent-2); box-shadow:0 6px 18px rgba(14,165,164,0.06); transform: translateY(-1px); }

    .form-row{display:flex;flex-direction:column;margin-bottom:12px}

    .field-desc{font-size:12px;color:var(--muted);margin-top:6px}

    .actions{display:flex;gap:12px;justify-content:flex-end;align-items:center;margin-top:18px}

    .btn{display:inline-flex;align-items:center;gap:8px;padding:10px 16px;border-radius:10px;border:0;cursor:pointer;background:linear-gradient(90deg,var(--accent),var(--accent-2));color:#fff;font-weight:700;box-shadow:0 8px 30px rgba(25,157,71,0.12)}

    .btn:hover{filter:brightness(.98);transform:translateY(-1px)}

    .btn-ghost{background:transparent;border:1px solid #e6edf3;padding:9px 12px;border-radius:10px;color:#0f172a;text-decoration:none}

    .msg-success{background:#ecfdf5;color:#065f46;padding:10px 12px;border-radius:8px;border:1px solid #bbf7d0;margin-bottom:12px}
    .msg-error{background:#fff1f2;color:#9f1239;padding:10px 12px;border-radius:8px;border:1px solid #fecaca;margin-bottom:12px}

    /* nicer selects: add caret spacing */
    select { appearance: none; background-image: linear-gradient(45deg, transparent 50%, #6b7280 50%), linear-gradient(135deg, #6b7280 50%, transparent 50%); background-position: calc(100% - 18px) calc(1em + 2px), calc(100% - 13px) calc(1em + 2px); background-size: 6px 6px, 6px 6px; background-repeat: no-repeat; padding-right: 38px; }

    /* small responsive improvements */
    @media (max-width:880px){
      .settings-grid{grid-template-columns:1fr}
      .actions{justify-content:flex-end}
    }
  </style>
</head>
<body>
  <div class="layout-wrap">
    <?php include __DIR__ . '/admin_dashboard_sidebar.php'; ?>
    <main class="panel">
      <div class="header">
        <button class="sidebar-toggle" aria-label="Toggle sidebar" aria-expanded="false" onclick="toggleSidebar()">☰</button>
        <div class="brand"><strong>Settings</strong></div>
        <!-- header-actions removed (logout present in sidebar footer) -->
      </div>

      <section class="content">
        <h2>Site Settings</h2>
        <?php if ($msg): ?>
          <div class="msg-success"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>

        <form method="post" action="settings_save.php" id="settingsForm">
          <div class="settings-card">
            <div class="settings-grid">
              <div class="form-row">
                <label for="site_name">Site name</label>
                <input id="site_name" name="site_name" type="text" value="<?= htmlspecialchars($site_name) ?>" required>
              </div>

              <div class="form-row">
                <label for="admin_email">Admin email</label>
                <input id="admin_email" name="admin_email" type="email" value="<?= htmlspecialchars($admin_email) ?>" required>
              </div>

              <div class="form-row">
                <label for="default_quota_gb">Default per-user quota (GB)</label>
                <input id="default_quota_gb" name="default_quota_gb" type="number" min="1" value="<?= htmlspecialchars($default_quota_gb) ?>">
              </div>

              <div class="form-row">
                <label for="max_upload_mb">Max upload size (MB)</label>
                <input id="max_upload_mb" name="max_upload_mb" type="number" min="1" value="<?= htmlspecialchars($max_upload_mb) ?>">
              </div>

              <div class="form-row">
                <label for="retention_days">Retention (days) for logs</label>
                <input id="retention_days" name="retention_days" type="number" min="0" value="<?= htmlspecialchars($retention_days) ?>">
              </div>

              <div class="form-row">
                <label for="allow_registration">Allow new registrations</label>
                <select id="allow_registration" name="allow_registration"><option value="1" <?= $allow_registration==='1'?'selected':'' ?>>Yes</option><option value="0" <?= $allow_registration==='0'?'selected':'' ?>>No</option></select>
              </div>

              <div class="form-row">
                <label for="allow_user_uploads">Allow user uploads</label>
                <select id="allow_user_uploads" name="allow_user_uploads"><option value="1" <?= $allow_user_uploads==='1'?'selected':'' ?>>Yes</option><option value="0" <?= $allow_user_uploads==='0'?'selected':'' ?>>No</option></select>
              </div>
            </div>

            <div class="actions">
              <a class="btn-ghost" href="admin_dashboard.php"><i class="material-icons" style="vertical-align:middle">close</i> Cancel</a>
              <button class="btn" type="submit" id="saveBtn"><i class="material-icons">save</i> Save settings</button>
            </div>
          </div>
        </form>

      </section>
    </main>
  </div>

  <div class="sidebar-overlay" onclick="toggleSidebar()" aria-hidden="true"></div>
  <script>
    function toggleSidebar(){document.body.classList.toggle('sidebar-open');}
    // Basic client-side validation and UX for settings form
    (function(){
      const form = document.getElementById('settingsForm');
      const saveBtn = document.getElementById('saveBtn');
      if (!form || !saveBtn) return;
      form.addEventListener('submit', function(){
        saveBtn.disabled = true; saveBtn.textContent = 'Saving...';
      });
      // small live validation for numbers
      const numInputs = ['default_quota_gb','max_upload_mb','retention_days'].map(id=>document.getElementById(id)).filter(Boolean);
      numInputs.forEach(inp=>{
        inp.addEventListener('input', ()=>{
          if (inp.value === '' || Number(inp.value) < Number(inp.min || 0)) inp.setCustomValidity('Invalid value'); else inp.setCustomValidity('');
        });
      });
    })();
  </script>
</body>
</html>

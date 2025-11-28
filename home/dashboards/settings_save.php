<?php
session_start();
if (!isset($_SESSION['email']) || ($_SESSION['role'] ?? '') !== 'admin') {
  header('Location: ../auth/index.php');
  exit();
}
require __DIR__ . '/../../database/config.php';

// Simple helper to upsert setting
function save_setting($conn, $key, $value) {
  $stmt = $conn->prepare('REPLACE INTO settings (`key`, `value`) VALUES (?, ?)');
  if (!$stmt) return false;
  $stmt->bind_param('ss', $key, $value);
  $ok = $stmt->execute();
  $stmt->close();
  return $ok;
}

$allowed = [
  'site_name','admin_email','default_quota_gb','max_upload_mb','retention_days','allow_registration','allow_user_uploads'
];

foreach ($allowed as $k) {
  $v = isset($_POST[$k]) ? trim((string)$_POST[$k]) : null;
  if ($v !== null) save_setting($conn, $k, $v);
}

$_SESSION['settings_message'] = 'Settings saved.';
header('Location: settings.php');
exit;

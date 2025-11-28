<?php
session_start();
if (!isset($_SESSION['email']) || ($_SESSION['role'] ?? '') !== 'admin') {
  header('Location: ../auth/index.php');
  exit();
}
require __DIR__ . '/../../database/config.php';

// Purge logs older than 90 days
$threshold = date('Y-m-d H:i:s', strtotime('-90 days'));
$stmt = $conn->prepare('DELETE FROM activity_log WHERE action_date < ?');
if ($stmt) {
  $stmt->bind_param('s', $threshold);
  $stmt->execute();
  $deleted = $stmt->affected_rows;
  $stmt->close();
} else {
  $deleted = 0;
}

$_SESSION['reports_message'] = "Purged $deleted log(s) older than 90 days.";
header('Location: reports.php');
exit;

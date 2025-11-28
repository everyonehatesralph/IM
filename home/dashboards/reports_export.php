<?php
session_start();
if (!isset($_SESSION['email']) || ($_SESSION['role'] ?? '') !== 'admin') {
  header('HTTP/1.1 403 Forbidden');
  exit('Forbidden');
}
require __DIR__ . '/../../database/config.php';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=activity_log.csv');

$out = fopen('php://output', 'w');
fputcsv($out, ['id','user_id','user_name','action','details','ip_address','action_date']);

$stmt = $conn->prepare('SELECT l.id, l.user_id, l.action, l.details, l.ip_address, l.action_date, u.name AS user_name FROM activity_log l LEFT JOIN users u ON u.id = l.user_id ORDER BY l.action_date DESC');
if ($stmt) {
  $stmt->execute();
  $res = $stmt->get_result();
  while ($row = $res->fetch_assoc()) {
    fputcsv($out, [
      $row['id'], $row['user_id'], $row['user_name'] ?? '', $row['action'], $row['details'], $row['ip_address'], $row['action_date']
    ]);
  }
  $stmt->close();
}
fclose($out);
exit;

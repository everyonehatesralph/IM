<?php
// Secure file download endpoint
// Usage: download.php?id=123

session_start();
require __DIR__ . '/../../database/config.php';

// Basic auth check: must be logged in
if (empty($_SESSION['user_id'])) {
    http_response_code(403);
    echo 'Forbidden';
    exit;
}

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    echo 'Bad request - id required';
    exit;
}

// Query file metadata
$stmt = $conn->prepare('SELECT id, user_id, original_name, stored_name, mime_type, size FROM files WHERE id = ? LIMIT 1');
if (!$stmt) {
    http_response_code(500);
    echo 'Server error';
    exit;
}
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
$file = $res->fetch_assoc();
$stmt->close();

if (!$file) {
    http_response_code(404);
    echo 'File not found';
    exit;
}

// Permission: allow if admin or owner
$isAdmin = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');
$ownerId = (int)$file['user_id'];
$currentUser = (int)$_SESSION['user_id'];
if (!$isAdmin && $currentUser !== $ownerId) {
    http_response_code(403);
    echo 'Forbidden';
    exit;
}

$uploadsDir = realpath(__DIR__ . '/../../uploads');
if ($uploadsDir === false) {
    http_response_code(500);
    echo 'Server misconfiguration: uploads dir missing';
    exit;
}

// Resolve path and prevent traversal
$stored = $file['stored_name'];
$target = realpath($uploadsDir . DIRECTORY_SEPARATOR . $stored);
if ($target === false || strpos($target, $uploadsDir) !== 0) {
    http_response_code(404);
    echo 'File not found';
    exit;
}

// Check file exists and is readable
if (!is_file($target) || !is_readable($target)) {
    http_response_code(404);
    echo 'File not available';
    exit;
}

// Log download (best effort)
$logStmt = $conn->prepare('INSERT INTO activity_log (user_id, action, details, ip_address, action_date) VALUES (?, ?, ?, ?, ?)');
if ($logStmt) {
    $action = 'file_download';
    $details = json_encode(['file_id' => $file['id'], 'original_name' => $file['original_name']]);
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $now = date('Y-m-d H:i:s');
    $logStmt->bind_param('issss', $currentUser, $action, $details, $ip, $now);
    $logStmt->execute();
    $logStmt->close();
}

// Stream the file
// Clean output buffers to avoid corrupting binary
while (ob_get_level()) ob_end_clean();

$mime = $file['mime_type'] ?: 'application/octet-stream';
$original = $file['original_name'];

header('Content-Description: File Transfer');
header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="' . basename($original) . '"');
header('Content-Transfer-Encoding: binary');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($target));

// Output the file
$fp = fopen($target, 'rb');
if ($fp) {
    while (!feof($fp)) {
        echo fread($fp, 8192);
        flush();
    }
    fclose($fp);
}
exit;

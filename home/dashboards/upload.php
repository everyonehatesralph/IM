<?php
// Secure file upload handler for dashboards
// Expects: multipart/form-data with input name 'file'
// Returns JSON response

session_start();
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Invalid method']);
    exit;
}

if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'No file uploaded or upload error']);
    exit;
}

// Basic validations
$maxBytes = 20 * 1024 * 1024; // 20 MB
$file = $_FILES['file'];
if ($file['size'] > $maxBytes) {
    http_response_code(413);
    echo json_encode(['ok' => false, 'error' => 'File too large (max 20MB)']);
    exit;
}

// Allowed extensions and mime-types (adjust to your needs)
$allowedExt = ['pdf','doc','docx','jpg','jpeg','png','gif','zip','txt','xls','xlsx'];
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

// Validate extension first
if (!in_array($ext, $allowedExt, true)) {
    http_response_code(415);
    echo json_encode(['ok' => false, 'error' => 'Unsupported file type: ' . htmlspecialchars($ext)]);
    exit;
}

// Get MIME type
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file['tmp_name']);
if ($mime === false) {
    $mime = 'application/octet-stream';
}

// Optional: validate MIME type matches extension (relaxed check)
$allowedMimes = [
    'pdf' => 'application/pdf',
    'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'gif' => 'image/gif',
    'zip' => 'application/zip',
    'txt' => 'text/plain',
    'xls' => 'application/vnd.ms-excel',
    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
];

// Allow upload if extension is whitelisted (MIME check is secondary)
if (!array_key_exists($ext, $allowedMimes)) {
    http_response_code(415);
    echo json_encode(['ok' => false, 'error' => 'Extension not in whitelist']);
    exit;
}

// Prepare destination
$uploadsDir = __DIR__ . '/../../uploads';
if (!is_dir($uploadsDir) || !is_writable($uploadsDir)) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Uploads directory not writable or missing']);
    exit;
}

// Ensure unique stored name
$storedName = time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
$destPath = $uploadsDir . DIRECTORY_SEPARATOR . $storedName;

if (!move_uploaded_file($file['tmp_name'], $destPath)) {
    $error = error_get_last();
    $errorMsg = $error ? $error['message'] : 'Unknown error';
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Failed to move uploaded file: ' . $errorMsg]);
    exit;
}

// Optional: set permissions (not strictly required on Windows)
@chmod($destPath, 0644);

// Store metadata in DB
require_once __DIR__ . '/../../database/config.php';

// Ensure `files` table exists (auto-create if missing) — no FK constraint for now to allow uploads to work
$createTableSQL = "CREATE TABLE IF NOT EXISTS files (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  stored_name VARCHAR(255) NOT NULL,
  mime_type VARCHAR(100) NOT NULL,
  size BIGINT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status VARCHAR(30) NOT NULL DEFAULT 'available',
  notes TEXT DEFAULT NULL,
  INDEX (user_id),
  INDEX (created_at),
  INDEX (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

if (!$conn->query($createTableSQL)) {
    @unlink($destPath);
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Database table creation failed: ' . $conn->error]);
    exit;
}

$userId = (int) $_SESSION['user_id'];
$originalName = $file['name'];
$mimeType = $mime;
$size = (int) $file['size'];
$createdAt = date('Y-m-d H:i:s');

$sql = "INSERT INTO files (user_id, original_name, stored_name, mime_type, size, created_at) VALUES (?, ?, ?, ?, ?, ?);";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    @unlink($destPath);
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Database prepare failed: ' . $conn->error]);
    exit;
}

$stmt->bind_param('isssis', $userId, $originalName, $storedName, $mimeType, $size, $createdAt);
if (!$stmt->execute()) {
    @unlink($destPath);
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Database execute failed: ' . $stmt->error]);
    exit;
}

$fileId = $stmt->insert_id;
$stmt->close();

// Log activity
$logStmt = $conn->prepare('INSERT INTO activity_log (user_id, action, details, ip_address, action_date) VALUES (?, ?, ?, ?, ?)');
if ($logStmt) {
    $action = 'file_upload';
    $details = json_encode(['file_id' => $fileId, 'original_name' => $originalName]);
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $logStmt->bind_param('issss', $userId, $action, $details, $ip, $createdAt);
    $logStmt->execute();
    $logStmt->close();
}

// Return success with file metadata
echo json_encode([
    'ok' => true,
    'file' => [
        'id' => $fileId,
        'original_name' => $originalName,
        'stored_name' => $storedName,
        'mime' => $mimeType,
        'size' => $size,
        'created_at' => $createdAt,
        'url' => dirname($_SERVER['SCRIPT_NAME']) . '/../../uploads/' . $storedName
    ]
]);
exit;

<?php
session_start();
if (!isset($_SESSION['email']) || !in_array(($_SESSION['role'] ?? ''), ['admin','user'])) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

require __DIR__ . '/../../database/config.php';

header('Content-Type: application/json');

$currentUser = (int)($_SESSION['user_id'] ?? 0);
$isAdmin = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');

$fileId = (int)($_GET['file_id'] ?? 0);
$folderId = (int)($_GET['folder_id'] ?? 0);

if (!$fileId || !$folderId) {
    echo json_encode(['exists' => false]);
    exit();
}

// Create file_folder_assignments table if it doesn't exist
$createTable = "CREATE TABLE IF NOT EXISTS file_folder_assignments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    file_id INT UNSIGNED NOT NULL,
    folder_id INT UNSIGNED NOT NULL,
    assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_file_folder (file_id, folder_id),
    INDEX (folder_id),
    INDEX (assigned_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

$conn->query($createTable);

// If non-admin, ensure user owns the file and the folder
if (!$isAdmin) {
    $stmt = $conn->prepare('SELECT id, user_id FROM files WHERE id = ?');
    if (!$stmt) { echo json_encode(['exists' => false]); exit(); }
    $stmt->bind_param('i', $fileId);
    $stmt->execute();
    $res = $stmt->get_result();
    $fileRow = $res ? $res->fetch_assoc() : null;
    $stmt->close();
    if (!$fileRow || (int)$fileRow['user_id'] !== $currentUser) { echo json_encode(['exists' => false]); exit(); }

    $stmt = $conn->prepare('SELECT id, created_by FROM folders WHERE id = ?');
    if (!$stmt) { echo json_encode(['exists' => false]); exit(); }
    $stmt->bind_param('i', $folderId);
    $stmt->execute();
    $res = $stmt->get_result();
    $folderRow = $res ? $res->fetch_assoc() : null;
    $stmt->close();
    if (!$folderRow || (int)$folderRow['created_by'] !== $currentUser) { echo json_encode(['exists' => false]); exit(); }
}

// Check if file already exists in this folder
$stmt = $conn->prepare('SELECT id FROM file_folder_assignments WHERE file_id = ? AND folder_id = ?');
if (!$stmt) {
    echo json_encode(['exists' => false]);
    exit();
}

$stmt->bind_param('ii', $fileId, $folderId);
$stmt->execute();
$result = $stmt->get_result();
$exists = $result->num_rows > 0;
$stmt->close();

echo json_encode(['exists' => $exists]);
?>

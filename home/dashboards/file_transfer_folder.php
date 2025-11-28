<?php
session_start();
require __DIR__ . '/../../database/config.php';

$currentUser = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
$isAdmin = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');
if ($currentUser <= 0) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access: not logged in']);
    exit();
}

header('Content-Type: application/json');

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

// Ensure folders table exists (some installs create it elsewhere). Create minimal version if missing.
$createFolders = "CREATE TABLE IF NOT EXISTS folders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(191) NOT NULL,
    parent_id INT UNSIGNED DEFAULT NULL,
    created_by INT UNSIGNED DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status VARCHAR(30) NOT NULL DEFAULT 'active',
    deleted_at DATETIME NULL DEFAULT NULL,
    deleted_by INT NULL DEFAULT NULL,
    INDEX (parent_id),
    INDEX (created_at),
    INDEX (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
$conn->query($createFolders);

// Try to add foreign keys, suppress warnings if they already exist or if tables are missing
@ $conn->query("ALTER TABLE file_folder_assignments ADD CONSTRAINT fk_ffa_file FOREIGN KEY (file_id) REFERENCES files(id) ON DELETE CASCADE;");
@ $conn->query("ALTER TABLE file_folder_assignments ADD CONSTRAINT fk_ffa_folder FOREIGN KEY (folder_id) REFERENCES folders(id) ON DELETE CASCADE;");

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['file_id'], $_POST['folder_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

$file_id = (int)$_POST['file_id'];
$folder_id = (int)$_POST['folder_id'];

// Validate file exists and check ownership
$stmt = $conn->prepare('SELECT id, user_id FROM files WHERE id = ?');
$stmt->bind_param('i', $file_id);
$stmt->execute();
$res = $stmt->get_result();
$fileRow = $res ? $res->fetch_assoc() : null;
$stmt->close();
if (!$fileRow) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'File not found']);
    exit();
}

// Only allow the file owner or an admin to move the file
$ownerId = (int)$fileRow['user_id'];
if (!$isAdmin && $currentUser !== $ownerId) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'You do not have permission to move this file']);
    exit();
}

// Validate folder exists
// Validate folder exists and check ownership for non-admins
$stmt = $conn->prepare('SELECT id, created_by FROM folders WHERE id = ?');
$stmt->bind_param('i', $folder_id);
$stmt->execute();
$folderRes = $stmt->get_result();
$folderRow = $folderRes ? $folderRes->fetch_assoc() : null;
$stmt->close();
if (!$folderRow) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Folder not found']);
    exit();
}

// If not admin, ensure target folder belongs to current user
$folderOwner = isset($folderRow['created_by']) ? (int)$folderRow['created_by'] : 0;
if (!$isAdmin && $folderOwner !== $currentUser) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'You do not have permission to move files into this folder']);
    exit();
}

// Create file_folder assignment (or update if exists)
// First, remove file from all other folders
$deleteQuery = 'DELETE FROM file_folder_assignments WHERE file_id = ?';
$stmt = $conn->prepare($deleteQuery);
$stmt->bind_param('i', $file_id);
$stmt->execute();
$stmt->close();

// Then, add file to the new folder
$query = 'INSERT INTO file_folder_assignments (file_id, folder_id, assigned_at) VALUES (?, ?, NOW())';
$stmt = $conn->prepare($query);
$stmt->bind_param('ii', $file_id, $folder_id);

if ($stmt->execute()) {
    http_response_code(200);
    echo json_encode(['success' => true, 'message' => 'File moved to folder successfully']);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to move file: ' . htmlspecialchars($conn->error)]);
}
$stmt->close();
exit();

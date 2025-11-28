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
$currentUserId = (int)($_SESSION['user_id'] ?? 0);
$isAdmin = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');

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

// Add foreign keys separately to avoid constraint errors (suppress warnings if they already exist)
@ $conn->query("ALTER TABLE file_folder_assignments ADD CONSTRAINT fk_ffa_file FOREIGN KEY (file_id) REFERENCES files(id) ON DELETE CASCADE;");
@ $conn->query("ALTER TABLE file_folder_assignments ADD CONSTRAINT fk_ffa_folder FOREIGN KEY (folder_id) REFERENCES folders(id) ON DELETE CASCADE;");

$folderId = (int)($_GET['folder_id'] ?? 0);

if (!$folderId) {
    echo json_encode(['error' => 'Folder ID required']);
    exit();
}

// Validate folder exists and get owner
 $stmt = $conn->prepare('SELECT id, name, created_by FROM folders WHERE id = ?');
if (!$stmt) {
    echo json_encode(['error' => 'Database error: ' . htmlspecialchars($conn->error)]);
    exit();
}

$stmt->bind_param('i', $folderId);
$stmt->execute();
$folderResult = $stmt->get_result();
$folderRow = $folderResult->fetch_assoc();
if (!$folderRow) {
    http_response_code(404);
    echo json_encode(['error' => 'Folder not found']);
    $stmt->close();
    exit();
}
$stmt->close();

// If not admin, ensure folder belongs to current user OR belongs to an admin account
$ownerIsAdmin = false;
if (!$isAdmin) {
    $ownerId = (int)($folderRow['created_by'] ?? 0);
    if ($ownerId) {
        $ownerStmt = $conn->prepare('SELECT role FROM users WHERE id = ? LIMIT 1');
        if ($ownerStmt) {
            $ownerStmt->bind_param('i', $ownerId);
            $ownerStmt->execute();
            $ownerRes = $ownerStmt->get_result();
            $ownerRow = $ownerRes->fetch_assoc();
            $ownerStmt->close();
            if ($ownerRow && isset($ownerRow['role']) && $ownerRow['role'] === 'admin') {
                $ownerIsAdmin = true;
            }
        }
    }
    if (!isset($folderRow['created_by']) || ((int)$folderRow['created_by'] !== $currentUserId && !$ownerIsAdmin)) {
        http_response_code(403);
        echo json_encode(['error' => 'Folder does not belong to you']);
        exit();
    }
}

// Fetch files in this folder. If folder belongs to an admin account, allow viewing (no owner restriction).
if ($isAdmin || $ownerIsAdmin) {
    $query = 'SELECT f.id, f.original_name, f.mime_type, f.created_at, COALESCE(u.name, "Unknown") AS owner_name FROM files f LEFT JOIN users u ON u.id = f.user_id LEFT JOIN file_folder_assignments fa ON fa.file_id = f.id WHERE fa.folder_id = ? AND (f.status IS NULL OR LOWER(f.status) <> "deleted") ORDER BY f.original_name ASC';
    $stmt = $conn->prepare($query);
    if (!$stmt) { echo json_encode(['error' => 'Database error: ' . htmlspecialchars($conn->error)]); exit(); }
    $stmt->bind_param('i', $folderId);
} else {
    $query = 'SELECT f.id, f.original_name, f.mime_type, f.created_at, COALESCE(u.name, "Unknown") AS owner_name FROM files f LEFT JOIN users u ON u.id = f.user_id LEFT JOIN file_folder_assignments fa ON fa.file_id = f.id WHERE fa.folder_id = ? AND f.user_id = ? AND (f.status IS NULL OR LOWER(f.status) <> "deleted") ORDER BY f.original_name ASC';
    $stmt = $conn->prepare($query);
    if (!$stmt) { echo json_encode(['error' => 'Database error: ' . htmlspecialchars($conn->error)]); exit(); }
    $stmt->bind_param('ii', $folderId, $currentUserId);
}

$stmt->execute();
$res = $stmt->get_result();

$files = [];
while ($row = $res->fetch_assoc()) {
    $files[] = $row;
}
$stmt->close();

echo json_encode($files);
?>

<?php
session_start();
if (!isset($_SESSION['email']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

require __DIR__ . '/../../database/config.php';
header('Content-Type: application/json');

$fileId = (int)($_GET['file_id'] ?? 0);
if (!$fileId) {
    echo json_encode(['success' => false, 'message' => 'file_id required', 'assignments' => []]);
    exit();
}

// Ensure table exists (no-op if already created)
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

// Query assignments with folder name
$query = "SELECT fa.id, fa.file_id, fa.folder_id, fa.assigned_at, f.name AS folder_name
          FROM file_folder_assignments fa
          LEFT JOIN folders f ON f.id = fa.folder_id
          WHERE fa.file_id = ?
          ORDER BY fa.assigned_at DESC";

$stmt = $conn->prepare($query);
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'DB prepare error: ' . $conn->error, 'assignments' => []]);
    exit();
}

$stmt->bind_param('i', $fileId);
$stmt->execute();
$res = $stmt->get_result();
$assignments = [];
while ($row = $res->fetch_assoc()) {
    $assignments[] = $row;
}
$stmt->close();

echo json_encode(['success' => true, 'assignments' => $assignments]);
?>
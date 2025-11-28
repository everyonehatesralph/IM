<?php
session_start();
if (!isset($_SESSION['email']) || ($_SESSION['role'] ?? '') !== 'admin') {
    die('{"error":"Admin access required"}');
}

require __DIR__ . '/../../database/config.php';
header('Content-Type: application/json');

// Direct query test - count deleted files
$result = $conn->query("SELECT COUNT(*) as count FROM files WHERE status = 'deleted'");
if ($result) {
    $row = $result->fetch_assoc();
    $deletedCount = $row['count'] ?? 0;
} else {
    $deletedCount = -1;
}

// Check if status column exists
$colRes = $conn->query("SHOW COLUMNS FROM files LIKE 'status'");
$statusExists = $colRes && $colRes->num_rows > 0;

echo json_encode([
    'status_column_exists' => $statusExists,
    'deleted_files_count' => $deletedCount,
    'message' => $statusExists ? ($deletedCount > 0 ? "Found $deletedCount deleted files" : "No deleted files found") : "Status column missing"
]);
?>

<?php
session_start();
if (!isset($_SESSION['email']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['error' => true, 'files' => [], 'folders' => []]);
    exit();
}

require __DIR__ . '/../../database/config.php';
header('Content-Type: application/json');

// Simple, direct query - no schema checking, just get deleted files
$files = [];
$folders = [];

// Query deleted files
$query = "SELECT id, original_name, mime_type, created_at, deleted_at, COALESCE(name, 'Unknown') AS owner_name FROM files f LEFT JOIN users u ON u.id = f.user_id WHERE f.status = 'deleted' ORDER BY f.deleted_at DESC LIMIT 100";
$result = $conn->query($query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $files[] = $row;
    }
}

// Query deleted folders
$query2 = "SELECT id, name, deleted_at FROM folders WHERE status = 'deleted' ORDER BY deleted_at DESC LIMIT 100";
$result2 = $conn->query($query2);
if ($result2) {
    while ($row = $result2->fetch_assoc()) {
        $folders[] = $row;
    }
}

echo json_encode(['files' => $files, 'folders' => $folders, 'error' => false]);
?>

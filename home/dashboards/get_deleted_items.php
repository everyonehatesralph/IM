<?php
session_start();
if (!isset($_SESSION['email']) || !in_array(($_SESSION['role'] ?? ''), ['admin','user'])) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['error' => true, 'files' => [], 'folders' => []]);
    exit();
}

require __DIR__ . '/../../database/config.php';
header('Content-Type: application/json');

$currentUserId = (int)($_SESSION['user_id'] ?? 0);
$isAdmin = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');

// Simple, direct query - get deleted files and folders; restrict to current user when not admin
$files = [];
$folders = [];

// Query deleted files
if ($isAdmin) {
    $query = "SELECT f.id, f.original_name, f.stored_name, f.mime_type, f.created_at, f.deleted_at, f.deleted_by, COALESCE(u.name, 'Unknown') AS owner_name FROM files f LEFT JOIN users u ON u.id = f.user_id WHERE (LOWER(f.status) = 'deleted' OR f.deleted_at IS NOT NULL) ORDER BY COALESCE(f.deleted_at, f.created_at) DESC LIMIT 200";
    $result = $conn->query($query);
} else {
    // show only files owned by current user
    $stmt = $conn->prepare("SELECT f.id, f.original_name, f.stored_name, f.mime_type, f.created_at, f.deleted_at, f.deleted_by, COALESCE(u.name, 'Unknown') AS owner_name FROM files f LEFT JOIN users u ON u.id = f.user_id WHERE (LOWER(f.status) = 'deleted' OR f.deleted_at IS NOT NULL) AND f.user_id = ? ORDER BY COALESCE(f.deleted_at, f.created_at) DESC LIMIT 200");
    if ($stmt) { $stmt->bind_param('i', $currentUserId); $stmt->execute(); $result = $stmt->get_result(); }
    else $result = false;
}
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $files[] = $row;
    }
}

// Query deleted folders
if ($isAdmin) {
    $query2 = "SELECT id, name, deleted_at FROM folders WHERE status = 'deleted' ORDER BY deleted_at DESC LIMIT 100";
    $result2 = $conn->query($query2);
} else {
    // show only folders created by current user
    $stmt2 = $conn->prepare("SELECT id, name, deleted_at FROM folders WHERE status = 'deleted' AND created_by = ? ORDER BY deleted_at DESC LIMIT 100");
    if ($stmt2) { $stmt2->bind_param('i', $currentUserId); $stmt2->execute(); $result2 = $stmt2->get_result(); }
    else $result2 = false;
}
if ($result2) {
    while ($row = $result2->fetch_assoc()) {
        $folders[] = $row;
    }
}

// Provide counts for easier debugging on the client
echo json_encode(['files' => $files, 'folders' => $folders, 'counts' => ['files' => count($files), 'folders' => count($folders)], 'error' => false]);
?>

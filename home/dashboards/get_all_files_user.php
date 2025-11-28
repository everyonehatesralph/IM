<?php
session_start();
if (!isset($_SESSION['email']) || !in_array(($_SESSION['role'] ?? ''), ['admin','user'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

require __DIR__ . '/../../database/config.php';
header('Content-Type: application/json');

$currentUserId = (int)($_SESSION['user_id'] ?? 0);
$isAdmin = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');

// Fetch files - restrict to current user if they are not admin
if ($isAdmin) {
    $query = "SELECT f.id, f.original_name, f.mime_type, f.created_at, COALESCE(u.name, 'Unknown') AS owner_name FROM files f LEFT JOIN users u ON u.id = f.user_id WHERE (f.status IS NULL OR LOWER(f.status) <> 'deleted') ORDER BY f.created_at DESC";
    $stmt = $conn->prepare($query);
} else {
    $query = "SELECT f.id, f.original_name, f.mime_type, f.created_at, COALESCE(u.name, 'Unknown') AS owner_name FROM files f LEFT JOIN users u ON u.id = f.user_id WHERE f.user_id = ? AND (f.status IS NULL OR LOWER(f.status) <> 'deleted') ORDER BY f.created_at DESC";
    $stmt = $conn->prepare($query);
    if ($stmt) {
        $stmt->bind_param('i', $currentUserId);
    }
}

if (!$stmt) {
    http_response_code(500);
    echo json_encode(['error' => 'Database prepare failed', 'details' => $conn->error]);
    exit();
}

if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode(['error' => 'Database execute failed', 'details' => $stmt->error]);
    $stmt->close();
    exit();
}

$res = $stmt->get_result();

$files = [];
while ($row = $res->fetch_assoc()) {
    $files[] = $row;
}
$stmt->close();

echo json_encode($files);
?>

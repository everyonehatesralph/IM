<?php
session_start();
if (!isset($_SESSION['email']) || !in_array(($_SESSION['role'] ?? ''), ['admin','user'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

require __DIR__ . '/../../database/config.php';

$currentUserId = (int)($_SESSION['user_id'] ?? 0);
$isAdmin = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');

// Fetch non-deleted folders. Non-admins can see folders they created and folders created by admin accounts.
if ($isAdmin) {
    $stmt = $conn->prepare("SELECT id, name FROM folders WHERE (status IS NULL OR status != 'deleted') ORDER BY name ASC");
    $stmt->execute();
} else {
    // Join users to allow admin-owned folders to be visible to normal users
    $stmt = $conn->prepare("SELECT f.id, f.name FROM folders f LEFT JOIN users u ON u.id = f.created_by WHERE (f.created_by = ? OR u.role = 'admin') AND (f.status IS NULL OR f.status != 'deleted') ORDER BY f.name ASC");
    $stmt->bind_param('i', $currentUserId);
    $stmt->execute();
}

$res = $stmt->get_result();

$folders = [];
while ($row = $res->fetch_assoc()) {
    $folders[] = $row;
}
$stmt->close();

header('Content-Type: application/json');
echo json_encode($folders);
?>

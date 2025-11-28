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

// Fetch folder tree recursively; when not admin, restrict to folders created by current user
function buildFolderTree($parentId = null, $conn, $isAdmin, $currentUserId) {
    if ($isAdmin) {
        $query = 'SELECT id, name, created_by FROM folders WHERE ' . ($parentId ? 'parent_id = ?' : 'parent_id IS NULL') . ' AND (status IS NULL OR status != "deleted") ORDER BY name ASC';
    } else {
        // Allow non-admins to see folders they created and folders created by admin accounts
        $query = 'SELECT f.id, f.name, f.created_by FROM folders f LEFT JOIN users u ON u.id = f.created_by WHERE ' . ($parentId ? 'f.parent_id = ?' : 'f.parent_id IS NULL') . ' AND (f.created_by = ? OR u.role = "admin") AND (f.status IS NULL OR f.status != "deleted") ORDER BY f.name ASC';
    }

    $stmt = $conn->prepare($query);
    if (!$stmt) {
        return [];
    }

    if ($parentId && $isAdmin) {
        $stmt->bind_param('i', $parentId);
    } elseif ($parentId && !$isAdmin) {
        $stmt->bind_param('ii', $parentId, $currentUserId);
    } elseif (!$parentId && !$isAdmin) {
        $stmt->bind_param('i', $currentUserId);
    }

    $stmt->execute();
    $res = $stmt->get_result();
    $folders = [];
    while ($row = $res->fetch_assoc()) {
        $row['children'] = buildFolderTree($row['id'], $conn, $isAdmin, $currentUserId);
        $folders[] = $row;
    }
    $stmt->close();
    return $folders;
}

$tree = buildFolderTree(null, $conn, $isAdmin, $currentUserId);

echo json_encode($tree);
?>

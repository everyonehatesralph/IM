<?php
session_start();
if (!isset($_SESSION['email']) || !in_array(($_SESSION['role'] ?? ''), ['admin','user'])) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

require __DIR__ . '/../../database/config.php';
header('Content-Type: application/json');

$currentUserId = (int)($_SESSION['user_id'] ?? 0);
$isAdmin = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');

$type = $_POST['type'] ?? '';
$id = (int)($_POST['id'] ?? 0);
if (!$type || !$id) {
    echo json_encode(['success' => false, 'message' => 'Type and id required']);
    exit();
}

if ($type === 'file') {
    // Get stored name to unlink
    $stmt = $conn->prepare('SELECT stored_name FROM files WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();
    if ($row) {
        $stored = $row['stored_name'];
        $uploadsDir = realpath(__DIR__ . '/../../uploads');
        if ($uploadsDir) {
            $path = $uploadsDir . DIRECTORY_SEPARATOR . $stored;
            if (is_file($path)) @unlink($path);
        }
    }
    // Only allow purge if admin or owner of file
    if (!$isAdmin) {
        $check = $conn->prepare('SELECT user_id, stored_name FROM files WHERE id = ? LIMIT 1');
        if ($check) { $check->bind_param('i', $id); $check->execute(); $r = $check->get_result(); $row = $r ? $r->fetch_assoc() : null; $check->close();
            if (!$row || (int)$row['user_id'] !== $currentUserId) { echo json_encode(['success' => false, 'message' => 'Permission denied']); exit(); }
            $stored = $row['stored_name'];
        } else { echo json_encode(['success' => false, 'message' => 'Permission check failed']); exit(); }
    } else {
        // admin: fetch stored name for file cleanup
        $stmt = $conn->prepare('SELECT stored_name FROM files WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res->fetch_assoc();
        $stmt->close();
        $stored = $row['stored_name'] ?? null;
    }

    // Remove DB records
    $stmt = $conn->prepare('DELETE FROM files WHERE id = ?');
    $stmt->bind_param('i', $id);
    $ok = $stmt->execute();
    $stmt->close();
    // file_folder_assignments will cascade if FK exists, otherwise remove
    $conn->query('DELETE FROM file_folder_assignments WHERE file_id = ' . intval($id));
    echo json_encode(['success' => (bool)$ok]);
    exit();
} elseif ($type === 'folder') {
    // remove folder record and keep files (optionally leave assignments)
    // delete assignments
    $conn->query('DELETE FROM file_folder_assignments WHERE folder_id = ' . intval($id));
    // Only allow purge folder if admin or folder owner
    if (!$isAdmin) {
        $check = $conn->prepare('SELECT created_by FROM folders WHERE id = ? LIMIT 1');
        if ($check) { $check->bind_param('i', $id); $check->execute(); $r = $check->get_result(); $row = $r ? $r->fetch_assoc() : null; $check->close();
            if (!$row || (int)$row['created_by'] !== $currentUserId) { echo json_encode(['success' => false, 'message' => 'Permission denied']); exit(); }
        } else { echo json_encode(['success' => false, 'message' => 'Permission check failed']); exit(); }
    }

    $stmt = $conn->prepare('DELETE FROM folders WHERE id = ?');
    $stmt->bind_param('i', $id);
    $ok = $stmt->execute();
    $stmt->close();
    echo json_encode(['success' => (bool)$ok]);
    exit();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid type']);
    exit();
}

?>

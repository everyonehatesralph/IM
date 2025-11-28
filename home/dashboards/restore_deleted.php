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

// Check which soft-delete related columns exist so we build safe UPDATEs
$hasDeletedAtFiles = false;
$hasDeletedByFiles = false;
$hasDeletedAtFolders = false;
$hasDeletedByFolders = false;

$fs = $conn->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'files' AND COLUMN_NAME IN ('deleted_at','deleted_by')");
if ($fs) {
    $fs->execute();
    $r = $fs->get_result();
    while ($c = $r->fetch_assoc()) {
        if ($c['COLUMN_NAME'] === 'deleted_at') $hasDeletedAtFiles = true;
        if ($c['COLUMN_NAME'] === 'deleted_by') $hasDeletedByFiles = true;
    }
    $fs->close();
}

$fo = $conn->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'folders' AND COLUMN_NAME IN ('deleted_at','deleted_by')");
if ($fo) {
    $fo->execute();
    $r = $fo->get_result();
    while ($c = $r->fetch_assoc()) {
        if ($c['COLUMN_NAME'] === 'deleted_at') $hasDeletedAtFolders = true;
        if ($c['COLUMN_NAME'] === 'deleted_by') $hasDeletedByFolders = true;
    }
    $fo->close();
}

if ($type === 'file') {
    if ($hasDeletedAtFiles && $hasDeletedByFiles) {
        $stmt = $conn->prepare('UPDATE files SET status = "available", deleted_at = NULL, deleted_by = NULL WHERE id = ?');
    } else {
        // If deleted_at/deleted_by don't exist, only update status
        $stmt = $conn->prepare('UPDATE files SET status = "available" WHERE id = ?');
    }
    if (!$stmt) { echo json_encode(['success' => false, 'message' => $conn->error]); exit(); }
    // If not admin, ensure the file belongs to the current user
    if (!$isAdmin) {
        $check = $conn->prepare('SELECT user_id FROM files WHERE id = ? LIMIT 1');
        if ($check) { $check->bind_param('i', $id); $check->execute(); $r = $check->get_result(); $row = $r ? $r->fetch_assoc() : null; $check->close();
            if (!$row || (int)$row['user_id'] !== $currentUserId) { echo json_encode(['success' => false, 'message' => 'Permission denied']); exit(); }
        } else { echo json_encode(['success' => false, 'message' => 'Permission check failed']); exit(); }
    }

    $stmt->bind_param('i', $id);
    $ok = $stmt->execute();
    $stmt->close();
    echo json_encode(['success' => (bool)$ok]);
    exit();
} elseif ($type === 'folder') {
    if ($hasDeletedAtFolders && $hasDeletedByFolders) {
        $stmt = $conn->prepare('UPDATE folders SET status = "active", deleted_at = NULL, deleted_by = NULL WHERE id = ?');
    } else {
        $stmt = $conn->prepare('UPDATE folders SET status = "active" WHERE id = ?');
    }
    if (!$stmt) { echo json_encode(['success' => false, 'message' => $conn->error]); exit(); }
    // If not admin, ensure the folder belongs to current user
    if (!$isAdmin) {
        $check = $conn->prepare('SELECT created_by FROM folders WHERE id = ? LIMIT 1');
        if ($check) { $check->bind_param('i', $id); $check->execute(); $r = $check->get_result(); $row = $r ? $r->fetch_assoc() : null; $check->close();
            if (!$row || (int)$row['created_by'] !== $currentUserId) { echo json_encode(['success' => false, 'message' => 'Permission denied']); exit(); }
        } else { echo json_encode(['success' => false, 'message' => 'Permission check failed']); exit(); }
    }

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

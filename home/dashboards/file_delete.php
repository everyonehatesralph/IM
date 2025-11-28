<?php
session_start();
require __DIR__ . '/../../database/config.php';

$currentUser = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
$isAdmin = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');

// Detect AJAX requests so we can return JSON instead of redirecting
$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false);

if ($currentUser <= 0) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Not authenticated']);
        exit();
    }
    header('Location: ../auth/index.php');
    exit();
}

// Determine redirect target depending on role
$redirectTarget = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') ? 'all_files.php' : 'all_files_user.php';

$file_id = (int)($_POST['file_id'] ?? $_GET['file_id'] ?? 0);
if ($file_id <= 0) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid file ID']);
        exit();
    }
    $_SESSION['error'] = 'Invalid file ID.';
    header('Location: ' . $redirectTarget);
    exit();
}

// Fetch file and owner info (also get stored_name for hard-delete fallback)
$stmt = $conn->prepare('SELECT id, user_id, stored_name FROM files WHERE id = ? LIMIT 1');
if (!$stmt) {
    $_SESSION['error'] = 'Database error: ' . htmlspecialchars($conn->error);
    header('Location: all_files.php');
    exit();
}
$stmt->bind_param('i', $file_id);
$stmt->execute();
$res = $stmt->get_result();
$fileRow = $res ? $res->fetch_assoc() : null;
$stmt->close();

if (!$fileRow) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'File not found']);
        exit();
    }
    $_SESSION['error'] = 'File not found.';
    header('Location: ' . $redirectTarget);
    exit();
}

$ownerId = (int)$fileRow['user_id'];
if (!$isAdmin && $currentUser !== $ownerId) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'You do not have permission to delete this file.']);
        exit();
    }
    $_SESSION['error'] = 'You do not have permission to delete this file.';
    header('Location: ' . $redirectTarget);
    exit();
}

// FIRST: Ensure soft-delete columns exist before attempting UPDATE
$colsRes = $conn->query("SHOW COLUMNS FROM files LIKE 'status'");
$hasStatus = $colsRes && $colsRes->num_rows > 0;

if (!$hasStatus) {
    // Add soft-delete columns if missing
    @ $conn->query("ALTER TABLE files ADD COLUMN status VARCHAR(30) NOT NULL DEFAULT 'available'");
    @ $conn->query("ALTER TABLE files ADD COLUMN deleted_at DATETIME NULL");
    @ $conn->query("ALTER TABLE files ADD COLUMN deleted_by INT NULL");
}

// THEN: Try soft-delete with all columns
$deleter = $currentUser;
$updated = false;
if ($upd = $conn->prepare("UPDATE files SET status = 'deleted', deleted_at = NOW(), deleted_by = ? WHERE id = ?")) {
    $upd->bind_param('ii', $deleter, $file_id);
    if ($upd->execute() && $upd->affected_rows > 0) {
        // For AJAX return JSON; for normal flow set session message
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'File moved to Recently Deleted.']);
            $updated = true;
            $upd->close();
            exit();
        } else {
            $_SESSION['success'] = 'File moved to Recently Deleted.';
            $updated = true;
        }
    }
    $upd->close();
}

// Fallback: If still not updated, try just status column
if (!$updated) {
    if ($upd2 = $conn->prepare("UPDATE files SET status = 'deleted' WHERE id = ?")) {
        $upd2->bind_param('i', $file_id);
        if ($upd2->execute() && $upd2->affected_rows > 0) {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => 'File moved to Recently Deleted.']);
                $updated = true;
                $upd2->close();
                exit();
            } else {
                $_SESSION['success'] = 'File moved to Recently Deleted.';
                $updated = true;
            }
        }
        $upd2->close();
    }
}

// Final fallback: If still nothing worked, show error
if (!$updated) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Unable to delete file: soft-delete failed. Please run setup_schema.php or check database permissions.']);
        exit();
    }
    $_SESSION['error'] = 'Unable to delete file: soft-delete failed. Please run setup_schema.php or check database permissions.';
}

// If soft-delete succeeded, set a flag to auto-show Recently Deleted on redirect
if ($updated) {
    $_SESSION['show_recently_deleted'] = true;
}

// Normal (non-AJAX) redirect flow
if (!$isAjax) {
    header('Location: ' . $redirectTarget);
    exit();
}

// If we reach here for AJAX (should have exited earlier), return a safe JSON
header('Content-Type: application/json');
echo json_encode(['success' => (bool)$updated]);
exit();

?>

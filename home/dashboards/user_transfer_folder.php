<?php
session_start();
if (!isset($_SESSION['email']) || ($_SESSION['role'] ?? '') !== 'admin') {
    $_SESSION['error'] = 'Unauthorized access';
    header('Location: all_users.php');
    exit();
}

require __DIR__ . '/../../database/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['user_id'], $_POST['folder_id'])) {
    $_SESSION['error'] = 'Invalid request';
    header('Location: all_users.php');
    exit();
}

$user_id = (int)$_POST['user_id'];
$folder_id = (int)$_POST['folder_id'];

// Validate user exists
$stmt = $conn->prepare('SELECT id FROM users WHERE id = ?');
$stmt->bind_param('i', $user_id);
$stmt->execute();
if (!$stmt->get_result()->fetch_assoc()) {
    $_SESSION['error'] = 'User not found';
    header('Location: all_users.php');
    exit();
}
$stmt->close();

// Validate folder exists
$stmt = $conn->prepare('SELECT id FROM folders WHERE id = ?');
$stmt->bind_param('i', $folder_id);
$stmt->execute();
if (!$stmt->get_result()->fetch_assoc()) {
    $_SESSION['error'] = 'Folder not found';
    header('Location: all_users.php');
    exit();
}
$stmt->close();

// Create user_folder assignment (or update if exists)
$query = 'INSERT INTO user_folder_assignments (user_id, folder_id, assigned_at) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE assigned_at = NOW()';
$stmt = $conn->prepare($query);
$stmt->bind_param('ii', $user_id, $folder_id);

if ($stmt->execute()) {
    $_SESSION['success'] = 'User transferred to folder successfully';
} else {
    $_SESSION['error'] = 'Failed to transfer user: ' . htmlspecialchars($conn->error);
}
$stmt->close();

header('Location: all_users.php');
exit();
?>

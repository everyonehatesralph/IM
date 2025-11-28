<?php
session_start();
if (!isset($_SESSION['email']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../auth/index.php');
    exit();
}
require __DIR__ . '/../../database/config.php';

$user_id = (int)($_POST['user_id'] ?? 0);
$new_role = $_POST['new_role'] ?? '';

if ($user_id <= 0) {
    $_SESSION['error'] = 'Invalid user ID.';
    header('Location: all_users.php');
    exit();
}

if ($new_role !== 'user' && $new_role !== 'admin') {
    $_SESSION['error'] = 'Invalid role.';
    header('Location: all_users.php');
    exit();
}

// Get current user's ID from database using their email
$stmt_current = $conn->prepare('SELECT id FROM users WHERE email = ?');
if ($stmt_current) {
    $stmt_current->bind_param('s', $_SESSION['email']);
    $stmt_current->execute();
    $res = $stmt_current->get_result();
    $current_user = $res->fetch_assoc();
    $stmt_current->close();
    if ($current_user && $user_id == $current_user['id']) {
        $_SESSION['error'] = 'You cannot change your own role.';
        header('Location: all_users.php');
        exit();
    }
}

// Get current user's ID from database using their email
$stmt_current = $conn->prepare('SELECT id FROM users WHERE email = ?');
if ($stmt_current) {
    $stmt_current->bind_param('s', $_SESSION['email']);
    $stmt_current->execute();
    $res = $stmt_current->get_result();
    $current_user = $res->fetch_assoc();
    $stmt_current->close();
    if ($current_user && $user_id == $current_user['id']) {
        $_SESSION['error'] = 'You cannot change your own role.';
        header('Location: all_users.php');
        exit();
    }
}

$stmt = $conn->prepare('UPDATE users SET role = ? WHERE id = ?');
if ($stmt) {
    $stmt->bind_param('si', $new_role, $user_id);
    if ($stmt->execute()) {
        $_SESSION['success'] = 'User role changed to ' . htmlspecialchars($new_role) . '.';
    } else {
        $_SESSION['error'] = 'Database error: ' . htmlspecialchars($conn->error);
    }
    $stmt->close();
} else {
    $_SESSION['error'] = 'Database error: ' . htmlspecialchars($conn->error);
}

header('Location: all_users.php');
exit();
?>

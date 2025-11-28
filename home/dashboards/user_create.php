<?php
session_start();
if (!isset($_SESSION['email']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../auth/index.php');
    exit();
}
require __DIR__ . '/../../database/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role = $_POST['role'] ?? 'user';
    
    if (empty($name) || empty($email) || empty($password)) {
        $_SESSION['error'] = 'All fields are required.';
        header('Location: all_users.php');
        exit();
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = 'Invalid email format.';
        header('Location: all_users.php');
        exit();
    }
    
    if ($role !== 'user' && $role !== 'admin') {
        $role = 'user';
    }
    
    $password_hash = password_hash($password, PASSWORD_BCRYPT);
    
    $stmt = $conn->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
    if ($stmt) {
        $stmt->bind_param('ssss', $name, $email, $password_hash, $role);
        if ($stmt->execute()) {
            $_SESSION['success'] = 'User created successfully.';
        } else {
            if (strpos($conn->error, 'Duplicate') !== false) {
                $_SESSION['error'] = 'Email already exists.';
            } else {
                $_SESSION['error'] = 'Database error: ' . htmlspecialchars($conn->error);
            }
        }
        $stmt->close();
    } else {
        $_SESSION['error'] = 'Database error: ' . htmlspecialchars($conn->error);
    }
    
    header('Location: all_users.php');
    exit();
}
?>

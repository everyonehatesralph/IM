<?php

session_start();
require __DIR__ . '/../database/config.php';

// Helper: redirect back to login form
function redirect_to_form($form = 'login') {
    $_SESSION['active_form'] = $form;
    header('Location: index.php');
    exit();
}

if (isset($_POST['register'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password_plain = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';

    if ($name === '' || $email === '' || $password_plain === '' || $role === '') {
        $_SESSION['register_error'] = 'Please fill all fields.';
        redirect_to_form('register');
    }

    // Auto-create users table if missing
    $createTableSQL = "CREATE TABLE IF NOT EXISTS users (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      name VARCHAR(191) NOT NULL,
      email VARCHAR(191) NOT NULL UNIQUE,
      password_hash VARCHAR(255) NOT NULL,
      role ENUM('user','admin') NOT NULL DEFAULT 'user',
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      last_login DATETIME DEFAULT NULL,
      status TINYINT(1) DEFAULT 1,
      INDEX (role),
      INDEX (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    
    if (!$conn->query($createTableSQL)) {
        $_SESSION['register_error'] = 'Database error: ' . $conn->error;
        redirect_to_form('register');
    }

    $password = password_hash($password_plain, PASSWORD_DEFAULT);

    // Check email using prepared statement
    $stmt = $conn->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $_SESSION['register_error'] = 'Email already registered!';
        $stmt->close();
        redirect_to_form('register');
    }
    $stmt->close();

    // Insert new user (prepared) - use password_hash column
    $ins = $conn->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
    if (!$ins) {
        $_SESSION['register_error'] = 'Registration failed: DB prepare error - ' . $conn->error;
        redirect_to_form('register');
    }
    $ins->bind_param('ssss', $name, $email, $password, $role);
    if (!$ins->execute()) {
        $_SESSION['register_error'] = 'Registration failed: ' . $ins->error;
        $ins->close();
        redirect_to_form('register');
    }
    $ins->close();

    $_SESSION['register_success'] = 'Registration successful. Please login.';
    redirect_to_form('login');

}

if (isset($_POST['login'])) {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $_SESSION['login_error'] = 'Please enter email and password.';
        redirect_to_form('login');
    }

    $stmt = $conn->prepare('SELECT id, name, email, password_hash, role FROM users WHERE email = ?');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $res->num_rows > 0) {
        $user = $res->fetch_assoc();
        if (password_verify($password, $user['password_hash'])) {
            // login OK
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] === 'admin') {
                header('Location: ../home/dashboards/admin_dashboard.php');
            } else {
                // Redirect regular users directly to the All Files dashboard
                header('Location: ../home/dashboards/all_files.php');
            }
            $stmt->close();
            exit();
        }
    }
    $stmt->close();

    $_SESSION['login_error'] = 'Invalid email or password!';
    redirect_to_form('login');

}

?>
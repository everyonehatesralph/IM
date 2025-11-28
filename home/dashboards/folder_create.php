<?php
session_start();
if (!isset($_SESSION['email']) || !in_array(($_SESSION['role'] ?? ''), ['admin','user'])) {
    header('Location: ../auth/index.php');
    exit();
}
require __DIR__ . '/../../database/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $folder_name = trim($_POST['folder_name'] ?? '');
    
    if (empty($folder_name)) {
        $_SESSION['error'] = 'Folder name is required.';
        header('Location: all_files.php');
        exit();
    }
    
    if (strlen($folder_name) > 191) {
        $_SESSION['error'] = 'Folder name is too long.';
        header('Location: all_files.php');
        exit();
    }
    
    $createFoldersTable = "CREATE TABLE IF NOT EXISTS folders (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(191) NOT NULL,
        parent_id INT UNSIGNED DEFAULT NULL,
        created_by INT UNSIGNED NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (parent_id) REFERENCES folders(id) ON DELETE CASCADE,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
        INDEX (parent_id),
        INDEX (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    
    if (!$conn->query($createFoldersTable)) {
        $_SESSION['error'] = 'Database error: ' . htmlspecialchars($conn->error);
        header('Location: all_files.php');
        exit();
    }
    
    // Use current user as folder owner (admin or regular user)
    $creator_id = (int)($_SESSION['user_id'] ?? 0);
    $stmt = $conn->prepare('INSERT INTO folders (name, created_by) VALUES (?, ?)');
    if ($stmt) {
        $stmt->bind_param('si', $folder_name, $creator_id);
        if ($stmt->execute()) {
            $_SESSION['success'] = 'Folder "' . htmlspecialchars($folder_name) . '" created successfully.';
        } else {
            $_SESSION['error'] = 'Database error: ' . htmlspecialchars($conn->error);
        }
        $stmt->close();
    } else {
        $_SESSION['error'] = 'Database error: ' . htmlspecialchars($conn->error);
    }
    
    header('Location: all_files.php');
    exit();
}
?>

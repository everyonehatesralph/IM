<?php
session_start();
if (!isset($_SESSION['email']) || ($_SESSION['role'] ?? '') !== 'admin') {
    die('Admin access required. Please log in first.');
}

require __DIR__ . '/../../database/config.php';

echo '<h2>Auto-Fix: Soft-Delete Schema Setup</h2>';
echo '<hr>';

// 1. Check if status column exists on files table
echo '<h3>1. Checking files.status column...</h3>';
$result = $conn->query("SHOW COLUMNS FROM files LIKE 'status'");
if ($result && $result->num_rows > 0) {
    echo '<p style="color:green">✓ files.status already exists</p>';
} else {
    echo '<p style="color:orange">✗ files.status missing, adding...</p>';
    if ($conn->query("ALTER TABLE files ADD COLUMN status VARCHAR(30) NOT NULL DEFAULT 'available'")) {
        echo '<p style="color:green">✓ Added files.status</p>';
    } else {
        echo '<p style="color:red">✗ Failed: ' . htmlspecialchars($conn->error) . '</p>';
        die('Cannot add status column. DB permissions issue?');
    }
}

// 2. Check if deleted_at column exists
echo '<h3>2. Checking files.deleted_at column...</h3>';
$result = $conn->query("SHOW COLUMNS FROM files LIKE 'deleted_at'");
if ($result && $result->num_rows > 0) {
    echo '<p style="color:green">✓ files.deleted_at already exists</p>';
} else {
    echo '<p style="color:orange">✗ files.deleted_at missing, adding...</p>';
    if ($conn->query("ALTER TABLE files ADD COLUMN deleted_at DATETIME NULL")) {
        echo '<p style="color:green">✓ Added files.deleted_at</p>';
    } else {
        echo '<p style="color:red">✗ Failed: ' . htmlspecialchars($conn->error) . '</p>';
    }
}

// 3. Check if deleted_by column exists
echo '<h3>3. Checking files.deleted_by column...</h3>';
$result = $conn->query("SHOW COLUMNS FROM files LIKE 'deleted_by'");
if ($result && $result->num_rows > 0) {
    echo '<p style="color:green">✓ files.deleted_by already exists</p>';
} else {
    echo '<p style="color:orange">✗ files.deleted_by missing, adding...</p>';
    if ($conn->query("ALTER TABLE files ADD COLUMN deleted_by INT NULL")) {
        echo '<p style="color:green">✓ Added files.deleted_by</p>';
    } else {
        echo '<p style="color:red">✗ Failed: ' . htmlspecialchars($conn->error) . '</p>';
    }
}

// 4. Check folders table
echo '<h3>4. Checking folders table columns...</h3>';
$result = $conn->query("SHOW COLUMNS FROM folders LIKE 'status'");
if ($result && $result->num_rows > 0) {
    echo '<p style="color:green">✓ folders.status already exists</p>';
} else {
    echo '<p style="color:orange">✗ folders.status missing, adding...</p>';
    if ($conn->query("ALTER TABLE folders ADD COLUMN status VARCHAR(30) NOT NULL DEFAULT 'active'")) {
        echo '<p style="color:green">✓ Added folders.status</p>';
    } else {
        echo '<p style="color:red">✗ Failed: ' . htmlspecialchars($conn->error) . '</p>';
    }
}

$result = $conn->query("SHOW COLUMNS FROM folders LIKE 'deleted_at'");
if ($result && $result->num_rows > 0) {
    echo '<p style="color:green">✓ folders.deleted_at already exists</p>';
} else {
    echo '<p style="color:orange">✗ folders.deleted_at missing, adding...</p>';
    if ($conn->query("ALTER TABLE folders ADD COLUMN deleted_at DATETIME NULL")) {
        echo '<p style="color:green">✓ Added folders.deleted_at</p>';
    } else {
        echo '<p style="color:red">✗ Failed: ' . htmlspecialchars($conn->error) . '</p>';
    }
}

$result = $conn->query("SHOW COLUMNS FROM folders LIKE 'deleted_by'");
if ($result && $result->num_rows > 0) {
    echo '<p style="color:green">✓ folders.deleted_by already exists</p>';
} else {
    echo '<p style="color:orange">✗ folders.deleted_by missing, adding...</p>';
    if ($conn->query("ALTER TABLE folders ADD COLUMN deleted_by INT NULL")) {
        echo '<p style="color:green">✓ Added folders.deleted_by</p>';
    } else {
        echo '<p style="color:red">✗ Failed: ' . htmlspecialchars($conn->error) . '</p>';
    }
}

// 5. Check file_folder_assignments table
echo '<h3>5. Checking file_folder_assignments table...</h3>';
$result = $conn->query("SHOW TABLES LIKE 'file_folder_assignments'");
if ($result && $result->num_rows > 0) {
    echo '<p style="color:green">✓ file_folder_assignments exists</p>';
} else {
    echo '<p style="color:orange">✗ file_folder_assignments missing, creating...</p>';
    $createTable = "CREATE TABLE IF NOT EXISTS file_folder_assignments (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        file_id INT UNSIGNED NOT NULL,
        folder_id INT UNSIGNED NOT NULL,
        assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_file_folder (file_id, folder_id),
        INDEX (folder_id),
        INDEX (assigned_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    if ($conn->query($createTable)) {
        echo '<p style="color:green">✓ Created file_folder_assignments</p>';
    } else {
        echo '<p style="color:red">✗ Failed: ' . htmlspecialchars($conn->error) . '</p>';
    }
}

// 6. Summary
echo '<hr>';
echo '<h3 style="color:green">✓ Schema setup complete!</h3>';
echo '<p><a href="all_files.php" style="padding:10px 20px;background:green;color:white;text-decoration:none;border-radius:5px;"><strong>Go to All Files</strong></a></p>';
?>

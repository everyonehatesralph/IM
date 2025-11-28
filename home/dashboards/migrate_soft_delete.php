<?php
/**
 * Database migration script for soft-delete support
 */

session_start();
if (!isset($_SESSION['email']) || ($_SESSION['role'] ?? '') !== 'admin') {
    die('Unauthorized - admin access required');
}

require __DIR__ . '/../../database/config.php';
header('Content-Type: text/html; charset=utf-8');

echo '<h2>Database Migration for Soft-Delete Support</h2>';

$changes = [];
$errors = [];

// 1. Add status to files
$result = $conn->query("SHOW COLUMNS FROM files LIKE 'status'");
if ($result && $result->num_rows === 0) {
    if ($conn->query("ALTER TABLE files ADD COLUMN status VARCHAR(30) NOT NULL DEFAULT 'available'")) {
        echo '<p style="color:green">✓ Added files.status</p>';
        $changes[] = 'files.status';
    } else {
        echo '<p style="color:red">✗ files.status error: ' . htmlspecialchars($conn->error) . '</p>';
        $errors[] = $conn->error;
    }
} else {
    echo '<p>files.status exists</p>';
}



// 2. Add deleted_at to files
$result = $conn->query("SHOW COLUMNS FROM files LIKE 'deleted_at'");
if ($result && $result->num_rows === 0) {
    if ($conn->query("ALTER TABLE files ADD COLUMN deleted_at DATETIME NULL")) {
        echo '<p style="color:green">✓ Added files.deleted_at</p>';
        $changes[] = 'files.deleted_at';
    } else {
        echo '<p style="color:red">✗ files.deleted_at error: ' . htmlspecialchars($conn->error) . '</p>';
        $errors[] = $conn->error;
    }
} else {
    echo '<p>files.deleted_at exists</p>';
}

// 3. Add deleted_by to files
$result = $conn->query("SHOW COLUMNS FROM files LIKE 'deleted_by'");
if ($result && $result->num_rows === 0) {
    if ($conn->query("ALTER TABLE files ADD COLUMN deleted_by INT NULL")) {
        echo '<p style="color:green">✓ Added files.deleted_by</p>';
        $changes[] = 'files.deleted_by';
    } else {
        echo '<p style="color:red">✗ files.deleted_by error: ' . htmlspecialchars($conn->error) . '</p>';
        $errors[] = $conn->error;
    }
} else {
    echo '<p>files.deleted_by exists</p>';
}

// 4. Add status to folders
$result = $conn->query("SHOW COLUMNS FROM folders LIKE 'status'");
if ($result && $result->num_rows === 0) {
    if ($conn->query("ALTER TABLE folders ADD COLUMN status VARCHAR(30) NOT NULL DEFAULT 'active'")) {
        echo '<p style="color:green">✓ Added folders.status</p>';
        $changes[] = 'folders.status';
    } else {
        echo '<p style="color:red">✗ folders.status error: ' . htmlspecialchars($conn->error) . '</p>';
        $errors[] = $conn->error;
    }
} else {
    echo '<p>folders.status exists</p>';
}

// 5. Add deleted_at to folders
$result = $conn->query("SHOW COLUMNS FROM folders LIKE 'deleted_at'");
if ($result && $result->num_rows === 0) {
    if ($conn->query("ALTER TABLE folders ADD COLUMN deleted_at DATETIME NULL")) {
        echo '<p style="color:green">✓ Added folders.deleted_at</p>';
        $changes[] = 'folders.deleted_at';
    } else {
        echo '<p style="color:red">✗ folders.deleted_at error: ' . htmlspecialchars($conn->error) . '</p>';
        $errors[] = $conn->error;
    }
} else {
    echo '<p>folders.deleted_at exists</p>';
}

// 6. Add deleted_by to folders
$result = $conn->query("SHOW COLUMNS FROM folders LIKE 'deleted_by'");
if ($result && $result->num_rows === 0) {
    if ($conn->query("ALTER TABLE folders ADD COLUMN deleted_by INT NULL")) {
        echo '<p style="color:green">✓ Added folders.deleted_by</p>';
        $changes[] = 'folders.deleted_by';
    } else {
        echo '<p style="color:red">✗ folders.deleted_by error: ' . htmlspecialchars($conn->error) . '</p>';
        $errors[] = $conn->error;
    }
} else {
    echo '<p>folders.deleted_by exists</p>';
}

echo '<hr>';
if (count($errors) === 0) {
    echo '<h3 style="color:green">✓ Migration completed successfully</h3>';
    echo '<p><a href="all_files.php">Back to All Files</a></p>';
} else {
    echo '<h3 style="color:red">✗ Migration encountered errors</h3>';
    echo '<p><a href="javascript:history.back()">Back</a></p>';
}

$conn->close();
?>

<?php
session_start();
if (!isset($_SESSION['email']) || ($_SESSION['role'] ?? '') !== 'admin') {
    die('Unauthorized');
}

require __DIR__ . '/../../database/config.php';
header('Content-Type: text/plain');

// Check if columns exist in 'files' table
$stmt = $conn->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = 'files' AND TABLE_SCHEMA = DATABASE() AND COLUMN_NAME IN ('status', 'deleted_at', 'deleted_by')");
if ($stmt) {
    $stmt->execute();
    $res = $stmt->get_result();
    echo "=== FILES TABLE COLUMNS ===\n";
    while ($row = $res->fetch_assoc()) {
        echo "- " . $row['COLUMN_NAME'] . "\n";
    }
    if ($res->num_rows === 0) {
        echo "(No soft-delete columns found)\n";
    }
    $stmt->close();
}

echo "\n=== FILES TABLE SCHEMA ===\n";
$result = $conn->query("DESCRIBE files");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        echo $row['Field'] . " (" . $row['Type'] . ") " . ($row['Null'] === 'YES' ? 'NULL' : 'NOT NULL') . "\n";
    }
}

// Check if columns exist in 'folders' table
echo "\n=== FOLDERS TABLE SCHEMA ===\n";
$result = $conn->query("DESCRIBE folders");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        echo $row['Field'] . " (" . $row['Type'] . ") " . ($row['Null'] === 'YES' ? 'NULL' : 'NOT NULL') . "\n";
    }
}

// Try to query deleted files
echo "\n=== DELETED FILES COUNT ===\n";
$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM files WHERE status = 'deleted'");
if ($stmt) {
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    echo "Deleted files: " . $row['cnt'] . "\n";
    $stmt->close();
} else {
    echo "Query failed: " . $conn->error . "\n";
}

echo "\n=== DELETED FOLDERS COUNT ===\n";
$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM folders WHERE status = 'deleted'");
if ($stmt) {
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    echo "Deleted folders: " . $row['cnt'] . "\n";
    $stmt->close();
} else {
    echo "Query failed: " . $conn->error . "\n";
}
?>

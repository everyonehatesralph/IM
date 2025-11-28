<?php
session_start();
if (!isset($_SESSION['email']) || ($_SESSION['role'] ?? '') !== 'admin') {
    die('Admin access required');
}

require __DIR__ . '/../../database/config.php';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Debug: Schema & Soft-Delete Status</title>
    <style>
        body { font-family: monospace; margin: 20px; }
        .box { border: 1px solid #ccc; padding: 10px; margin: 10px 0; }
        .ok { color: green; }
        .error { color: red; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
    </style>
</head>
<body>
    <h1>Schema & Soft-Delete Debug</h1>
    
    <?php
    // 1. Check if soft-delete columns exist
    echo '<div class="box">';
    echo '<h3>Files Table Columns</h3>';
    $colsRes = $conn->query("SHOW COLUMNS FROM files");
    if ($colsRes) {
        echo '<table><tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th></tr>';
        while ($col = $colsRes->fetch_assoc()) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($col['Field']) . '</td>';
            echo '<td>' . htmlspecialchars($col['Type']) . '</td>';
            echo '<td>' . htmlspecialchars($col['Null']) . '</td>';
            echo '<td>' . htmlspecialchars($col['Key']) . '</td>';
            echo '</tr>';
        }
        echo '</table>';
    } else {
        echo '<p class="error">Error querying columns: ' . htmlspecialchars($conn->error) . '</p>';
    }
    echo '</div>';

    // 2. Check for deleted files (status = 'deleted')
    echo '<div class="box">';
    echo '<h3>Recently Deleted Files (status = "deleted")</h3>';
    $deletedRes = $conn->query("SELECT id, original_name, status, deleted_at, deleted_by FROM files WHERE status = 'deleted' ORDER BY deleted_at DESC LIMIT 10");
    if ($deletedRes) {
        if ($deletedRes->num_rows === 0) {
            echo '<p class="error">No deleted files found</p>';
        } else {
            echo '<table><tr><th>ID</th><th>Name</th><th>Status</th><th>Deleted At</th><th>Deleted By</th></tr>';
            while ($row = $deletedRes->fetch_assoc()) {
                echo '<tr>';
                echo '<td>' . htmlspecialchars($row['id']) . '</td>';
                echo '<td>' . htmlspecialchars($row['original_name']) . '</td>';
                echo '<td>' . htmlspecialchars($row['status']) . '</td>';
                echo '<td>' . htmlspecialchars($row['deleted_at'] ?? 'NULL') . '</td>';
                echo '<td>' . htmlspecialchars($row['deleted_by'] ?? 'NULL') . '</td>';
                echo '</tr>';
            }
            echo '</table>';
        }
    } else {
        echo '<p class="error">Error querying deleted files: ' . htmlspecialchars($conn->error) . '</p>';
    }
    echo '</div>';

    // 3. Show all files (active)
    echo '<div class="box">';
    echo '<h3>Active Files (status IS NULL or status != "deleted")</h3>';
    $activeRes = $conn->query("SELECT id, original_name, status FROM files WHERE status IS NULL OR status != 'deleted' ORDER BY created_at DESC LIMIT 10");
    if ($activeRes) {
        if ($activeRes->num_rows === 0) {
            echo '<p>No active files found</p>';
        } else {
            echo '<table><tr><th>ID</th><th>Name</th><th>Status</th></tr>';
            while ($row = $activeRes->fetch_assoc()) {
                echo '<tr>';
                echo '<td>' . htmlspecialchars($row['id']) . '</td>';
                echo '<td>' . htmlspecialchars($row['original_name']) . '</td>';
                echo '<td>' . htmlspecialchars($row['status'] ?? 'NULL') . '</td>';
                echo '</tr>';
            }
            echo '</table>';
        }
    } else {
        echo '<p class="error">Error querying active files: ' . htmlspecialchars($conn->error) . '</p>';
    }
    echo '</div>';

    // 4. Try to run migration if columns missing
    echo '<div class="box">';
    echo '<h3>Migration Status</h3>';
    $statusColRes = $conn->query("SHOW COLUMNS FROM files LIKE 'status'");
    $deletedAtColRes = $conn->query("SHOW COLUMNS FROM files LIKE 'deleted_at'");
    $deletedByColRes = $conn->query("SHOW COLUMNS FROM files LIKE 'deleted_by'");
    
    $hasStatus = $statusColRes && $statusColRes->num_rows > 0;
    $hasDeletedAt = $deletedAtColRes && $deletedAtColRes->num_rows > 0;
    $hasDeletedBy = $deletedByColRes && $deletedByColRes->num_rows > 0;
    
    echo '<p>files.status: <span class="' . ($hasStatus ? 'ok' : 'error') . '">' . ($hasStatus ? '✓ EXISTS' : '✗ MISSING') . '</span></p>';
    echo '<p>files.deleted_at: <span class="' . ($hasDeletedAt ? 'ok' : 'error') . '">' . ($hasDeletedAt ? '✓ EXISTS' : '✗ MISSING') . '</span></p>';
    echo '<p>files.deleted_by: <span class="' . ($hasDeletedBy ? 'ok' : 'error') . '">' . ($hasDeletedBy ? '✓ EXISTS' : '✗ MISSING') . '</span></p>';
    
    if (!$hasStatus || !$hasDeletedAt || !$hasDeletedBy) {
        echo '<p><a href="migrate_soft_delete.php"><strong>Run Migration</strong></a></p>';
    }
    echo '</div>';

    // 5. Test get_deleted_items.php endpoint
    echo '<div class="box">';
    echo '<h3>get_deleted_items.php Response (as JSON)</h3>';
    ob_start();
    include 'get_deleted_items.php';
    $response = ob_get_clean();
    echo '<pre>' . htmlspecialchars($response) . '</pre>';
    echo '</div>';
    ?>
    
    <div class="box">
        <p><a href="all_files.php">Back to All Files</a></p>
    </div>
</body>
</html>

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
    <title>Debug Deleted Files</title>
    <style>
        body { font-family: monospace; margin: 20px; background: #f5f5f5; }
        .box { border: 1px solid #ccc; padding: 15px; margin: 15px 0; background: white; }
        .ok { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
        table { border-collapse: collapse; width: 100%; margin: 10px 0; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background: #f0f0f0; }
    </style>
</head>
<body>
    <h1>🔍 Debug: Deleted Files Inspection</h1>
    
    <?php
    // 1. Check columns exist
    echo '<div class="box"><h3>Column Status</h3>';
    $cols = ['status', 'deleted_at', 'deleted_by'];
    foreach ($cols as $col) {
        $res = $conn->query("SHOW COLUMNS FROM files LIKE '$col'");
        $exists = $res && $res->num_rows > 0;
        echo "<p>" . ($exists ? '<span class="ok">✓</span>' : '<span class="error">✗</span>') . " files.$col: " . ($exists ? 'EXISTS' : 'MISSING') . "</p>";
    }
    echo '</div>';

    // 2. Show ALL files with their status
    echo '<div class="box"><h3>All Files in Database</h3>';
    $allRes = $conn->query("SELECT id, original_name, status, deleted_at, deleted_by FROM files ORDER BY id DESC");
    if ($allRes && $allRes->num_rows > 0) {
        echo '<table><tr><th>ID</th><th>Name</th><th>Status</th><th>Deleted At</th><th>Deleted By</th></tr>';
        while ($row = $allRes->fetch_assoc()) {
            echo '<tr>';
            echo '<td>' . $row['id'] . '</td>';
            echo '<td>' . htmlspecialchars($row['original_name']) . '</td>';
            echo '<td><span style="' . ($row['status'] === 'deleted' ? 'color:red;font-weight:bold' : '') . '">' . ($row['status'] ?? 'NULL') . '</span></td>';
            echo '<td>' . ($row['deleted_at'] ?? 'NULL') . '</td>';
            echo '<td>' . ($row['deleted_by'] ?? 'NULL') . '</td>';
            echo '</tr>';
        }
        echo '</table>';
    } else {
        echo '<p>No files found in database</p>';
    }
    echo '</div>';

    // 3. Direct query for deleted files (what get_deleted_items.php should find)
    echo '<div class="box"><h3>Query: Files WHERE status = "deleted"</h3>';
    $delRes = $conn->query("SELECT id, original_name, status, deleted_at FROM files WHERE status = 'deleted'");
    echo '<p>Result: ' . ($delRes ? $delRes->num_rows . ' files' : 'Query failed: ' . $conn->error) . '</p>';
    if ($delRes && $delRes->num_rows > 0) {
        echo '<table><tr><th>ID</th><th>Name</th><th>Status</th><th>Deleted At</th></tr>';
        while ($row = $delRes->fetch_assoc()) {
            echo '<tr><td>' . $row['id'] . '</td><td>' . htmlspecialchars($row['original_name']) . '</td><td>' . $row['status'] . '</td><td>' . $row['deleted_at'] . '</td></tr>';
        }
        echo '</table>';
    }
    echo '</div>';

    // 4. Test get_deleted_items.php endpoint directly via cURL/HTTP
    echo '<div class="box"><h3>Test: get_deleted_items.php Response</h3>';
    echo '<p>Making HTTP request to get_deleted_items.php...</p>';
    
    // Use file_get_contents to fetch the endpoint
    $url = (isset($_SERVER['HTTPS']) ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/get_deleted_items.php';
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => 'Cookie: PHPSESSID=' . session_id() . "\r\n"
        ]
    ]);
    
    $response = @file_get_contents($url, false, $context);
    if ($response === false) {
        echo '<p style="color:red">✗ Failed to fetch endpoint</p>';
    } else {
        echo '<pre style="background:#f9f9f9;padding:10px;border:1px solid #ccc;overflow-x:auto;max-height:300px;">' . htmlspecialchars($response) . '</pre>';
        $decoded = json_decode($response, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            echo '<p><span class="ok">✓ Valid JSON</span></p>';
            echo '<p>Files in response: ' . count($decoded['files'] ?? []) . '</p>';
            echo '<p>Folders in response: ' . count($decoded['folders'] ?? []) . '</p>';
            if (!empty($decoded['error'])) {
                echo '<p style="color:red">Error: ' . htmlspecialchars($decoded['message'] ?? $decoded['error']) . '</p>';
            }
        } else {
            echo '<p><span class="error">✗ Invalid JSON: ' . json_last_error_msg() . '</span></p>';
        }
    }
    echo '</div>';

    // 5. Check user_id from session
    echo '<div class="box"><h3>Session Info</h3>';
    echo '<p>User ID: ' . ($_SESSION['user_id'] ?? 'NOT SET') . '</p>';
    echo '<p>Email: ' . ($_SESSION['email'] ?? 'NOT SET') . '</p>';
    echo '<p>Role: ' . ($_SESSION['role'] ?? 'NOT SET') . '</p>';
    echo '</div>';

    echo '<div class="box"><p><a href="all_files.php" style="padding:8px 16px;background:green;color:white;text-decoration:none;border-radius:4px;">Back to All Files</a></p></div>';
    ?>
</body>
</html>

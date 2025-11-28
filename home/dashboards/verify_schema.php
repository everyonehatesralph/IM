<?php
session_start();
if (!isset($_SESSION['email']) || ($_SESSION['role'] ?? '') !== 'admin') {
    die('Admin access required. Please log in first.');
}

require __DIR__ . '/../../database/config.php';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Quick Schema Check</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .box { background: white; border: 1px solid #ddd; padding: 15px; margin: 15px 0; border-radius: 5px; }
        .ok { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
        .info { color: #0066cc; }
        h2 { color: #333; }
        pre { background: #f0f0f0; padding: 10px; border-radius: 3px; overflow-x: auto; }
    </style>
</head>
<body>
    <h1>Schema & Deleted Files Verification</h1>
    
    <div class="box">
        <h2>1. Database Connection</h2>
        <?php
        if ($conn && $conn->connect_error === null) {
            echo '<p><span class="ok">✓ Connected to: ' . htmlspecialchars($conn->server_info) . '</span></p>';
        } else {
            echo '<p><span class="error">✗ Connection failed</span></p>';
        }
        ?>
    </div>

    <div class="box">
        <h2>2. Soft-Delete Columns on files table</h2>
        <?php
        $columns = ['status', 'deleted_at', 'deleted_by'];
        foreach ($columns as $col) {
            $result = $conn->query("SHOW COLUMNS FROM files WHERE Field = '$col'");
            $exists = $result && $result->num_rows > 0;
            echo '<p>' . ($exists ? '<span class="ok">✓</span>' : '<span class="error">✗</span>') . " files.$col: " . ($exists ? 'EXISTS' : 'MISSING') . '</p>';
        }
        ?>
    </div>

    <div class="box">
        <h2>3. Count of Deleted Files</h2>
        <?php
        $result = $conn->query("SELECT COUNT(*) as cnt FROM files WHERE status = 'deleted'");
        if ($result) {
            $row = $result->fetch_assoc();
            $count = $row['cnt'];
            echo '<p><span class="info">Deleted files in DB: ' . $count . '</span></p>';
            
            if ($count > 0) {
                echo '<p style="margin-top:10px;"><strong>Sample deleted files:</strong></p>';
                $res2 = $conn->query("SELECT id, original_name, deleted_at FROM files WHERE status = 'deleted' ORDER BY deleted_at DESC LIMIT 5");
                echo '<pre>';
                while ($f = $res2->fetch_assoc()) {
                    echo "ID: " . $f['id'] . " | Name: " . htmlspecialchars($f['original_name']) . " | Deleted: " . $f['deleted_at'] . "\n";
                }
                echo '</pre>';
            }
        }
        ?>
    </div>

    <div class="box">
        <h2>4. Test API Endpoint (via HTTP)</h2>
        <?php
        // Don't include the file - just make a note
        echo '<p><span class="info">ℹ To test the endpoint, visit:</span></p>';
        echo '<p><code>http://localhost/Login_Signup/home/dashboards/get_deleted_items.php</code></p>';
        echo '<p>or use the button below:</p>';
        echo '<p><button onclick="testEndpoint()" style="padding:10px 20px;background:#0066cc;color:white;border:none;border-radius:5px;cursor:pointer;">Test Endpoint (AJAX)</button></p>';
        echo '<div id="endpoint-result" style="margin-top:10px;"></div>';
        ?>
        <script>
            function testEndpoint() {
                document.getElementById('endpoint-result').innerHTML = '<p><span class="info">Loading...</span></p>';
                fetch('get_deleted_items.php')
                    .then(r => r.json())
                    .then(data => {
                        const count = (data.files || []).length;
                        const html = '<p><span class="' + (count > 0 ? 'ok' : 'error') + '">' + (count > 0 ? '✓' : '✗') + ' Files in response: ' + count + '</span></p>';
                        document.getElementById('endpoint-result').innerHTML = html;
                    })
                    .catch(err => {
                        document.getElementById('endpoint-result').innerHTML = '<p><span class="error">✗ Error: ' + err.message + '</span></p>';
                    });
            }
        </script>
    </div>

    <div class="box">
        <p><a href="all_files.php" style="padding:10px 20px;background:#0066cc;color:white;text-decoration:none;border-radius:5px;display:inline-block;">Back to All Files</a></p>
    </div>
</body>
</html>

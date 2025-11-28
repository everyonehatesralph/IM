<?php
// Ultra-fast endpoint test - no session checking, minimal overhead
require __DIR__ . '/../../database/config.php';
header('Content-Type: application/json');

// Direct count query only
$result = $conn->query("SELECT COUNT(*) as deleted_count, (SELECT COUNT(*) FROM files) as total_count FROM files WHERE status = 'deleted'");
if ($result) {
    $row = $result->fetch_assoc();
    echo json_encode([
        'status' => 'ok',
        'deleted_files' => $row['deleted_count'],
        'total_files' => $row['total_count']
    ]);
} else {
    echo json_encode([
        'status' => 'error',
        'message' => $conn->error
    ]);
}
?>

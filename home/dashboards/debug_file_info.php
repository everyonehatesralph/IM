<?php
// Debug endpoint to verify which files the server is serving and their modification times.
// Local debugging only. Do not deploy this publicly.
header('Content-Type: application/json; charset=utf-8');
$base = __DIR__ . DIRECTORY_SEPARATOR;
$files = [
    'all_files_user' => $base . 'all_files_user.php',
    'user_dashboard_sidebar' => $base . 'user_dashboard_sidebar.php',
    'upload_file_user' => $base . 'upload_file_user.php',
    'get_all_files_user' => $base . 'get_all_files_user.php',
    'get_files_by_folder_user' => $base . 'get_files_by_folder_user.php',
    'upload_handler' => $base . 'upload.php'
];
$out = [];
foreach ($files as $key => $path) {
    if (file_exists($path)) {
        $out[$key] = [
            'path' => str_replace('\\', '/', $path),
            'exists' => true,
            'modified' => date('c', filemtime($path)),
            'size_bytes' => filesize($path)
        ];
    } else {
        $out[$key] = ['path' => str_replace('\\', '/', $path), 'exists' => false];
    }
}

// Also include PHP's realpath of the current script to ensure include resolution
$out['_server'] = [
    'script_filename' => str_replace('\\', '/', realpath(__FILE__)),
    'document_root' => isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])) : null,
    'request_uri' => $_SERVER['REQUEST_URI'] ?? null
];

echo json_encode($out, JSON_PRETTY_PRINT);
exit;
?>
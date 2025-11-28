<?php
// Redirect users to the unified All Files page so they see the same interface as admins.
session_start();
if (!isset($_SESSION['email']) || !in_array(($_SESSION['role'] ?? ''), ['admin','user'])) {
    header('Location: ../auth/index.php');
    exit();
}
header('Location: all_files.php');
exit();
?>

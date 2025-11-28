<?php
// Logout script for dashboards — destroys session and redirects to landing page
session_start();
// Unset all session variables
$_SESSION = [];
// Destroy session cookie
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'], $params['secure'], $params['httponly']
    );
}
// Finally destroy the session
session_unset();
session_destroy();

// Redirect to landing page in auth folder
header('Location: ../../auth/landing_page.php');
exit();

?>

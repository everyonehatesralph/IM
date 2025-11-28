<?php

session_start();
session_unset();
session_destroy();

// Redirect back to the landing page in the `auth` folder.
// Use a relative path from `home/dashboards` to `auth/landing_page.php`.
header("Location: landing_page.php");
exit();

?>

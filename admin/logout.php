<?php
//  ADMIN LOGOUT
session_start();

// Destroy all session data
session_unset();
session_destroy();

// Redirect to main index page (not admin login)
header("Location: ../index.php");
exit();
?>
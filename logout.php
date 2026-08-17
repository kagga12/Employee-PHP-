
<?php

session_start();

/*
 * Clear all session variables
 */
$_SESSION = [];


/*
 * Destroy the session
 */
session_destroy();


/*
 * Redirect to Login Page
 */
header("Location: login.php");
exit;

?>


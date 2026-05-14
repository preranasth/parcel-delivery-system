<?php
session_start();

// Destroy all session data
$_SESSION = array();
session_destroy();

// Redirect to the homepage (index.php outside user folder)
header("Location: ../index.php"); // adjust path if index.php is in root
exit();
?>
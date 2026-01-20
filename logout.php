<?php
// Initialize the session
require_once 'db_connect.php'; 

// Unset all of the session variables
$_SESSION = array();

// Destroy the session and redirect to the login page
session_destroy();
header("location: index.php");
exit;
?>
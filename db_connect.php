<?php
// Core connection configuration
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root'); // Default XAMPP username
define('DB_PASSWORD', '');     // Default XAMPP password (no password)
define('DB_NAME', 'quiz_master_db'); // Name created in Step 1

// Attempt to connect to MySQL database
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Check connection
if ($conn === false) {
    // Stop execution if connection fails
    die("ERROR: Could not connect to MySQL. " . $conn->connect_error);
}

// Set character set for proper data handling
$conn->set_charset("utf8mb4");

// Start the session (Crucial for storing login status and user ID)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
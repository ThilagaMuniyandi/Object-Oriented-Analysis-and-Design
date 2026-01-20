<?php
// Include the connection file to ensure the session is started
require_once 'db_connect.php'; 

/**
 * Checks if the user is logged in and enforces role-based access.
 * @param string $required_role 'admin' or 'participant' (optional)
 */
function check_authentication($required_role = null) {
    // 1. Check if the user is logged in
    if (!isset($_SESSION['user_id']) || $_SESSION['loggedin'] !== true) {
        // Not logged in: Redirect to login page
        header("location: index.php");
        exit;
    }

    // 2. Check if a specific role is required
    if ($required_role !== null) {
        if ($_SESSION['role'] !== $required_role) {
            // Logged in, but wrong role: Redirect to their correct dashboard
            if ($_SESSION['role'] === 'admin') {
                header("location: admin_dashboard.php");
            } else {
                header("location: participant_dashboard.php");
            }
            exit;
        }
    }
}
?>
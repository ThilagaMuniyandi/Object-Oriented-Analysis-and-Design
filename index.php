<?php
session_start();
require_once 'db_connect.php'; // Ensure this points to your database connection file

// Check if the user is already logged in; if so, redirect them immediately
if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
        header("location: admin_dashboard.php");
    } else {
        header("location: participant_dashboard.php");
    }
    exit;
}

$error_message = "";
$success_message = "";

// --- Handle Registration Logic ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['register'])) {
    $username = trim($_POST["reg_username"]);
    $password = trim($_POST["reg_password"]);
    
    // NEW: Capture the selected role from the form
    $role = trim($_POST["reg_role"] ?? 'participant'); 
    
    // Basic validation to ensure role is one of the allowed values
    if ($role !== 'admin' && $role !== 'participant') {
        $role = 'participant'; // Default to participant if something is wrong
    }
    
    if (empty($username) || empty($password)) {
        $error_message = "All fields are required for registration.";
    } else {
        // Securely hash the password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // SQL statement updated to insert the chosen role
        $sql = "INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)";
        
        if ($stmt = $conn->prepare($sql)) {
            // Bind parameters: three strings (username, hash, role)
            $stmt->bind_param("sss", $username, $hashed_password, $role);
            
            if ($stmt->execute()) {
                $success_message = "Registration successful for **" . htmlspecialchars($username) . "** with role: " . ucfirst($role) . "! Please log in.";
            } else {
                $error_message = "Username **" . htmlspecialchars($username) . "** is already taken or a database error occurred.";
            }
            $stmt->close();
        }
    }
}

// --- Handle Login Logic (Unchanged, it correctly fetches and redirects based on role) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login'])) {
    $username = trim($_POST["login_username"]);
    $password = trim($_POST["login_password"]);

    $sql = "SELECT user_id, username, password_hash, role FROM users WHERE username = ?";
    
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("s", $username);

        if ($stmt->execute()) {
            $stmt->store_result();
            if ($stmt->num_rows == 1) {
                $stmt->bind_result($user_id, $db_username, $hashed_password, $role);
                if ($stmt->fetch()) {
                    // Verify the password against the stored hash
                    if (password_verify($password, $hashed_password)) {
                        // Successful login: Set session variables
                        $_SESSION["loggedin"] = true;
                        $_SESSION["user_id"] = $user_id;
                        $_SESSION["username"] = $db_username;
                        $_SESSION["role"] = $role; // Role is critical for redirection

                        // Redirect based on role (already correctly implemented)
                        if ($role === 'admin') {
                            header("location: admin_dashboard.php");
                        } else {
                            header("location: participant_dashboard.php");
                        }
                        exit;
                    } else {
                        $error_message = "Invalid username or password.";
                    }
                }
            } else {
                $error_message = "Invalid username or password.";
            }
        }
        $stmt->close();
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login/Register - Quiz Master</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>.login-container { max-width: 400px; margin: 100px auto; } body { background-color: #f0f2f5; }</style>
</head>
<body>
    <div class="container">
        <div class="login-container bg-white p-4 shadow-lg rounded">
            <h2 class="text-center mb-4 text-primary"><i class="fas fa-lock"></i> Quiz Master Access</h2>
            
            <?php if (!empty($error_message)) { echo '<div class="alert alert-danger" role="alert">' . $error_message . '</div>'; } ?>
            <?php if (!empty($success_message)) { echo '<div class="alert alert-success" role="alert">' . $success_message . '</div>'; } ?>

            <h4 class="mb-3 text-secondary">Log In</h4>
            <form action="index.php" method="post">
                <div class="mb-3"><input type="text" name="login_username" class="form-control" placeholder="Username" required></div>
                <div class="mb-3"><input type="password" name="login_password" class="form-control" placeholder="Password" required></div>
                <div class="d-grid mb-4">
                    <button type="submit" name="login" class="btn btn-primary btn-lg"><i class="fas fa-sign-in-alt"></i> Log In</button>
                </div>
            </form>

            <hr>

            <h4 class="mb-3 text-secondary">New Player Registration</h4>
            <form action="index.php" method="post">
                <div class="mb-3"><input type="text" name="reg_username" class="form-control" placeholder="Choose a Username" required></div>
                <div class="mb-3"><input type="password" name="reg_password" class="form-control" placeholder="Choose a Password" required></div>
                
                <!-- NEW: Role Selection Field -->
                <div class="mb-3">
                    <select name="reg_role" class="form-select" required>
                        <option value="participant" selected>Register as Participant</option>
                        <option value="admin">Register as Admin</option>
                    </select>
                </div>

                <div class="d-grid">
                    <button type="submit" name="register" class="btn btn-success"><i class="fas fa-user-plus"></i> Register</button>
                </div>
            </form>
            <p class="mt-3 text-center text-muted"><small>Admin Login: admin\_master / password123</small></p>
        </div>
    </div>
</body>
</html>
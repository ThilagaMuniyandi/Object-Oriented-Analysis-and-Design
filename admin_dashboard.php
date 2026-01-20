<?php
require_once 'auth_check.php';
// Restrict access to only users with the 'admin' role
check_authentication('admin');
require_once 'db_connect.php';

$username = $_SESSION['username'];

// Fetch Admin stats
$total_participants = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'participant'")->fetch_row()[0];
$total_quizzes = $conn->query("SELECT COUNT(*) FROM quizzes")->fetch_row()[0];
$total_attempts = $conn->query("SELECT COUNT(*) FROM attempts")->fetch_row()[0];

// Fetch recent participant activity for the dashboard view
$recent_users_result = $conn->query("SELECT username, total_score, quizzes_taken, DATE_FORMAT(last_login, '%Y-%m-%d %H:%i') as last_active FROM users WHERE role = 'participant' ORDER BY last_login DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow">
        <div class="container">
            <a class="navbar-brand" href="#">**Admin Panel**</a>
            <span class="navbar-text text-white me-3">Welcome, **<?php echo htmlspecialchars($username); ?>**!</span>
            <div class="d-flex">
                <a href="logout.php" class="btn btn-outline-danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <h2 class="mb-4 text-danger"><i class="fas fa-cogs"></i> Admin Control Panel</h2>
        
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card p-3 shadow-sm bg-info text-white text-center"><h5>Total Participants</h5><p class="display-4"><?php echo $total_participants; ?></p></div>
            </div>
            <div class="col-md-4">
                <div class="card p-3 shadow-sm bg-warning text-white text-center"><h5>Total Quizzes</h5><p class="display-4"><?php echo $total_quizzes; ?></p></div>
            </div>
            <div class="col-md-4">
                <div class="card p-3 shadow-sm bg-success text-white text-center"><h5>Total Attempts</h5><p class="display-4"><?php echo $total_attempts; ?></p></div>
            </div>
        </div>

        <div class="row mb-5">
            <div class="col-md-6">
                <a href="quiz_manage.php" class="btn btn-primary btn-lg w-100"><i class="fas fa-list"></i> Manage Quizzes & Questions</a>
            </div>
            <div class="col-md-6">
                <a href="user_reports.php" class="btn btn-secondary btn-lg w-100"><i class="fas fa-users"></i> User Reports & Completion Status</a>
            </div>
        </div>

        <h3 class="mt-4">Recent Participant Activity (Last 5 Logins)</h3>
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white">Latest Activity</div>
            <div class="card-body">
                <table class="table table-striped">
                    <thead>
                        <tr><th>Username</th><th>Total Score</th><th>Quizzes Taken</th><th>Last Active</th></tr>
                    </thead>
                    <tbody>
                        <?php while($user = $recent_users_result->fetch_assoc()): ?>
                            <tr>
                                <td>**<?php echo htmlspecialchars($user['username']); ?>**</td>
                                <td><?php echo $user['total_score']; ?></td>
                                <td><?php echo $user['quizzes_taken']; ?></td>
                                <td><?php echo $user['last_active']; ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
<?php $conn->close(); ?>
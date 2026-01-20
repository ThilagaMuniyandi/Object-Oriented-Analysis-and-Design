<?php
require_once 'auth_check.php';
check_authentication('admin');
require_once 'db_connect.php';

// Fetch all attempts with related user and quiz titles
$sql = "SELECT 
            u.username, 
            q.title AS quiz_title, 
            a.score, 
            a.total_points, 
            a.time_taken,
            DATE_FORMAT(a.attempt_date, '%Y-%m-%d %H:%i') AS attempt_time
        FROM attempts a
        JOIN users u ON a.user_id = u.user_id
        JOIN quizzes q ON a.quiz_id = q.quiz_id
        ORDER BY a.attempt_date DESC";
$reports_result = $conn->query($sql);

function calculatePercentage($score, $total) {
    if ($total == 0) return 'N/A';
    return round(($score / $total) * 100, 1) . '%';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Reports - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow">
        <div class="container">
            <a class="navbar-brand" href="admin_dashboard.php"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
            <span class="navbar-text text-white me-3">User Reports and Analytics</span>
            <a href="logout.php" class="btn btn-outline-danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </nav>

    <div class="container mt-5">
        <h2 class="mb-4 text-secondary"><i class="fas fa-clipboard-list"></i> Participant Completion Status</h2>
        <p class="text-muted">Detailed view of every quiz attempt made by all participants.</p>

        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">All Quiz Attempts</div>
            <div class="card-body">
                <table class="table table-striped table-hover table-sm">
                    <thead>
                        <tr>
                            <th>Participant</th>
                            <th>Quiz Title</th>
                            <th>Score (Points)</th>
                            <th>Percentage</th>
                            <th>Time Taken</th>
                            <th>Date/Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if ($reports_result->num_rows > 0) {
                            while($attempt = $reports_result->fetch_assoc()): 
                                $percentage = calculatePercentage($attempt['score'], $attempt['total_points']);
                                $time_min = round($attempt['time_taken'] / 60, 1);
                                $row_class = $percentage >= '70%' ? 'table-success' : ''; // Highlight successful attempts
                        ?>
                            <tr class="<?php echo $row_class; ?>">
                                <td>**<?php echo htmlspecialchars($attempt['username']); ?>**</td>
                                <td><?php echo htmlspecialchars($attempt['quiz_title']); ?></td>
                                <td><?php echo $attempt['score']; ?> / <?php echo $attempt['total_points']; ?></td>
                                <td>**<?php echo $percentage; ?>**</td>
                                <td><?php echo $time_min; ?> min</td>
                                <td><?php echo $attempt['attempt_time']; ?></td>
                            </tr>
                        <?php endwhile; } else { ?>
                            <tr><td colspan="6" class="text-center">No quiz attempts have been recorded yet.</td></tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
<?php $conn->close(); ?>
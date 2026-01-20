<?php
require_once 'auth_check.php';
// Allows both admin and participant to view
require_once 'db_connect.php';

// Fetch top users by score
$sql = "SELECT username, total_score, quizzes_taken, rewards_earned 
        FROM users 
        WHERE role = 'participant' 
        ORDER BY total_score DESC, quizzes_taken DESC, rewards_earned DESC 
        LIMIT 10";
$leaderboard_result = $conn->query($sql);

function getLevel($score) {
    if ($score > 100) return 'Master 👑';
    if ($score > 50) return 'Expert 🌟';
    if ($score > 20) return 'Intermediate 👍';
    return 'Novice 👶';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Global Leaderboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow">
        <div class="container">
            <a class="navbar-brand" href="<?php echo $_SESSION['role'] === 'admin' ? 'admin_dashboard.php' : 'participant_dashboard.php'; ?>">
                <i class="fas fa-home"></i> Dashboard
            </a>
            <span class="navbar-text text-white me-3">Viewing Leaderboard</span>
            <a href="logout.php" class="btn btn-danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </nav>
    <div class="container mt-5">
        <h2 class="text-center mb-4 text-warning"><i class="fas fa-medal"></i> Global Quiz Leaderboard</h2>
        <div class="card shadow-lg p-3">
            <table class="table table-striped table-hover align-middle">
                <thead>
                    <tr>
                        <th scope="col">Rank</th>
                        <th scope="col">Username</th>
                        <th scope="col">Total Score</th>
                        <th scope="col">Level</th>
                        <th scope="col">Quizzes Completed</th>
                        <th scope="col">Rewards</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $rank = 1;
                    while($user = $leaderboard_result->fetch_assoc()): 
                        $row_class = $rank === 1 ? 'table-warning' : ($rank <= 3 ? 'table-info' : '');
                    ?>
                        <tr class="<?php echo $row_class; ?>">
                            <th scope="row"><?php echo $rank; ?></th>
                            <td>**<?php echo htmlspecialchars($user['username']); ?>**</td>
                            <td><?php echo $user['total_score']; ?></td>
                            <td><?php echo getLevel($user['total_score']); ?></td>
                            <td><?php echo $user['quizzes_taken']; ?></td>
                            <td><?php echo $user['rewards_earned']; ?> <i class="fas fa-gift text-danger"></i></td>
                        </tr>
                    <?php 
                        $rank++;
                    endwhile; 
                    if ($rank === 1) {
                        echo '<tr><td colspan="6" class="text-center">No participants have completed a quiz yet.</td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
<?php $conn->close(); ?>
<?php
require_once 'auth_check.php';
// Restrict access to only users with the 'participant' role
check_authentication('participant');
require_once 'db_connect.php';

$username = $_SESSION['username'];
$user_id = $_SESSION['user_id'];

// Fetch user's current stats
$user_stats_sql = "SELECT total_score, quizzes_taken, rewards_earned FROM users WHERE user_id = ?";
$stmt = $conn->prepare($user_stats_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($total_score, $quizzes_taken, $rewards_earned);
$stmt->fetch();
$stmt->close();

// Fetch available quizzes (only published ones)
$quizzes_result = $conn->query("SELECT quiz_id, title, difficulty, time_limit FROM quizzes WHERE is_published = TRUE");

// Gamification Logic
$level = "Novice 👶";
if ($total_score > 100) $level = "Master 🏆";
else if ($total_score > 50) $level = "Expert 🌟";
else if ($total_score > 20) $level = "Intermediate 👍";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Participant Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow">
        <div class="container">
            <a class="navbar-brand" href="#">**Quiz Master**</a>
            <span class="navbar-text text-white me-3">Welcome, **<?php echo htmlspecialchars($username); ?>**!</span>
            <div class="d-flex">
                <a href="leaderboard.php" class="btn btn-outline-light me-2"><i class="fas fa-trophy"></i> Leaderboard</a>
                <a href="logout.php" class="btn btn-danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <h2 class="mb-4"><i class="fas fa-chart-line"></i> Your Dashboard</h2>
        
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card p-3 shadow-sm bg-success text-white text-center">
                    <h5>Total Score</h5>
                    <p class="display-4"><?php echo $total_score; ?></p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card p-3 shadow-sm bg-info text-white text-center">
                    <h5>Quizzes Taken</h5>
                    <p class="display-4"><?php echo $quizzes_taken; ?></p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card p-3 shadow-sm bg-warning text-dark text-center">
                    <h5>Current Level</h5>
                    <p class="display-4"><?php echo $level; ?></p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card p-3 shadow-sm bg-danger text-white text-center">
                    <h5>Rewards Earned</h5>
                    <p class="display-4"><?php echo $rewards_earned; ?> <i class="fas fa-gift"></i></p>
                </div>
            </div>
        </div>

        <h3 class="mt-4">Available Quizzes</h3>
        <div class="row">
            <?php 
            if ($quizzes_result->num_rows > 0) {
                while($quiz = $quizzes_result->fetch_assoc()): 
                    $time_in_minutes = $quiz['time_limit'] / 60;
                    $badge_class = ($quiz['difficulty'] === 'Easy' ? 'success' : ($quiz['difficulty'] === 'Medium' ? 'warning' : 'danger'));
            ?>
                    <div class="col-md-4 mb-4">
                        <div class="card shadow-sm p-3 h-100 border-start border-<?php echo $badge_class; ?> border-5">
                            <h5 class="card-title text-primary"><?php echo htmlspecialchars($quiz['title']); ?></h5>
                            <p class="card-text mb-2">
                                Difficulty: <span class="badge bg-<?php echo $badge_class; ?>"><?php echo htmlspecialchars($quiz['difficulty']); ?></span>
                            </p>
                            <p class="text-muted"><i class="far fa-clock"></i> Time Limit: <?php echo $time_in_minutes; ?> minutes</p>
                            <a href="quiz_start.php?quiz_id=<?php echo $quiz['quiz_id']; ?>" class="btn btn-primary mt-auto"><i class="fas fa-play-circle"></i> Start Quiz</a>
                        </div>
                    </div>
            <?php 
                endwhile;
            } else {
                echo '<p class="col-12 alert alert-warning">No quizzes are currently published. Check back soon!</p>';
            }
            ?>
        </div>
    </div>
</body>
</html>
<?php $conn->close(); ?>
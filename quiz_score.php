<?php
require_once 'auth_check.php';
require_once 'db_connect.php';

// Check if score data is provided via GET parameters (from calculate_score.php redirect)
if (!isset($_GET['quiz_id']) || !isset($_GET['score']) || !isset($_GET['total'])) {
    // If data is missing, redirect to dashboard or attempts page
    header("Location: participant_dashboard.php");
    exit;
}

$quiz_id = (int)$_GET['quiz_id'];
$final_score = (int)$_GET['score'];
$total_points = (int)$_GET['total'];
$rewards_earned = isset($_GET['rewards']) ? (int)$_GET['rewards'] : 0;

$percentage = ($total_points > 0) ? round(($final_score / $total_points) * 100, 2) : 0;

// Fetch the quiz title and the user's latest attempt time (since we saved it)
$user_id = $_SESSION['user_id'];
$quiz_title = "Unknown Quiz";
$attempt_time = "N/A";

// Try to fetch the specific attempt time
// We order by attempt_time DESC to get the latest one just saved by calculate_score.php
$stmt = $conn->prepare("SELECT q.title, a.attempt_time FROM quizzes q JOIN quiz_attempts a ON q.quiz_id = a.quiz_id WHERE a.user_id = ? AND q.quiz_id = ? ORDER BY a.attempt_time DESC LIMIT 1");
$stmt->bind_param("ii", $user_id, $quiz_id);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $quiz_title = $row['title'];
    $attempt_time = (new DateTime($row['attempt_time']))->format('M j, Y H:i:s');
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Score - <?php echo htmlspecialchars($quiz_title); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body { background-color: #f0f4f8; }
        .score-card { 
            max-width: 600px; 
            margin: 50px auto; 
            padding: 30px; 
            text-align: center;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            background: linear-gradient(135deg, #ffffff, #f9f9f9);
        }
        .score-text { 
            font-size: 4rem; 
            font-weight: bold; 
            /* Use a gradient color for a nice effect */
            background: linear-gradient(45deg, #28a745, #17a2b8);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 5px; 
        }
        .percent-text { font-size: 1.5rem; color: #6c757d; margin-bottom: 25px; }
        .rewards-box { 
            background-color: #ffc107; 
            color: #343a40; 
            padding: 15px; 
            border-radius: 10px;
            font-weight: bold;
            margin-top: 20px;
            box-shadow: 0 5px 10px rgba(255, 193, 7, 0.5);
        }
        .btn-primary {
            background-color: #007bff;
            border-color: #007bff;
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            background-color: #0056b3;
            border-color: #0056b3;
            transform: translateY(-2px);
        }
        .btn-info {
            background-color: #17a2b8;
            border-color: #17a2b8;
        }
        .btn-info:hover {
            background-color: #0f6674;
            border-color: #0f6674;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="score-card">
            <h1 class="mb-4" style="color: #007bff;"><i class="fas fa-medal me-2"></i> Quiz Completed!</h1>
            <h3 class="mb-4 text-secondary">Quiz: <?php echo htmlspecialchars($quiz_title); ?></h3>

            <div class="bg-light p-4 rounded-3 mb-4 border border-3">
                <p class="mb-1 text-muted fs-6">Your Final Score</p>
                <div class="score-text"><?php echo $final_score; ?> / <?php echo $total_points; ?></div>
                <div class="percent-text">
                    <span class="badge bg-<?php echo ($percentage >= 70) ? 'success' : (($percentage >= 40) ? 'warning' : 'danger'); ?> fs-5 py-2 px-3">
                        <?php echo $percentage; ?>%
                    </span>
                </div>
            </div>

            <div class="rewards-box">
                <i class="fas fa-gift me-2"></i> Rewards Earned: +<?php echo $rewards_earned; ?> points
            </div>

            <p class="mt-4 text-muted fs-6">Attempt recorded on: <?php echo $attempt_time; ?></p>
            
            <div class="d-grid gap-2 mt-4">
                <a href="participant_dashboard.php" class="btn btn-primary btn-lg"><i class="fas fa-home me-2"></i> Back to Dashboard</a>
                <a href="leaderboard.php" class="btn btn-info btn-lg text-white"><i class="fas fa-users me-2"></i> View Leaderboard</a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php $conn->close(); ?>
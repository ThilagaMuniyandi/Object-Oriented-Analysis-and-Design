<?php
require_once 'auth_check.php';
check_authentication();
require_once 'db_connect.php';

$user_id = (int)$_SESSION['user_id'];
$attempt_id = isset($_GET['attempt_id']) && is_numeric($_GET['attempt_id']) ? (int)$_GET['attempt_id'] : 0;
$result_data = null;
$message = '';

if ($attempt_id > 0) {
    // Fetch result data only if the attempt belongs to the logged-in user
    $stmt = $conn->prepare("
        SELECT 
            a.score, a.max_score, a.start_time, a.end_time,
            q.title, q.description
        FROM quiz_attempts a
        JOIN quizzes q ON a.quiz_id = q.quiz_id
        WHERE a.attempt_id = ? AND a.user_id = ?
        LIMIT 1
    ");
    $stmt->bind_param("ii", $attempt_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $result_data = $result->fetch_assoc();
        
        if ($result_data['end_time'] === null) {
            $message = '<div class="alert alert-info">This quiz attempt is still in progress. <a href="quiz_take.php?quiz_id=' . $attempt_id . '">Continue Quiz</a></div>';
            $result_data = null; // Don't display score if not finished
        }
    } else {
        $message = '<div class="alert alert-danger">Error: Result not found or you do not have permission to view this attempt.</div>';
    }
    $stmt->close();
} else {
    $message = '<div class="alert alert-warning">No attempt ID provided.</div>';
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Results</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        .result-card {
            max-width: 600px;
            margin: 50px auto;
            border-left: 5px solid #0d6efd;
        }
        .score-circle {
            width: 150px;
            height: 150px;
            line-height: 150px;
            border-radius: 50%;
            font-size: 2.5rem;
            font-weight: bold;
            color: #fff;
            margin: 0 auto 20px;
        }
        .bg-pass { background-color: #198754; } /* Green */
        .bg-fail { background-color: #dc3545; } /* Red */
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
            <a href="logout.php" class="btn btn-outline-danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </nav>

    <div class="container mt-5">
        <h2 class="text-center text-primary mb-5"><i class="fas fa-trophy"></i> Quiz Results</h2>
        
        <?php echo $message; ?>

        <?php if ($result_data): 
            $score_percentage = ($result_data['score'] / $result_data['max_score']) * 100;
            // Example: define passing at 70%
            $pass_threshold = 70; 
            $score_color_class = $score_percentage >= $pass_threshold ? 'bg-pass' : 'bg-fail';
        ?>
            <div class="card result-card shadow-lg">
                <div class="card-header bg-primary text-white text-center">
                    <h4 class="mb-0">Quiz: <?php echo htmlspecialchars($result_data['title']); ?></h4>
                </div>
                <div class="card-body text-center">
                    <div class="score-circle <?php echo $score_color_class; ?>">
                        <?php echo $result_data['score']; ?> / <?php echo $result_data['max_score']; ?>
                    </div>
                    
                    <h3 class="card-title mb-3">
                        <?php echo $score_percentage >= $pass_threshold ? 'Congratulations! You Passed!' : 'Better Luck Next Time.'; ?>
                    </h3>
                    
                    <p class="card-text">
                        Your final score is **<?php echo round($score_percentage, 1); ?>%**.
                    </p>
                    <hr>
                    <p class="small text-muted mb-1">
                        Attempt Started: <?php echo date('Y-m-d H:i:s', strtotime($result_data['start_time'])); ?>
                    </p>
                    <p class="small text-muted">
                        Attempt Finished: <?php echo date('Y-m-d H:i:s', strtotime($result_data['end_time'])); ?>
                    </p>
                </div>
                <div class="card-footer text-center">
                     <a href="dashboard.php" class="btn btn-primary"><i class="fas fa-list"></i> View All Quizzes</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
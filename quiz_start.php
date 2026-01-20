<?php
require_once 'auth_check.php';
require_once 'db_connect.php';

// Check if quiz_id is provided
if (!isset($_GET['quiz_id']) || empty($_GET['quiz_id'])) {
    header("Location: participant_dashboard.php");
    exit;
}

$quiz_id = (int)$_GET['quiz_id'];
$quiz = null;
$questions = [];

// --- 1. Fetch Quiz Details (Title, Time Limit) ---
// This SQL query must match your database structure exactly to avoid the 'bind_param on bool' error.
$stmt = $conn->prepare("SELECT title, time_limit FROM quizzes WHERE quiz_id = ? AND is_published = 1");

// CRITICAL: Error check for prepare statement (prevents the fatal error)
if (!$stmt) {
    // If there is an error here, the table or columns might be wrong.
    die("Error fetching quiz details: " . $conn->error);
}

$stmt->bind_param("i", $quiz_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    // If quiz is not found or not published, redirect
    header("Location: participant_dashboard.php");
    exit;
}
$quiz = $result->fetch_assoc();
$stmt->close();

// --- 2. Fetch Questions for the Quiz ---
// We only fetch the question text and options, not the correct answer.
$stmt = $conn->prepare("SELECT question_id, question_text, option_a, option_b, option_c, option_d FROM questions WHERE quiz_id = ? ORDER BY question_id ASC");
if (!$stmt) {
    die("Error fetching questions: " . $conn->error);
}
$stmt->bind_param("i", $quiz_id);
$stmt->execute();
$questions_result = $stmt->get_result();
while ($row = $questions_result->fetch_assoc()) {
    $questions[] = $row;
}
$stmt->close();

// Check if quiz has questions (important check)
if (empty($questions)) {
    echo "<!DOCTYPE html><html><head><title>No Questions</title></head><body>
          <script>alert('This quiz has no questions yet. Please check back later.'); window.location.href='participant_dashboard.php';</script>
          </body></html>";
    exit;
}

$time_limit_seconds = $quiz['time_limit'] * 60;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz: <?php echo htmlspecialchars($quiz['title']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body { background-color: #f8f9fa; }
        .quiz-container { max-width: 800px; margin: 50px auto; }
        .timer-box { font-size: 1.5rem; font-weight: bold; }
        .question-card { margin-bottom: 20px; border-left: 5px solid #007bff; }
        .option-label { cursor: pointer; }
    </style>
</head>
<body>
    <div class="container quiz-container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="text-primary"><i class="fas fa-question-circle"></i> <?php echo htmlspecialchars($quiz['title']); ?></h2>
            <div id="timer" class="timer-box p-2 rounded bg-danger text-white">
                Time Remaining: <?php echo $quiz['time_limit']; ?>:00
            </div>
        </div>

        <form id="quizForm" action="calculate_score.php" method="POST">
            <input type="hidden" name="quiz_id" value="<?php echo $quiz_id; ?>">
            
            <?php foreach ($questions as $index => $question): ?>
                <div class="card shadow-sm question-card">
                    <div class="card-header bg-light">
                        <h5 class="mb-0">Question <?php echo $index + 1; ?></h5>
                    </div>
                    <div class="card-body">
                        <p class="card-text fw-bold"><?php echo htmlspecialchars($question['question_text']); ?></p>
                        
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="answers[<?php echo $question['question_id']; ?>]" id="q<?php echo $question['question_id']; ?>_a" value="A" required>
                            <label class="form-check-label option-label" for="q<?php echo $question['question_id']; ?>_a">
                                **A.** <?php echo htmlspecialchars($question['option_a']); ?>
                            </label>
                        </div>
                        
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="answers[<?php echo $question['question_id']; ?>]" id="q<?php echo $question['question_id']; ?>_b" value="B" required>
                            <label class="form-check-label option-label" for="q<?php echo $question['question_id']; ?>_b">
                                **B.** <?php echo htmlspecialchars($question['option_b']); ?>
                            </label>
                        </div>

                        <?php if (!empty($question['option_c'])): ?>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="answers[<?php echo $question['question_id']; ?>]" id="q<?php echo $question['question_id']; ?>_c" value="C">
                                <label class="form-check-label option-label" for="q<?php echo $question['question_id']; ?>_c">
                                    **C.** <?php echo htmlspecialchars($question['option_c']); ?>
                                </label>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($question['option_d'])): ?>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="answers[<?php echo $question['question_id']; ?>]" id="q<?php echo $question['question_id']; ?>_d" value="D">
                                <label class="form-check-label option-label" for="q<?php echo $question['question_id']; ?>_d">
                                    **D.** <?php echo htmlspecialchars($question['option_d']); ?>
                                </label>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <button type="submit" id="submitButton" class="btn btn-success btn-lg w-100 mt-4 mb-5"><i class="fas fa-check-circle"></i> Submit Quiz</button>
        </form>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const quizId = <?php echo $quiz_id; ?>;
        const timeLimitSeconds = <?php echo $time_limit_seconds; ?>;
        const timerElement = document.getElementById('timer');
        const form = document.getElementById('quizForm');
        const submitButton = document.getElementById('submitButton');
        let timeLeft = timeLimitSeconds;
        let timerInterval;
        let quizSubmitted = false;

        // --- Timer Functions ---

        function formatTime(totalSeconds) {
            const minutes = Math.floor(totalSeconds / 60).toString().padStart(2, '0');
            const seconds = (totalSeconds % 60).toString().padStart(2, '0');
            return `${minutes}:${seconds}`;
        }

        function startTimer() {
            timerInterval = setInterval(() => {
                timeLeft--;
                timerElement.innerHTML = `Time Remaining: ${formatTime(timeLeft)}`;

                if (timeLeft <= 30) {
                    // Change color to warn the user
                    timerElement.classList.remove('bg-danger');
                    timerElement.classList.add('bg-warning', 'text-dark');
                }
                
                if (timeLeft <= 0) {
                    clearInterval(timerInterval);
                    timerElement.innerHTML = "Time's Up!";
                    // Auto-submit the form if time runs out
                    if (!quizSubmitted) {
                        submitQuiz(true);
                    }
                }
            }, 1000);
        }

        // --- Submission Function (AJAX) ---
        function submitQuiz(isTimeout = false) {
            if (quizSubmitted) return;
            quizSubmitted = true;
            clearInterval(timerInterval);
            submitButton.disabled = true;
            submitButton.innerHTML = `<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Submitting...`;

            const formData = new FormData(form);
            
            // Submitting the form data as standard POST to match calculate_score.php
            fetch('calculate_score.php', {
                method: 'POST',
                body: formData 
            })
            .then(response => {
                // Check if the response is JSON, as calculate_score.php returns JSON
                const contentType = response.headers.get("content-type");
                if (contentType && contentType.indexOf("application/json") !== -1) {
                    return response.json();
                } else {
                    // If it's not JSON (e.g., a PHP error page), treat it as a critical error
                    return response.text().then(text => { 
                         // Show server error in the console for debugging
                        console.error('Submission Server Error:', text);
                        throw new Error(`Server Error: ${text}`); 
                    });
                }
            })
            .then(data => {
                if (data.success) {
                    // Redirect to a score page
                    window.location.href = `quiz_score.php?quiz_id=${quizId}&score=${data.score}&total=${data.total_points}&rewards=${data.rewards_earned_this_quiz}`;
                } else {
                    // Handle submission failure response from PHP
                    alert('Submission failed: ' + data.message);
                    window.location.href = 'participant_dashboard.php';
                }
            })
            .catch(error => {
                // Handle network or parsing errors
                console.error('Submission Error:', error);
                alert('An error occurred during submission. See console for details.');
                window.location.href = 'participant_dashboard.php';
            });
        }

        // Attach event listener for form submission (prevents default HTML submission)
        form.addEventListener('submit', function(event) {
            event.preventDefault();
            submitQuiz(false);
        });
        
        // Start the timer when the page loads
        document.addEventListener('DOMContentLoaded', () => {
            startTimer();
        });

    </script>
</body>
</html>
<?php $conn->close(); ?>
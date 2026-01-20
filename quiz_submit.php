<?php
require_once 'auth_check.php';
// Use db_connect directly, as auth_check already includes it and starts session
require_once 'db_connect.php'; 

header('Content-Type: application/json'); // Ensure the response is JSON

// Check if submission data is present
if ($_SERVER["REQUEST_METHOD"] != "POST" || !isset($_POST['submit_quiz']) || !isset($_SESSION['current_quiz'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid submission request or session expired.']);
    exit;
}

$quiz_session_data = $_SESSION['current_quiz'];
$attempt_id = $quiz_session_data['attempt_id'];
$quiz_id = $quiz_session_data['quiz_id'];
$user_id = $_SESSION['user_id'];

$user_answers = json_decode($_POST['answers'], true);
$time_taken = (int)$_POST['time_taken'];

$final_score = 0;
$total_points = 0;

// 1. Fetch correct answers and points from the database
$sql_correct = "SELECT question_id, correct_option, points FROM questions WHERE quiz_id = ?";
$stmt_c = $conn->prepare($sql_correct);
$stmt_c->bind_param("i", $quiz_id);
$stmt_c->execute();
$correct_answers_result = $stmt_c->get_result();

$correct_data = [];
while ($row = $correct_answers_result->fetch_assoc()) {
    $correct_data[$row['question_id']] = [
        'correct' => $row['correct_option'],
        'points' => $row['points']
    ];
    $total_points += $row['points'];
}
$stmt_c->close();

// 2. Calculate the score
foreach ($user_answers as $question_id => $selected_option) {
    if (isset($correct_data[$question_id])) {
        if ($selected_option === $correct_data[$question_id]['correct']) {
            $final_score += $correct_data[$question_id]['points'];
        }
    }
}

// 3. Update the Attempts table
$sql_update_attempt = "UPDATE attempts SET score = ?, total_points = ?, time_taken = ? WHERE attempt_id = ?";
$stmt_attempt = $conn->prepare($sql_update_attempt);
$stmt_attempt->bind_param("iiii", $final_score, $total_points, $time_taken, $attempt_id);
$stmt_attempt->execute();
$stmt_attempt->close();

// 4. Update the User stats (total_score and quizzes_taken)
$sql_update_user = "UPDATE users SET total_score = total_score + ?, quizzes_taken = quizzes_taken + 1 WHERE user_id = ?";
$stmt_user = $conn->prepare($sql_update_user);
$stmt_user->bind_param("ii", $final_score, $user_id);
$stmt_user->execute();
$stmt_user->close();

// 5. Clean up the session
unset($_SESSION['current_quiz']);

// Return success message and the attempt ID for the score page
echo json_encode(['success' => true, 'score' => $final_score, 'attempt_id' => $attempt_id]);

$conn->close();
?>
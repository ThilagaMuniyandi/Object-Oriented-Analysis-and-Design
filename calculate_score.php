<?php
// Ensure this script is accessed via AJAX/POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

require_once 'auth_check.php';
require_once 'db_connect.php';

// Set response header to JSON
header('Content-Type: application/json');

// Get the user ID from the session
$user_id = $_SESSION['user_id'];
$response = ['success' => false, 'message' => 'An unknown error occurred.'];

// Decode the JSON payload sent from the quiz_start.php (JavaScript)
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data || !isset($data['quiz_id'], $data['answers'], $data['time_taken'])) {
    $response['message'] = 'Invalid or incomplete data received from client.';
    echo json_encode($response);
    exit;
}

$quiz_id = (int)$data['quiz_id'];
$user_answers = $data['answers'];
$time_taken = (int)$data['time_taken']; // Time taken in seconds

// Initialize score variables
$score = 0;
$total_points = 0;
$correct_answers_count = 0;

// Start transaction for atomic updates across multiple tables
// This ensures that all database operations succeed, or none of them do.
$conn->begin_transaction();

try {
    // 1. Fetch all questions and correct answers for the quiz
    $q_stmt = $conn->prepare("SELECT question_id, correct_option, points FROM questions WHERE quiz_id = ?");
    $q_stmt->bind_param("i", $quiz_id);
    $q_stmt->execute();
    $q_result = $q_stmt->get_result();
    
    if ($q_result->num_rows === 0) {
        throw new Exception("No questions found for this quiz ID.");
    }

    $correct_answers = [];
    while ($row = $q_result->fetch_assoc()) {
        $q_id = $row['question_id'];
        $correct_answers[$q_id] = [
            'correct_option' => $row['correct_option'],
            'points' => $row['points']
        ];
        $total_points += $row['points'];
    }
    $q_stmt->close();

    // 2. Calculate the score by comparing user answers with correct answers
    $attempt_details = [];
    foreach ($user_answers as $q_id => $u_answer) {
        $q_id = (int)$q_id;
        $u_answer = trim($u_answer);
        $is_correct = 0;
        $points_awarded = 0;

        // Check if the user's answer matches the correct option
        if (isset($correct_answers[$q_id]) && $u_answer === $correct_answers[$q_id]['correct_option']) {
            $is_correct = 1;
            $points_awarded = $correct_answers[$q_id]['points'];
            $score += $points_awarded;
            $correct_answers_count++;
        }

        // Store details for saving to attempts (Records the user's specific answers)
        $attempt_details[] = [
            'question_id' => $q_id,
            'user_answer' => $u_answer,
            'is_correct' => $is_correct
        ];
    }
    
    // Calculate percentage score
    $percentage = $total_points > 0 ? round(($score / $total_points) * 100) : 0;
    
    // --- 3. Save the quiz attempt record (Mandatory Entry 1: User Answers/Attempt) ---
    // The details array is converted to JSON for storage in the attempt_details column.
    $attempt_details_json = json_encode($attempt_details);
    
    $attempt_stmt = $conn->prepare("INSERT INTO quiz_attempts (user_id, quiz_id, score, total_points, time_taken, attempt_date, attempt_details) VALUES (?, ?, ?, ?, ?, NOW(), ?)");
    
    // Bind parameters: iisiii (user_id, quiz_id, score, total_points, time_taken, attempt_details_json)
    $attempt_stmt->bind_param("iiiiis", $user_id, $quiz_id, $score, $total_points, $time_taken, $attempt_details_json);
    
    if (!$attempt_stmt->execute()) {
        throw new Exception("Failed to insert quiz attempt: " . $attempt_stmt->error);
    }
    $attempt_stmt->close();

    // --- 4. Update the user's aggregate stats (Mandatory Entry 2: User Info Update) ---
    
    // Simple reward logic
    $rewards_earned = floor($score / 50);

    // Update the users table: increment total_score, quizzes_taken, and rewards_earned
    $user_update_stmt = $conn->prepare("
        UPDATE users 
        SET 
            total_score = total_score + ?, 
            quizzes_taken = quizzes_taken + 1, 
            rewards_earned = rewards_earned + ? 
        WHERE user_id = ?
    ");
    
    // Bind parameters: iii (score, rewards_earned, user_id)
    $user_update_stmt->bind_param("iii", $score, $rewards_earned, $user_id);
    
    if (!$user_update_stmt->execute()) {
        throw new Exception("Failed to update user statistics: " . $user_update_stmt->error);
    }
    $user_update_stmt->close();
    
    // Commit transaction if everything succeeded (all data saved)
    $conn->commit();

    // Prepare success response
    $response = [
        'success' => true,
        'message' => 'Quiz submitted and score calculated successfully! Attempt saved and user stats updated.',
        'score' => $score,
        'total_points' => $total_points,
        'percentage' => $percentage,
        'time_taken' => $time_taken,
        'rewards_gained' => $rewards_earned
    ];

} catch (Exception $e) {
    // Rollback on any failure (no partial data saved)
    $conn->rollback();
    $response['message'] = "Database error during submission. The attempt was not saved. Error: " . $e->getMessage();
    error_log("Quiz submission error (User ID: $user_id, Quiz ID: $quiz_id): " . $e->getMessage());
}

// Ensure the database connection is closed after the transaction attempt
$conn->close();

echo json_encode($response);
exit;
?>
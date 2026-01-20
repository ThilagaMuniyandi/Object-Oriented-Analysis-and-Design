<?php
require_once 'auth_check.php';
check_authentication('admin');
require_once 'db_connect.php';

$message = '';
$quiz_id = (int)($_GET['quiz_id'] ?? $_POST['quiz_id'] ?? 0);
$question_id_to_edit = null;
$question_data = ['question_text' => '', 'option_a' => '', 'option_b' => '', 'option_c' => '', 'option_d' => '', 'correct_option' => 'A', 'points' => 10];

if ($quiz_id === 0) {
    die("Error: Quiz ID is missing. Please select a quiz from the management page.");
}

// Fetch quiz title
$quiz_result = $conn->query("SELECT title FROM quizzes WHERE quiz_id = $quiz_id");
if ($quiz_result->num_rows === 0) {
    die("Error: Quiz not found.");
}
$quiz_title = $quiz_result->fetch_assoc()['title'];

// --- Handle Form Submissions (Create/Update/Delete) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $question_id = (int)($_POST['question_id'] ?? 0);

    if ($action == 'create_update') {
        $text = $conn->real_escape_string($_POST['question_text']);
        $opA = $conn->real_escape_string($_POST['option_a']);
        $opB = $conn->real_escape_string($_POST['option_b']);
        $opC = $conn->real_escape_string($_POST['option_c']);
        $opD = $conn->real_escape_string($_POST['option_d']);
        $correct = $conn->real_escape_string($_POST['correct_option']);
        $points = (int)$_POST['points'];

        if ($question_id > 0) {
            // Update existing question
            $stmt = $conn->prepare("UPDATE questions SET question_text = ?, option_a = ?, option_b = ?, option_c = ?, option_d = ?, correct_option = ?, points = ? WHERE question_id = ? AND quiz_id = ?");
            $stmt->bind_param("ssssssiii", $text, $opA, $opB, $opC, $opD, $correct, $points, $question_id, $quiz_id);
            if ($stmt->execute()) {
                $message = '<div class="alert alert-success">Question updated successfully!</div>';
            } else {
                $message = '<div class="alert alert-danger">Error updating question: ' . $stmt->error . '</div>';
            }
        } else {
            // Create new question
            $stmt = $conn->prepare("INSERT INTO questions (quiz_id, question_text, option_a, option_b, option_c, option_d, correct_option, points) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("issssssi", $quiz_id, $text, $opA, $opB, $opC, $opD, $correct, $points);
            if ($stmt->execute()) {
                $message = '<div class="alert alert-success">Question added successfully!</div>';
            } else {
                $message = '<div class="alert alert-danger">Error adding question: ' . $stmt->error . '</div>';
            }
        }
        $stmt->close();
    } elseif ($action == 'delete' && $question_id > 0) {
        // Delete question
        $stmt = $conn->prepare("DELETE FROM questions WHERE question_id = ? AND quiz_id = ?");
        $stmt->bind_param("ii", $question_id, $quiz_id);
        if ($stmt->execute()) {
            $message = '<div class="alert alert-success">Question deleted successfully!</div>';
        } else {
            $message = '<div class="alert alert-danger">Error deleting question: ' . $stmt->error . '</div>';
        }
        $stmt->close();
    }
}

// --- Handle Actions from URL (Edit) ---
if (isset($_GET['action']) && $_GET['action'] == 'edit') {
    $question_id = (int)($_GET['question_id'] ?? 0);
    if ($question_id > 0) {
        $result = $conn->query("SELECT question_text, option_a, option_b, option_c, option_d, correct_option, points FROM questions WHERE question_id = $question_id AND quiz_id = $quiz_id");
        if ($result->num_rows > 0) {
            $question_data = $result->fetch_assoc();
            $question_id_to_edit = $question_id;
        }
    }
}

// Fetch all questions for display
$questions_result = $conn->query("SELECT * FROM questions WHERE quiz_id = $quiz_id ORDER BY question_id ASC");

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Questions - <?php echo htmlspecialchars($quiz_title); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow">
        <div class="container">
            <a class="navbar-brand" href="quiz_manage.php"><i class="fas fa-arrow-left"></i> Back to Quizzes</a>
            <span class="navbar-text text-white me-3">Managing Questions for: **<?php echo htmlspecialchars($quiz_title); ?>**</span>
            <a href="logout.php" class="btn btn-outline-danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </nav>

    <div class="container mt-5">
        <h2 class="mb-4 text-secondary"><i class="fas fa-list-ol"></i> <?php echo $question_id_to_edit ? 'Edit Question' : 'Add New Question'; ?></h2>
        <?php echo $message; ?>

        <!-- Question Creation/Editing Form -->
        <div class="card mb-5 shadow-lg">
            <div class="card-header bg-secondary text-white">Question Details</div>
            <div class="card-body">
                <form method="POST" action="question_manage.php">
                    <input type="hidden" name="action" value="create_update">
                    <input type="hidden" name="quiz_id" value="<?php echo $quiz_id; ?>">
                    <input type="hidden" name="question_id" value="<?php echo $question_id_to_edit; ?>">

                    <div class="mb-3">
                        <label for="question_text" class="form-label">Question Text</label>
                        <textarea class="form-control" id="question_text" name="question_text" rows="3" required><?php echo htmlspecialchars($question_data['question_text']); ?></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3"><label class="form-label">Option A</label><input type="text" class="form-control" name="option_a" value="<?php echo htmlspecialchars($question_data['option_a']); ?>" required></div>
                        <div class="col-md-6 mb-3"><label class="form-label">Option B</label><input type="text" class="form-control" name="option_b" value="<?php echo htmlspecialchars($question_data['option_b']); ?>" required></div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3"><label class="form-label">Option C</label><input type="text" class="form-control" name="option_c" value="<?php echo htmlspecialchars($question_data['option_c']); ?>" required></div>
                        <div class="col-md-6 mb-3"><label class="form-label">Option D</label><input type="text" class="form-control" name="option_d" value="<?php echo htmlspecialchars($question_data['option_d']); ?>" required></div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="correct_option" class="form-label">Correct Answer</label>
                            <select class="form-select" id="correct_option" name="correct_option" required>
                                <option value="A" <?php echo $question_data['correct_option'] == 'A' ? 'selected' : ''; ?>>A</option>
                                <option value="B" <?php echo $question_data['correct_option'] == 'B' ? 'selected' : ''; ?>>B</option>
                                <option value="C" <?php echo $question_data['correct_option'] == 'C' ? 'selected' : ''; ?>>C</option>
                                <option value="D" <?php echo $question_data['correct_option'] == 'D' ? 'selected' : ''; ?>>D</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="points" class="form-label">Points Value</label>
                            <input type="number" class="form-control" id="points" name="points" value="<?php echo htmlspecialchars($question_data['points']); ?>" min="1" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> <?php echo $question_id_to_edit ? 'Update Question' : 'Save Question'; ?></button>
                    <?php if ($question_id_to_edit): ?>
                        <a href="question_manage.php?quiz_id=<?php echo $quiz_id; ?>" class="btn btn-outline-secondary">Cancel Edit</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <!-- Question List -->
        <h3 class="mt-4">Questions in Quiz: <?php echo htmlspecialchars($quiz_title); ?></h3>
        <div class="table-responsive">
            <table class="table table-bordered table-hover shadow-sm">
                <thead class="bg-dark text-white">
                    <tr>
                        <th>#</th>
                        <th>Question</th>
                        <th>Correct (Points)</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $q_count = 1;
                    while($question = $questions_result->fetch_assoc()): 
                    ?>
                        <tr>
                            <td><?php echo $q_count++; ?></td>
                            <td><?php echo htmlspecialchars(substr($question['question_text'], 0, 100)) . (strlen($question['question_text']) > 100 ? '...' : ''); ?></td>
                            <td><span class="badge bg-success"><?php echo $question['correct_option']; ?></span> (<?php echo $question['points']; ?> pts)</td>
                            <td>
                                <a href="question_manage.php?quiz_id=<?php echo $quiz_id; ?>&action=edit&question_id=<?php echo $question['question_id']; ?>" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i> Edit</a>
                                <form method="POST" action="question_manage.php" class="d-inline-block" onsubmit="return confirm('Delete this question?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="quiz_id" value="<?php echo $quiz_id; ?>">
                                    <input type="hidden" name="question_id" value="<?php echo $question['question_id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i> Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
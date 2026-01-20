<?php
// Ensure authentication and database connection
require_once 'auth_check.php';
check_authentication('admin');
require_once 'db_connect.php';

$message = '';
$quiz_id_to_edit = null;
$quiz_data = ['title' => '', 'description' => '', 'time_limit_min' => 10];

// --- Helper function for sanitization and validation ---
function validate_and_sanitize($conn, $data, $key, $is_int = false) {
    if (!isset($data[$key])) {
        return $is_int ? 0 : '';
    }
    if ($is_int) {
        return (int)$data[$key];
    }
    return $conn->real_escape_string($data[$key]);
}

// --- Handle Form Submissions (Create/Update/Delete) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $quiz_id = validate_and_sanitize($conn, $_POST, 'quiz_id', true);

    if ($action == 'create_update') {
        $title = validate_and_sanitize($conn, $_POST, 'title');
        $description = validate_and_sanitize($conn, $_POST, 'description');
        $time_limit_min = validate_and_sanitize($conn, $_POST, 'time_limit_min', true);
        $created_by = $_SESSION['user_id'] ?? 1; // Fallback ID if not set

        // Basic validation
        if (empty($title) || empty($description) || $time_limit_min < 1) {
            $message = '<div class="alert alert-danger">All fields are required and Time Limit must be positive.</div>';
        } else {
            if ($quiz_id > 0) {
                // Update existing quiz
                $stmt = $conn->prepare("UPDATE quizzes SET title = ?, description = ?, time_limit_min = ? WHERE quiz_id = ?");
                $stmt->bind_param("ssii", $title, $description, $time_limit_min, $quiz_id);
                if ($stmt->execute()) {
                    $message = '<div class="alert alert-success">Quiz updated successfully!</div>';
                } else {
                    $message = '<div class="alert alert-danger">Error updating quiz: ' . $stmt->error . '</div>';
                }
            } else {
                // Create new quiz
                $stmt = $conn->prepare("INSERT INTO quizzes (title, description, time_limit_min, created_by) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssii", $title, $description, $time_limit_min, $created_by);
                if ($stmt->execute()) {
                    $new_quiz_id = $stmt->insert_id;
                    $message = '<div class="alert alert-success">Quiz created successfully! You can now <a href="question_manage.php?quiz_id=' . $new_quiz_id . '">add questions</a>.</div>';
                } else {
                    $message = '<div class="alert alert-danger">Error creating quiz: ' . $stmt->error . '</div>';
                }
            }
            $stmt->close();
        }

    } elseif ($action == 'delete' && $quiz_id > 0) {
        // Delete quiz (CASCADE deletes questions and attempts automatically)
        $stmt = $conn->prepare("DELETE FROM quizzes WHERE quiz_id = ?");
        $stmt->bind_param("i", $quiz_id);
        if ($stmt->execute()) {
            $message = '<div class="alert alert-success">Quiz and all associated data deleted successfully!</div>';
        } else {
            $message = '<div class="alert alert-danger">Error deleting quiz: ' . $stmt->error . '</div>';
        }
        $stmt->close();
    }
}

// --- Handle Actions from URL (Edit/Publish/Unpublish) ---
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    $quiz_id = validate_and_sanitize($conn, $_GET, 'quiz_id', true);

    if ($action == 'edit' && $quiz_id > 0) {
        $stmt = $conn->prepare("SELECT title, description, time_limit_min FROM quizzes WHERE quiz_id = ?");
        $stmt->bind_param("i", $quiz_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $quiz_data = $result->fetch_assoc();
            $quiz_id_to_edit = $quiz_id;
        } else {
            $message = '<div class="alert alert-warning">Quiz not found for editing.</div>';
        }
        $stmt->close();

    } elseif (($action == 'publish' || $action == 'unpublish') && $quiz_id > 0) {
        $is_published = ($action == 'publish') ? 1 : 0;
        $stmt = $conn->prepare("UPDATE quizzes SET is_published = ? WHERE quiz_id = ?");
        $stmt->bind_param("ii", $is_published, $quiz_id);
        if ($stmt->execute()) {
            $message = '<div class="alert alert-success">Quiz status updated to **' . ($is_published ? 'Published' : 'Draft') . '**!</div>';
        } else {
            $message = '<div class="alert alert-danger">Error updating status: ' . $stmt->error . '</div>';
        }
        $stmt->close();
    }
}

// Fetch all quizzes for display
$quizzes_query = "
    SELECT q.quiz_id, q.title, q.description, q.time_limit_min, q.is_published, 
           (SELECT COUNT(question_id) FROM questions WHERE quiz_id = q.quiz_id) as total_questions 
    FROM quizzes q 
    ORDER BY q.created_at DESC";
$quizzes_result = $conn->query($quizzes_query);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Quizzes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow">
        <div class="container">
            <a class="navbar-brand" href="admin_dashboard.php"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
            <span class="navbar-text text-white me-3">Quiz Management</span>
            <a href="logout.php" class="btn btn-outline-danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </nav>

    <div class="container mt-5">
        <h2 class="mb-4 text-primary"><i class="fas fa-book"></i> Manage Quizzes</h2>
        <?php echo $message; ?>

        <!-- Quiz Creation/Editing Form -->
        <div class="card mb-5 shadow-lg">
            <div class="card-header bg-primary text-white">
                <?php echo $quiz_id_to_edit ? 'Edit Quiz: ' . htmlspecialchars($quiz_data['title']) : 'Create New Quiz'; ?>
            </div>
            <div class="card-body">
                <form method="POST" action="quiz_manage.php">
                    <input type="hidden" name="action" value="create_update">
                    <input type="hidden" name="quiz_id" value="<?php echo htmlspecialchars($quiz_id_to_edit); ?>">

                    <div class="mb-3">
                        <label for="title" class="form-label">Quiz Title</label>
                        <input type="text" class="form-control" id="title" name="title" value="<?php echo htmlspecialchars($quiz_data['title']); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3" required><?php echo htmlspecialchars($quiz_data['description']); ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="time_limit_min" class="form-label">Time Limit (Minutes)</label>
                        <input type="number" class="form-control" id="time_limit_min" name="time_limit_min" value="<?php echo htmlspecialchars($quiz_data['time_limit_min']); ?>" min="1" required>
                    </div>

                    <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> <?php echo $quiz_id_to_edit ? 'Update Quiz' : 'Create Quiz'; ?></button>
                    <?php if ($quiz_id_to_edit): ?>
                        <a href="quiz_manage.php" class="btn btn-outline-secondary">Cancel Edit</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <!-- Quiz List -->
        <h3 class="mt-4">Existing Quizzes</h3>
        <?php if ($quizzes_result->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover shadow-sm">
                    <thead class="bg-dark text-white">
                        <tr>
                            <th>Title</th>
                            <th>Questions</th>
                            <th>Limit (min)</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($quiz = $quizzes_result->fetch_assoc()): ?>
                            <tr>
                                <td>**<?php echo htmlspecialchars($quiz['title']); ?>**</td>
                                <td><span class="badge bg-info text-white"><?php echo $quiz['total_questions']; ?></span></td>
                                <td><?php echo $quiz['time_limit_min']; ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $quiz['is_published'] ? 'success' : 'secondary'; ?>">
                                        <?php echo $quiz['is_published'] ? 'Published' : 'Draft'; ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="question_manage.php?quiz_id=<?php echo $quiz['quiz_id']; ?>" class="btn btn-sm btn-primary mb-1"><i class="fas fa-question-circle"></i> Manage Questions</a>
                                    <a href="quiz_manage.php?action=edit&quiz_id=<?php echo $quiz['quiz_id']; ?>" class="btn btn-sm btn-warning mb-1"><i class="fas fa-edit"></i> Edit</a>
                                    <?php if ($quiz['is_published']): ?>
                                        <a href="quiz_manage.php?action=unpublish&quiz_id=<?php echo $quiz['quiz_id']; ?>" class="btn btn-sm btn-secondary mb-1"><i class="fas fa-eye-slash"></i> Unpublish</a>
                                    <?php else: ?>
                                        <a href="quiz_manage.php?action=publish&quiz_id=<?php echo $quiz['quiz_id']; ?>" class="btn btn-sm btn-success mb-1"><i class="fas fa-eye"></i> Publish</a>
                                    <?php endif; ?>
                                    <form method="POST" action="quiz_manage.php" class="d-inline-block" onsubmit="return confirm('Are you sure you want to delete this quiz? This will delete all questions and attempts associated with it.');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="quiz_id" value="<?php echo $quiz['quiz_id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger mb-1"><i class="fas fa-trash"></i> Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-info">No quizzes have been created yet. Use the form above to start!</div>
        <?php endif; ?>
    </div>
</body>
</html>
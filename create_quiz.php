<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $total_marks = $_POST['total_marks'];
    $passing_marks = $_POST['passing_marks'];
    $time_limit = $_POST['time_limit'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $shuffle = isset($_POST['shuffle_questions']) ? 1 : 0;
    $negative = isset($_POST['negative_marking']) ? 1 : 0;
    $publish_results = isset($_POST['publish_results']) ? 1 : 0;
    $status = $_POST['status'];
    $created_by = $_SESSION['user_id'];
    $assigned_teachers = isset($_POST['assigned_teachers']) ? $_POST['assigned_teachers'] : [];

    if (!empty($title)) {
        try {
            $category_id = !empty($_POST['category_id']) ? $_POST['category_id'] : null;

            $stmt = $pdo->prepare("
                INSERT INTO quizzes (title, description, category_id, total_marks, passing_marks, time_limit, start_date, end_date, shuffle_questions, negative_marking, status, publish_results, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$title, $description, $category_id, $total_marks, $passing_marks, $time_limit, $start_date, $end_date, $shuffle, $negative, $status, $publish_results, $created_by]);
            
            $quiz_id = $pdo->lastInsertId();
            
            if (!empty($assigned_teachers)) {
                $chkStmt = $pdo->prepare("INSERT INTO quiz_checkers (quiz_id, user_id) VALUES (?, ?)");
                foreach ($assigned_teachers as $t_id) {
                    $chkStmt->execute([$quiz_id, $t_id]);
                }
            }
            
            logSystemActivity($pdo, 'Quiz Created', "Created new quiz: " . $title . " (ID: $quiz_id)");
            
            $success = "Quiz created successfully! Now you can add questions.";
            header("Refresh: 2; URL=quizzes.php");
        } catch (PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    } else {
        $error = "Title is required!";
    }
}

// Fetch teachers for assignment (excluding current user to avoid self-assigning, or keep it if desired)
$stmt = $pdo->prepare("SELECT id, name FROM users WHERE role IN ('teacher', 'admin') AND status = 'active' AND id != ?");
$stmt->execute([$_SESSION['user_id']]);
$teachers = $stmt->fetchAll();

// Fetch categories
$stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
$categories = $stmt->fetchAll();

include 'views/layout/header.php';
include 'views/layout/sidebar.php';
?>

<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Create New Quiz</h1>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <?php if($success): ?>
                <div class="alert alert-success shadow-sm"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if($error): ?>
                <div class="alert alert-danger shadow-sm"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="card shadow-sm border-0" style="border-radius: 15px;">
                <form action="create_quiz.php" method="POST">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="form-group">
                                    <label>Quiz Title <span class="text-danger">*</span></label>
                                    <input type="text" name="title" class="form-control" placeholder="Enter quiz title" required>
                                </div>
                                <div class="form-group">
                                    <label>Description</label>
                                    <textarea name="description" class="form-control" rows="4" placeholder="Enter quiz description..."></textarea>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Category <span class="text-danger">*</span></label>
                                    <select name="category_id" class="form-control" required>
                                        <option value="">Select Category</option>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Status</label>
                                    <select name="status" class="form-control">
                                        <option value="draft">Draft</option>
                                        <option value="published">Published</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Time Limit (Minutes)</label>
                                    <input type="number" name="time_limit" class="form-control" value="30">
                                </div>
                                <div class="row">
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label>Total Marks</label>
                                            <input type="number" name="total_marks" class="form-control" value="100">
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label>Passing Marks</label>
                                            <input type="number" name="passing_marks" class="form-control" value="40">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-3">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Start Date & Time</label>
                                    <input type="datetime-local" name="start_date" class="form-control">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>End Date & Time</label>
                                    <input type="datetime-local" name="end_date" class="form-control">
                                </div>
                            </div>
                        </div>

                        <div class="row mt-3">
                            <div class="col-md-4">
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" name="shuffle_questions" class="custom-control-input" id="shuffleSwitch">
                                    <label class="custom-control-label" for="shuffleSwitch">Shuffle Questions</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" name="negative_marking" class="custom-control-input" id="negativeSwitch">
                                    <label class="custom-control-label" for="negativeSwitch">Enable Negative Marking</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" name="publish_results" class="custom-control-input" id="publishResultsSwitch">
                                    <label class="custom-control-label" for="publishResultsSwitch">Publish Results to Students</label>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-3">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label>Assign Teachers to Check/Manage this Quiz <small class="text-muted">(Optional)</small></label>
                                    <select name="assigned_teachers[]" class="form-control" multiple size="4">
                                        <?php foreach($teachers as $t): ?>
                                            <option value="<?php echo $t['id']; ?>"><?php echo htmlspecialchars($t['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="form-text text-muted">Hold CTRL (or CMD on Mac) to select multiple teachers. As the creator, you always have access.</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer bg-transparent border-top-0 pb-4">
                        <button type="submit" class="btn btn-primary px-5 shadow-sm" style="background: var(--primary-gradient); border: 0;">
                            Create Quiz
                        </button>
                        <a href="quizzes.php" class="btn btn-link text-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </section>
</div>

<?php include 'views/layout/footer.php'; ?>

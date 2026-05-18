<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] != 'admin' && $_SESSION['user_role'] != 'teacher')) {
    header("Location: index.php");
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$success = '';
$error = '';

if ($id > 0) {
    // Top-level fetch and auth check
    $stmt = $pdo->prepare("SELECT * FROM quizzes WHERE id = ?");
    $stmt->execute([$id]);
    $quiz = $stmt->fetch();
    
    if (!$quiz) {
        header("Location: quizzes.php");
        exit();
    }
    
    // Authorization check
    if ($_SESSION['user_role'] == 'teacher') {
        $chkAuthStmt = $pdo->prepare("SELECT id FROM quiz_checkers WHERE quiz_id = ? AND user_id = ?");
        $chkAuthStmt->execute([$id, $_SESSION['user_id']]);
        if ($quiz['created_by'] != $_SESSION['user_id'] && !$chkAuthStmt->fetch()) {
            header("Location: quizzes.php");
            exit();
        }
    }

    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $title = $_POST['title'];
        $description = $_POST['description'];
        $time_limit = $_POST['time_limit'];
        $total_marks = $_POST['total_marks'];
        $passing_marks = $_POST['passing_marks'];
        $status = $_POST['status'];
        $shuffle = isset($_POST['shuffle_questions']) ? 1 : 0;
        $start_date = $_POST['start_date'];
        $end_date = $_POST['end_date'];
        $negative = isset($_POST['negative_marking']) ? 1 : 0;
        $publish_results = isset($_POST['publish_results']) ? 1 : 0;
        $assigned_teachers = isset($_POST['assigned_teachers']) ? $_POST['assigned_teachers'] : [];

        $category_id = !empty($_POST['category_id']) ? $_POST['category_id'] : null;

        try {
            $stmt = $pdo->prepare("UPDATE quizzes SET title = ?, description = ?, category_id = ?, time_limit = ?, total_marks = ?, passing_marks = ?, status = ?, shuffle_questions = ?, start_date = ?, end_date = ?, negative_marking = ?, publish_results = ? WHERE id = ?");
            $stmt->execute([$title, $description, $category_id, $time_limit, $total_marks, $passing_marks, $status, $shuffle, $start_date, $end_date, $negative, $publish_results, $id]);
            
            // Update assigned teachers
            $pdo->prepare("DELETE FROM quiz_checkers WHERE quiz_id = ?")->execute([$id]);
            if (!empty($assigned_teachers)) {
                $chkStmt = $pdo->prepare("INSERT INTO quiz_checkers (quiz_id, user_id) VALUES (?, ?)");
                foreach ($assigned_teachers as $t_id) {
                    $chkStmt->execute([$id, $t_id]);
                }
            }
            
            $success = "Quiz updated successfully!";
        } catch (PDOException $e) {
            $error = "Update failed: " . $e->getMessage();
        }
    }

    // Since we updated the quiz, refetch the fresh data for display
    $stmt = $pdo->prepare("SELECT * FROM quizzes WHERE id = ?");
    $stmt->execute([$id]);
    $quiz = $stmt->fetch();
    
    // Fetch assigned teachers if any
    $chkStmt = $pdo->prepare("SELECT user_id FROM quiz_checkers WHERE quiz_id = ?");
    $chkStmt->execute([$id]);
    $assigned_ids = $chkStmt->fetchAll(PDO::FETCH_COLUMN);

    // Fetch teachers for assignment (excluding current user to avoid self-assigning, or keep it if desired)
    $stmt = $pdo->prepare("SELECT id, name FROM users WHERE role IN ('teacher', 'admin') AND status = 'active' AND id != ?");
    $stmt->execute([$_SESSION['user_id']]);
    $teachers = $stmt->fetchAll();

    // Fetch categories
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
    $categories = $stmt->fetchAll();
} else {
    header("Location: quizzes.php");
    exit();
}

include 'views/layout/header.php';
include 'views/layout/sidebar.php';
?>

<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <h1>Edit Quiz Settings</h1>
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
                <div class="card-body">
                    <form action="edit_quiz.php?id=<?php echo $id; ?>" method="POST">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="form-group">
                                    <label>Quiz Title</label>
                                    <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($quiz['title']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Description</label>
                                    <textarea name="description" class="form-control" rows="4"><?php echo htmlspecialchars($quiz['description']); ?></textarea>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Category <span class="text-danger">*</span></label>
                                    <select name="category_id" class="form-control" required>
                                        <option value="">Select Category</option>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?php echo $cat['id']; ?>" <?php echo ($quiz['category_id'] == $cat['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($cat['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Status</label>
                                    <select name="status" class="form-control">
                                        <option value="draft" <?php echo ($quiz['status'] == 'draft') ? 'selected' : ''; ?>>Draft</option>
                                        <option value="published" <?php echo ($quiz['status'] == 'published') ? 'selected' : ''; ?>>Published</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Time Limit (Minutes)</label>
                                    <input type="number" name="time_limit" class="form-control" value="<?php echo $quiz['time_limit']; ?>">
                                </div>
                                <div class="row">
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label>Total Marks</label>
                                            <input type="number" name="total_marks" class="form-control" value="<?php echo $quiz['total_marks']; ?>">
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label>Passing Marks</label>
                                            <input type="number" name="passing_marks" class="form-control" value="<?php echo $quiz['passing_marks']; ?>">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-3">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Start Date & Time</label>
                                    <input type="datetime-local" name="start_date" class="form-control" value="<?php echo !empty($quiz['start_date']) ? date('Y-m-d\TH:i', strtotime($quiz['start_date'])) : ''; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>End Date & Time</label>
                                    <input type="datetime-local" name="end_date" class="form-control" value="<?php echo !empty($quiz['end_date']) ? date('Y-m-d\TH:i', strtotime($quiz['end_date'])) : ''; ?>">
                                </div>
                            </div>
                        </div>

                        <div class="row mt-3">
                            <div class="col-md-4">
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" name="shuffle_questions" class="custom-control-input" id="shuffle" <?php echo ($quiz['shuffle_questions']) ? 'checked' : ''; ?>>
                                    <label class="custom-control-label font-weight-normal" for="shuffle">Shuffle Questions</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" name="negative_marking" class="custom-control-input" id="negativeSwitch" <?php echo (isset($quiz['negative_marking']) && $quiz['negative_marking']) ? 'checked' : ''; ?>>
                                    <label class="custom-control-label font-weight-normal" for="negativeSwitch">Enable Negative Marking</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" name="publish_results" class="custom-control-input" id="publishResultsSwitch" <?php echo (isset($quiz['publish_results']) && $quiz['publish_results']) ? 'checked' : ''; ?>>
                                    <label class="custom-control-label font-weight-normal" for="publishResultsSwitch">Publish Results to Students</label>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-3">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label>Assign Teachers to Check/Manage this Quiz <small class="text-muted">(Optional)</small></label>
                                    <select name="assigned_teachers[]" class="form-control" multiple size="4">
                                        <?php foreach($teachers as $t): ?>
                                            <option value="<?php echo $t['id']; ?>" <?php echo in_array($t['id'], $assigned_ids) ? 'selected' : ''; ?>><?php echo htmlspecialchars($t['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="form-text text-muted">Hold CTRL (or CMD on Mac) to select multiple teachers. As the creator, you always have access.</small>
                                </div>
                            </div>
                        </div>
                        <hr>
                        <div class="text-right mt-3">
                            <a href="quizzes.php" class="btn btn-link text-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary px-5 shadow" style="background: var(--primary-gradient); border: 0;">Update Quiz</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
</div>

<?php include 'views/layout/footer.php'; ?>

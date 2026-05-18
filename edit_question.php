<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] != 'admin' && $_SESSION['user_role'] != 'teacher')) {
    header("Location: index.php");
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$quiz_id = isset($_GET['quiz_id']) ? (int)$_GET['quiz_id'] : 0;

if ($id <= 0 || $quiz_id <= 0) {
    header("Location: quizzes.php");
    exit();
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_question'])) {
    $question_text = $_POST['question_text'];
    $type = $_POST['type'];
    $marks = $_POST['marks'];
    $options = $_POST['options']; // Array
    $option_ids = $_POST['option_ids']; // Array
    $correct_option = $_POST['correct_option']; // Index of correct option

    if (!empty($question_text)) {
        try {
            $pdo->beginTransaction();
            
            // Update Question
            $stmt = $pdo->prepare("UPDATE questions SET question_text = ?, type = ?, marks = ? WHERE id = ?");
            $stmt->execute([$question_text, $type, $marks, $id]);

            if ($type == 'mcq' || $type == 'true_false') {
                foreach ($options as $index => $opt_text) {
                    if (trim($opt_text) !== '') {
                        $is_correct = ($index == $correct_option) ? 1 : 0;
                        $opt_id = isset($option_ids[$index]) && $option_ids[$index] != '' ? $option_ids[$index] : 0;
                        
                        if ($opt_id > 0) {
                            $stmt = $pdo->prepare("UPDATE options SET option_text = ?, is_correct = ? WHERE id = ?");
                            $stmt->execute([$opt_text, $is_correct, $opt_id]);
                        } else {
                            $stmt = $pdo->prepare("INSERT INTO options (question_id, option_text, is_correct) VALUES (?, ?, ?)");
                            $stmt->execute([$id, $opt_text, $is_correct]);
                        }
                    }
                }
            }
            
            $pdo->commit();
            $success = "Question updated successfully!";
            $_SESSION['success_msg'] = "Question updated successfully!";
            header("Location: questions.php?quiz_id=" . $quiz_id);
            exit();
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Error: " . $e->getMessage();
        }
    }
}

// Fetch Question
$stmt = $pdo->prepare("SELECT * FROM questions WHERE id = ?");
$stmt->execute([$id]);
$question = $stmt->fetch();

if (!$question) {
    header("Location: questions.php?quiz_id=" . $quiz_id);
    exit();
}

// Fetch Options
$stmt = $pdo->prepare("SELECT * FROM options WHERE question_id = ? ORDER BY id ASC");
$stmt->execute([$id]);
$options = $stmt->fetchAll();

include 'views/layout/header.php';
include 'views/layout/sidebar.php';
?>

<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <h1>Edit Question</h1>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <?php if($error): ?>
                <div class="alert alert-danger shadow-sm"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="card shadow-sm border-0" style="border-radius: 15px;">
                <div class="card-body">
                    <form action="edit_question.php?id=<?php echo $id; ?>&quiz_id=<?php echo $quiz_id; ?>" method="POST">
                        <input type="hidden" name="edit_question" value="1">
                        <div class="form-group">
                            <label>Question Text</label>
                            <textarea name="question_text" class="form-control" rows="3" required><?php echo htmlspecialchars($question['question_text']); ?></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Type</label>
                                    <select name="type" class="form-control" id="questionType" <?php echo ($question['type'] == 'true_false') ? 'readonly' : ''; ?>>
                                        <option value="mcq" <?php echo ($question['type'] == 'mcq') ? 'selected' : ''; ?>>Multiple Choice (MCQ)</option>
                                        <option value="true_false" <?php echo ($question['type'] == 'true_false') ? 'selected' : ''; ?>>True / False</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Marks</label>
                                    <input type="number" name="marks" class="form-control" value="<?php echo $question['marks']; ?>" min="1">
                                </div>
                            </div>
                        </div>

                        <div id="optionsContainer" class="mt-3">
                            <label>Options (Select the correct one)</label>
                            <?php if ($question['type'] == 'mcq' || $question['type'] == 'true_false'): ?>
                                <?php 
                                // Ensure we have at least 4 inputs for MCQ or 2 for true/false
                                $max_opts = ($question['type'] == 'true_false') ? 2 : max(4, count($options));
                                for ($i = 0; $i < $max_opts; $i++): 
                                    $opt = isset($options[$i]) ? $options[$i] : null;
                                    $opt_text = $opt ? htmlspecialchars($opt['option_text']) : '';
                                    $opt_id = $opt ? $opt['id'] : '';
                                    $is_correct = $opt ? $opt['is_correct'] : 0;
                                ?>
                                <div class="option-row mb-2 d-flex align-items-center">
                                    <input type="radio" name="correct_option" value="<?php echo $i; ?>" class="mr-3" <?php echo $is_correct ? 'checked' : ''; ?>>
                                    <input type="hidden" name="option_ids[]" value="<?php echo $opt_id; ?>">
                                    <input type="text" name="options[]" class="form-control" placeholder="Option <?php echo $i+1; ?>" value="<?php echo $opt_text; ?>" <?php echo ($question['type'] == 'true_false') ? 'readonly' : ''; ?>>
                                </div>
                                <?php endfor; ?>
                            <?php endif; ?>
                        </div>
                        
                        <div class="text-right mt-4">
                            <a href="questions.php?quiz_id=<?php echo $quiz_id; ?>" class="btn btn-link text-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary px-5 shadow" style="background: var(--primary-gradient); border: 0;">Update Question</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
</div>

<?php include 'views/layout/footer.php'; ?>

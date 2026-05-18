<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] != 'admin' && $_SESSION['user_role'] != 'teacher')) {
    header("Location: index.php");
    exit();
}

$quiz_id = isset($_GET['quiz_id']) ? (int)$_GET['quiz_id'] : 0;

if ($quiz_id <= 0) {
    header("Location: quizzes.php");
    exit();
}

// Fetch Quiz Details
$stmt = $pdo->prepare("SELECT * FROM quizzes WHERE id = ?");
$stmt->execute([$quiz_id]);
$quiz = $stmt->fetch();

if (!$quiz) {
    header("Location: quizzes.php");
    exit();
}

// Authorization check for teachers
if ($_SESSION['user_role'] == 'teacher') {
    $stmt = $pdo->prepare("SELECT id FROM quiz_checkers WHERE quiz_id = ? AND user_id = ?");
    $stmt->execute([$quiz_id, $_SESSION['user_id']]);
    $is_assigned = $stmt->fetch();
    
    if ($quiz['created_by'] != $_SESSION['user_id'] && !$is_assigned) {
        header("Location: quizzes.php");
        exit();
    }
}

// Fetch Questions for this Quiz
$stmt = $pdo->prepare("SELECT * FROM questions WHERE quiz_id = ? ORDER BY id ASC");
$stmt->execute([$quiz_id]);
$questions = $stmt->fetchAll();

$success = '';
$error = '';

if (isset($_SESSION['success_msg'])) {
    $success = $_SESSION['success_msg'];
    unset($_SESSION['success_msg']);
}

// Handle Bulk Add Question
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bulk_add'])) {
    $bulk_data = trim($_POST['bulk_data']);
    $type = 'mcq'; 

    if (!empty($bulk_data)) {
        $lines = explode("\n", $bulk_data);
        $added_count = 0;
        
        try {
            $pdo->beginTransaction();
            
            foreach ($lines as $line) {
                $columns = explode("\t", trim($line));
                if (count($columns) >= 3) {
                    $question_text = $columns[0];
                    $opt1 = isset($columns[1]) ? $columns[1] : '';
                    $opt2 = isset($columns[2]) ? $columns[2] : '';
                    $opt3 = isset($columns[3]) ? $columns[3] : '';
                    $opt4 = isset($columns[4]) ? $columns[4] : '';
                    
                    $total_cols = count($columns);
                    $marks = 1;
                    $correct_index = 0;
                    
                    if ($total_cols >= 7) {
                        $correct_index = (int)$columns[5] - 1; 
                        $marks = (int)$columns[6];
                    } elseif ($total_cols == 6) {
                        $correct_index = (int)$columns[5] - 1; 
                    }
                    
                    if (empty($question_text) || empty($opt1)) continue;

                    $stmt = $pdo->prepare("INSERT INTO questions (quiz_id, question_text, type, marks) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$quiz_id, $question_text, $type, $marks > 0 ? $marks : 1]);
                    $new_question_id = $pdo->lastInsertId();

                    $options_array = [$opt1, $opt2, $opt3, $opt4];
                    foreach ($options_array as $index => $opt_text) {
                        if (trim($opt_text) !== '') {
                            $is_correct = ($index == $correct_index) ? 1 : 0;
                            $stmt = $pdo->prepare("INSERT INTO options (question_id, option_text, is_correct) VALUES (?, ?, ?)");
                            $stmt->execute([$new_question_id, trim($opt_text), $is_correct]);
                        }
                    }
                    $added_count++;
                }
            }
            
            $pdo->commit();
            $success = "$added_count Questions imported successfully!";
            logSystemActivity($pdo, 'Imported Bulk Text', "Imported $added_count questions via text to Quiz ID: $quiz_id");
            header("Refresh: 1; URL=questions.php?quiz_id=" . $quiz_id);
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Error: " . $e->getMessage();
        }
    }
}

// Handle CSV Upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['csv_file'])) {
    if ($_FILES['csv_file']['error'] == 0) {
        $file_mimes = ['text/csv', 'application/csv', 'application/vnd.ms-excel'];
        if (in_array($_FILES['csv_file']['type'], $file_mimes)) {
            $file = fopen($_FILES['csv_file']['tmp_name'], 'r');
            fgetcsv($file); // Skip header row
            $added_count = 0;
            
            try {
                $pdo->beginTransaction();
                
                while (($data = fgetcsv($file, 1000, ",")) !== FALSE) {
                    if (count($data) >= 8) {
                        $question_text = trim($data[0]);
                        $type = trim(strtolower($data[1]));
                        if($type != 'mcq' && $type != 'true_false') $type = 'mcq';
                        $marks = (int)$data[2];
                        $opt1 = trim($data[3]);
                        $opt2 = trim($data[4]);
                        $opt3 = trim($data[5]);
                        $opt4 = trim($data[6]);
                        $correct_index = (int)$data[7] - 1; // 1-based to 0-based
                        
                        if (empty($question_text) || empty($opt1)) continue;

                        $stmt = $pdo->prepare("INSERT INTO questions (quiz_id, question_text, type, marks) VALUES (?, ?, ?, ?)");
                        $stmt->execute([$quiz_id, $question_text, $type, $marks > 0 ? $marks : 1]);
                        $new_question_id = $pdo->lastInsertId();

                        $options_array = [$opt1, $opt2, $opt3, $opt4];
                        foreach ($options_array as $index => $opt_text) {
                            if (trim($opt_text) !== '') {
                                $is_correct = ($index == $correct_index) ? 1 : 0;
                                $stmt = $pdo->prepare("INSERT INTO options (question_id, option_text, is_correct) VALUES (?, ?, ?)");
                                $stmt->execute([$new_question_id, trim($opt_text), $is_correct]);
                            }
                        }
                        $added_count++;
                    }
                }
                
                $pdo->commit();
                fclose($file);
                $success = "$added_count Questions imported successfully via CSV!";
                logSystemActivity($pdo, 'Imported CSV', "Imported $added_count questions via CSV to Quiz ID: $quiz_id");
                header("Refresh: 1; URL=questions.php?quiz_id=" . $quiz_id);
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Error: " . $e->getMessage();
            }
        } else {
            $error = "Please upload a valid CSV file.";
        }
    } else {
        $error = "File upload error.";
    }
}

// Handle Add Question
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_question'])) {
    $question_text = $_POST['question_text'];
    $type = $_POST['type'];
    $marks = $_POST['marks'];
    $options = $_POST['options']; // Array
    $correct_option = $_POST['correct_option']; // Index of correct option

    if (!empty($question_text)) {
        try {
            $pdo->beginTransaction();
            
            // Insert Question
            $stmt = $pdo->prepare("INSERT INTO questions (quiz_id, question_text, type, marks) VALUES (?, ?, ?, ?)");
            $stmt->execute([$quiz_id, $question_text, $type, $marks]);
            $new_question_id = $pdo->lastInsertId();

            if ($type == 'mcq' || $type == 'true_false') {
                foreach ($options as $index => $opt_text) {
                    if (trim($opt_text) !== '') {
                        $is_correct = ($index == $correct_option) ? 1 : 0;
                        $stmt = $pdo->prepare("INSERT INTO options (question_id, option_text, is_correct) VALUES (?, ?, ?)");
                        $stmt->execute([$new_question_id, $opt_text, $is_correct]);
                    }
                }
            }
            
            $pdo->commit();
            $success = "Question added successfully!";
            header("Refresh: 1; URL=questions.php?quiz_id=" . $quiz_id);
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Error: " . $e->getMessage();
        }
    }
}

include 'views/layout/header.php';
include 'views/layout/sidebar.php';
?>

<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Questions for: <span class="text-primary"><?php echo htmlspecialchars($quiz['title']); ?></span></h1>
                </div>
                <div class="col-sm-6 text-right">
                    <a href="export_questions.php?quiz_id=<?php echo $quiz_id; ?>" class="btn btn-outline-success shadow-sm mr-2">
                        <i class="fas fa-file-csv mr-1"></i> Export CSV
                    </a>
                    <button class="btn btn-primary shadow-sm" data-toggle="modal" data-target="#addQuestionModal" style="background: var(--primary-gradient); border: 0;">
                        <i class="fas fa-plus mr-1"></i> Add / Import
                    </button>
                    <a href="quizzes.php" class="btn btn-secondary shadow-sm ml-2">Back</a>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <?php if($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <div class="row">
                <div class="col-12">
                    <?php if (empty($questions)): ?>
                        <div class="card shadow-sm border-0">
                            <div class="card-body text-center py-5">
                                <i class="fas fa-question-circle fa-4x text-light mb-3"></i>
                                <h4 class="text-muted">No questions yet.</h4>
                                <p>Click the button above to add your first question.</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($questions as $index => $q): ?>
                            <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px; border-left: 5px solid #764ba2 !important;">
                                <div class="card-header bg-white border-bottom-0 pt-3">
                                    <h5 class="card-title font-weight-bold">
                                        Q<?php echo $index + 1; ?>: <?php echo htmlspecialchars($q['question_text']); ?>
                                    </h5>
                                    <div class="card-tools">
                                        <span class="badge badge-info mr-2"><?php echo $q['marks']; ?> Marks</span>
                                        <span class="badge badge-secondary"><?php echo strtoupper($q['type']); ?></span>
                                        <a href="edit_question.php?id=<?php echo $q['id']; ?>&quiz_id=<?php echo $quiz_id; ?>" class="text-primary ml-3" title="Edit this question"><i class="fas fa-edit"></i></a>
                                        <a href="delete_question.php?id=<?php echo $q['id']; ?>&quiz_id=<?php echo $quiz_id; ?>" class="text-danger ml-3" onclick="return confirm('Delete this question?')"><i class="fas fa-trash"></i></a>
                                    </div>
                                </div>
                                <div class="card-body pt-0">
                                    <ul class="list-group list-group-flush">
                                        <?php
                                        $stmt_opt = $pdo->prepare("SELECT * FROM options WHERE question_id = ?");
                                        $stmt_opt->execute([$q['id']]);
                                        $opts = $stmt_opt->fetchAll();
                                        foreach ($opts as $o):
                                        ?>
                                            <li class="list-group-item border-0 py-1 <?php echo $o['is_correct'] ? 'text-success font-weight-bold' : ''; ?>">
                                                <i class="far <?php echo $o['is_correct'] ? 'fa-check-circle text-success' : 'fa-circle text-muted'; ?> mr-2"></i>
                                                <?php echo htmlspecialchars($o['option_text']); ?>
                                                <?php if($o['is_correct']): ?> <span class="badge badge-success ml-2">Correct</span> <?php endif; ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Add Question Modal -->
<div class="modal fade" id="addQuestionModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content shadow-lg border-0" style="border-radius: 15px;">
            <div class="modal-header border-bottom-0">
                <h5 class="modal-title font-weight-bold">Add Question(s)</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body pt-0">
                <ul class="nav nav-tabs mb-3" id="questionTabs">
                    <li class="nav-item">
                        <a class="nav-link active" data-toggle="tab" href="#singleQ">Single Question</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-info font-weight-bold" data-toggle="tab" href="#csvQ">
                            <i class="fas fa-file-csv mr-1"></i> Upload CSV
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-success font-weight-bold" data-toggle="tab" href="#bulkQ">
                            <i class="fas fa-paste mr-1"></i> Paste Text
                        </a>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="singleQ">
                        <form action="questions.php?quiz_id=<?php echo $quiz_id; ?>" method="POST">
                            <input type="hidden" name="add_question" value="1">
                            <div class="form-group">
                                <label>Question Text</label>
                                <textarea name="question_text" class="form-control" rows="3" placeholder="Enter the question here..." required></textarea>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Type</label>
                                        <select name="type" class="form-control" id="questionType">
                                            <option value="mcq">Multiple Choice (MCQ)</option>
                                            <option value="true_false">True / False</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Marks</label>
                                        <input type="number" name="marks" class="form-control" value="1" min="1">
                                    </div>
                                </div>
                            </div>

                            <div id="optionsContainer" class="mt-3">
                                <label>Options (Select the correct one)</label>
                                <div class="option-row mb-2 d-flex align-items-center">
                                    <input type="radio" name="correct_option" value="0" class="mr-3" checked>
                                    <input type="text" name="options[]" class="form-control" placeholder="Option 1" required>
                                </div>
                                <div class="option-row mb-2 d-flex align-items-center">
                                    <input type="radio" name="correct_option" value="1" class="mr-3">
                                    <input type="text" name="options[]" class="form-control" placeholder="Option 2" required>
                                </div>
                                <div class="option-row mb-2 d-flex align-items-center">
                                    <input type="radio" name="correct_option" value="2" class="mr-3">
                                    <input type="text" name="options[]" class="form-control" placeholder="Option 3">
                                </div>
                                <div class="option-row mb-2 d-flex align-items-center">
                                    <input type="radio" name="correct_option" value="3" class="mr-3">
                                    <input type="text" name="options[]" class="form-control" placeholder="Option 4">
                                </div>
                            </div>
                            <div class="text-right mt-4 pb-2 border-top pt-3">
                                <button type="button" class="btn btn-link text-secondary" data-dismiss="modal">Close</button>
                                <button type="submit" class="btn btn-primary px-4" style="background: var(--primary-gradient); border: 0;">Save Question</button>
                            </div>
                        </form>
                    </div>

                    <div class="tab-pane fade" id="csvQ">
                        <form action="questions.php?quiz_id=<?php echo $quiz_id; ?>" method="POST" enctype="multipart/form-data">
                            <div class="alert alert-info py-2" style="font-size: 0.9rem;">
                                <strong>CSV Format Required:</strong><br>
                                <code>Question Text, Type (mcq/true_false), Marks, Option 1, Option 2, Option 3, Option 4, Correct Option (1-4)</code><br>
                                Note: Include a header row (it will be skipped).
                            </div>
                            <div class="form-group">
                                <label>Select CSV File</label>
                                <input type="file" name="csv_file" class="form-control-file" accept=".csv" required>
                            </div>
                            <div class="mt-3">
                                <a href="export_questions.php?quiz_id=<?php echo $quiz_id; ?>" class="btn btn-sm btn-outline-secondary"><i class="fas fa-download mr-1"></i> Download Sample CSV</a>
                            </div>
                            <div class="text-right mt-4 pb-2 border-top pt-3">
                                <button type="button" class="btn btn-link text-secondary" data-dismiss="modal">Close</button>
                                <button type="submit" class="btn btn-info px-4" style="border: 0;">Upload CSV</button>
                            </div>
                        </form>
                    </div>

                    <div class="tab-pane fade" id="bulkQ">
                        <form action="questions.php?quiz_id=<?php echo $quiz_id; ?>" method="POST">
                            <input type="hidden" name="bulk_add" value="1">
                            <div class="alert alert-success py-2" style="font-size: 0.9rem;">
                                <strong>How to paste:</strong> Copy your questions directly from an Excel sheet or Word Table and paste below.<br>
                                Keep this order: <b>Question Text | Option 1 | Option 2 | Option 3 | Option 4 | Correct Answer (1-4)</b>
                            </div>
                            <div class="form-group">
                                <label>Paste All Questions Here</label>
                                <textarea name="bulk_data" class="form-control" rows="8" placeholder="What is 2+2?    1    3    4    5    3
Capital of France?    London    Berlin    Paris    Rome    3" required></textarea>
                            </div>
                            <div class="text-right mt-4 pb-2 border-top pt-3">
                                <button type="button" class="btn btn-link text-secondary" data-dismiss="modal">Close</button>
                                <button type="submit" class="btn btn-success px-4" style="border: 0;">Save All Questions</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('questionType').addEventListener('change', function() {
    const container = document.getElementById('optionsContainer');
    if (this.value === 'true_false') {
        container.innerHTML = `
            <label>Options (Select the correct one)</label>
            <div class="option-row mb-2 d-flex align-items-center">
                <input type="radio" name="correct_option" value="0" class="mr-3" checked>
                <input type="text" name="options[]" class="form-control" value="True" readonly>
            </div>
            <div class="option-row mb-2 d-flex align-items-center">
                <input type="radio" name="correct_option" value="1" class="mr-3">
                <input type="text" name="options[]" class="form-control" value="False" readonly>
            </div>
        `;
    } else {
        container.innerHTML = `
            <label>Options (Select the correct one)</label>
            <div class="option-row mb-2 d-flex align-items-center">
                <input type="radio" name="correct_option" value="0" class="mr-3" checked>
                <input type="text" name="options[]" class="form-control" placeholder="Option 1" required>
            </div>
            <div class="option-row mb-2 d-flex align-items-center">
                <input type="radio" name="correct_option" value="1" class="mr-3">
                <input type="text" name="options[]" class="form-control" placeholder="Option 2" required>
            </div>
            <div class="option-row mb-2 d-flex align-items-center">
                <input type="radio" name="correct_option" value="2" class="mr-3">
                <input type="text" name="options[]" class="form-control" placeholder="Option 3">
            </div>
            <div class="option-row mb-2 d-flex align-items-center">
                <input type="radio" name="correct_option" value="3" class="mr-3">
                <input type="text" name="options[]" class="form-control" placeholder="Option 4">
            </div>
        `;
    }
});
</script>

<?php include 'views/layout/footer.php'; ?>

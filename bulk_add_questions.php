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

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bulk_add'])) {
    $bulk_data = trim($_POST['bulk_data']);
    $type = 'mcq'; // Assuming bulk is for MCQs

    if (!empty($bulk_data)) {
        $lines = explode("\n", $bulk_data);
        $added_count = 0;
        
        try {
            $pdo->beginTransaction();
            
            foreach ($lines as $line) {
                // Tab character separation (\t) is standard for copy-pasting from Excel
                $columns = explode("\t", trim($line));
                
                // We expect at least 6 columns: Question | Opt1 | Opt2 | Opt3 | Opt4 | Correct(1-4) | Marks
                // If they only have 4 options, Correct, and Marks, that's fine.
                // Let's make it flexible:
                // Col 0: Question Text
                // Col 1: Option 1
                // Col 2: Option 2
                // Col 3: Option 3 (optional)
                // Col 4: Option 4 (optional)
                // Col 5: Correct Option (1-4)
                // Col 6: Marks
                
                if (count($columns) >= 3) { // At least Question, 2 options, correct answer
                    $question_text = $columns[0];
                    $opt1 = isset($columns[1]) ? $columns[1] : '';
                    $opt2 = isset($columns[2]) ? $columns[2] : '';
                    $opt3 = isset($columns[3]) ? $columns[3] : '';
                    $opt4 = isset($columns[4]) ? $columns[4] : '';
                    
                    // Figure out correct option and marks depending on total columns
                    $total_cols = count($columns);
                    $marks = 1;
                    $correct_index = 0; // Default to Option 1
                    
                    if ($total_cols == 7) {
                        $correct_index = (int)$columns[5] - 1; // 1-based to 0-based
                        $marks = (int)$columns[6];
                    } elseif ($total_cols == 6) {
                        $correct_index = (int)$columns[5] - 1; 
                    }
                    
                    if (empty($question_text) || empty($opt1)) {
                        continue; // Skip empty rows
                    }

                    // Insert Question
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
            $_SESSION['success_msg'] = "$added_count Questions imported successfully!";
            header("Location: questions.php?quiz_id=" . $quiz_id);
            exit();
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Error: " . $e->getMessage();
        }
    } else {
        $error = "Please paste some data to import.";
    }
}

include 'views/layout/header.php';
include 'views/layout/sidebar.php';
?>

<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <h1>Bulk Import Questions</h1>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <?php if($error): ?>
                <div class="alert alert-danger shadow-sm"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="card shadow-sm border-0 mb-4" style="border-radius: 15px;">
                <div class="card-body bg-light rounded">
                    <h5><i class="fas fa-info-circle text-info"></i> How to use:</h5>
                    <p>1. Open Microsoft Excel or Google Sheets.</p>
                    <p>2. Create columns in this exact order: <strong>Question | Option 1 | Option 2 | Option 3 | Option 4 | Correct Answer (1 to 4) | Marks</strong></p>
                    <p>3. Select all the rows holding your questions, <strong>Copy (Ctrl+C)</strong>, and <strong>Paste (Ctrl+V)</strong> into the box below.</p>
                </div>
            </div>

            <div class="card shadow-sm border-0" style="border-radius: 15px;">
                <div class="card-body">
                    <form action="bulk_add_questions.php?quiz_id=<?php echo $quiz_id; ?>" method="POST">
                        <input type="hidden" name="bulk_add" value="1">
                        
                        <div class="form-group">
                            <label>Paste Excel Data Here (Tab Separated)</label>
                            <textarea name="bulk_data" class="form-control" rows="12" placeholder="Example:
What is 2+2?    1    3    4    5    3    1
Capital of France?    London    Berlin    Paris    Rome    3    1" required></textarea>
                        </div>
                        
                        <div class="text-right mt-4">
                            <a href="questions.php?quiz_id=<?php echo $quiz_id; ?>" class="btn btn-link text-secondary">Cancel</a>
                            <button type="submit" class="btn btn-success px-5 shadow" style="border: 0;">Import Questions</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
</div>

<?php include 'views/layout/footer.php'; ?>

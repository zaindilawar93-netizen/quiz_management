<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id']) || $_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: index.php");
    exit();
}

$quiz_id = (int)$_POST['quiz_id'];
$user_id = $_SESSION['user_id'];
$submitted_answers = isset($_POST['answers']) ? $_POST['answers'] : [];

try {
    $pdo->beginTransaction();

    // 1. Fetch Quiz Details
    $quizStmt = $pdo->prepare("SELECT * FROM quizzes WHERE id = ?");
    $quizStmt->execute([$quiz_id]);
    $quiz = $quizStmt->fetch();

    $checkAttempt = $pdo->prepare("SELECT id FROM attempts WHERE quiz_id = ? AND user_id = ?");
    $checkAttempt->execute([$quiz_id, $user_id]);
    if ($checkAttempt->fetch()) {
        die("You have already submitted an attempt for this quiz.");
    }

    // 2. Start Attempt
    $start_time = date('Y-m-d H:i:s'); // In a real app, you'd track this from when they opened the page
    
    $s_name = isset($_POST['student_info_name']) ? $_POST['student_info_name'] : '';
    $s_roll = isset($_POST['student_info_roll_no']) ? $_POST['student_info_roll_no'] : '';
    $s_class = isset($_POST['student_info_class']) ? $_POST['student_info_class'] : '';
    $s_reg = isset($_POST['student_info_reg_no']) ? $_POST['student_info_reg_no'] : '';

    $stmt = $pdo->prepare("INSERT INTO attempts (quiz_id, user_id, student_info_name, student_info_roll_no, student_info_class, student_info_reg_no, start_time, result) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
    $stmt->execute([$quiz_id, $user_id, $s_name, $s_roll, $s_class, $s_reg, $start_time]);
    $attempt_id = $pdo->lastInsertId();

    $total_score = 0;

    // 3. Process each question
    $questionsStmt = $pdo->prepare("SELECT * FROM questions WHERE quiz_id = ?");
    $questionsStmt->execute([$quiz_id]);
    $questions = $questionsStmt->fetchAll();

    foreach ($questions as $q) {
        $selected_option_id = isset($submitted_answers[$q['id']]) ? (int)$submitted_answers[$q['id']] : null;
        $is_correct = 0;
        $marks_obtained = 0;

        if ($selected_option_id) {
            // Check if correct
            $optStmt = $pdo->prepare("SELECT is_correct FROM options WHERE id = ? AND question_id = ?");
            $optStmt->execute([$selected_option_id, $q['id']]);
            $option = $optStmt->fetch();

            if ($option && $option['is_correct']) {
                $is_correct = 1;
                $marks_obtained = $q['marks'];
                $total_score += $marks_obtained;
            }
        }

        // Save answer
        $ansStmt = $pdo->prepare("INSERT INTO answers (attempt_id, question_id, selected_option, is_correct, marks_obtained) VALUES (?, ?, ?, ?, ?)");
        $ansStmt->execute([$attempt_id, $q['id'], $selected_option_id, $is_correct, $marks_obtained]);
    }

    // 4. Finalize Attempt
    $result = ($total_score >= $quiz['passing_marks']) ? 'pass' : 'fail';
    $end_time = date('Y-m-d H:i:s');
    
    $updateStmt = $pdo->prepare("UPDATE attempts SET end_time = ?, score = ?, result = ? WHERE id = ?");
    $updateStmt->execute([$end_time, $total_score, $result, $attempt_id]);

    // 5. Update Assignment Status
    $assignStmt = $pdo->prepare("UPDATE quiz_assignments SET status = 'attempted' WHERE quiz_id = ? AND user_id = ?");
    $assignStmt->execute([$quiz_id, $user_id]);

    $pdo->commit();
    header("Location: quiz_result.php?attempt_id=" . $attempt_id);

} catch (Exception $e) {
    $pdo->rollBack();
    die("Submission Error: " . $e->getMessage());
}
?>

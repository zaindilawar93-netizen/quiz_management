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

// Fetch Quiz
$stmt = $pdo->prepare("SELECT title FROM quizzes WHERE id = ?");
$stmt->execute([$quiz_id]);
$quiz = $stmt->fetch();

if (!$quiz) {
    header("Location: quizzes.php");
    exit();
}

// Fetch Questions
$stmt = $pdo->prepare("SELECT * FROM questions WHERE quiz_id = ? ORDER BY id ASC");
$stmt->execute([$quiz_id]);
$questions = $stmt->fetchAll();

// Setup headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=Quiz_' . $quiz_id . '_Questions.csv');

$output = fopen('php://output', 'w');

// Write the header row
fputcsv($output, ['Question Text', 'Type', 'Marks', 'Option 1', 'Option 2', 'Option 3', 'Option 4', 'Correct Option (1-4)']);

foreach ($questions as $q) {
    // Fetch options
    $stmt_opt = $pdo->prepare("SELECT * FROM options WHERE question_id = ? ORDER BY id ASC");
    $stmt_opt->execute([$q['id']]);
    $options = $stmt_opt->fetchAll();
    
    $opt1 = isset($options[0]) ? $options[0]['option_text'] : '';
    $opt2 = isset($options[1]) ? $options[1]['option_text'] : '';
    $opt3 = isset($options[2]) ? $options[2]['option_text'] : '';
    $opt4 = isset($options[3]) ? $options[3]['option_text'] : '';
    
    $correct_index = 1; // Default
    foreach ($options as $index => $opt) {
        if ($opt['is_correct']) {
            $correct_index = $index + 1;
            break;
        }
    }
    
    fputcsv($output, [
        $q['question_text'],
        $q['type'],
        $q['marks'],
        $opt1,
        $opt2,
        $opt3,
        $opt4,
        $correct_index
    ]);
}

fclose($output);
logSystemActivity($pdo, 'Exported CSV', "Exported questions for Quiz ID: $quiz_id");
exit();

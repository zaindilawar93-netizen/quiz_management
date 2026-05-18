<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] != 'admin' && $_SESSION['user_role'] != 'teacher')) {
    header("Location: index.php");
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$quiz_id = isset($_GET['quiz_id']) ? (int)$_GET['quiz_id'] : 0;

if ($id > 0 && $quiz_id > 0) {
    try {
        $pdo->beginTransaction();

        // 1. Fetch original question
        $stmt = $pdo->prepare("SELECT * FROM questions WHERE id = ?");
        $stmt->execute([$id]);
        $question = $stmt->fetch();

        if ($question) {
            // 2. Insert new duplicate question
            $stmt = $pdo->prepare("INSERT INTO questions (quiz_id, question_text, type, marks) VALUES (?, ?, ?, ?)");
            $stmt->execute([$quiz_id, $question['question_text'] . ' (Copy)', $question['type'], $question['marks']]);
            $new_question_id = $pdo->lastInsertId();

            // 3. Fetch original options
            $stmt = $pdo->prepare("SELECT * FROM options WHERE question_id = ?");
            $stmt->execute([$id]);
            $options = $stmt->fetchAll();

            // 4. Insert new duplicate options
            foreach ($options as $opt) {
                $stmt = $pdo->prepare("INSERT INTO options (question_id, option_text, is_correct) VALUES (?, ?, ?)");
                $stmt->execute([$new_question_id, $opt['option_text'], $opt['is_correct']]);
            }

            $pdo->commit();
            
            $_SESSION['success_msg'] = "Question duplicated successfully!";
        } else {
            $pdo->rollBack();
        }

    } catch (PDOException $e) {
        $pdo->rollBack();
    }
}

header("Location: questions.php?quiz_id=" . $quiz_id);
exit();
?>

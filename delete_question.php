<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] != 'admin' && $_SESSION['user_role'] != 'teacher')) {
    header("Location: index.php");
    exit();
}

if (isset($_GET['id']) && isset($_GET['quiz_id'])) {
    $id = $_GET['id'];
    $quiz_id = $_GET['quiz_id'];
    
    try {
        $stmt = $pdo->prepare("DELETE FROM questions WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: questions.php?quiz_id=" . $quiz_id . "&msg=deleted");
    } catch (PDOException $e) {
        die("Error deleting question: " . $e->getMessage());
    }
} else {
    header("Location: quizzes.php");
}
?>

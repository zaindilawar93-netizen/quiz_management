<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] != 'admin' && $_SESSION['user_role'] != 'teacher')) {
    header("Location: index.php");
    exit();
}

$attempt_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($attempt_id > 0) {
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT quiz_id, user_id FROM attempts WHERE id = ?");
        $stmt->execute([$attempt_id]);
        $attempt = $stmt->fetch();

        if ($attempt) {
            $quiz_id = $attempt['quiz_id'];
            $allowed = false;

            if ($_SESSION['user_role'] == 'admin') {
                $allowed = true;
            } else {
                $qStmt = $pdo->prepare("SELECT created_by FROM quizzes WHERE id = ?");
                $qStmt->execute([$quiz_id]);
                $quiz = $qStmt->fetch();

                $chkStmt = $pdo->prepare("SELECT 1 FROM quiz_checkers WHERE quiz_id = ? AND user_id = ?");
                $chkStmt->execute([$quiz_id, $_SESSION['user_id']]);

                if ($quiz && ($quiz['created_by'] == $_SESSION['user_id'] || $chkStmt->fetch())) {
                    $allowed = true;
                }
            }

            if ($allowed) {
                // Delete the attempt
                $delStmt = $pdo->prepare("DELETE FROM attempts WHERE id = ?");
                $delStmt->execute([$attempt_id]);

                // Also update the 'quiz_assignments' table status back to pending, if needed
                $assStmt = $pdo->prepare("UPDATE quiz_assignments SET status = 'pending' WHERE quiz_id = ? AND user_id = ?");
                $assStmt->execute([$quiz_id, $attempt['user_id']]);

                $_SESSION['success_msg'] = "Attempt deleted! The student can now retake this quiz.";
            }
        }
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
    }
}

header("Location: admin_attempts.php");
exit();

<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] != 'admin' && $_SESSION['user_role'] != 'teacher')) {
    header("Location: index.php");
    exit();
}

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    try {
        $stmt = $pdo->prepare("DELETE FROM quiz_assignments WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: assignments.php?msg=deleted");
    } catch (PDOException $e) {
        die("Error removing assignment: " . $e->getMessage());
    }
} else {
    header("Location: assignments.php");
}
?>

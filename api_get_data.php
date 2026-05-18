<?php
header('Content-Type: application/json');
require_once 'config/database.php';

$action = $_GET['action'] ?? '';

if ($action === 'get_classes') {
    $dept_id = intval($_GET['department_id'] ?? 0);
    try {
        $stmt = $pdo->prepare("SELECT id, name FROM classes WHERE department_id = ? ORDER BY name ASC");
        $stmt->execute([$dept_id]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    } catch (PDOException $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
} elseif ($action === 'get_courses') {
    $class_id = intval($_GET['class_id'] ?? 0);
    try {
        $stmt = $pdo->prepare("SELECT id, name FROM courses WHERE class_id = ? ORDER BY name ASC");
        $stmt->execute([$class_id]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    } catch (PDOException $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
} else {
    echo json_encode(['error' => 'Invalid action']);
}

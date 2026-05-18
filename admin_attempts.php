<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] != 'admin' && $_SESSION['user_role'] != 'teacher')) {
    header("Location: index.php");
    exit();
}

$success_msg = '';
if (isset($_SESSION['success_msg'])) {
    $success_msg = $_SESSION['success_msg'];
    unset($_SESSION['success_msg']);
}

if ($_SESSION['user_role'] == 'admin') {
    $stmt = $pdo->query("
        SELECT a.*, u.name as user_name, q.title as quiz_title, q.total_marks as quiz_total
        FROM attempts a
        JOIN users u ON a.user_id = u.id
        JOIN quizzes q ON a.quiz_id = q.id
        ORDER BY a.start_time DESC
    ");
    $attempts = $stmt->fetchAll();
} else {
    $stmt = $pdo->prepare("
        SELECT DISTINCT a.*, u.name as user_name, q.title as quiz_title, q.total_marks as quiz_total
        FROM attempts a
        JOIN users u ON a.user_id = u.id
        JOIN quizzes q ON a.quiz_id = q.id
        LEFT JOIN quiz_checkers qc ON q.id = qc.quiz_id
        WHERE q.created_by = ? OR qc.user_id = ?
        ORDER BY a.start_time DESC
    ");
    $stmt->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
    $attempts = $stmt->fetchAll();
}

include 'views/layout/header.php';
include 'views/layout/sidebar.php';
?>

<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <h1>All Quiz Attempts</h1>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <?php if($success_msg): ?>
                <div class="alert alert-success shadow-sm">
                    <i class="fas fa-check-circle mr-2"></i> <?php echo $success_msg; ?>
                </div>
            <?php endif; ?>
            <div class="card shadow-sm border-0" style="border-radius: 15px;">
                <div class="card-body">
                    <table class="table table-hover">
                        <thead class="text-secondary">
                            <tr>
                                <th>Attempt ID</th>
                                <th>Student</th>
                                <th>Quiz Name</th>
                                <th>Score</th>
                                <th>Result</th>
                                <th>Start Time</th>
                                <th>End Time</th>
                                <th class="text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($attempts)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-5">No attempts yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($attempts as $a): ?>
                                    <tr>
                                        <td>#<?php echo $a['id']; ?></td>
                                        <td>
                                            <span class="font-weight-bold"><?php echo !empty($a['student_info_name']) ? htmlspecialchars($a['student_info_name']) : htmlspecialchars($a['user_name']); ?></span>
                                            <?php if (!empty($a['student_info_roll_no'])): ?>
                                                <br><small class="text-muted">Roll: <?php echo htmlspecialchars($a['student_info_roll_no']); ?> | Reg: <?php echo htmlspecialchars($a['student_info_reg_no']); ?> | Class: <?php echo htmlspecialchars($a['student_info_class']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($a['quiz_title']); ?></td>
                                        <td><?php echo $a['score']; ?> / <?php echo $a['quiz_total']; ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo ($a['result'] == 'pass') ? 'success' : (($a['result'] == 'fail') ? 'danger' : 'warning'); ?>">
                                                <?php echo strtoupper($a['result']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('Y-m-d H:i', strtotime($a['start_time'])); ?></td>
                                        <td><?php echo $a['end_time'] ? date('Y-m-d H:i', strtotime($a['end_time'])) : 'In Progress'; ?></td>
                                        <td class="text-right">
                                            <button type="button" class="btn btn-sm btn-outline-danger" title="Delete Attempt (Allow Retake)" onclick="deleteAttempt(<?php echo $a['id']; ?>)">
                                                <i class="fas fa-redo-alt mr-1"></i> Retake
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
function deleteAttempt(id) {
    if(confirm('Are you sure you want to delete this student\'s attempt? This will permanently erase their test score, but will allow them to retake the quiz!')) {
        window.location.href = 'delete_attempt.php?id=' + id;
    }
}
</script>

<?php include 'views/layout/footer.php'; ?>

<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] != 'admin' && $_SESSION['user_role'] != 'teacher')) {
    header("Location: index.php");
    exit();
}

// Handle Result Declaration Toggle
$success_msg = '';

if (isset($_SESSION['success_msg'])) {
    $success_msg = $_SESSION['success_msg'];
    unset($_SESSION['success_msg']);
}

if (isset($_GET['toggle_publish']) && isset($_GET['quiz_id'])) {
    $toggle_quiz_id = (int)$_GET['quiz_id'];
    $new_publish_status = (int)$_GET['toggle_publish'];
    
    $allowed = false;
    if ($_SESSION['user_role'] == 'admin') {
        $allowed = true;
    } else {
        $chkStmt = $pdo->prepare("SELECT 1 FROM quizzes q LEFT JOIN quiz_checkers qc ON q.id = qc.quiz_id AND qc.user_id = ? WHERE q.id = ? AND (q.created_by = ? OR qc.id IS NOT NULL)");
        $chkStmt->execute([$_SESSION['user_id'], $toggle_quiz_id, $_SESSION['user_id']]);
        if ($chkStmt->fetch()) $allowed = true;
    }
    
    if ($allowed) {
        $pdo->prepare("UPDATE quizzes SET publish_results = ? WHERE id = ?")->execute([$new_publish_status, $toggle_quiz_id]);
        $success_msg = $new_publish_status ? "Results have been PUBLISHED for students!" : "Results have been HIDDEN from students!";
    }
}

// Fetch quizzes based on role
if ($_SESSION['user_role'] == 'admin') {
    $stmt = $pdo->query("
        SELECT q.*, u.name as creator_name, c.name as category_name, 
        (SELECT COUNT(*) FROM questions WHERE quiz_id = q.id) as question_count
        FROM quizzes q
        LEFT JOIN users u ON q.created_by = u.id
        LEFT JOIN categories c ON q.category_id = c.id
        ORDER BY q.created_at DESC
    ");
    $quizzes = $stmt->fetchAll();
} else {
    $stmt = $pdo->prepare("
        SELECT DISTINCT q.*, u.name as creator_name, c.name as category_name, 
        (SELECT COUNT(*) FROM questions WHERE quiz_id = q.id) as question_count
        FROM quizzes q
        LEFT JOIN users u ON q.created_by = u.id
        LEFT JOIN categories c ON q.category_id = c.id
        LEFT JOIN quiz_checkers qc ON q.id = qc.quiz_id
        WHERE q.created_by = ? OR qc.user_id = ?
        ORDER BY q.created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
    $quizzes = $stmt->fetchAll();
}

include 'views/layout/header.php';
include 'views/layout/sidebar.php';
?>

<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Manage Quizzes</h1>
                </div>
                <div class="col-sm-6 text-right">
                    <a href="create_quiz.php" class="btn btn-primary shadow-sm" style="background: var(--primary-gradient); border: 0;">
                        <i class="fas fa-plus mr-2"></i> Create New Quiz
                    </a>
                </div>
            </div>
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
                    <table id="quizTable" class="table table-hover">
                        <thead class="text-secondary">
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Category</th>
                                <th>Questions</th>
                                <th>Time Limit</th>
                                <th>Passing Marks</th>
                                <th>Status</th>
                                <th>Results</th>
                                <th>Created By</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($quizzes)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted">No quizzes found. Create your first quiz now!</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($quizzes as $quiz): ?>
                                    <tr>
                                        <td>#<?php echo $quiz['id']; ?></td>
                                        <td>
                                            <span class="font-weight-bold text-dark"><?php echo htmlspecialchars($quiz['title']); ?></span>
                                            <br><small class="text-muted"><?php echo substr(htmlspecialchars($quiz['description']), 0, 50); ?>...</small>
                                        </td>
                                        <td>
                                            <?php if (!empty($quiz['category_name'])): ?>
                                                <span class="badge badge-secondary"><?php echo htmlspecialchars($quiz['category_name']); ?></span>
                                            <?php else: ?>
                                                <span class="text-muted small">Uncategorized</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="badge badge-info"><?php echo $quiz['question_count']; ?> Qs</span></td>
                                        <td><?php echo $quiz['time_limit']; ?> mins</td>
                                        <td><?php echo $quiz['passing_marks']; ?> / <?php echo $quiz['total_marks']; ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo ($quiz['status'] == 'published') ? 'success' : (($quiz['status'] == 'draft') ? 'warning' : 'secondary'); ?>">
                                                <?php echo ucfirst($quiz['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($quiz['publish_results']): ?>
                                                <span class="badge badge-success"><i class="fas fa-check"></i> Declared</span>
                                            <?php else: ?>
                                                <span class="badge badge-secondary"><i class="fas fa-eye-slash"></i> Hidden</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $quiz['creator_name']; ?></td>
                                        <td class="text-right">
                                            <div class="btn-group">
                                                <a href="questions.php?quiz_id=<?php echo $quiz['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit Questions">
                                                    <i class="fas fa-list"></i>
                                                </a>
                                                <a href="edit_quiz.php?id=<?php echo $quiz['id']; ?>" class="btn btn-sm btn-outline-info" title="Edit Settings">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="assignments.php?quiz_id=<?php echo $quiz['id']; ?>" class="btn btn-sm btn-outline-warning" title="Assign Quiz">
                                                    <i class="fas fa-user-plus"></i>
                                                </a>
                                                <?php if ($quiz['publish_results']): ?>
                                                    <a href="quizzes.php?toggle_publish=0&quiz_id=<?php echo $quiz['id']; ?>" class="btn btn-sm btn-success" title="Hide Results">
                                                        <i class="fas fa-bullhorn"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <a href="quizzes.php?toggle_publish=1&quiz_id=<?php echo $quiz['id']; ?>" class="btn btn-sm btn-outline-secondary" title="Declare Results">
                                                        <i class="fas fa-bullhorn"></i>
                                                    </a>
                                                <?php endif; ?>
                                                <button type="button" class="btn btn-sm btn-outline-danger" title="Delete" onclick="deleteQuiz(<?php echo $quiz['id']; ?>)">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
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
function deleteQuiz(id) {
    if(confirm('Are you sure you want to delete this quiz and all its questions?')) {
        window.location.href = 'delete_quiz.php?id=' + id;
    }
}
</script>

<?php include 'views/layout/footer.php'; ?>

<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'student') {
    header("Location: login.php");
    exit();
}

$user_name = $_SESSION['user_name'];

// Fetch Completed Quizzes
$stmt = $pdo->prepare("
    SELECT a.*, q.title as quiz_title, q.publish_results 
    FROM attempts a 
    JOIN quizzes q ON a.quiz_id = q.id
    WHERE a.user_id = ? 
    ORDER BY a.end_time DESC
");
$stmt->execute([$_SESSION['user_id']]);
$completed_quizzes = $stmt->fetchAll();

include 'views/layout/header.php';
include 'views/layout/sidebar.php';
?>

<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0 font-weight-bold">My Quiz Results</h1>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="card shadow-md border-0" style="border-radius: 15px;">
                        <div class="card-body p-0">
                            <table class="table table-hover mb-0">
                                <thead class="bg-light text-secondary">
                                    <tr>
                                        <th class="pl-4">Quiz Title</th>
                                        <th>Date Taken</th>
                                        <th>Score</th>
                                        <th>Status/Result</th>
                                        <th class="text-right pr-4">Details</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($completed_quizzes)): ?>
                                        <tr>
                                            <td colspan="5" class="text-center py-5 text-muted">
                                                <i class="fas fa-file-alt fa-3x mb-3 text-light"></i><br>
                                                You haven't completed any quizzes yet.
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($completed_quizzes as $cq): ?>
                                            <tr>
                                                <td class="pl-4 font-weight-bold align-middle"><?php echo htmlspecialchars($cq['quiz_title']); ?></td>
                                                <td class="align-middle"><?php echo date('F j, Y - H:i', strtotime($cq['end_time'])); ?></td>
                                                <td class="align-middle">
                                                    <?php echo $cq['publish_results'] ? '<span class="font-weight-bold p-1">'.$cq['score'].'</span>' : '<span class="text-muted"><i class="fas fa-eye-slash"></i> Hidden</span>'; ?>
                                                </td>
                                                <td class="align-middle">
                                                    <?php if ($cq['publish_results']): ?>
                                                    <span class="badge badge-<?php echo ($cq['result'] == 'pass') ? 'success' : 'danger'; ?> p-2 px-3 shadow-sm">
                                                        <?php echo strtoupper($cq['result']); ?>
                                                    </span>
                                                    <?php else: ?>
                                                    <span class="badge badge-secondary p-2 px-3 shadow-sm">PENDING</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-right pr-4 align-middle">
                                                    <?php if ($cq['publish_results'] && $cq['result'] == 'pass'): ?>
                                                        <a href="certificate.php?attempt_id=<?php echo $cq['id']; ?>" target="_blank" class="btn btn-warning btn-sm rounded-pill px-3 shadow-sm mr-1">
                                                            <i class="fas fa-certificate mr-1"></i> Certificate
                                                        </a>
                                                    <?php endif; ?>
                                                    <a href="quiz_result.php?attempt_id=<?php echo $cq['id']; ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3 shadow-sm">
                                                        View Result <i class="fas fa-arrow-right ml-1"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<?php include 'views/layout/footer.php'; ?>

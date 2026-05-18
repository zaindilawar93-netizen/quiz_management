<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$attempt_id = isset($_GET['attempt_id']) ? (int)$_GET['attempt_id'] : 0;

$stmt = $pdo->prepare("
    SELECT a.*, q.title as quiz_title, q.total_marks as quiz_total, q.passing_marks, q.publish_results 
    FROM attempts a 
    JOIN quizzes q ON a.quiz_id = q.id 
    WHERE a.id = ? AND a.user_id = ?
");
$stmt->execute([$attempt_id, $_SESSION['user_id']]);
$attempt = $stmt->fetch();

if (!$attempt) {
    die("Result not found.");
}

include 'views/layout/header.php';
include 'views/layout/sidebar.php';
?>

<div class="content-wrapper">
    <section class="content mt-5">
        <div class="container-fluid">
            <div class="row justify-content-center">
                <div class="col-md-8 text-center">
                    <div class="card shadow-lg border-0" style="border-radius: 25px; overflow: hidden;">
                        <div class="card-header py-5" style="background: var(--primary-gradient);">
                            <h2 class="text-white font-weight-bold mb-0">Quiz Result</h2>
                            <p class="text-white-50 mt-2"><?php echo htmlspecialchars($attempt['quiz_title']); ?></p>
                        </div>
                        <div class="card-body p-5">
                            
                            <?php if (!empty($attempt['student_info_name'])): ?>
                                <div class="text-left bg-light p-3 rounded mb-4 border-left" style="border-left-width: 4px !important; border-left-color: #667eea !important;">
                                    <div class="row">
                                        <div class="col-md-6"><small class="text-muted d-block">Student Name</small><strong><?php echo htmlspecialchars($attempt['student_info_name']); ?></strong></div>
                                        <div class="col-md-6"><small class="text-muted d-block">Roll Number</small><strong><?php echo htmlspecialchars($attempt['student_info_roll_no']); ?></strong></div>
                                        <div class="col-md-6 mt-2"><small class="text-muted d-block">Class / Section</small><strong><?php echo htmlspecialchars($attempt['student_info_class']); ?></strong></div>
                                        <div class="col-md-6 mt-2"><small class="text-muted d-block">Registration No</small><strong><?php echo htmlspecialchars($attempt['student_info_reg_no']); ?></strong></div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if (!$attempt['publish_results']): ?>
                                <div class="mb-5">
                                    <div class="display-1 text-info mb-3"><i class="fas fa-clock"></i></div>
                                    <h1 class="font-weight-bold text-info">SUBMITTED SUCCESSFULLY</h1>
                                    <p class="lead">Your results are currently hidden and will be available once the teacher publishes them.</p>
                                </div>
                            <?php else: ?>
                                <div class="mb-5">
                                    <?php if ($attempt['result'] == 'pass'): ?>
                                        <div class="display-1 text-success mb-3"><i class="fas fa-check-circle"></i></div>
                                        <h1 class="font-weight-bold text-success">CONGRATULATIONS!</h1>
                                        <p class="lead">You have successfully passed the quiz.</p>
                                    <?php else: ?>
                                        <div class="display-1 text-danger mb-3"><i class="fas fa-times-circle"></i></div>
                                        <h1 class="font-weight-bold text-danger">BETTER LUCK NEXT TIME!</h1>
                                        <p class="lead">You did not reach the passing marks.</p>
                                    <?php endif; ?>
                                </div>

                                <div class="row bg-light rounded-pill py-3 px-4 mb-5 mx-0 shadow-sm">
                                    <div class="col-4 border-right">
                                        <h5 class="text-muted small text-uppercase mb-1">Score</h5>
                                        <h3 class="font-weight-bold mb-0 text-primary"><?php echo $attempt['score']; ?> / <?php echo $attempt['quiz_total']; ?></h3>
                                    </div>
                                    <div class="col-4 border-right">
                                        <h5 class="text-muted small text-uppercase mb-1">Percentage</h5>
                                        <h3 class="font-weight-bold mb-0 text-info"><?php echo round(($attempt['score'] / $attempt['quiz_total']) * 100); ?>%</h3>
                                    </div>
                                    <div class="col-4">
                                        <h5 class="text-muted small text-uppercase mb-1">Status</h5>
                                        <h3 class="font-weight-bold mb-0 <?php echo ($attempt['result'] == 'pass') ? 'text-success' : 'text-danger'; ?>">
                                            <?php echo strtoupper($attempt['result']); ?>
                                        </h3>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div class="d-flex justify-content-center">
                                <a href="index.php" class="btn btn-primary btn-lg px-5 shadow-sm rounded-pill" style="background: var(--primary-gradient); border: 0;">Back to Dashboard</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<?php include 'views/layout/footer.php'; ?>

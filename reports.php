<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] != 'admin' && $_SESSION['user_role'] != 'teacher')) {
    header("Location: index.php");
    exit();
}

// Basic Analytics Data
$total_students = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
$total_published_quizzes = $pdo->query("SELECT COUNT(*) FROM quizzes WHERE status = 'published'")->fetchColumn();

// Pass vs Fail Ratio
$passed = $pdo->query("SELECT COUNT(*) FROM attempts WHERE result = 'pass'")->fetchColumn();
$failed = $pdo->query("SELECT COUNT(*) FROM attempts WHERE result = 'fail'")->fetchColumn();

// Engagement: Attempts per quiz
$quiz_engagement = $pdo->query("
    SELECT q.title, COUNT(a.id) as attempt_count, AVG(a.score) as avg_score
    FROM quizzes q
    LEFT JOIN attempts a ON q.id = a.quiz_id
    GROUP BY q.id
    ORDER BY attempt_count DESC
    LIMIT 5
")->fetchAll();

include 'views/layout/header.php';
include 'views/layout/sidebar.php';
?>

<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <h1>Analytics & Reports</h1>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-6">
                    <div class="card shadow-sm border-0 mb-4" style="border-radius: 15px;">
                        <div class="card-body text-center py-5">
                            <h3 class="font-weight-bold text-success display-4"><?php echo $passed; ?></h3>
                            <p class="text-muted text-uppercase">Total Passed Attempts</p>
                            <hr>
                            <h3 class="font-weight-bold text-danger display-4"><?php echo $failed; ?></h3>
                            <p class="text-muted text-uppercase">Total Failed Attempts</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card shadow-sm border-0 mb-4" style="border-radius: 15px;">
                        <div class="card-header bg-white border-bottom-0">
                            <h4 class="font-weight-bold">Quiz Engagement (Top 5)</h4>
                        </div>
                        <div class="card-body p-0">
                            <ul class="list-group list-group-flush">
                                <?php foreach ($quiz_engagement as $qe): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center border-0 px-4 py-3">
                                        <span class="font-weight-bold"><?php echo htmlspecialchars($qe['title']); ?></span>
                                        <div>
                                            <span class="badge badge-primary badge-pill mr-2"><?php echo $qe['attempt_count']; ?> Attempts</span>
                                            <span class="badge badge-info badge-pill">Avg: <?php echo round($qe['avg_score'], 1); ?> pt</span>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-12 text-center text-muted py-5">
                    <i class="fas fa-chart-line fa-4x mb-3 text-light"></i>
                    <h5>More detailed graphical reports coming soon!</h5>
                </div>
            </div>
        </div>
    </section>
</div>

<?php include 'views/layout/footer.php'; ?>

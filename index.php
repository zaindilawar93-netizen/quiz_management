<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_role = $_SESSION['user_role'];

if ($user_role == 'admin' || $user_role == 'teacher') {
    // Admin/Teacher Stats
    $total_quizzes = $pdo->query("SELECT COUNT(*) FROM quizzes")->fetchColumn();
    $total_questions = $pdo->query("SELECT COUNT(*) FROM questions")->fetchColumn();
    $total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $total_attempts = $pdo->query("SELECT COUNT(*) FROM attempts")->fetchColumn();

    // Recent attempts
    $stmt = $pdo->prepare("
        SELECT a.*, u.name as user_name, q.title as quiz_title 
        FROM attempts a 
        JOIN users u ON a.user_id = u.id 
        JOIN quizzes q ON a.quiz_id = q.id 
        ORDER BY a.start_time DESC LIMIT 5
    ");
    $stmt->execute();
    $recent_attempts = $stmt->fetchAll();
} else {
    // Student Dashboard: Fetch Assigned Quizzes
    $stmt = $pdo->prepare("
        SELECT qa.*, q.title as quiz_title, q.time_limit, q.total_marks,
        (SELECT COUNT(*) FROM questions WHERE quiz_id = q.id) as q_count
        FROM quiz_assignments qa
        JOIN quizzes q ON qa.quiz_id = q.id
        WHERE qa.user_id = ? AND qa.status = 'pending'
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $assigned_quizzes = $stmt->fetchAll();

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
}

include 'views/layout/header.php';
include 'views/layout/sidebar.php';
?>

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0"><?php echo ($user_role == 'admin') ? 'Admin Dashboard' : (($user_role == 'teacher') ? 'Teacher Dashboard' : 'Student Dashboard'); ?></h1>
                </div>
            </div>
        </div>
    </div>

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">
            
            <?php if ($user_role == 'admin' || $user_role == 'teacher'): ?>
            <!-- Admin View -->
            <div class="row">
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-info">
                        <div class="inner">
                            <h3><?php echo $total_quizzes; ?></h3>
                            <p>Total Quizzes</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-book"></i>
                        </div>
                        <a href="quizzes.php" class="small-box-footer">More info <i class="fas fa-arrow-circle-right"></i></a>
                    </div>
                </div>
                <!-- ... other stat boxes ... -->
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-success">
                        <div class="inner">
                            <h3><?php echo $total_questions; ?></h3>
                            <p>Total Questions</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-question-circle"></i>
                        </div>
                        <a href="questions.php" class="small-box-footer">More info <i class="fas fa-arrow-circle-right"></i></a>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-warning">
                        <div class="inner">
                            <h3><?php echo $total_users; ?></h3>
                            <p>Total Users</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <a href="users.php" class="small-box-footer">More info <i class="fas fa-arrow-circle-right"></i></a>
                        <a href="users.php" class="small-box-footer bg-dark" style="border-top: 1px solid rgba(0,0,0,0.1);">
                            <i class="fas fa-plus-circle mr-1"></i> Add New User
                        </a>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-danger">
                        <div class="inner">
                            <h3><?php echo $total_attempts; ?></h3>
                            <p>Recent Attempts</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-history"></i>
                        </div>
                        <a href="admin_attempts.php" class="small-box-footer">More info <i class="fas fa-arrow-circle-right"></i></a>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-7">
                    <div class="card shadow-sm border-0" style="border-radius: 15px;">
                        <div class="card-header bg-transparent">
                            <h3 class="card-title font-weight-bold">Recent Quiz Attempts</h3>
                        </div>
                        <div class="card-body">
                            <table class="table table-hover">
                                <thead class="text-secondary">
                                    <tr>
                                        <th>User</th>
                                        <th>Quiz</th>
                                        <th>Score</th>
                                        <th>Result</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($recent_attempts)): ?>
                                        <tr>
                                            <td colspan="4" class="text-center py-4">No recent activity.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($recent_attempts as $attempt): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($attempt['user_name']); ?></td>
                                                <td><?php echo htmlspecialchars($attempt['quiz_title']); ?></td>
                                                <td><span class="font-weight-bold"><?php echo $attempt['score']; ?></span></td>
                                                <td>
                                                    <span class="badge badge-<?php echo ($attempt['result'] == 'pass') ? 'success' : (($attempt['result'] == 'fail') ? 'danger' : 'warning'); ?>">
                                                        <?php echo ucfirst($attempt['result']); ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-md-5">
                    <div class="card shadow-sm border-0" style="border-radius: 15px;">
                        <div class="card-header bg-transparent">
                            <h3 class="card-title font-weight-bold">System Overview</h3>
                        </div>
                        <div class="card-body">
                            <canvas id="overviewChart" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    var ctx = document.getElementById('overviewChart').getContext('2d');
                    var overviewChart = new Chart(ctx, {
                        type: 'doughnut',
                        data: {
                            labels: ['Quizzes', 'Questions', 'Users', 'Attempts'],
                            datasets: [{
                                data: [<?php echo $total_quizzes; ?>, <?php echo $total_questions; ?>, <?php echo $total_users; ?>, <?php echo $total_attempts; ?>],
                                backgroundColor: [
                                    '#17a2b8', // Info
                                    '#28a745', // Success
                                    '#ffc107', // Warning
                                    '#dc3545'  // Danger
                                ],
                                borderWidth: 0,
                                hoverOffset: 5
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    labels: { padding: 20, font: { size: 13, family: "'Source Sans Pro', sans-serif" } }
                                }
                            },
                            cutout: '70%'
                        }
                    });
                });
            </script>

            <?php else: ?>
            <!-- Student View -->
            <div class="row">
                <div class="col-md-12">
                    <h4 class="mb-3 font-weight-bold">Assigned Quizzes</h4>
                    <div class="row">
                        <?php if (empty($assigned_quizzes)): ?>
                            <div class="col-12">
                                <div class="alert alert-info shadow-sm">No quizzes assigned to you at the moment.</div>
                            </div>
                        <?php else: ?>
                            <?php foreach ($assigned_quizzes as $aq): ?>
                                <div class="col-md-4">
                                    <div class="card shadow-sm border-0" style="border-radius: 15px; border-top: 4px solid #667eea !important;">
                                        <div class="card-body">
                                            <h5 class="font-weight-bold"><?php echo htmlspecialchars($aq['quiz_title']); ?></h5>
                                            <p class="text-muted small">Questions: <?php echo $aq['q_count']; ?> | Time: <?php echo $aq['time_limit']; ?> mins</p>
                                            <hr>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span class="text-secondary small">Total Marks: <?php echo $aq['total_marks']; ?></span>
                                                <a href="take_quiz.php?id=<?php echo $aq['quiz_id']; ?>" class="btn btn-primary btn-sm px-4 shadow-sm" style="background: var(--primary-gradient); border: 0;">
                                                    Start Quiz
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="row mt-4">
                <div class="col-md-12">
                    <h4 class="mb-3 font-weight-bold">My Recent Results</h4>
                    <div class="card shadow-sm border-0" style="border-radius: 15px;">
                        <div class="card-body p-0">
                            <table class="table table-hover mb-0">
                                <thead class="bg-light text-secondary">
                                    <tr>
                                        <th class="pl-4">Quiz Title</th>
                                        <th>Score</th>
                                        <th>Result</th>
                                        <th>Date Taken</th>
                                        <th class="text-right pr-4">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($completed_quizzes)): ?>
                                        <tr>
                                            <td colspan="5" class="text-center py-4">You haven't taken any quizzes yet.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($completed_quizzes as $cq): ?>
                                            <tr>
                                                <td class="pl-4 font-weight-bold"><?php echo htmlspecialchars($cq['quiz_title']); ?></td>
                                                <td><?php echo $cq['publish_results'] ? $cq['score'] : '<span class="text-muted"><i class="fas fa-eye-slash"></i> Hidden</span>'; ?></td>
                                                <td>
                                                    <?php if ($cq['publish_results']): ?>
                                                    <span class="badge badge-<?php echo ($cq['result'] == 'pass') ? 'success' : 'danger'; ?>">
                                                        <?php echo strtoupper($cq['result']); ?>
                                                    </span>
                                                    <?php else: ?>
                                                    <span class="badge badge-secondary">PENDING</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo date('Y-m-d', strtotime($cq['end_time'])); ?></td>
                                                <td class="text-right pr-4">
                                                    <a href="quiz_result.php?attempt_id=<?php echo $cq['id']; ?>" class="btn btn-outline-info btn-sm">View Details</a>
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
            <?php endif; ?>

        </div>
    </section>
</div>

<?php include 'views/layout/footer.php'; ?>

<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Fetch top 10 students based on total score
$stmt = $pdo->query("
    SELECT u.name, SUM(a.score) as total_points, COUNT(a.id) as quizzes_taken
    FROM attempts a
    JOIN users u ON a.user_id = u.id
    JOIN quizzes q ON a.quiz_id = q.id
    WHERE u.role = 'student' AND q.publish_results = 1
    GROUP BY u.id
    ORDER BY total_points DESC
    LIMIT 10
");
$leaders = $stmt->fetchAll();

include 'views/layout/header.php';
include 'views/layout/sidebar.php';
?>

<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <h1 class="font-weight-bold text-center mt-3"><i class="fas fa-trophy text-warning mr-2"></i> Quiz Leaderboard</h1>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="card shadow-lg border-0" style="border-radius: 20px;">
                        <div class="card-body p-0">
                            <table class="table table-hover mb-0">
                                <thead style="background: var(--primary-gradient); color: white;">
                                    <tr>
                                        <th class="pl-4">Rank</th>
                                        <th>Student Name</th>
                                        <th>Quizzes Taken</th>
                                        <th class="pr-4 text-right">Total Points</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(empty($leaders)): ?>
                                        <tr><td colspan="4" class="text-center py-4">No data available yet.</td></tr>
                                    <?php else: ?>
                                        <?php $rank = 1; foreach ($leaders as $l): ?>
                                            <tr <?php echo ($rank <= 3) ? 'class="bg-light font-weight-bold"' : ''; ?>>
                                                <td class="pl-4">
                                                    <?php 
                                                        if($rank == 1) echo '<i class="fas fa-medal text-warning fa-2x"></i>';
                                                        elseif($rank == 2) echo '<i class="fas fa-medal text-secondary fa-2x"></i>';
                                                        elseif($rank == 3) echo '<i class="fas fa-medal fa-2x" style="color:#cd7f32;"></i>';
                                                        else echo '<span class="ml-2">#'.$rank.'</span>';
                                                    ?>
                                                </td>
                                                <td>
                                                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($l['name']); ?>&background=random" class="img-circle mr-2" width="30">
                                                    <?php echo htmlspecialchars($l['name']); ?>
                                                    <?php if($l['name'] == $_SESSION['user_name']) echo ' <span class="badge badge-success ml-2">YOU</span>'; ?>
                                                </td>
                                                <td><?php echo $l['quizzes_taken']; ?></td>
                                                <td class="pr-4 text-right h5 text-primary"><strong><?php echo $l['total_points']; ?> pt</strong></td>
                                            </tr>
                                        <?php $rank++; endforeach; ?>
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

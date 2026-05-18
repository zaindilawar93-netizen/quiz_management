<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$success = '';
$error = '';
$notice = '';

// Fetch Quizzes and Users for the form
$quizzes = $pdo->query("SELECT id, title FROM quizzes WHERE status = 'published'")->fetchAll();
$students = $pdo->query("SELECT id, name FROM users WHERE role = 'student' AND status = 'active'")->fetchAll();

// Handle Assignment Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['assign_quiz'])) {
    $quiz_id = (int)$_POST['quiz_id'];
    $user_ids = isset($_POST['user_id']) ? $_POST['user_id'] : [];
    if (!is_array($user_ids)) {
        $user_ids = [$user_ids];
    }
    $due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : null;

    if (!empty($quiz_id) && !empty($user_ids)) {
        try {
            // Check if "ALL" was selected
            if (in_array('ALL', $user_ids)) {
                $user_ids = array_column($students, 'id');
            }

            $added = 0;
            $skipped = 0;
            
            foreach ($user_ids as $uid) {
                // Ignore if the student has already COMPLETELY submitted an attempt
                $attCheck = $pdo->prepare("SELECT id FROM attempts WHERE quiz_id = ? AND user_id = ? AND result != 'pending'");
                $attCheck->execute([$quiz_id, $uid]);
                if ($attCheck->fetch()) {
                    $skipped++;
                    continue; // Student has already successfully taken it.
                }
                
                // Assign or Update assignment
                $check = $pdo->prepare("SELECT id FROM quiz_assignments WHERE quiz_id = ? AND user_id = ?");
                $check->execute([$quiz_id, $uid]);
                if ($check->rowCount() > 0) {
                    // Update and reactivate for them
                    $stmt = $pdo->prepare("UPDATE quiz_assignments SET due_date = ?, status = 'pending' WHERE quiz_id = ? AND user_id = ?");
                    $stmt->execute([$due_date, $quiz_id, $uid]);
                } else {
                    // Fresh assignment
                    $stmt = $pdo->prepare("INSERT INTO quiz_assignments (quiz_id, user_id, due_date) VALUES (?, ?, ?)");
                    $stmt->execute([$quiz_id, $uid, $due_date]);
                }
                $added++;
            }
            
            if ($added > 0) {
                $success = "Quiz assigned to $added student(s)!" . ($skipped > 0 ? " ($skipped skipped because they already submitted it.)" : "");
            } else if ($skipped > 0) {
                $notice = "Notice: All selected students have already submitted this quiz! If you want them to take it again, please 'Retake' their attempt in All Quiz Attempts.";
            }
        } catch (PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    } else {
        $error = "Please select both quiz and student(s)!";
    }
}

// Fetch all assignments
$stmt = $pdo->query("
    SELECT qa.*, q.title as quiz_title, u.name as user_name 
    FROM quiz_assignments qa
    JOIN quizzes q ON qa.quiz_id = q.id
    JOIN users u ON qa.user_id = u.id
    ORDER BY qa.assigned_at DESC
");
$assignments = $stmt->fetchAll();

// (Already fetched above)

include 'views/layout/header.php';
include 'views/layout/sidebar.php';
?>

<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Quiz Assignments</h1>
                </div>
                <div class="col-sm-6 text-right">
                    <button class="btn btn-primary shadow-sm" data-toggle="modal" data-target="#assignModal" style="background: var(--primary-gradient); border: 0;">
                        <i class="fas fa-plus mr-2"></i> Assign New Quiz
                    </button>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <?php if($success): ?>
                <div class="alert alert-success shadow-sm"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if($notice): ?>
                <div class="alert alert-info shadow-sm"><i class="fas fa-info-circle mr-2"></i><?php echo $notice; ?></div>
            <?php endif; ?>
            <?php if($error): ?>
                <div class="alert alert-danger shadow-sm"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="card shadow-sm border-0" style="border-radius: 15px;">
                <div class="card-body">
                    <table class="table table-hover">
                        <thead class="text-secondary">
                            <tr>
                                <th>Assignment ID</th>
                                <th>Student Name</th>
                                <th>Quiz Title</th>
                                <th>Assigned Date</th>
                                <th>Due Date</th>
                                <th>Status</th>
                                <th class="text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($assignments)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">No assignments found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($assignments as $a): ?>
                                    <tr>
                                        <td>#<?php echo $a['id']; ?></td>
                                        <td><span class="font-weight-bold"><?php echo htmlspecialchars($a['user_name']); ?></span></td>
                                        <td><?php echo htmlspecialchars($a['quiz_title']); ?></td>
                                        <td><?php echo date('Y-m-d', strtotime($a['assigned_at'])); ?></td>
                                        <td><?php echo $a['due_date'] ? date('Y-m-d H:i', strtotime($a['due_date'])) : 'No Limit'; ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo ($a['status'] == 'attempted') ? 'success' : 'warning'; ?>">
                                                <?php echo ucfirst($a['status']); ?>
                                            </span>
                                        </td>
                                        <td class="text-right">
                                            <a href="delete_assignment.php?id=<?php echo $a['id']; ?>" class="text-danger" onclick="return confirm('Remove this assignment?')">
                                                <i class="fas fa-trash"></i>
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
    </section>
</div>

<!-- Assign Modal -->
<div class="modal fade" id="assignModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog shadow-lg" role="document">
        <div class="modal-content border-0" style="border-radius: 15px;">
            <div class="modal-header border-bottom-0">
                <h5 class="modal-title font-weight-bold">Assign Quiz to Student</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="assignments.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="assign_quiz" value="1">
                    <div class="form-group">
                        <label>Select Quiz</label>
                        <select name="quiz_id" class="form-control" required>
                            <option value="">-- Choose Quiz --</option>
                            <?php foreach($quizzes as $q): ?>
                                <option value="<?php echo $q['id']; ?>"><?php echo htmlspecialchars($q['title']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Only 'Published' quizzes are visible here.</small>
                    </div>
                    <div class="form-group">
                        <label>Select Student(s)</label>
                        <select name="user_id[]" class="form-control" multiple size="6" required>
                            <option value="ALL" class="font-weight-bold text-primary">-- Assign to ALL Students --</option>
                            <?php foreach($students as $s): ?>
                                <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Hold CTRL or CMD to select multiple students at once.</small>
                    </div>
                    <div class="form-group">
                        <label>Due Date & Time (Optional)</label>
                        <input type="datetime-local" name="due_date" class="form-control">
                    </div>
                </div>
                <div class="modal-footer border-top-0">
                    <button type="button" class="btn btn-link text-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary px-4" style="background: var(--primary-gradient); border: 0;">Assign Now</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'views/layout/footer.php'; ?>

<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header("Location: index.php");
    exit();
}

$success = '';
$error = '';

// Add Allocation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['allocate'])) {
    $teacher_id = $_POST['teacher_id'];
    $dept_id = $_POST['department_id'];
    $class_id = $_POST['class_id'];
    $course_id = $_POST['course_id'];
    $session_id = $_POST['session_id'];

    try {
        $stmt = $pdo->prepare("INSERT INTO course_allocations (teacher_id, department_id, class_id, course_id, academic_session_id) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$teacher_id, $dept_id, $class_id, $course_id, $session_id]);
        $success = "Course allocated successfully!";
    } catch (PDOException $e) {
        $error = "Failed to allocate course.";
    }
}

// Delete Allocation
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM course_allocations WHERE id = ?");
        $stmt->execute([$id]);
        $success = "Allocation removed successfully!";
    } catch (PDOException $e) {
        $error = "Failed to remove allocation.";
    }
}

$allocations = $pdo->query("
    SELECT ca.*, u.name as teacher_name, d.name as dept_name, cl.name as class_name, co.name as course_name, s.name as session_name
    FROM course_allocations ca
    JOIN users u ON ca.teacher_id = u.id
    JOIN departments d ON ca.department_id = d.id
    JOIN classes cl ON ca.class_id = cl.id
    JOIN courses co ON ca.course_id = co.id
    JOIN academic_sessions s ON ca.academic_session_id = s.id
    ORDER BY ca.allocated_at DESC
")->fetchAll();

$teachers = $pdo->query("SELECT * FROM users WHERE role = 'teacher' ORDER BY name ASC")->fetchAll();
$departments = $pdo->query("SELECT * FROM departments ORDER BY name ASC")->fetchAll();
$classes = $pdo->query("SELECT * FROM classes ORDER BY name ASC")->fetchAll();
$courses = $pdo->query("SELECT * FROM courses ORDER BY name ASC")->fetchAll();
$sessions = $pdo->query("SELECT * FROM academic_sessions WHERE status = 'active' ORDER BY name DESC")->fetchAll();

include 'views/layout/header.php';
include 'views/layout/sidebar.php';
?>

<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0 font-weight-bold"><i class="fas fa-tasks mr-2 text-primary"></i>Course Allocation</h1>
                </div>
                <div class="col-sm-6 text-right">
                    <button class="btn btn-primary shadow-sm" data-toggle="modal" data-target="#allocateModal" style="background: var(--primary-gradient); border: 0; border-radius: 10px; padding: 10px 20px;">
                        <i class="fas fa-link mr-2"></i> Allocate New Course
                    </button>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <?php if($success): ?>
                <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert" style="border-radius: 10px;">
                    <i class="fas fa-check-circle mr-2"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <div class="card shadow-sm border-0" style="border-radius: 15px; overflow: hidden;">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light text-secondary small text-uppercase">
                                <tr>
                                    <th class="pl-4">Teacher</th>
                                    <th>Course & Class</th>
                                    <th>Department</th>
                                    <th>Session</th>
                                    <th class="text-right pr-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($allocations)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-4">No allocations found.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($allocations as $a): ?>
                                        <tr>
                                            <td class="pl-4">
                                                <div class="font-weight-bold"><?php echo htmlspecialchars($a['teacher_name']); ?></div>
                                            </td>
                                            <td>
                                                <div class="font-weight-bold text-primary"><?php echo htmlspecialchars($a['course_name']); ?></div>
                                                <div class="small text-muted"><?php echo htmlspecialchars($a['class_name']); ?></div>
                                            </td>
                                            <td><?php echo htmlspecialchars($a['dept_name']); ?></td>
                                            <td><span class="badge badge-light px-3 py-2"><?php echo htmlspecialchars($a['session_name']); ?></span></td>
                                            <td class="text-right pr-4">
                                                <a href="javascript:void(0)" onclick="confirmDelete(<?php echo $a['id']; ?>)" class="btn btn-light btn-sm rounded-circle">
                                                    <i class="fas fa-trash text-danger"></i>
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
    </section>
</div>

<!-- Allocate Modal -->
<div class="modal fade" id="allocateModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
            <div class="modal-header border-bottom-0 pt-4 px-4">
                <h5 class="modal-title font-weight-bold">Allocate Course to Teacher</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form action="course_allocation.php" method="POST">
                <div class="modal-body px-4">
                    <input type="hidden" name="allocate" value="1">
                    <div class="row">
                        <div class="col-md-6 form-group mb-4">
                            <label class="small font-weight-bold text-uppercase text-muted mb-2">Select Teacher</label>
                            <select name="teacher_id" class="form-control bg-light" required style="border-radius: 10px; height: 50px;">
                                <?php foreach($teachers as $t): ?>
                                    <option value="<?php echo $t['id']; ?>"><?php echo htmlspecialchars($t['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 form-group mb-4">
                            <label class="small font-weight-bold text-uppercase text-muted mb-2">Select Session</label>
                            <select name="session_id" class="form-control bg-light" required style="border-radius: 10px; height: 50px;">
                                <?php foreach($sessions as $s): ?>
                                    <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 form-group mb-4">
                            <label class="small font-weight-bold text-uppercase text-muted mb-2">Department</label>
                            <select name="department_id" class="form-control bg-light" required style="border-radius: 10px; height: 50px;">
                                <?php foreach($departments as $d): ?>
                                    <option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 form-group mb-4">
                            <label class="small font-weight-bold text-uppercase text-muted mb-2">Class</label>
                            <select name="class_id" class="form-control bg-light" required style="border-radius: 10px; height: 50px;">
                                <?php foreach($classes as $cl): ?>
                                    <option value="<?php echo $cl['id']; ?>"><?php echo htmlspecialchars($cl['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 form-group mb-4">
                            <label class="small font-weight-bold text-uppercase text-muted mb-2">Course</label>
                            <select name="course_id" class="form-control bg-light" required style="border-radius: 10px; height: 50px;">
                                <?php foreach($courses as $co): ?>
                                    <option value="<?php echo $co['id']; ?>"><?php echo htmlspecialchars($co['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pb-4 px-4">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" style="background: var(--primary-gradient); border: 0; border-radius: 10px; padding: 12px 25px;">Allocate Now</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function confirmDelete(id) {
    if (confirm('Are you sure you want to remove this allocation?')) {
        window.location.href = 'course_allocation.php?delete=' + id;
    }
}
</script>

<?php include 'views/layout/footer.php'; ?>

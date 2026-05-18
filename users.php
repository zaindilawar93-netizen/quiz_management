<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['admin', 'teacher'])) {
    header("Location: index.php");
    exit();
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_user'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];

    // Teachers can only add students
    if ($_SESSION['user_role'] == 'teacher') {
        $role = 'student';
    }

    $department_id = !empty($_POST['department_id']) ? intval($_POST['department_id']) : null;
    $class_id = !empty($_POST['class_id']) ? intval($_POST['class_id']) : null;
    $course_id = !empty($_POST['course_id']) ? intval($_POST['course_id']) : null;

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $email, $password, $role]);
        $user_id = $pdo->lastInsertId();

        if ($role === 'student') {
            $stmt_profile = $pdo->prepare("INSERT INTO student_profiles (user_id, department_id, class_id, course_id) VALUES (?, ?, ?, ?)");
            $stmt_profile->execute([$user_id, $department_id, $class_id, $course_id]);
        }

        $pdo->commit();
        $success = "User added successfully!";
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = "Failed to add user. Email might exist or DB error: " . $e->getMessage();
    }
}

$departments = $pdo->query("SELECT * FROM departments ORDER BY name ASC")->fetchAll();

if ($_SESSION['user_role'] == 'teacher') {
    $users = $pdo->query("SELECT * FROM users WHERE role = 'student' ORDER BY created_at DESC")->fetchAll();
} else {
    $users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();
}

include 'views/layout/header.php';
include 'views/layout/sidebar.php';
?>

<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Manage Users</h1>
                </div>
                <div class="col-sm-6 text-right">
                    <button class="btn btn-primary" data-toggle="modal" data-target="#addUserModal" style="background: var(--primary-gradient); border: 0;">
                        <i class="fas fa-user-plus mr-2"></i> Add New User
                    </button>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <?php if($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="card shadow-sm border-0" style="border-radius: 15px;">
                <div class="card-body">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Joined</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                                <tr>
                                    <td><span class="font-weight-bold"><?php echo htmlspecialchars($u['name']); ?></span></td>
                                    <td><?php echo htmlspecialchars($u['email']); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo ($u['role'] == 'admin') ? 'danger' : (($u['role'] == 'teacher') ? 'info' : 'success'); ?>">
                                            <?php echo ucfirst($u['role']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('Y-m-d', strtotime($u['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content" style="border-radius: 15px;">
            <div class="modal-header border-bottom-0">
                <h5 class="modal-title font-weight-bold">Add User</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form action="users.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="add_user" value="1">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Role</label>
                        <?php if ($_SESSION['user_role'] == 'teacher'): ?>
                            <select name="role" id="user_role" class="form-control" readonly>
                                <option value="student" selected>Student</option>
                            </select>
                        <?php else: ?>
                            <select name="role" id="user_role" class="form-control">
                                <option value="student" selected>Student</option>
                                <option value="teacher">Teacher</option>
                                <option value="admin">Admin</option>
                            </select>
                        <?php endif; ?>
                    </div>
                    <div id="academic_fields" style="display: none;">
                        <div class="form-group">
                            <label>Department</label>
                            <select name="department_id" id="modal_department_id" class="form-control">
                                <option value="">Select Department</option>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Class</label>
                            <select name="class_id" id="modal_class_id" class="form-control" disabled>
                                <option value="">Select Class (Select Department first)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Course</label>
                            <select name="course_id" id="modal_course_id" class="form-control" disabled>
                                <option value="">Select Course (Select Class first)</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top-0">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary" style="background: var(--primary-gradient); border: 0;">Save User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script>
$(document).ready(function() {
    function toggleAcademicFields() {
        var role = $('#user_role').val();
        if (role === 'student') {
            $('#academic_fields').show();
            $('#modal_department_id').prop('required', true);
            $('#modal_class_id').prop('required', true);
            $('#modal_course_id').prop('required', true);
        } else {
            $('#academic_fields').hide();
            $('#modal_department_id').prop('required', false).val('');
            $('#modal_class_id').prop('required', false).html('<option value="">Select Class (Select Department first)</option>').prop('disabled', true);
            $('#modal_course_id').prop('required', false).html('<option value="">Select Course (Select Class first)</option>').prop('disabled', true);
        }
    }

    $('#user_role').change(toggleAcademicFields);
    toggleAcademicFields(); // run on load

    $('#modal_department_id').change(function() {
        var deptId = $(this).val();
        $('#modal_class_id').html('<option value="">Loading classes...</option>').prop('disabled', true);
        $('#modal_course_id').html('<option value="">Select Course (Select Class first)</option>').prop('disabled', true);
        
        if (deptId) {
            $.getJSON('api_get_data.php?action=get_classes&department_id=' + deptId, function(data) {
                var options = '<option value="">Select Class</option>';
                $.each(data, function(key, val) {
                    options += '<option value="' + val.id + '">' + val.name + '</option>';
                });
                $('#modal_class_id').html(options).prop('disabled', false);
            });
        } else {
            $('#modal_class_id').html('<option value="">Select Class (Select Department first)</option>').prop('disabled', true);
        }
    });

    $('#modal_class_id').change(function() {
        var classId = $(this).val();
        $('#modal_course_id').html('<option value="">Loading courses...</option>').prop('disabled', true);
        
        if (classId) {
            $.getJSON('api_get_data.php?action=get_courses&class_id=' + classId, function(data) {
                var options = '<option value="">Select Course</option>';
                $.each(data, function(key, val) {
                    options += '<option value="' + val.id + '">' + val.name + '</option>';
                });
                $('#modal_course_id').html(options).prop('disabled', false);
            });
        } else {
            $('#modal_course_id').html('<option value="">Select Course (Select Class first)</option>').prop('disabled', true);
        }
    });
});
</script>

<?php include 'views/layout/footer.php'; ?>

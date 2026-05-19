<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_role = $_SESSION['user_role'];
$success = '';
$error = '';

// Handle POST Add Requests
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_dept'])) {
        $stmt = $pdo->prepare("INSERT INTO departments (name, code) VALUES (?, ?)");
        if($stmt->execute([$_POST['name'], $_POST['code']])) $success = "Department added!";
    }
    if (isset($_POST['add_class'])) {
        $stmt = $pdo->prepare("INSERT INTO classes (department_id, name, semester, section, shift, start_year, end_year) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if($stmt->execute([$_POST['department_id'], $_POST['name'], $_POST['semester'], 'A', $_POST['shift'], $_POST['start_year'], $_POST['end_year']])) $success = "Class added!";
    }
    if (isset($_POST['add_course'])) {
        $stmt = $pdo->prepare("INSERT INTO courses (department_id, class_id, name, code, credits) VALUES (?, ?, ?, ?, ?)");
        if($stmt->execute([$_POST['department_id'], $_POST['class_id'], $_POST['name'], $_POST['code'], $_POST['credits']])) $success = "Course added!";
    }
    if (isset($_POST['edit_course'])) {
        $stmt = $pdo->prepare("UPDATE courses SET name = ?, code = ?, credits = ? WHERE id = ?");
        if($stmt->execute([$_POST['name'], $_POST['code'], $_POST['credits'], $_POST['course_id']])) $success = "Course updated!";
    }
    if (isset($_POST['edit_dept'])) {
        $stmt = $pdo->prepare("UPDATE departments SET name = ?, code = ? WHERE id = ?");
        if($stmt->execute([$_POST['name'], $_POST['code'], $_POST['dept_id']])) $success = "Department updated!";
    }
    if (isset($_POST['edit_class'])) {
        $stmt = $pdo->prepare("UPDATE classes SET name = ?, semester = ?, shift = ?, start_year = ?, end_year = ? WHERE id = ?");
        if($stmt->execute([$_POST['name'], $_POST['semester'], $_POST['shift'], $_POST['start_year'], $_POST['end_year'], $_POST['class_id']])) $success = "Class updated!";
    }
}

$dept_id = isset($_GET['dept_id']) ? intval($_GET['dept_id']) : null;
$class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : null;
$course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : null;
$view = isset($_GET['view']) ? $_GET['view'] : null;

// Determine current level and data to fetch
$view_level = 'departments';
if ($course_id) {
    $view_level = 'course_details';
} elseif ($class_id) {
    $view_level = 'courses';
} elseif ($dept_id) {
    $view_level = 'classes';
} elseif ($view == 'classes') {
    $view_level = 'all_classes';
} elseif ($view == 'courses') {
    $view_level = 'all_courses';
}

include 'views/layout/header.php';
include 'views/layout/sidebar.php';
?>

<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0 font-weight-bold">
                        <i class="fas fa-university mr-2 text-primary"></i>Academic Management
                    </h1>
                    <!-- Breadcrumbs -->
                    <ol class="breadcrumb bg-transparent p-0 mt-2 small">
                        <li class="breadcrumb-item"><a href="academic_management.php"><i class="fas fa-home"></i> Home</a></li>
                        <?php if($dept_id): 
                            $stmt = $pdo->prepare("SELECT name FROM departments WHERE id = ?");
                            $stmt->execute([$dept_id]);
                            $d_info = $stmt->fetch();
                            if($d_info):
                        ?>
                            <li class="breadcrumb-item <?php echo (!$class_id) ? 'active' : ''; ?>">
                                <a href="academic_management.php?dept_id=<?php echo $dept_id; ?>"><?php echo htmlspecialchars($d_info['name']); ?></a>
                            </li>
                            <?php endif; ?>
                        <?php endif; ?>
                        <?php if($class_id): 
                            $stmt = $pdo->prepare("SELECT name FROM classes WHERE id = ?");
                            $stmt->execute([$class_id]);
                            $cl_info = $stmt->fetch();
                            if($cl_info):
                        ?>
                            <li class="breadcrumb-item <?php echo (!$course_id) ? 'active' : ''; ?>">
                                <a href="academic_management.php?dept_id=<?php echo $dept_id; ?>&class_id=<?php echo $class_id; ?>"><?php echo htmlspecialchars($cl_info['name']); ?></a>
                            </li>
                            <?php endif; ?>
                        <?php endif; ?>
                        <?php if($course_id): 
                            $stmt = $pdo->prepare("SELECT name FROM courses WHERE id = ?");
                            $stmt->execute([$course_id]);
                            $co_info = $stmt->fetch();
                            if($co_info):
                        ?>
                            <li class="breadcrumb-item active"><?php echo htmlspecialchars($co_info['name']); ?></li>
                            <?php endif; ?>
                        <?php endif; ?>
                    </ol>
                </div>
                <div class="col-sm-6 text-right">
                    <?php if($view_level == 'departments'): ?>
                        <button class="btn btn-primary" data-toggle="modal" data-target="#addDeptModal"><i class="fas fa-plus mr-1"></i> Add Dept</button>
                    <?php elseif($view_level == 'classes'): ?>
                        <button class="btn btn-info text-white" data-toggle="modal" data-target="#addClassModal"><i class="fas fa-plus mr-1"></i> Add Class</button>
                    <?php elseif($view_level == 'courses'): ?>
                        <button class="btn btn-success" data-toggle="modal" data-target="#addCourseModal"><i class="fas fa-plus mr-1"></i> Add Course</button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <?php if($success): ?>
                <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert" style="border-radius: 10px;">
                    <i class="fas fa-check-circle mr-2"></i> <?php echo $success; ?>
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                </div>
            <?php endif; ?>
            
            <?php if($view_level == 'departments'): ?>
                <!-- DEPARTMENTS VIEW -->
                <div class="row">
                    <?php 
                    $departments = $pdo->query("SELECT * FROM departments ORDER BY name ASC")->fetchAll();
                    foreach ($departments as $dept): 
                    ?>
                        <div class="col-md-4 mb-4">
                            <div class="card h-100 shadow-sm border-0 dept-card" style="border-radius: 20px; transition: all 0.3s ease;">
                                <div class="card-body text-center p-4">
                                    <div class="dept-icon-wrapper mb-3" style="background: rgba(118, 75, 162, 0.1); width: 60px; height: 60px; border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto;">
                                        <i class="fas fa-university text-primary fa-lg"></i>
                                    </div>
                                    <h5 class="font-weight-bold mb-1"><?php echo htmlspecialchars($dept['name']); ?></h5>
                                    <p class="text-muted small mb-3">CODE: <?php echo htmlspecialchars($dept['code']); ?></p>
                                    <div class="d-flex justify-content-between mt-3">
                                        <a href="academic_management.php?dept_id=<?php echo $dept['id']; ?>" class="btn btn-primary flex-grow-1 mr-2" style="border-radius: 12px;">View Classes</a>
                                        <button class="btn btn-warning text-white" style="border-radius: 12px;" data-toggle="modal" data-target="#editDeptModal<?php echo $dept['id']; ?>"><i class="fas fa-edit"></i></button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Edit Dept Modal -->
                        <div class="modal fade" id="editDeptModal<?php echo $dept['id']; ?>" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                            <div class="modal-header border-bottom-0 pt-4 px-4"><h5 class="modal-title font-weight-bold">Edit Department</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
                            <form action="academic_management.php" method="POST"><div class="modal-body px-4"><input type="hidden" name="edit_dept" value="1"><input type="hidden" name="dept_id" value="<?php echo $dept['id']; ?>">
                                <div class="form-group mb-4"><label class="small font-weight-bold text-uppercase text-muted mb-2">Dept Name</label><input type="text" name="name" class="form-control bg-light" value="<?php echo htmlspecialchars($dept['name']); ?>" required style="border-radius: 10px; height: 50px;"></div>
                                <div class="form-group mb-4"><label class="small font-weight-bold text-uppercase text-muted mb-2">Dept Code</label><input type="text" name="code" class="form-control bg-light" value="<?php echo htmlspecialchars($dept['code']); ?>" required style="border-radius: 10px; height: 50px;"></div>
                            </div><div class="modal-footer border-top-0 pb-4 px-4"><button type="submit" class="btn btn-warning text-white btn-block" style="border-radius: 10px; padding: 12px;">Save Changes</button></div></form>
                        </div></div></div>
                    <?php endforeach; ?>
                </div>

            <?php elseif($view_level == 'classes'): ?>
                <!-- CLASSES VIEW -->
                <div class="row">
                    <?php 
                    $classes = $pdo->query("SELECT * FROM classes WHERE department_id = $dept_id ORDER BY name ASC")->fetchAll();
                    if(empty($classes)): ?>
                        <div class="col-12 text-center py-5"><p class="text-muted">No classes found in this department.</p></div>
                    <?php endif;
                    foreach ($classes as $c): 
                    ?>
                        <div class="col-md-4 mb-4">
                            <div class="card h-100 shadow-sm border-0" style="border-radius: 20px; border-top: 5px solid #17a2b8 !important;">
                                <div class="card-body">
                                    <h5 class="font-weight-bold text-info"><?php echo htmlspecialchars($c['name']); ?></h5>
                                    <div class="p-2 mb-3 mt-3 text-center" style="background: rgba(23, 162, 184, 0.05); border-radius: 10px; border: 1px dashed #17a2b8;">
                                        <small class="text-muted text-uppercase d-block mb-1">Session</small>
                                        <span class="font-weight-bold text-dark"><?php echo $c['start_year'] . ' — ' . $c['end_year']; ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-3 small">
                                        <span><i class="fas fa-clock mr-1 text-warning"></i><?php echo $c['shift']; ?></span>
                                        <span class="badge badge-secondary">SEM <?php echo $c['semester']; ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between mt-3">
                                        <a href="academic_management.php?dept_id=<?php echo $dept_id; ?>&class_id=<?php echo $c['id']; ?>" class="btn btn-info flex-grow-1 mr-2 text-white" style="border-radius: 12px;">View Courses</a>
                                        <button class="btn btn-warning text-white" style="border-radius: 12px;" data-toggle="modal" data-target="#editClassModal<?php echo $c['id']; ?>"><i class="fas fa-edit"></i></button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Edit Class Modal -->
                        <div class="modal fade" id="editClassModal<?php echo $c['id']; ?>" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                            <div class="modal-header border-bottom-0 pt-4 px-4"><h5 class="modal-title font-weight-bold">Edit Class</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
                            <form action="academic_management.php?dept_id=<?php echo $dept_id; ?>" method="POST"><div class="modal-body px-4"><input type="hidden" name="edit_class" value="1"><input type="hidden" name="class_id" value="<?php echo $c['id']; ?>">
                                <div class="form-group mb-4"><label class="small font-weight-bold text-uppercase text-muted mb-2">Class Name</label><input type="text" name="name" class="form-control bg-light" value="<?php echo htmlspecialchars($c['name']); ?>" required style="border-radius: 10px; height: 50px;"></div>
                                <div class="row">
                                    <div class="col-6 form-group mb-4"><label class="small font-weight-bold text-uppercase text-muted mb-2">Start Year</label><input type="number" name="start_year" class="form-control bg-light" value="<?php echo $c['start_year']; ?>" required style="border-radius: 10px; height: 50px;"></div>
                                    <div class="col-6 form-group mb-4"><label class="small font-weight-bold text-uppercase text-muted mb-2">End Year</label><input type="number" name="end_year" class="form-control bg-light" value="<?php echo $c['end_year']; ?>" required style="border-radius: 10px; height: 50px;"></div>
                                </div>
                                <div class="row">
                                    <div class="col-6 form-group mb-4"><label class="small font-weight-bold text-uppercase text-muted mb-2">Semester</label><input type="number" name="semester" class="form-control bg-light" min="1" max="8" value="<?php echo $c['semester']; ?>" required style="border-radius: 10px; height: 50px;"></div>
                                    <div class="col-6 form-group mb-4"><label class="small font-weight-bold text-uppercase text-muted mb-2">Shift</label><select name="shift" class="form-control bg-light" style="border-radius: 10px; height: 50px;"><option <?php echo ($c['shift'] == 'Morning') ? 'selected' : ''; ?>>Morning</option><option <?php echo ($c['shift'] == 'Evening') ? 'selected' : ''; ?>>Evening</option></select></div>
                                </div>
                            </div><div class="modal-footer border-top-0 pb-4 px-4"><button type="submit" class="btn btn-warning text-white btn-block" style="border-radius: 10px; padding: 12px;">Save Changes</button></div></form>
                        </div></div></div>
                    <?php endforeach; ?>
                </div>

            <?php elseif($view_level == 'courses'): ?>
                <!-- COURSES VIEW -->
                <div class="row">
                    <?php 
                    $courses = $pdo->query("SELECT * FROM courses WHERE class_id = $class_id ORDER BY name ASC")->fetchAll();
                    if(empty($courses)): ?>
                        <div class="col-12 text-center py-5"><p class="text-muted">No courses found in this class.</p></div>
                    <?php endif;
                    foreach ($courses as $co): 
                    ?>
                        <div class="col-md-4 mb-4">
                            <div class="card h-100 shadow-sm border-0" style="border-radius: 20px; border-left: 5px solid #28a745 !important;">
                                <div class="card-body">
                                    <h5 class="font-weight-bold"><?php echo htmlspecialchars($co['name']); ?></h5>
                                    <p class="text-muted small"><?php echo htmlspecialchars($co['code']); ?> | <?php echo $co['credits']; ?> Credits</p>
                                    <hr>
                                    <div class="d-flex justify-content-between">
                                        <a href="academic_management.php?dept_id=<?php echo $dept_id; ?>&class_id=<?php echo $class_id; ?>&course_id=<?php echo $co['id']; ?>" class="btn btn-success btn-sm flex-grow-1 mr-2" style="border-radius: 12px;">View Details</a>
                                        <button class="btn btn-warning btn-sm text-white" style="border-radius: 12px;" data-toggle="modal" data-target="#editCourseModal<?php echo $co['id']; ?>"><i class="fas fa-edit"></i> Edit</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Edit Course Modal -->
                        <div class="modal fade" id="editCourseModal<?php echo $co['id']; ?>" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                            <div class="modal-header border-bottom-0 pt-4 px-4"><h5 class="modal-title font-weight-bold">Edit Course</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
                            <form action="academic_management.php?dept_id=<?php echo $dept_id; ?>&class_id=<?php echo $class_id; ?>" method="POST"><div class="modal-body px-4"><input type="hidden" name="edit_course" value="1"><input type="hidden" name="course_id" value="<?php echo $co['id']; ?>">
                                <div class="form-group mb-4"><label class="small font-weight-bold text-uppercase text-muted mb-2">Course Name</label><input type="text" name="name" class="form-control bg-light" value="<?php echo htmlspecialchars($co['name']); ?>" required style="border-radius: 10px; height: 50px;"></div>
                                <div class="row">
                                    <div class="col-6 form-group mb-4"><label class="small font-weight-bold text-uppercase text-muted mb-2">Course Code</label><input type="text" name="code" class="form-control bg-light" value="<?php echo htmlspecialchars($co['code']); ?>" required style="border-radius: 10px; height: 50px;"></div>
                                    <div class="col-6 form-group mb-4"><label class="small font-weight-bold text-uppercase text-muted mb-2">Credits</label><input type="number" name="credits" class="form-control bg-light" value="<?php echo $co['credits']; ?>" required style="border-radius: 10px; height: 50px;"></div>
                                </div>
                            </div><div class="modal-footer border-top-0 pb-4 px-4"><button type="submit" class="btn btn-warning text-white btn-block" style="border-radius: 10px; padding: 12px;">Save Changes</button></div></form>
                        </div></div></div>
                    <?php endforeach; ?>
                </div>

            <?php elseif($view_level == 'course_details'): ?>
                <!-- COURSE DETAILS VIEW -->
                <div class="row">
                    <?php 
                    $stmt = $pdo->prepare("SELECT u.name, u.email FROM course_allocations ca JOIN users u ON ca.teacher_id = u.id WHERE ca.course_id = ?");
                    $stmt->execute([$course_id]);
                    $teacher = $stmt->fetch();
                    $stmt = $pdo->prepare("SELECT u.name, sp.roll_no FROM student_profiles sp JOIN users u ON sp.user_id = u.id WHERE sp.class_id = ?");
                    $stmt->execute([$class_id]);
                    $students = $stmt->fetchAll();
                    ?>
                    <div class="col-md-4">
                        <div class="card shadow-sm border-0" style="border-radius: 20px;">
                            <div class="card-header bg-primary text-white font-weight-bold py-3">Teacher</div>
                            <div class="card-body text-center p-4">
                                <?php if($teacher): ?>
                                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($teacher['name']); ?>&background=007bff&color=fff&size=80&bold=true" class="rounded-circle mb-3">
                                    <h5 class="font-weight-bold mb-1"><?php echo htmlspecialchars($teacher['name']); ?></h5>
                                    <p class="text-muted small"><?php echo htmlspecialchars($teacher['email']); ?></p>
                                <?php else: ?>
                                    <p class="text-muted">No teacher assigned.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <div class="card shadow-sm border-0" style="border-radius: 20px;">
                            <div class="card-header bg-white font-weight-bold py-3">Enrolled Students (<?php echo count($students); ?>)</div>
                            <div class="card-body p-0">
                                <table class="table table-hover mb-0">
                                    <thead class="bg-light small text-uppercase">
                                        <tr><th class="pl-4">Name</th><th>Roll No</th></tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($students as $s): ?>
                                            <tr><td class="pl-4 font-weight-bold"><?php echo htmlspecialchars($s['name']); ?></td><td><?php echo htmlspecialchars($s['roll_no']); ?></td></tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            <?php elseif($view_level == 'all_classes'): ?>
                <div class="card shadow-sm border-0" style="border-radius: 20px;">
                    <div class="card-header bg-white py-3"><h5 class="mb-0 font-weight-bold text-info"><i class="fas fa-list mr-2"></i>Global Classes List</h5></div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="bg-light small text-uppercase"><tr><th class="pl-4">Class</th><th>Dept</th><th>Session</th><th>Semester</th><th>Action</th></tr></thead>
                                <tbody>
                                    <?php 
                                    $all_cl = $pdo->query("SELECT c.*, d.name as d_name FROM classes c JOIN departments d ON c.department_id = d.id ORDER BY d.name, c.name")->fetchAll();
                                    foreach($all_cl as $cl): ?>
                                        <tr>
                                            <td class="pl-4 font-weight-bold text-info"><?php echo htmlspecialchars($cl['name']); ?></td>
                                            <td><?php echo htmlspecialchars($cl['d_name']); ?></td>
                                            <td><span class="badge badge-outline-info" style="border:1px solid #17a2b8; color:#17a2b8; padding:5px 10px; border-radius:5px;"><?php echo $cl['start_year'].'-'.$cl['end_year']; ?></span></td>
                                            <td>SEM <?php echo $cl['semester']; ?></td>
                                            <td><a href="academic_management.php?dept_id=<?php echo $cl['department_id']; ?>&class_id=<?php echo $cl['id']; ?>" class="btn btn-info btn-sm text-white">View Courses</a></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            <?php elseif($view_level == 'all_courses'): ?>
                <div class="card shadow-sm border-0" style="border-radius: 20px;">
                    <div class="card-header bg-white py-3"><h5 class="mb-0 font-weight-bold text-success"><i class="fas fa-book-open mr-2"></i>Global Courses List</h5></div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="bg-light small text-uppercase"><tr><th class="pl-4">Course</th><th>Class</th><th>Dept</th><th>Credits</th><th>Action</th></tr></thead>
                                <tbody>
                                    <?php 
                                    $all_co = $pdo->query("SELECT c.*, d.name as d_name, cl.name as cl_name FROM courses c JOIN departments d ON c.department_id = d.id JOIN classes cl ON c.class_id = cl.id ORDER BY d.name, cl.name")->fetchAll();
                                    foreach($all_co as $co): ?>
                                        <tr>
                                            <td class="pl-4 font-weight-bold text-success"><?php echo htmlspecialchars($co['name']); ?></td>
                                            <td><?php echo htmlspecialchars($co['cl_name']); ?></td>
                                            <td><?php echo htmlspecialchars($co['d_name']); ?></td>
                                            <td><?php echo $co['credits']; ?></td>
                                            <td><a href="academic_management.php?dept_id=<?php echo $co['department_id']; ?>&class_id=<?php echo $co['class_id']; ?>&course_id=<?php echo $co['id']; ?>" class="btn btn-success btn-sm mb-1"><i class="fas fa-eye"></i> Details</a></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </section>
</div>

<style>
.dept-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important; }
</style>

<!-- MODALS -->
<!-- Add Dept Modal -->
<div class="modal fade" id="addDeptModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
    <div class="modal-header border-bottom-0 pt-4 px-4"><h5 class="modal-title font-weight-bold">Add New Department</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <form action="academic_management.php" method="POST"><div class="modal-body px-4"><input type="hidden" name="add_dept" value="1">
        <div class="form-group mb-4"><label class="small font-weight-bold text-uppercase text-muted mb-2">Dept Name</label><input type="text" name="name" class="form-control bg-light" required style="border-radius: 10px; height: 50px;"></div>
        <div class="form-group mb-4"><label class="small font-weight-bold text-uppercase text-muted mb-2">Dept Code</label><input type="text" name="code" class="form-control bg-light" required style="border-radius: 10px; height: 50px;"></div>
    </div><div class="modal-footer border-top-0 pb-4 px-4"><button type="submit" class="btn btn-primary btn-block" style="border-radius: 10px; padding: 12px;">Create Department</button></div></form>
</div></div></div>

<!-- Add Class Modal -->
<div class="modal fade" id="addClassModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
    <div class="modal-header border-bottom-0 pt-4 px-4"><h5 class="modal-title font-weight-bold">Add New Class</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <form action="academic_management.php?dept_id=<?php echo $dept_id; ?>" method="POST"><div class="modal-body px-4"><input type="hidden" name="add_class" value="1"><input type="hidden" name="department_id" value="<?php echo $dept_id; ?>">
        <div class="form-group mb-4"><label class="small font-weight-bold text-uppercase text-muted mb-2">Class Name</label><input type="text" name="name" class="form-control bg-light" placeholder="e.g. BBA-22" required style="border-radius: 10px; height: 50px;"></div>
        <div class="row">
            <div class="col-6 form-group mb-4"><label class="small font-weight-bold text-uppercase text-muted mb-2">Start Year</label><input type="number" name="start_year" class="form-control bg-light" value="2022" required style="border-radius: 10px; height: 50px;"></div>
            <div class="col-6 form-group mb-4"><label class="small font-weight-bold text-uppercase text-muted mb-2">End Year</label><input type="number" name="end_year" class="form-control bg-light" value="2026" required style="border-radius: 10px; height: 50px;"></div>
        </div>
        <div class="row">
            <div class="col-6 form-group mb-4"><label class="small font-weight-bold text-uppercase text-muted mb-2">Semester</label><input type="number" name="semester" class="form-control bg-light" min="1" max="8" value="1" required style="border-radius: 10px; height: 50px;"></div>
            <div class="col-6 form-group mb-4"><label class="small font-weight-bold text-uppercase text-muted mb-2">Shift</label><select name="shift" class="form-control bg-light" style="border-radius: 10px; height: 50px;"><option>Morning</option><option>Evening</option></select></div>
        </div>
    </div><div class="modal-footer border-top-0 pb-4 px-4"><button type="submit" class="btn btn-info text-white btn-block" style="border-radius: 10px; padding: 12px;">Create Class</button></div></form>
</div></div></div>

<!-- Add Course Modal -->
<div class="modal fade" id="addCourseModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
    <div class="modal-header border-bottom-0 pt-4 px-4"><h5 class="modal-title font-weight-bold">Add New Course</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <form action="academic_management.php?dept_id=<?php echo $dept_id; ?>&class_id=<?php echo $class_id; ?>" method="POST"><div class="modal-body px-4"><input type="hidden" name="add_course" value="1"><input type="hidden" name="department_id" value="<?php echo $dept_id; ?>"><input type="hidden" name="class_id" value="<?php echo $class_id; ?>">
        <div class="form-group mb-4"><label class="small font-weight-bold text-uppercase text-muted mb-2">Course Name</label><input type="text" name="name" class="form-control bg-light" required style="border-radius: 10px; height: 50px;"></div>
        <div class="row">
            <div class="col-6 form-group mb-4"><label class="small font-weight-bold text-uppercase text-muted mb-2">Course Code</label><input type="text" name="code" class="form-control bg-light" required style="border-radius: 10px; height: 50px;"></div>
            <div class="col-6 form-group mb-4"><label class="small font-weight-bold text-uppercase text-muted mb-2">Credits</label><input type="number" name="credits" class="form-control bg-light" value="3" required style="border-radius: 10px; height: 50px;"></div>
        </div>
    </div><div class="modal-footer border-top-0 pb-4 px-4"><button type="submit" class="btn btn-success btn-block" style="border-radius: 10px; padding: 12px;">Create Course</button></div></form>
</div></div></div>

<?php include 'views/layout/footer.php'; ?>

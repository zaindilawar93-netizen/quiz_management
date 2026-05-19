<?php
session_start();
require_once 'config/database.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Ensure database is up to date
try {
    $pdo->exec("ALTER TABLE student_profiles ADD COLUMN course_id INT NULL");
    $pdo->exec("ALTER TABLE student_profiles ADD FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL");
} catch (PDOException $e) {
    // Ignore if column or foreign key already exists
}

$error = '';
$success = '';

$departments = $pdo->query("SELECT * FROM departments ORDER BY name ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? 'login';

    if ($action === 'register') {
        $name = $_POST['name'];
        $email = $_POST['email'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $role = $_POST['role'] ?? 'student';
        if (!in_array($role, ['student', 'teacher'])) {
            $role = 'student';
        }
        $department_id = !empty($_POST['department_id']) ? intval($_POST['department_id']) : null;
        $class_id = !empty($_POST['class_id']) ? intval($_POST['class_id']) : null;
        $course_id = !empty($_POST['course_id']) ? intval($_POST['course_id']) : null;

        if (!empty($name) && !empty($email) && !empty($_POST['password'])) {
            try {
                $pdo->beginTransaction();
                
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
                $stmt->execute([$name, $email, $password, $role]);
                $user_id = $pdo->lastInsertId();
                
                if ($role === 'student') {
                    $stmt_profile = $pdo->prepare("INSERT INTO student_profiles (user_id, department_id, class_id, course_id) VALUES (?, ?, ?, ?)");
                    $stmt_profile->execute([$user_id, $department_id, $class_id, $course_id]);
                } else if ($role === 'teacher') {
                    $stmt_profile = $pdo->prepare("INSERT INTO course_allocations (teacher_id, department_id, class_id, course_id) VALUES (?, ?, ?, ?)");
                    $stmt_profile->execute([$user_id, $department_id, $class_id, $course_id]);
                    
                    $stmt_dept = $pdo->prepare("INSERT INTO teacher_departments (teacher_id, department_id) VALUES (?, ?)");
                    $stmt_dept->execute([$user_id, $department_id]);
                }
                
                $pdo->commit();
                $success = "Registration successful! Please sign in.";
            } catch (PDOException $e) {
                $pdo->rollBack();
                $error = "Registration failed. Email might already exist or DB error: " . $e->getMessage();
            }
        } else {
            $error = "Please fill all fields!";
        }
    } else {
        $email = $_POST['email'];
        $password = $_POST['password'];

        if (!empty($email) && !empty($password)) {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['profile_picture'] = $user['profile_picture'] ?? null;
                
                logSystemActivity($pdo, 'User Login', 'Successfully logged into the system.');
                
                header("Location: index.php");
                exit();
            } else {
                $error = "Invalid email or password!";
            }
        } else {
            $error = "Please fill all fields!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Quiz Management | Log in</title>

  <!-- Google Font: Source Sans Pro -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
  <!-- Theme style -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
</head>
<body class="hold-transition login-page">
<div class="login-box">
  <div class="login-logo">
    <a href="#"><b>Quiz</b>Manager</a>
  </div>
  <!-- /.login-logo -->
  <div class="card">
    <div class="card-body login-card-body">
      <p class="login-box-msg">Sign in to start your session</p>

      <?php if($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
      <?php endif; ?>
      <?php if($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
      <?php endif; ?>

      <div id="login-form">
        <form action="login.php" method="post">
          <input type="hidden" name="action" value="login">
          <div class="input-group mb-3">
            <input type="email" name="email" class="form-control" placeholder="Email" required>
            <div class="input-group-append">
              <div class="input-group-text">
                <span class="fas fa-envelope"></span>
              </div>
            </div>
          </div>
          <div class="input-group mb-3">
            <input type="password" name="password" class="form-control" placeholder="Password" required>
            <div class="input-group-append">
              <div class="input-group-text">
                <span class="fas fa-lock"></span>
              </div>
            </div>
          </div>
          <div class="row">
            <div class="col-8">
            </div>
            <!-- /.col -->
            <div class="col-4">
              <button type="submit" class="btn btn-primary btn-block">Sign In</button>
            </div>
            <!-- /.col -->
          </div>
        </form>

        <p class="mb-1 mt-3">
          <small>Default Admin: admin@example.com / password</small>
        </p>
        <p class="mb-0">
          <a href="javascript:void(0)" onclick="toggleForm('register')" class="text-center">Register a new membership</a>
        </p>
      </div>

      <div id="register-form" style="display: none;">
        <form action="login.php" method="post">
          <input type="hidden" name="action" value="register">
          <div class="input-group mb-3">
            <input type="text" name="name" class="form-control" placeholder="Full name" required>
            <div class="input-group-append">
              <div class="input-group-text">
                <span class="fas fa-user"></span>
              </div>
            </div>
          </div>
          <div class="input-group mb-3">
            <input type="email" name="email" class="form-control" placeholder="Email" required>
            <div class="input-group-append">
              <div class="input-group-text">
                <span class="fas fa-envelope"></span>
              </div>
            </div>
          </div>
          <div class="input-group mb-3">
            <input type="password" name="password" class="form-control" placeholder="Password" required>
            <div class="input-group-append">
              <div class="input-group-text">
                <span class="fas fa-lock"></span>
              </div>
            </div>
          </div>
          <div class="form-group mb-3">
            <select name="role" id="reg_role" class="form-control" required>
              <option value="student">Student</option>
              <option value="teacher">Teacher</option>
            </select>
          </div>
          <div class="form-group mb-3">
            <select name="department_id" id="reg_department_id" class="form-control" required>
              <option value="">Select Department</option>
              <?php foreach ($departments as $dept): ?>
                <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group mb-3">
            <select name="class_id" id="reg_class_id" class="form-control" required disabled>
              <option value="">Select Class (Select Department first)</option>
            </select>
          </div>
          <div class="form-group mb-3">
            <select name="course_id" id="reg_course_id" class="form-control" required disabled>
              <option value="">Select Course (Select Class first)</option>
            </select>
          </div>
          <div class="row">
            <div class="col-8">
            </div>
            <!-- /.col -->
            <div class="col-4">
              <button type="submit" class="btn btn-primary btn-block">Register</button>
            </div>
            <!-- /.col -->
          </div>
        </form>
        <p class="mb-0 mt-3">
          <a href="javascript:void(0)" onclick="toggleForm('login')" class="text-center">I already have a membership</a>
        </p>
      </div>
    </div>
    <!-- /.login-card-body -->
  </div>
</div>
<!-- /.login-box -->

<!-- jQuery -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<!-- Bootstrap 4 -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.1/js/bootstrap.bundle.min.js"></script>
<!-- AdminLTE App -->
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
<script>
  function toggleForm(formType) {
    if (formType === 'register') {
      document.getElementById('login-form').style.display = 'none';
      document.getElementById('register-form').style.display = 'block';
      document.querySelector('.login-box-msg').innerText = 'Register a new membership';
    } else {
      document.getElementById('register-form').style.display = 'none';
      document.getElementById('login-form').style.display = 'block';
      document.querySelector('.login-box-msg').innerText = 'Sign in to start your session';
    }
  }

  $(document).ready(function() {
    $('#reg_department_id').change(function() {
      var deptId = $(this).val();
      $('#reg_class_id').html('<option value="">Loading classes...</option>').prop('disabled', true);
      $('#reg_course_id').html('<option value="">Select Course (Select Class first)</option>').prop('disabled', true);
      
      if(deptId) {
        $.getJSON('api_get_data.php?action=get_classes&department_id=' + deptId, function(data) {
          var options = '<option value="">Select Class</option>';
          $.each(data, function(key, val) {
            options += '<option value="' + val.id + '">' + val.name + '</option>';
          });
          $('#reg_class_id').html(options).prop('disabled', false);
        });
      } else {
        $('#reg_class_id').html('<option value="">Select Class (Select Department first)</option>').prop('disabled', true);
      }
    });

    $('#reg_class_id').change(function() {
      var classId = $(this).val();
      $('#reg_course_id').html('<option value="">Loading courses...</option>').prop('disabled', true);
      
      if(classId) {
        $.getJSON('api_get_data.php?action=get_courses&class_id=' + classId, function(data) {
          var options = '<option value="">Select Course</option>';
          $.each(data, function(key, val) {
            options += '<option value="' + val.id + '">' + val.name + '</option>';
          });
          $('#reg_course_id').html(options).prop('disabled', false);
        });
      } else {
        $('#reg_course_id').html('<option value="">Select Course (Select Class first)</option>').prop('disabled', true);
      }
    });
  });
</script>
</body>
</html>

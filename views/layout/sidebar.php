<!-- Main Sidebar Container -->
<aside class="main-sidebar sidebar-dark-primary elevation-4 shadow">
    <!-- Brand Logo -->
    <a href="index.php" class="brand-link text-center">
        <span class="brand-text font-weight-bold" style="letter-spacing: 1px;">
            <i class="fas fa-fire mr-2 text-warning"></i>QUIZ<span class="text-info">FLOW</span>
        </span>
    </a>

    <!-- Sidebar -->
    <div class="sidebar">
        <!-- Sidebar user panel (optional) -->
        <div class="user-panel mt-3 pb-3 mb-3 d-flex border-bottom-0">
            <div class="image">
                <?php if (!empty($_SESSION['profile_picture'])): ?>
                    <img src="uploads/profiles/<?php echo htmlspecialchars($_SESSION['profile_picture']); ?>" class="img-circle elevation-2" alt="User Image" style="width: 32px; height: 32px; object-fit: cover;">
                <?php else: ?>
                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($user_name); ?>&background=764ba2&color=fff" class="img-circle elevation-2" alt="User Image">
                <?php endif; ?>
            </div>
            <div class="info">
                <a href="#" class="d-block text-white" style="margin-left: 10px;">
                    <?php echo htmlspecialchars($user_name); ?>
                </a>
            </div>
        </div>
        <!-- Sidebar Menu -->
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
                <li class="nav-item">
                    <a href="index.php" class="nav-link">
                        <i class="nav-icon fas fa-tachometer-alt"></i>
                        <p>Dashboard</p>
                    </a>
                </li>
                
                <?php if ($_SESSION['user_role'] == 'admin' || $_SESSION['user_role'] == 'teacher'): ?>
                <li class="nav-header">MANAGEMENT</li>
                <li class="nav-item">
                    <a href="categories.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'categories.php') ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-tags"></i>
                        <p>Categories</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="quizzes.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'quizzes.php' || basename($_SERVER['PHP_SELF']) == 'questions.php' || basename($_SERVER['PHP_SELF']) == 'create_quiz.php' || basename($_SERVER['PHP_SELF']) == 'edit_quiz.php') ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-book"></i>
                        <p>Quizzes</p>
                    </a>
                </li>
                
                <li class="nav-item">
                    <a href="assignments.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'assignments.php') ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-user-plus"></i>
                        <p>Assign Quizzes</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="users.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'users.php') ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-users"></i>
                        <p>Manage Users</p>
                    </a>
                </li>
                <?php if ($_SESSION['user_role'] == 'admin'): ?>
                <li class="nav-item">
                    <a href="audit_logs.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'audit_logs.php') ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-user-secret"></i>
                        <p>Audit Logs</p>
                    </a>
                </li>
                <li class="nav-header">ERP MODULES</li>
                <li class="nav-item">
                    <a href="academic_management.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'academic_management.php') ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-university"></i>
                        <p>Academic Setup</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="course_allocation.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'course_allocation.php') ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-link"></i>
                        <p>Course Allocation</p>
                    </a>
                </li>
                <?php endif; ?>

                <li class="nav-header">ANALYTICS & REPORTS</li>
                <li class="nav-item">
                    <a href="admin_attempts.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'admin_attempts.php') ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-history"></i>
                        <p>All Attempts</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="reports.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'reports.php') ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-chart-pie"></i>
                        <p>Analytics Report</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="leaderboard.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'leaderboard.php') ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-trophy"></i>
                        <p>Leaderboard</p>
                    </a>
                </li>
                <?php else: ?>
                <li class="nav-header">MY OPTIONS</li>
                <li class="nav-item">
                    <a href="index.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'index.php') ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-tasks"></i>
                        <p>My Quizzes</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="student_results.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'student_results.php') ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-chart-bar"></i>
                        <p>My Results</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="leaderboard.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'leaderboard.php') ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-trophy"></i>
                        <p>Leaderboard</p>
                    </a>
                </li>
                <?php endif; ?>
                
                <li class="nav-header">ACCOUNT</li>
                <li class="nav-item">
                    <a href="profile.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'profile.php') ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-user"></i>
                        <p>My Profile</p>
                    </a>
                </li>
                <?php if ($_SESSION['user_role'] == 'admin'): ?>
                <li class="nav-item">
                    <a href="settings.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'settings.php') ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-cog"></i>
                        <p>System Settings</p>
                    </a>
                </li>
                <?php endif; ?>
                <li class="nav-item">
                    <a href="logout.php" class="nav-link">
                        <i class="nav-icon fas fa-sign-out-alt text-danger"></i>
                        <p>Logout</p>
                    </a>
                </li>
            </ul>
        </nav>
        <!-- /.sidebar-menu -->
    </div>
    <!-- /.sidebar -->
</aside>

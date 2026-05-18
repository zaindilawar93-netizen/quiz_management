<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Guest';
$user_role = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : 'User';

// Fetch Notifications
$unread_notifications_count = 0;
$recent_notifications = [];
if (isset($_SESSION['user_id']) && isset($pdo)) {
    $n_stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = FALSE");
    $n_stmt->execute([$_SESSION['user_id']]);
    $unread_notifications_count = $n_stmt->fetchColumn();

    $n_stmt2 = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
    $n_stmt2->execute([$_SESSION['user_id']]);
    $recent_notifications = $n_stmt2->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>QuizFlow | Premium Quiz Management System</title>

    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <!-- Ionicons -->
    <link rel="stylesheet" href="https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css">
    <!-- Theme style -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    <!-- Custom Premium Styles -->
    <link rel="stylesheet" href="assets/css/style.css?v=<?php echo time(); ?>">
</head>
<body class="hold-transition sidebar-mini layout-fixed layout-navbar-fixed">
<script>
    if (localStorage.getItem('theme') === 'dark') {
        document.body.classList.add('dark-mode');
        document.addEventListener("DOMContentLoaded", function() {
            const navbar = document.querySelector('.main-header');
            if(navbar) {
                navbar.classList.remove('navbar-white', 'navbar-light');
                navbar.classList.add('navbar-dark', 'bg-dark');
            }
            const icon = document.querySelector('#theme-toggle i');
            if(icon) {
                icon.classList.remove('fa-moon');
                icon.classList.add('fa-sun');
            }
        });
    }
</script>
<div class="wrapper">

  <!-- Navbar -->
  <nav class="main-header navbar navbar-expand navbar-white navbar-light border-bottom-0 shadow-sm">
    <!-- Left navbar links -->
    <ul class="navbar-nav">
      <li class="nav-item">
        <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
      </li>
      <li class="nav-item d-none d-sm-inline-block">
        <a href="index.php" class="nav-link"><i class="fas fa-home"></i> Home</a>
      </li>
    </ul>

    <!-- Right navbar links -->
    <ul class="navbar-nav ml-auto align-items-center">
      <!-- Notifications Dropdown Menu -->
      <li class="nav-item dropdown">
        <a class="nav-link" data-toggle="dropdown" href="#">
          <i class="far fa-bell"></i>
          <?php if($unread_notifications_count > 0): ?>
            <span class="badge badge-warning navbar-badge"><?php echo $unread_notifications_count; ?></span>
          <?php endif; ?>
        </a>
        <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right shadow-lg border-0">
          <span class="dropdown-item dropdown-header font-weight-bold bg-light"><?php echo $unread_notifications_count; ?> Unread Notifications</span>
          
          <?php if (empty($recent_notifications)): ?>
            <div class="dropdown-divider"></div>
            <a href="#" class="dropdown-item text-center text-muted py-3">
                No new notifications
            </a>
          <?php else: ?>
              <?php foreach ($recent_notifications as $notif): ?>
                  <div class="dropdown-divider"></div>
                  <a href="<?php echo htmlspecialchars($notif['link'] ?? '#'); ?>" class="dropdown-item <?php echo !$notif['is_read'] ? 'bg-light' : ''; ?>" style="white-space: normal; line-height: 1.4;">
                    <i class="fas fa-envelope mr-2 <?php echo !$notif['is_read'] ? 'text-primary' : 'text-muted'; ?>"></i> 
                    <span class="text-sm <?php echo !$notif['is_read'] ? 'font-weight-bold' : ''; ?>"><?php echo htmlspecialchars($notif['message']); ?></span>
                    <span class="float-right text-muted text-xs"><i class="far fa-clock"></i> <?php echo date('M d', strtotime($notif['created_at'])); ?></span>
                  </a>
              <?php endforeach; ?>
          <?php endif; ?>
          
          <div class="dropdown-divider"></div>
          <a href="#" class="dropdown-item dropdown-footer text-primary font-weight-bold" onclick="markAllNotificationsRead(); event.preventDefault();">Mark all as read</a>
        </div>
      </li>

      <li class="nav-item">
        <a class="nav-link" href="#" id="theme-toggle" role="button">
          <i class="fas fa-moon"></i>
        </a>
      </li>
      <li class="nav-item">
        <a href="logout.php" class="btn btn-danger btn-sm mr-3"><i class="fas fa-sign-out-alt"></i> Logout</a>
      </li>
      <li class="nav-item dropdown user-menu">
        <a href="#" class="nav-link dropdown-toggle" data-toggle="dropdown">
          <?php if (!empty($_SESSION['profile_picture'])): ?>
              <img src="uploads/profiles/<?php echo htmlspecialchars($_SESSION['profile_picture']); ?>" class="user-image img-circle elevation-2" alt="User Image" style="width: 30px; height: 30px; object-fit: cover; margin-top: -5px;">
          <?php else: ?>
              <i class="fas fa-user-circle fa-lg text-dark"></i>
          <?php endif; ?>
        </a>
        <ul class="dropdown-menu dropdown-menu-lg dropdown-menu-right shadow-lg border-0">
          <!-- User image -->
          <li class="user-header bg-primary" style="background: var(--primary-gradient) !important;">
            <?php if (!empty($_SESSION['profile_picture'])): ?>
                <img src="uploads/profiles/<?php echo htmlspecialchars($_SESSION['profile_picture']); ?>" class="img-circle elevation-2" alt="User Image" style="width: 90px; height: 90px; object-fit: cover;">
            <?php else: ?>
                <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($user_name); ?>&background=fff&color=764ba2" class="img-circle elevation-2" alt="User Image">
            <?php endif; ?>
            <p>
              <?php echo htmlspecialchars($user_name); ?> - <?php echo ucfirst(htmlspecialchars($user_role)); ?>
              <small>Member since 2024</small>
            </p>
          </li>
          <!-- Menu Footer-->
          <li class="user-footer border-top">
            <a href="#" class="btn btn-default btn-flat rounded">Profile</a>
            <a href="logout.php" class="btn btn-default btn-flat float-right rounded text-danger">Sign out</a>
          </li>
        </ul>
      </li>
    </ul>
  </nav>
  <!-- /.navbar -->

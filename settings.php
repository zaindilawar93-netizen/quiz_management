<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header("Location: index.php");
    exit();
}

$success = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $success = "Settings updated successfully! (Demo Mode)";
}

include 'views/layout/header.php';
include 'views/layout/sidebar.php';
?>

<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <h1>System Settings</h1>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <?php if($success): ?>
                <div class="alert alert-success shadow-sm"><?php echo $success; ?></div>
            <?php endif; ?>

            <div class="card shadow-sm border-0" style="border-radius: 15px;">
                <div class="card-header bg-white">
                    <h3 class="card-title font-weight-bold">General Configuration</h3>
                </div>
                <div class="card-body">
                    <form action="settings.php" method="POST">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Application Name</label>
                                    <input type="text" class="form-control" value="QuizFlow Premium" name="app_name">
                                </div>
                                <div class="form-group">
                                    <label>Support Email</label>
                                    <input type="email" class="form-control" value="support@quizflow.example.com" name="email">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Default Time Limit (Minutes)</label>
                                    <input type="number" class="form-control" value="15" name="default_time">
                                </div>
                                <div class="form-group">
                                    <label>Theme Color Profile</label>
                                    <select class="form-control" name="theme">
                                        <option value="purple" selected>Royal Purple</option>
                                        <option value="blue">Ocean Blue</option>
                                        <option value="dark">Dark Mode</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="form-group custom-control custom-switch mt-3">
                            <input type="checkbox" class="custom-control-input" id="email_notif" checked>
                            <label class="custom-control-label font-weight-normal" for="email_notif">Enable Email Notifications</label>
                        </div>
                        <div class="form-group custom-control custom-switch mt-2">
                            <input type="checkbox" class="custom-control-input" id="maint_mode">
                            <label class="custom-control-label font-weight-normal" for="maint_mode">Maintenance Mode</label>
                        </div>
                        <hr>
                        <button type="submit" class="btn btn-primary px-5 shadow" style="background: var(--primary-gradient); border:0;">Save Settings</button>
                    </form>
                </div>
            </div>
        </div>
    </section>
</div>

<?php include 'views/layout/footer.php'; ?>

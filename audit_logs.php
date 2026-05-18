<?php
session_start();
require_once 'config/database.php';

// Only Admin can view Audit Logs
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header("Location: index.php");
    exit();
}

logSystemActivity($pdo, 'Viewed Audit Logs');

// Fetch logs
$stmt = $pdo->query("
    SELECT a.*, u.name as user_name, u.email as user_email
    FROM audit_logs a
    LEFT JOIN users u ON a.user_id = u.id
    ORDER BY a.created_at DESC
    LIMIT 500
");
$logs = $stmt->fetchAll();

include 'views/layout/header.php';
include 'views/layout/sidebar.php';
?>

<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0 font-weight-bold">System Activity & Audit Logs</h1>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card shadow-sm border-0 rounded" style="border-top: 4px solid #17a2b8;">
                <div class="card-header bg-transparent">
                    <h3 class="card-title font-weight-bold"><i class="fas fa-list-alt text-info mr-2"></i> Recent 500 Activities</h3>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive" style="max-height: 600px; overflow-y: auto;">
                        <table class="table table-hover table-striped mb-0 text-sm">
                            <thead class="bg-light" style="position: sticky; top: 0; z-index: 1;">
                                <tr>
                                    <th>Date & Time</th>
                                    <th>User</th>
                                    <th>Action</th>
                                    <th>Details</th>
                                    <th>IP Address</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($logs)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-4 text-muted">No activity logs found.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($logs as $log): ?>
                                        <tr>
                                            <td class="text-nowrap text-muted"><?php echo date('M d, Y H:i:s', strtotime($log['created_at'])); ?></td>
                                            <td>
                                                <?php if ($log['user_name']): ?>
                                                    <strong><?php echo htmlspecialchars($log['user_name']); ?></strong><br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($log['user_email']); ?></small>
                                                <?php else: ?>
                                                    <span class="text-muted">System/Guest</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><span class="badge badge-info"><?php echo htmlspecialchars($log['action']); ?></span></td>
                                            <td><?php echo htmlspecialchars($log['details']); ?></td>
                                            <td><code class="text-muted"><?php echo htmlspecialchars($log['ip_address']); ?></code></td>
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

<?php include 'views/layout/footer.php'; ?>

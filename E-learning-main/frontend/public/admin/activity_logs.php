<?php
require_once '../../../backend/config/config.php';
require_once '../../../backend/config/db.php';
require_once '../../../backend/helpers/auth_helper.php';

requireLogin();
requireRole('admin');

// Fetch activity logs
$filter = $_GET['filter'] ?? 'all';
$where = '';

if ($filter === 'enrollment') {
    $where = "WHERE activity_type = 'enrollment'";
} elseif ($filter === 'course') {
    $where = "WHERE activity_type IN ('course_created', 'course_updated', 'course_deleted')";
} elseif ($filter === 'quiz') {
    $where = "WHERE activity_type LIKE '%quiz%'";
}

$logs = fetchAll("SELECT al.*, u.full_name, u.email 
                  FROM activity_logs al 
                  LEFT JOIN users u ON al.user_id = u.user_id 
                  $where
                  ORDER BY al.created_at DESC 
                  LIMIT 100");
?>

<?php include '../../includes/header.php'; ?>

<div class="container">
    <div class="page-header">
        <h1>Activity Logs</h1>
    </div>

    <div class="card">
        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
            <h2>Recent Platform Activity</h2>
            <div>
                <a href="?filter=all" class="btn btn-sm <?php echo $filter === 'all' ? 'btn-primary' : 'btn-secondary'; ?>">All</a>
                <a href="?filter=enrollment" class="btn btn-sm <?php echo $filter === 'enrollment' ? 'btn-primary' : 'btn-secondary'; ?>">Enrollments</a>
                <a href="?filter=course" class="btn btn-sm <?php echo $filter === 'course' ? 'btn-primary' : 'btn-secondary'; ?>">Courses</a>
                <a href="?filter=quiz" class="btn btn-sm <?php echo $filter === 'quiz' ? 'btn-primary' : 'btn-secondary'; ?>">Quizzes</a>
            </div>
        </div>
        <div class="card-body">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Activity Type</th>
                        <th>Description</th>
                        <th>IP Address</th>
                        <th>Timestamp</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><?php echo $log['log_id']; ?></td>
                        <td>
                            <?php if ($log['full_name']): ?>
                                <?php echo htmlspecialchars($log['full_name']); ?><br>
                                <small><?php echo htmlspecialchars($log['email']); ?></small>
                            <?php else: ?>
                                <em>System</em>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge"><?php echo htmlspecialchars($log['activity_type']); ?></span></td>
                        <td><?php echo htmlspecialchars($log['description']); ?></td>
                        <td><?php echo htmlspecialchars($log['ip_address']); ?></td>
                        <td><?php echo date('M d, Y g:i A', strtotime($log['created_at'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>

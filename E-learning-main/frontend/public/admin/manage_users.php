<?php
require_once '../../../backend/config/config.php';
require_once '../../../backend/config/db.php';
require_once '../../../backend/helpers/auth_helper.php';

requireLogin();
requireRole('admin');

$success = '';
$error = '';

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'approve_instructor') {
        $user_id = intval($_POST['user_id']);
        $sql = "UPDATE users SET is_approved = 1 WHERE user_id = ? AND role = 'instructor'";
        if (execute($sql, [$user_id])) {
            $success = "Instructor approved successfully!";
        } else {
            $error = "Failed to approve instructor.";
        }
    } elseif ($action === 'delete_user') {
        $user_id = intval($_POST['user_id']);
        $sql = "DELETE FROM users WHERE user_id = ?";
        if (execute($sql, [$user_id])) {
            $success = "User deleted successfully!";
        } else {
            $error = "Failed to delete user.";
        }
    } elseif ($action === 'change_status') {
        $user_id = intval($_POST['user_id']);
        $new_approved = intval($_POST['new_approved']);
        $sql = "UPDATE users SET is_approved = ? WHERE user_id = ?";
        if (execute($sql, [$new_approved, $user_id])) {
            $success = "User approval status updated successfully!";
        } else {
            $error = "Failed to update user status.";
        }
    }
}

// Fetch all users
$users = fetchAll("SELECT * FROM users ORDER BY created_at DESC");
?>

<?php include '../../includes/header.php'; ?>

<div class="container" style="padding: 60px 30px;">
    <div class="page-header">
        <h1>Manage Users</h1>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <h2>All Users</h2>
        </div>
        <div class="card-body">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Approved</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?php echo $user['user_id']; ?></td>
                        <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td><span class="badge badge-<?php echo $user['role']; ?>"><?php echo ucfirst($user['role']); ?></span></td>
                        <td><span class="badge badge-<?php echo $user['is_approved'] ? 'success' : 'warning'; ?>"><?php echo $user['is_approved'] ? 'Approved' : 'Pending'; ?></span></td>
                        <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                        <td>
                            <?php if ($user['role'] === 'instructor' && !$user['is_approved']): ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="action" value="approve_instructor">
                                    <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-success">Approve</button>
                                </form>
                            <?php endif; ?>
                            
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="action" value="change_status">
                                <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                <select name="new_approved" onchange="this.form.submit()">
                                    <option value="">Toggle Approval</option>
                                    <option value="1">Approve</option>
                                    <option value="0">Unapprove</option>
                                </select>
                            </form>
                            
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this user?');">
                                <input type="hidden" name="action" value="delete_user">
                                <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>

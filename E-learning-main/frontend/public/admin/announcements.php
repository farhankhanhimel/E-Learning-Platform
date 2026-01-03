<?php
require_once '../../../backend/config/config.php';
require_once '../../../backend/config/db.php';
require_once '../../../backend/helpers/auth_helper.php';

requireLogin();
requireRole('admin');

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Handle announcement actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $title = trim($_POST['title']);
        $content = trim($_POST['content']);
        $priority = $_POST['priority'];
        
        $sql = "INSERT INTO announcements (title, content, created_by, priority) VALUES (?, ?, ?, ?)";
        if (execute($sql, [$title, $content, $user_id, $priority])) {
            $success = "Announcement created successfully!";
        } else {
            $error = "Failed to create announcement.";
        }
    } elseif ($action === 'delete') {
        $announcement_id = intval($_POST['announcement_id']);
        $sql = "DELETE FROM announcements WHERE announcement_id = ?";
        if (execute($sql, [$announcement_id])) {
            $success = "Announcement deleted successfully!";
        } else {
            $error = "Failed to delete announcement.";
        }
    }
}

// Fetch all announcements
$announcements = fetchAll("SELECT a.*, u.full_name as creator_name 
                           FROM announcements a 
                           JOIN users u ON a.created_by = u.user_id 
                           ORDER BY a.created_at DESC");
?>

<?php include '../../includes/header.php'; ?>

<div class="container">
    <div class="page-header">
        <h1>Platform Announcements</h1>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <h2>Create New Announcement</h2>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="create">
                <div class="form-group">
                    <label for="title">Title</label>
                    <input type="text" id="title" name="title" required>
                </div>
                <div class="form-group">
                    <label for="content">Content</label>
                    <textarea id="content" name="content" rows="5" required></textarea>
                </div>
                <div class="form-group">
                    <label for="priority">Priority</label>
                    <select id="priority" name="priority" required>
                        <option value="low">Low</option>
                        <option value="medium" selected>Medium</option>
                        <option value="high">High</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Create Announcement</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>All Announcements</h2>
        </div>
        <div class="card-body">
            <?php foreach ($announcements as $announcement): ?>
            <div class="announcement-card" style="border-left: 4px solid <?php echo $announcement['priority'] === 'high' ? '#dc2626' : ($announcement['priority'] === 'medium' ? '#f59e0b' : '#10b981'); ?>; padding: 15px; margin-bottom: 15px; background: #f9fafb; border-radius: 5px;">
                <div style="display: flex; justify-content: space-between; align-items: start;">
                    <div style="flex: 1;">
                        <h3 style="margin: 0 0 10px 0;"><?php echo htmlspecialchars($announcement['title']); ?></h3>
                        <p style="margin: 0 0 10px 0;"><?php echo nl2br(htmlspecialchars($announcement['content'])); ?></p>
                        <small style="color: #6b7280;">
                            By <?php echo htmlspecialchars($announcement['creator_name']); ?> | 
                            <?php echo date('M d, Y g:i A', strtotime($announcement['created_at'])); ?> | 
                            Priority: <strong><?php echo ucfirst($announcement['priority']); ?></strong>
                        </small>
                    </div>
                    <form method="POST" onsubmit="return confirm('Are you sure you want to delete this announcement?');">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="announcement_id" value="<?php echo $announcement['announcement_id']; ?>">
                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>

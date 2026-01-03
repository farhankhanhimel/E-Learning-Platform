<?php
require_once '../../../backend/config/config.php';
require_once '../../../backend/config/db.php';
require_once '../../../backend/helpers/auth_helper.php';

requireLogin();
requireRole('admin');

$success = '';
$error = '';

// Handle category actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        
        $sql = "INSERT INTO categories (category_name, description) VALUES (?, ?)";
        if (execute($sql, [$name, $description])) {
            $success = "Category created successfully!";
        } else {
            $error = "Failed to create category.";
        }
    } elseif ($action === 'update') {
        $category_id = intval($_POST['category_id']);
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        
        $sql = "UPDATE categories SET category_name = ?, description = ? WHERE category_id = ?";
        if (execute($sql, [$name, $description, $category_id])) {
            $success = "Category updated successfully!";
        } else {
            $error = "Failed to update category.";
        }
    } elseif ($action === 'delete') {
        $category_id = intval($_POST['category_id']);
        
        $sql = "DELETE FROM categories WHERE category_id = ?";
        if (execute($sql, [$category_id])) {
            $success = "Category deleted successfully!";
        } else {
            $error = "Failed to delete category.";
        }
    }
}

// Fetch all categories
$categories = fetchAll("SELECT c.*, COUNT(co.course_id) as course_count 
                        FROM categories c 
                        LEFT JOIN courses co ON c.category_id = co.category_id 
                        GROUP BY c.category_id 
                        ORDER BY c.category_name");
?>

<?php include '../../includes/header.php'; ?>

<div class="container">
    <div class="page-header">
        <h1>Manage Categories</h1>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <h2>Create New Category</h2>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="create">
                <div class="form-group">
                    <label for="name">Category Name</label>
                    <input type="text" id="name" name="name" required>
                </div>
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="3"></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Create Category</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>Existing Categories</h2>
        </div>
        <div class="card-body">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Courses</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $category): ?>
                    <tr>
                        <td><?php echo $category['category_id']; ?></td>
                        <td><?php echo htmlspecialchars($category['category_name']); ?></td>
                        <td><?php echo htmlspecialchars($category['description']); ?></td>
                        <td><?php echo $category['course_count']; ?></td>
                        <td>
                            <button class="btn btn-sm btn-primary" onclick="editCategory(<?php echo $category['category_id']; ?>, '<?php echo addslashes($category['category_name']); ?>', '<?php echo addslashes($category['description']); ?>')">Edit</button>
                            
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure? This will affect <?php echo $category['course_count']; ?> course(s).');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="category_id" value="<?php echo $category['category_id']; ?>">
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

<!-- Edit Modal -->
<div id="editModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:1000;">
    <div style="background:white; margin:50px auto; padding:30px; max-width:600px; border-radius:10px;">
        <h2>Edit Category</h2>
        <form method="POST">
            <input type="hidden" name="action" value="update">
            <input type="hidden" id="edit_category_id" name="category_id">
            <div class="form-group">
                <label for="edit_name">Category Name</label>
                <input type="text" id="edit_name" name="name" required>
            </div>
            <div class="form-group">
                <label for="edit_description">Description</label>
                <textarea id="edit_description" name="description" rows="3"></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Update Category</button>
            <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
        </form>
    </div>
</div>

<script>
function editCategory(id, name, description) {
    document.getElementById('edit_category_id').value = id;
    document.getElementById('edit_name').value = name;
    document.getElementById('edit_description').value = description;
    document.getElementById('editModal').style.display = 'block';
}

function closeModal() {
    document.getElementById('editModal').style.display = 'none';
}
</script>

<?php include '../../includes/footer.php'; ?>

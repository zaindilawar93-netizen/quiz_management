<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in and is admin/teacher
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] != 'admin' && $_SESSION['user_role'] != 'teacher')) {
    header("Location: index.php");
    exit();
}

$success_message = '';
$error_message = '';

// Handle Create Category
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    
    if (empty($name)) {
        $error_message = "Category name is required.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
        if ($stmt->execute([$name, $description])) {
            $success_message = "Category added successfully!";
        } else {
            $error_message = "Failed to add category.";
        }
    }
}

// Handle Update Category
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'edit') {
    $id = intval($_POST['id']);
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    
    if (empty($name)) {
        $error_message = "Category name is required.";
    } else {
        $stmt = $pdo->prepare("UPDATE categories SET name = ?, description = ? WHERE id = ?");
        if ($stmt->execute([$name, $description, $id])) {
            $success_message = "Category updated successfully!";
        } else {
            $error_message = "Failed to update category.";
        }
    }
}

// Handle Delete Category
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
    if ($stmt->execute([$id])) {
        $success_message = "Category deleted successfully!";
    } else {
        $error_message = "Failed to delete category. It might be in use.";
    }
}

// Fetch all categories
$stmt = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM quizzes WHERE category_id = c.id) as quiz_count FROM categories c ORDER BY c.name ASC");
$categories = $stmt->fetchAll();

include 'views/layout/header.php';
include 'views/layout/sidebar.php';
?>

<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0 font-weight-bold">Quiz Categories</h1>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <?php if ($success_message): ?>
                <div class="alert alert-success shadow-sm alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
                    <h5><i class="icon fas fa-check"></i> Success!</h5>
                    <?php echo $success_message; ?>
                </div>
            <?php endif; ?>
            <?php if ($error_message): ?>
                <div class="alert alert-danger shadow-sm alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
                    <h5><i class="icon fas fa-ban"></i> Error!</h5>
                    <?php echo $error_message; ?>
                </div>
            <?php endif; ?>

            <div class="row">
                <!-- Add Category Form -->
                <div class="col-md-4">
                    <div class="card shadow-sm border-0 rounded" style="border-top: 4px solid var(--primary-gradient);">
                        <div class="card-header bg-transparent">
                            <h3 class="card-title font-weight-bold"><i class="fas fa-plus-circle text-primary mr-2"></i> Add New Category</h3>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="categories.php">
                                <input type="hidden" name="action" value="add">
                                <div class="form-group">
                                    <label>Category Name</label>
                                    <input type="text" name="name" class="form-control" required placeholder="e.g. Mathematics, IT, Science">
                                </div>
                                <div class="form-group">
                                    <label>Description (Optional)</label>
                                    <textarea name="description" class="form-control" rows="3" placeholder="Brief description about this category..."></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary btn-block shadow-sm" style="background: var(--primary-gradient); border: 0;">Create Category</button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Categories List -->
                <div class="col-md-8">
                    <div class="card shadow-sm border-0 rounded">
                        <div class="card-header bg-transparent">
                            <h3 class="card-title font-weight-bold"><i class="fas fa-list text-primary mr-2"></i> All Categories</h3>
                        </div>
                        <div class="card-body p-0">
                            <table class="table table-hover table-striped mb-0">
                                <thead class="bg-light">
                                    <tr>
                                        <th>Name</th>
                                        <th>Description</th>
                                        <th class="text-center">Quizzes Linked</th>
                                        <th class="text-right pr-4">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($categories)): ?>
                                        <tr>
                                            <td colspan="4" class="text-center py-4 text-muted">No categories found. Create one from the left panel.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($categories as $cat): ?>
                                            <tr>
                                                <td class="font-weight-bold"><?php echo htmlspecialchars($cat['name']); ?></td>
                                                <td class="text-muted small"><?php echo htmlspecialchars(substr($cat['description'], 0, 50)) . (strlen($cat['description']) > 50 ? '...' : ''); ?></td>
                                                <td class="text-center"><span class="badge badge-info px-2 py-1"><?php echo $cat['quiz_count']; ?></span></td>
                                                <td class="text-right pr-4">
                                                    <button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#editModal<?php echo $cat['id']; ?>">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <a href="categories.php?delete=<?php echo $cat['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this category? Linked quizzes will lose their category.');">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </td>
                                            </tr>

                                            <!-- Edit Modal -->
                                            <div class="modal fade" id="editModal<?php echo $cat['id']; ?>" tabindex="-1" role="dialog" aria-hidden="true">
                                                <div class="modal-dialog" role="document">
                                                    <div class="modal-content">
                                                        <div class="modal-header border-0 pb-0">
                                                            <h5 class="modal-title font-weight-bold">Edit Category</h5>
                                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                                <span aria-hidden="true">&times;</span>
                                                            </button>
                                                        </div>
                                                        <form method="POST" action="categories.php">
                                                            <div class="modal-body pt-3">
                                                                <input type="hidden" name="action" value="edit">
                                                                <input type="hidden" name="id" value="<?php echo $cat['id']; ?>">
                                                                <div class="form-group">
                                                                    <label>Category Name</label>
                                                                    <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($cat['name']); ?>" required>
                                                                </div>
                                                                <div class="form-group">
                                                                    <label>Description</label>
                                                                    <textarea name="description" class="form-control" rows="3"><?php echo htmlspecialchars($cat['description']); ?></textarea>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer border-0 pt-0">
                                                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                                                <button type="submit" class="btn btn-primary" style="background: var(--primary-gradient); border: 0;">Save Changes</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<?php include 'views/layout/footer.php'; ?>

<?php
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: /pathfinderksa/login.php');
    exit;
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar_dashboard.php';

$messages = [];
$errors   = [];

if (isset($_GET['delete'])) {
    $deleteId = (int) $_GET['delete'];

    $stmt = $pdo->prepare("DELETE FROM job_categories WHERE id = ?");
    $stmt->execute([$deleteId]);
    $messages[] = "Category deleted successfully.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $name   = trim($_POST['name'] ?? '');

    if ($name === '') {
        $errors[] = "Category name is required.";
    }

    if ($name !== '') {
        if ($action === 'create') {
            $check = $pdo->prepare("SELECT id FROM job_categories WHERE name = ?");
            $check->execute([$name]);
            if ($check->fetch()) {
                $errors[] = "This category name already exists.";
            }
        } elseif ($action === 'update') {
            $id = (int) ($_POST['id'] ?? 0);
            $check = $pdo->prepare("SELECT id FROM job_categories WHERE name = ? AND id != ?");
            $check->execute([$name, $id]);
            if ($check->fetch()) {
                $errors[] = "Another category already uses this name.";
            }
        }
    }

    if ($action === 'create' && empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO job_categories (name) VALUES (?)");
        $stmt->execute([$name]);
        $messages[] = "Category created successfully.";
    }

    if ($action === 'update' && empty($errors)) {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE job_categories SET name = ? WHERE id = ?");
        $stmt->execute([$name, $id]);
        $messages[] = "Category updated successfully.";
    }
}

$search = trim($_GET['q'] ?? '');

$query  = "SELECT id, name FROM job_categories WHERE 1=1";
$params = [];

if ($search !== '') {
    $query   .= " AND name LIKE ?";
    $params[] = '%' . $search . '%';
}

$query .= " ORDER BY name ASC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

$editCategory = null;
if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    $stmtEdit = $pdo->prepare("SELECT id, name FROM job_categories WHERE id = ?");
    $stmtEdit->execute([$editId]);
    $editCategory = $stmtEdit->fetch(PDO::FETCH_ASSOC);
}
?>

<div class="layout">
  <aside class="sidebar">
    <h3>Admin Panel</h3>
    <a href="dashboard.php">Overview</a>
    <a href="users.php">Users Management</a>
    <a href="companies.php">Companies & Approvals</a>
    <a href="job_categories.php" class="active">Job Categories</a>
    <a href="jobs.php">Job Postings</a>
    <a href="analytics.php">Analytics</a>
    <a href="backups.php">Database Backups</a>
  </aside>

  <main class="main">
    <h1 class="page-title">Job Categories</h1>
    <p class="text-muted">
      Manage job categories and global taxonomies for PathFinderKSA.
    </p>

    <?php if ($messages): ?>
      <div class="alert alert-success">
        <?php foreach ($messages as $m): ?>
          <div><?= htmlspecialchars($m); ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($errors): ?>
      <div class="alert alert-danger">
        <?php foreach ($errors as $e): ?>
          <div><?= htmlspecialchars($e); ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <section class="panel">
      <div class="panel-header">
        <h2>Search</h2>
      </div>
      <form method="get" action="job_categories.php" class="form-inline" style="display:flex; gap:10px; flex-wrap:wrap;">
        <input type="text" name="q" placeholder="Search by category name" value="<?= htmlspecialchars($search); ?>">
        <button type="submit" class="btn btn-primary">Apply</button>
        <a href="job_categories.php" class="btn btn-secondary">Reset</a>
      </form>
    </section>

    <section class="panel">
      <div class="panel-header">
        <h2>Create New Category</h2>
      </div>
      <form method="post" action="job_categories.php" class="form-grid">
        <input type="hidden" name="action" value="create">

        <div>
          <label>Category Name</label>
          <input type="text" name="name" required>
        </div>

        <div style="align-self:flex-end;">
          <button type="submit" class="btn btn-primary">Create Category</button>
        </div>
      </form>
    </section>

    <?php if ($editCategory): ?>
      <section class="panel">
        <div class="panel-header">
          <h2>Edit Category: <?= htmlspecialchars($editCategory['name']); ?></h2>
        </div>
        <form method="post" action="job_categories.php?edit=<?= (int)$editCategory['id']; ?>" class="form-grid">
          <input type="hidden" name="action" value="update">
          <input type="hidden" name="id" value="<?= (int)$editCategory['id']; ?>">

          <div>
            <label>Category Name</label>
            <input type="text" name="name" value="<?= htmlspecialchars($editCategory['name']); ?>" required>
          </div>

          <div style="align-self:flex-end; display:flex; gap:10px;">
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="job_categories.php" class="btn btn-secondary">Cancel</a>
          </div>
        </form>
      </section>
    <?php endif; ?>

    <section class="panel">
      <div class="panel-header">
        <h2>All Categories</h2>
      </div>
      <table class="table">
        <thead>
          <tr>
            <th>#ID</th>
            <th>Category Name</th>
            <th style="width:150px;">Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php if ($categories): ?>
          <?php foreach ($categories as $cat): ?>
            <tr>
              <td><?= (int)$cat['id']; ?></td>
              <td><?= htmlspecialchars($cat['name']); ?></td>
              <td>
                <a href="job_categories.php?edit=<?= (int)$cat['id']; ?>"
                   class="btn btn-sm btn-outline-primary">Edit</a>

                <a href="job_categories.php?delete=<?= (int)$cat['id']; ?>"
                   class="btn btn-sm btn-outline-danger"
                   onclick="return confirm('Delete this category? This will set related jobs category to NULL.');">
                  Delete
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="3" class="text-muted">No categories found.</td>
          </tr>
        <?php endif; ?>
        </tbody>
      </table>
    </section>

  </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

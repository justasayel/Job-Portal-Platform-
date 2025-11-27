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
    if ($deleteId === (int)$_SESSION['user_id']) {
        $errors[] = "You cannot delete your own admin account.";
    } else {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$deleteId]);
        $messages[] = "User deleted successfully.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role  = $_POST['role'] ?? 'applicant';

    $validRoles = ['admin', 'employer', 'applicant'];
    if (!in_array($role, $validRoles, true)) {
        $role = 'applicant';
    }

    if ($name === '' || $email === '') {
        $errors[] = "Name and email are required.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }

    if ($action === 'create' && empty($errors)) {

        $password = $_POST['password'] ?? '';
        if (strlen($password) < 6) {
            $errors[] = "Password must be at least 6 characters.";
        }

        if (empty($errors)) {
            $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $checkStmt->execute([$email]);
            if ($checkStmt->fetch()) {
                $errors[] = "This email is already registered.";
            } else {
                $hashed = hash('sha256', $password); 

                $stmt = $pdo->prepare("
                    INSERT INTO users (name, email, password, role)
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$name, $email, $hashed, $role]);
                $messages[] = "User created successfully.";
            }
        }

    }

    if ($action === 'update' && empty($errors)) {
        $id = (int) ($_POST['id'] ?? 0);

        $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $checkStmt->execute([$email, $id]);
        if ($checkStmt->fetch()) {
            $errors[] = "Another user already uses this email.";
        } else {
            $password = $_POST['password'] ?? '';
            if ($password !== '') {
                if (strlen($password) < 6) {
                    $errors[] = "Password must be at least 6 characters.";
                } else {
                    $hashed = hash('sha256', $password);
                    $stmt = $pdo->prepare("
                        UPDATE users
                        SET name = ?, email = ?, role = ?, password = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$name, $email, $role, $hashed, $id]);
                    $messages[] = "User updated successfully (including password).";
                }
            } else {
                $stmt = $pdo->prepare("
                    UPDATE users
                    SET name = ?, email = ?, role = ?
                    WHERE id = ?
                ");
                $stmt->execute([$name, $email, $role, $id]);
                $messages[] = "User updated successfully.";
            }
        }
    }
}


$roleFilter = $_GET['role'] ?? '';
$search     = trim($_GET['q'] ?? '');

$query  = "SELECT id, name, email, role, created_at FROM users WHERE 1=1";
$params = [];

if (in_array($roleFilter, ['admin','employer','applicant'], true)) {
    $query   .= " AND role = ?";
    $params[] = $roleFilter;
}

if ($search !== '') {
    $query   .= " AND (name LIKE ? OR email LIKE ?)";
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

$query .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$editUser = null;
if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    $stmtEdit = $pdo->prepare("SELECT id, name, email, role FROM users WHERE id = ?");
    $stmtEdit->execute([$editId]);
    $editUser = $stmtEdit->fetch(PDO::FETCH_ASSOC);
}
?>

<div class="layout">
  <aside class="sidebar">
    <h3>Admin Panel</h3>
    <a href="dashboard.php">Overview</a>
    <a href="users.php" class="active">Users Management</a>
    <a href="companies.php">Companies & Approvals</a>
    <a href="job_categories.php">Job Categories</a>
    <a href="jobs.php">Job Postings</a>
    <a href="analytics.php">Analytics</a>
    <a href="backups.php">Database Backups</a>
  </aside>
  <main class="main">
    <h1 class="page-title">Users Management</h1>
    <p class="text-muted">
      Create, view, update, and delete users (admins, employers, applicants).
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
        <h2>Filter & Search</h2>
      </div>
      <form class="form-inline" method="get" action="users.php" style="display:flex; gap:10px; flex-wrap:wrap;">
        <select name="role">
          <option value="">All roles</option>
          <option value="admin"     <?= $roleFilter === 'admin'     ? 'selected' : ''; ?>>Admin</option>
          <option value="employer"  <?= $roleFilter === 'employer'  ? 'selected' : ''; ?>>Employer</option>
          <option value="applicant" <?= $roleFilter === 'applicant' ? 'selected' : ''; ?>>Applicant</option>
        </select>
        <input type="text" name="q" placeholder="Search by name or email" value="<?= htmlspecialchars($search); ?>">
        <button type="submit" class="btn btn-primary">Apply</button>
        <a href="users.php" class="btn btn-secondary">Reset</a>
      </form>
    </section>

    <section class="panel">
      <div class="panel-header">
        <h2>Create New User</h2>
      </div>
      <form method="post" action="users.php" class="form-grid">
        <input type="hidden" name="action" value="create">
        <div>
          <label>Name</label>
          <input type="text" name="name" required>
        </div>
        <div>
          <label>Email</label>
          <input type="email" name="email" required>
        </div>
        <div>
          <label>Password</label>
          <input type="password" name="password" required>
        </div>
        <div>
          <label>Role</label>
          <select name="role">
            <option value="admin">Admin</option>
            <option value="employer">Employer</option>
            <option value="applicant" selected>Applicant</option>
          </select>
        </div>
        <div style="align-self:flex-end;">
          <button type="submit" class="btn btn-primary">Create User</button>
        </div>
      </form>
    </section>

    <?php if ($editUser): ?>
      <section class="panel">
        <div class="panel-header">
          <h2>Edit User: <?= htmlspecialchars($editUser['name']); ?></h2>
        </div>
        <form method="post" action="users.php?edit=<?= (int)$editUser['id']; ?>" class="form-grid">
          <input type="hidden" name="action" value="update">
          <input type="hidden" name="id" value="<?= (int)$editUser['id']; ?>">

          <div>
            <label>Name</label>
            <input type="text" name="name" value="<?= htmlspecialchars($editUser['name']); ?>" required>
          </div>

          <div>
            <label>Email</label>
            <input type="email" name="email" value="<?= htmlspecialchars($editUser['email']); ?>" required>
          </div>

          <div>
            <label>Role</label>
            <select name="role">
              <option value="admin"     <?= $editUser['role'] === 'admin'     ? 'selected' : ''; ?>>Admin</option>
              <option value="employer"  <?= $editUser['role'] === 'employer'  ? 'selected' : ''; ?>>Employer</option>
              <option value="applicant" <?= $editUser['role'] === 'applicant' ? 'selected' : ''; ?>>Applicant</option>
            </select>
          </div>

          <div>
            <label>New Password (optional)</label>
            <input type="password" name="password" placeholder="Leave blank to keep current password">
          </div>

          <div style="align-self:flex-end; display:flex; gap:10px;">
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="users.php" class="btn btn-secondary">Cancel</a>
          </div>
        </form>
      </section>
    <?php endif; ?>

    <section class="panel">
      <div class="panel-header">
        <h2>All Users</h2>
      </div>
      <table class="table">
        <thead>
          <tr>
            <th>#ID</th>
            <th>Name</th>
            <th>Email</th>
            <th>Role</th>
            <th>Created at</th>
            <th style="width:150px;">Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php if ($users): ?>
          <?php foreach ($users as $u): ?>
            <tr>
              <td><?= (int)$u['id']; ?></td>
              <td><?= htmlspecialchars($u['name']); ?></td>
              <td><?= htmlspecialchars($u['email']); ?></td>
              <td><span class="badge"><?= ucfirst($u['role']); ?></span></td>
              <td><?= htmlspecialchars($u['created_at']); ?></td>
              <td>
                <a href="users.php?edit=<?= (int)$u['id']; ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                <?php if ((int)$u['id'] !== (int)$_SESSION['user_id']): ?>
                  <a href="users.php?delete=<?= (int)$u['id']; ?>"
                     class="btn btn-sm btn-outline-danger"
                     onclick="return confirm('Are you sure you want to delete this user?');">
                    Delete
                  </a>
                <?php else: ?>
                  <span class="text-muted" style="font-size:12px;">(current admin)</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="6" class="text-muted">No users found.</td>
          </tr>
        <?php endif; ?>
        </tbody>
      </table>
    </section>

  </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

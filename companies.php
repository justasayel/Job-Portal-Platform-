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

if (isset($_GET['action'], $_GET['id'])) {
    $action = $_GET['action'];
    $id     = (int) $_GET['id'];

    if ($action === 'approve') {
        $stmt = $pdo->prepare("UPDATE companies SET status = 'approved' WHERE id = ?");
        $stmt->execute([$id]);
        $messages[] = "Company approved successfully.";
    } elseif ($action === 'reject') {
        $stmt = $pdo->prepare("UPDATE companies SET status = 'rejected' WHERE id = ?");
        $stmt->execute([$id]);
        $messages[] = "Company rejected.";
    } elseif ($action === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM companies WHERE id = ?");
        $stmt->execute([$id]);
        $messages[] = "Company deleted.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formAction = $_POST['form_action'] ?? '';

    $name          = trim($_POST['name'] ?? '');
    $website       = trim($_POST['website'] ?? '');
    $contact_email = trim($_POST['contact_email'] ?? '');
    $status        = $_POST['status'] ?? 'pending';
    $user_id       = (int) ($_POST['user_id'] ?? 0);

    $validStatuses = ['pending','approved','rejected'];
    if (!in_array($status, $validStatuses, true)) {
        $status = 'pending';
    }

    if ($name === '') {
        $errors[] = "Company name is required.";
    }

    if ($contact_email !== '' && !filter_var($contact_email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Contact email is not valid.";
    }

    if ($user_id <= 0) {
        $errors[] = "You must select an employer (user) for this company.";
    }

    if ($formAction === 'create' && empty($errors)) {
        $stmt = $pdo->prepare("
            INSERT INTO companies (user_id, name, logo, website, contact_email, status)
            VALUES (?, ?, NULL, ?, ?, ?)
        ");
        $stmt->execute([$user_id, $name, $website, $contact_email, $status]);
        $messages[] = "Company created successfully.";
    }

    if ($formAction === 'update' && empty($errors)) {
        $id = (int) ($_POST['id'] ?? 0);

        $stmt = $pdo->prepare("
            UPDATE companies
            SET user_id = ?, name = ?, website = ?, contact_email = ?, status = ?
            WHERE id = ?
        ");
        $stmt->execute([$user_id, $name, $website, $contact_email, $status, $id]);
        $messages[] = "Company updated successfully.";
    }
}

$employersStmt = $pdo->query("SELECT id, name, email FROM users WHERE role = 'employer' ORDER BY name");
$employers = $employersStmt->fetchAll(PDO::FETCH_ASSOC);

$statusFilter = $_GET['status'] ?? '';
$search       = trim($_GET['q'] ?? '');

$query = "
    SELECT c.id, c.name, c.website, c.contact_email, c.status, c.created_at,
           u.name AS employer_name, u.email AS employer_email
    FROM companies c
    JOIN users u ON c.user_id = u.id
    WHERE 1=1
";
$params = [];

if (in_array($statusFilter, ['pending','approved','rejected'], true)) {
    $query   .= " AND c.status = ?";
    $params[] = $statusFilter;
}

if ($search !== '') {
    $query .= " AND (c.name LIKE ? OR u.name LIKE ? OR u.email LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$query .= " ORDER BY c.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$companies = $stmt->fetchAll(PDO::FETCH_ASSOC);

$editCompany = null;
if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    $stmtEdit = $pdo->prepare("
        SELECT id, user_id, name, website, contact_email, status
        FROM companies
        WHERE id = ?
    ");
    $stmtEdit->execute([$editId]);
    $editCompany = $stmtEdit->fetch(PDO::FETCH_ASSOC);
}
?>

<div class="layout">
  <aside class="sidebar">
    <h3>Admin Panel</h3>
    <a href="dashboard.php">Overview</a>
    <a href="users.php">Users Management</a>
    <a href="companies.php" class="active">Companies & Approvals</a>
    <a href="job_categories.php">Job Categories</a>
    <a href="jobs.php">Job Postings</a>
    <a href="analytics.php">Analytics</a>
    <a href="backups.php">Database Backups</a>
  </aside>

  <main class="main">
    <h1 class="page-title">Companies & Approvals</h1>
    <p class="text-muted">Approve or reject new employer/company registrations and manage company profiles.</p>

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
      <form method="get" action="companies.php" class="form-inline" style="display:flex; gap:10px; flex-wrap:wrap;">
        <select name="status">
          <option value="">All statuses</option>
          <option value="pending"  <?= $statusFilter === 'pending'  ? 'selected' : ''; ?>>Pending</option>
          <option value="approved" <?= $statusFilter === 'approved' ? 'selected' : ''; ?>>Approved</option>
          <option value="rejected" <?= $statusFilter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
        </select>
        <input type="text" name="q" placeholder="Search by company or employer" value="<?= htmlspecialchars($search); ?>">
        <button type="submit" class="btn btn-primary">Apply</button>
        <a href="companies.php" class="btn btn-secondary">Reset</a>
      </form>
    </section>

    <section class="panel">
      <div class="panel-header">
        <h2>Create New Company</h2>
      </div>
      <form method="post" action="companies.php" class="form-grid">
        <input type="hidden" name="form_action" value="create">

        <div>
          <label>Company Name</label>
          <input type="text" name="name" required>
        </div>

        <div>
          <label>Employer (Owner)</label>
          <select name="user_id" required>
            <option value="">Select employer</option>
            <?php foreach ($employers as $emp): ?>
              <option value="<?= (int)$emp['id']; ?>">
                <?= htmlspecialchars($emp['name'] . ' (' . $emp['email'] . ')'); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label>Website (optional)</label>
          <input type="url" name="website" placeholder="https://">
        </div>

        <div>
          <label>Contact Email (optional)</label>
          <input type="email" name="contact_email">
        </div>

        <div>
          <label>Status</label>
          <select name="status">
            <option value="pending">Pending</option>
            <option value="approved">Approved</option>
            <option value="rejected">Rejected</option>
          </select>
        </div>

        <div style="align-self:flex-end;">
          <button type="submit" class="btn btn-primary">Create Company</button>
        </div>
      </form>
    </section>

    <?php if ($editCompany): ?>
      <section class="panel">
        <div class="panel-header">
          <h2>Edit Company: <?= htmlspecialchars($editCompany['name']); ?></h2>
        </div>
        <form method="post" action="companies.php?edit=<?= (int)$editCompany['id']; ?>" class="form-grid">
          <input type="hidden" name="form_action" value="update">
          <input type="hidden" name="id" value="<?= (int)$editCompany['id']; ?>">

          <div>
            <label>Company Name</label>
            <input type="text" name="name" value="<?= htmlspecialchars($editCompany['name']); ?>" required>
          </div>

          <div>
            <label>Employer (Owner)</label>
            <select name="user_id" required>
              <?php foreach ($employers as $emp): ?>
                <option value="<?= (int)$emp['id']; ?>" <?= $editCompany['user_id'] == $emp['id'] ? 'selected' : ''; ?>>
                  <?= htmlspecialchars($emp['name'] . ' (' . $emp['email'] . ')'); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label>Website</label>
            <input type="url" name="website" value="<?= htmlspecialchars($editCompany['website'] ?? ''); ?>">
          </div>

          <div>
            <label>Contact Email</label>
            <input type="email" name="contact_email" value="<?= htmlspecialchars($editCompany['contact_email'] ?? ''); ?>">
          </div>

          <div>
            <label>Status</label>
            <select name="status">
              <option value="pending"  <?= $editCompany['status'] === 'pending'  ? 'selected' : ''; ?>>Pending</option>
              <option value="approved" <?= $editCompany['status'] === 'approved' ? 'selected' : ''; ?>>Approved</option>
              <option value="rejected" <?= $editCompany['status'] === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
            </select>
          </div>

          <div style="align-self:flex-end; display:flex; gap:10px;">
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="companies.php" class="btn btn-secondary">Cancel</a>
          </div>
        </form>
      </section>
    <?php endif; ?>

    <section class="panel">
      <div class="panel-header">
        <h2>All Companies</h2>
      </div>
      <table class="table">
        <thead>
          <tr>
            <th>#ID</th>
            <th>Company</th>
            <th>Employer</th>
            <th>Website</th>
            <th>Contact Email</th>
            <th>Status</th>
            <th>Created at</th>
            <th style="width:220px;">Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php if ($companies): ?>
          <?php foreach ($companies as $c): ?>
            <tr>
              <td><?= (int)$c['id']; ?></td>
              <td><?= htmlspecialchars($c['name']); ?></td>
              <td>
                <?= htmlspecialchars($c['employer_name']); ?><br>
                <small class="text-muted"><?= htmlspecialchars($c['employer_email']); ?></small>
              </td>
              <td>
                <?php if ($c['website']): ?>
                  <a href="<?= htmlspecialchars($c['website']); ?>" target="_blank">Visit</a>
                <?php else: ?>
                  <span class="text-muted">-</span>
                <?php endif; ?>
              </td>
              <td><?= htmlspecialchars($c['contact_email'] ?? '-'); ?></td>
              <td>
                <span class="badge badge-status-<?= $c['status']; ?>">
                  <?= ucfirst($c['status']); ?>
                </span>
              </td>
              <td><?= htmlspecialchars($c['created_at']); ?></td>
              <td>
                <a href="companies.php?edit=<?= (int)$c['id']; ?>" class="btn btn-sm btn-outline-primary">Edit</a>

                <?php if ($c['status'] === 'pending'): ?>
                  <a href="companies.php?action=approve&id=<?= (int)$c['id']; ?>"
                     class="btn btn-sm btn-success"
                     onclick="return confirm('Approve this company?');">
                    Approve
                  </a>
                  <a href="companies.php?action=reject&id=<?= (int)$c['id']; ?>"
                     class="btn btn-sm btn-warning"
                     onclick="return confirm('Reject this company?');">
                    Reject
                  </a>
                <?php endif; ?>

                <a href="companies.php?action=delete&id=<?= (int)$c['id']; ?>"
                   class="btn btn-sm btn-outline-danger"
                   onclick="return confirm('Delete this company?');">
                  Delete
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="8" class="text-muted">No companies found.</td>
          </tr>
        <?php endif; ?>
        </tbody>
      </table>
    </section>

  </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

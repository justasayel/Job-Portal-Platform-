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

    if ($action === 'close') {
        $stmt = $pdo->prepare("UPDATE jobs SET status = 'closed' WHERE id = ?");
        $stmt->execute([$id]);
        $messages[] = "Job closed successfully.";
    } elseif ($action === 'reopen') {
        $stmt = $pdo->prepare("UPDATE jobs SET status = 'open', is_archived = 0 WHERE id = ?");
        $stmt->execute([$id]);
        $messages[] = "Job reopened successfully.";
    } elseif ($action === 'archive') {
        $stmt = $pdo->prepare("UPDATE jobs SET is_archived = 1, status = 'closed' WHERE id = ?");
        $stmt->execute([$id]);
        $messages[] = "Job archived.";
    } elseif ($action === 'unarchive') {
        $stmt = $pdo->prepare("UPDATE jobs SET is_archived = 0 WHERE id = ?");
        $stmt->execute([$id]);
        $messages[] = "Job unarchived.";
    } elseif ($action === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM jobs WHERE id = ?");
        $stmt->execute([$id]);
        $messages[] = "Job deleted.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formAction  = $_POST['form_action'] ?? '';
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $location    = trim($_POST['location'] ?? '');
    $salary_min  = trim($_POST['salary_min'] ?? '');
    $salary_max  = trim($_POST['salary_max'] ?? '');
    $company_id  = (int) ($_POST['company_id'] ?? 0);
    $category_id = (int) ($_POST['category_id'] ?? 0);
    $status      = $_POST['status'] ?? 'open';

    $validStatuses = ['open','closed'];
    if (!in_array($status, $validStatuses, true)) {
        $status = 'open';
    }

    if ($title === '' || $description === '' || $location === '') {
        $errors[] = "Title, description and location are required.";
    }
    if ($company_id <= 0) {
        $errors[] = "You must select a company.";
    }

    if ($salary_min !== '' && !ctype_digit($salary_min)) {
        $errors[] = "Minimum salary must be a number or empty.";
    }
    if ($salary_max !== '' && !ctype_digit($salary_max)) {
        $errors[] = "Maximum salary must be a number or empty.";
    }

    if ($salary_min !== '' && $salary_max !== '' && (int)$salary_min > (int)$salary_max) {
        $errors[] = "Minimum salary cannot be greater than maximum salary.";
    }

    if ($formAction === 'create' && empty($errors)) {
        $stmt = $pdo->prepare("
            INSERT INTO jobs (company_id, category_id, title, description, location,
                              salary_min, salary_max, status, is_archived)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0)
        ");
        $salary_min_val = ($salary_min === '') ? null : (int)$salary_min;
        $salary_max_val = ($salary_max === '') ? null : (int)$salary_max;
        $category_id_val = $category_id > 0 ? $category_id : null;

        $stmt->execute([
            $company_id,
            $category_id_val,
            $title,
            $description,
            $location,
            $salary_min_val,
            $salary_max_val,
            $status
        ]);
        $messages[] = "Job created successfully.";
    }

    if ($formAction === 'update' && empty($errors)) {
        $id = (int) ($_POST['id'] ?? 0);

        $stmt = $pdo->prepare("
            UPDATE jobs
            SET company_id = ?, category_id = ?, title = ?, description = ?, location = ?,
                salary_min = ?, salary_max = ?, status = ?
            WHERE id = ?
        ");
        $salary_min_val = ($salary_min === '') ? null : (int)$salary_min;
        $salary_max_val = ($salary_max === '') ? null : (int)$salary_max;
        $category_id_val = $category_id > 0 ? $category_id : null;

        $stmt->execute([
            $company_id,
            $category_id_val,
            $title,
            $description,
            $location,
            $salary_min_val,
            $salary_max_val,
            $status,
            $id
        ]);
        $messages[] = "Job updated successfully.";
    }
}


$companiesStmt = $pdo->query("SELECT id, name FROM companies ORDER BY name");
$companies = $companiesStmt->fetchAll(PDO::FETCH_ASSOC);

$categoriesStmt = $pdo->query("SELECT id, name FROM job_categories ORDER BY name");
$categories = $categoriesStmt->fetchAll(PDO::FETCH_ASSOC);

$statusFilter   = $_GET['status'] ?? '';
$companyFilter  = (int)($_GET['company_id'] ?? 0);
$categoryFilter = (int)($_GET['category_id'] ?? 0);
$archivedFilter = $_GET['archived'] ?? '0'; // 0 = non-archived by default
$search         = trim($_GET['q'] ?? '');

$query = "
    SELECT j.id, j.title, j.location, j.salary_min, j.salary_max,
           j.status, j.is_archived, j.created_at,
           c.name AS company_name,
           cat.name AS category_name
    FROM jobs j
    JOIN companies c ON j.company_id = c.id
    LEFT JOIN job_categories cat ON j.category_id = cat.id
    WHERE 1=1
";
$params = [];

if (in_array($statusFilter, ['open','closed'], true)) {
    $query   .= " AND j.status = ?";
    $params[] = $statusFilter;
}

if ($archivedFilter === '0') {
    $query .= " AND j.is_archived = 0";
} elseif ($archivedFilter === '1') {
    $query .= " AND j.is_archived = 1";
}

if ($companyFilter > 0) {
    $query   .= " AND j.company_id = ?";
    $params[] = $companyFilter;
}

if ($categoryFilter > 0) {
    $query   .= " AND j.category_id = ?";
    $params[] = $categoryFilter;
}

if ($search !== '') {
    $query .= " AND (j.title LIKE ? OR j.location LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
}

$query .= " ORDER BY j.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

$editJob = null;
if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    $stmtEdit = $pdo->prepare("
        SELECT id, company_id, category_id, title, description, location,
               salary_min, salary_max, status
        FROM jobs
        WHERE id = ?
    ");
    $stmtEdit->execute([$editId]);
    $editJob = $stmtEdit->fetch(PDO::FETCH_ASSOC);
}
?>

<div class="layout">
  <aside class="sidebar">
    <h3>Admin Panel</h3>
    <a href="dashboard.php">Overview</a>
    <a href="users.php">Users Management</a>
    <a href="companies.php">Companies & Approvals</a>
    <a href="job_categories.php">Job Categories</a>
    <a href="jobs.php" class="active">Job Postings</a>
    <a href="analytics.php">Analytics</a>
    <a href="backups.php">Database Backups</a>
  </aside>

  <main class="main">
    <h1 class="page-title">Job Postings</h1>
    <p class="text-muted">
      Manage all job postings: edit, close, reopen, and archive.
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
      <form method="get" action="jobs.php" class="form-inline" style="display:flex; gap:10px; flex-wrap:wrap;">

        <select name="status">
          <option value="">All statuses</option>
          <option value="open"   <?= $statusFilter === 'open'   ? 'selected' : ''; ?>>Open</option>
          <option value="closed" <?= $statusFilter === 'closed' ? 'selected' : ''; ?>>Closed</option>
        </select>

        <select name="archived">
          <option value="0" <?= $archivedFilter === '0' ? 'selected' : ''; ?>>Active (not archived)</option>
          <option value="1" <?= $archivedFilter === '1' ? 'selected' : ''; ?>>Archived only</option>
          <option value="all" <?= $archivedFilter === 'all' ? 'selected' : ''; ?>>All (include archived)</option>
        </select>

        <select name="company_id">
          <option value="0">All companies</option>
          <?php foreach ($companies as $co): ?>
            <option value="<?= (int)$co['id']; ?>" <?= $companyFilter === (int)$co['id'] ? 'selected' : ''; ?>>
              <?= htmlspecialchars($co['name']); ?>
            </option>
          <?php endforeach; ?>
        </select>

        <select name="category_id">
          <option value="0">All categories</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= (int)$cat['id']; ?>" <?= $categoryFilter === (int)$cat['id'] ? 'selected' : ''; ?>>
              <?= htmlspecialchars($cat['name']); ?>
            </option>
          <?php endforeach; ?>
        </select>

        <input type="text" name="q" placeholder="Search by title or location" value="<?= htmlspecialchars($search); ?>">

        <button type="submit" class="btn btn-primary">Apply</button>
        <a href="jobs.php" class="btn btn-secondary">Reset</a>
      </form>
    </section>

    <section class="panel">
      <div class="panel-header">
        <h2>Create New Job</h2>
      </div>
      <form method="post" action="jobs.php" class="form-grid">
        <input type="hidden" name="form_action" value="create">

        <div>
          <label>Title</label>
          <input type="text" name="title" required>
        </div>

        <div>
          <label>Company</label>
          <select name="company_id" required>
            <option value="">Select company</option>
            <?php foreach ($companies as $co): ?>
              <option value="<?= (int)$co['id']; ?>"><?= htmlspecialchars($co['name']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label>Category (optional)</label>
          <select name="category_id">
            <option value="0">-- None --</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= (int)$cat['id']; ?>"><?= htmlspecialchars($cat['name']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label>Location</label>
          <input type="text" name="location" required placeholder="e.g. Riyadh, Saudi Arabia">
        </div>

        <div>
          <label>Salary Min (optional)</label>
          <input type="text" name="salary_min" placeholder="9000">
        </div>

        <div>
          <label>Salary Max (optional)</label>
          <input type="text" name="salary_max" placeholder="12000">
        </div>

        <div>
          <label>Status</label>
          <select name="status">
            <option value="open">Open</option>
            <option value="closed">Closed</option>
          </select>
        </div>

        <div style="grid-column:1/-1;">
          <label>Description</label>
          <textarea name="description" rows="4" required></textarea>
        </div>

        <div style="align-self:flex-end;">
          <button type="submit" class="btn btn-primary">Create Job</button>
        </div>
      </form>
    </section>

    <?php if ($editJob): ?>
      <section class="panel">
        <div class="panel-header">
          <h2>Edit Job: <?= htmlspecialchars($editJob['title']); ?></h2>
        </div>
        <form method="post" action="jobs.php?edit=<?= (int)$editJob['id']; ?>" class="form-grid">
          <input type="hidden" name="form_action" value="update">
          <input type="hidden" name="id" value="<?= (int)$editJob['id']; ?>">

          <div>
            <label>Title</label>
            <input type="text" name="title" value="<?= htmlspecialchars($editJob['title']); ?>" required>
          </div>

          <div>
            <label>Company</label>
            <select name="company_id" required>
              <?php foreach ($companies as $co): ?>
                <option value="<?= (int)$co['id']; ?>" <?= $editJob['company_id'] == $co['id'] ? 'selected' : ''; ?>>
                  <?= htmlspecialchars($co['name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label>Category (optional)</label>
            <select name="category_id">
              <option value="0">-- None --</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= (int)$cat['id']; ?>" <?= $editJob['category_id'] == $cat['id'] ? 'selected' : ''; ?>>
                  <?= htmlspecialchars($cat['name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label>Location</label>
            <input type="text" name="location" value="<?= htmlspecialchars($editJob['location']); ?>" required>
          </div>

          <div>
            <label>Salary Min (optional)</label>
            <input type="text" name="salary_min" value="<?= htmlspecialchars($editJob['salary_min']); ?>">
          </div>

          <div>
            <label>Salary Max (optional)</label>
            <input type="text" name="salary_max" value="<?= htmlspecialchars($editJob['salary_max']); ?>">
          </div>

          <div>
            <label>Status</label>
            <select name="status">
              <option value="open"   <?= $editJob['status'] === 'open'   ? 'selected' : ''; ?>>Open</option>
              <option value="closed" <?= $editJob['status'] === 'closed' ? 'selected' : ''; ?>>Closed</option>
            </select>
          </div>

          <div style="grid-column:1/-1;">
            <label>Description</label>
            <textarea name="description" rows="4" required><?= htmlspecialchars($editJob['description']); ?></textarea>
          </div>

          <div style="align-self:flex-end; display:flex; gap:10px;">
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="jobs.php" class="btn btn-secondary">Cancel</a>
          </div>
        </form>
      </section>
    <?php endif; ?>

    <!-- جدول الوظائف -->
    <section class="panel">
      <div class="panel-header">
        <h2>All Jobs</h2>
      </div>
      <table class="table">
        <thead>
          <tr>
            <th>#ID</th>
            <th>Title</th>
            <th>Company</th>
            <th>Category</th>
            <th>Location</th>
            <th>Salary Range</th>
            <th>Status</th>
            <th>Archived</th>
            <th>Created at</th>
            <th style="width:280px;">Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php if ($jobs): ?>
          <?php foreach ($jobs as $j): ?>
            <tr>
              <td><?= (int)$j['id']; ?></td>
              <td><?= htmlspecialchars($j['title']); ?></td>
              <td><?= htmlspecialchars($j['company_name']); ?></td>
              <td><?= htmlspecialchars($j['category_name'] ?? '-'); ?></td>
              <td><?= htmlspecialchars($j['location']); ?></td>
              <td>
                <?php
                  if ($j['salary_min'] || $j['salary_max']) {
                      echo htmlspecialchars($j['salary_min'] ?? '') . ' - ' . htmlspecialchars($j['salary_max'] ?? '');
                  } else {
                      echo '<span class="text-muted">N/A</span>';
                  }
                ?>
              </td>
              <td>
                <span class="badge badge-<?= $j['status'] === 'open' ? 'success' : 'secondary'; ?>">
                  <?= ucfirst($j['status']); ?>
                </span>
              </td>
              <td>
                <?php if ($j['is_archived']): ?>
                  <span class="badge badge-warning">Yes</span>
                <?php else: ?>
                  <span class="badge badge-light">No</span>
                <?php endif; ?>
              </td>
              <td><?= htmlspecialchars($j['created_at']); ?></td>
              <td>
                <a href="jobs.php?edit=<?= (int)$j['id']; ?>"
                   class="btn btn-sm btn-outline-primary">Edit</a>

                <?php if ($j['status'] === 'open'): ?>
                  <a href="jobs.php?action=close&id=<?= (int)$j['id']; ?>"
                     class="btn btn-sm btn-warning"
                     onclick="return confirm('Close this job?');">
                    Close
                  </a>
                <?php else: ?>
                  <a href="jobs.php?action=reopen&id=<?= (int)$j['id']; ?>"
                     class="btn btn-sm btn-success"
                     onclick="return confirm('Reopen this job?');">
                    Reopen
                  </a>
                <?php endif; ?>

                <?php if (!$j['is_archived']): ?>
                  <a href="jobs.php?action=archive&id=<?= (int)$j['id']; ?>"
                     class="btn btn-sm btn-outline-secondary"
                     onclick="return confirm('Archive this job? It will be hidden from active listings.');">
                    Archive
                  </a>
                <?php else: ?>
                  <a href="jobs.php?action=unarchive&id=<?= (int)$j['id']; ?>"
                     class="btn btn-sm btn-outline-secondary"
                     onclick="return confirm('Unarchive this job?');">
                    Unarchive
                  </a>
                <?php endif; ?>

                <a href="jobs.php?action=delete&id=<?= (int)$j['id']; ?>"
                   class="btn btn-sm btn-outline-danger"
                   onclick="return confirm('Delete this job permanently?');">
                  Delete
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="10" class="text-muted">No jobs found.</td>
          </tr>
        <?php endif; ?>
        </tbody>
      </table>
    </section>

  </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

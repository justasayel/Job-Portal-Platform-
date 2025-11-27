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

$today      = new DateTime('today');
$defaultFrom = (clone $today)->modify('-30 days')->format('Y-m-d');
$defaultTo   = $today->format('Y-m-d');

$from = $_GET['from'] ?? $defaultFrom;
$to   = $_GET['to']   ?? $defaultTo;

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
    $from = $defaultFrom;
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
    $to = $defaultTo;
}

$toDateTime = DateTime::createFromFormat('Y-m-d', $to);
$toPlusOne  = (clone $toDateTime)->modify('+1 day')->format('Y-m-d');


$rolesCounts = [
    'admin'     => 0,
    'employer'  => 0,
    'applicant' => 0,
];

$stmt = $pdo->query("SELECT role, COUNT(*) AS c FROM users GROUP BY role");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    if (isset($rolesCounts[$row['role']])) {
        $rolesCounts[$row['role']] = (int)$row['c'];
    }
}

$totalUsers      = array_sum($rolesCounts);
$totalApplicants = $rolesCounts['applicant'];


$totalJobsAll = $pdo->query("SELECT COUNT(*) FROM jobs")->fetchColumn();
$totalAppsAll = $pdo->query("SELECT COUNT(*) FROM applications")->fetchColumn();

$stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM jobs 
    WHERE created_at >= ? AND created_at < ?
");
$stmt->execute([$from, $toPlusOne]);
$newJobsRange = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM users 
    WHERE created_at >= ? AND created_at < ?
");
$stmt->execute([$from, $toPlusOne]);
$newUsersRange = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM applications 
    WHERE created_at >= ? AND created_at < ?
");
$stmt->execute([$from, $toPlusOne]);
$newAppsRange = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT COUNT(DISTINCT u.id) AS c
    FROM users u
    LEFT JOIN companies c ON c.user_id = u.id
    LEFT JOIN jobs j ON j.company_id = c.id
    WHERE u.role = 'employer'
      AND (
            (c.created_at >= ? AND c.created_at < ?)
         OR (j.created_at >= ? AND j.created_at < ?)
      )
");
$stmt->execute([$from, $toPlusOne, $from, $toPlusOne]);
$activeEmployersRange = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT COUNT(DISTINCT u.id) AS c
    FROM users u
    JOIN applications a ON a.applicant_id = u.id
    WHERE u.role = 'applicant'
      AND a.created_at >= ? AND a.created_at < ?
");
$stmt->execute([$from, $toPlusOne]);
$activeApplicantsRange = (int) $stmt->fetchColumn();

$stmt = $pdo->query("
    SELECT COUNT(DISTINCT applicant_id) 
    FROM applications
");
$applicantsWithApps = (int) $stmt->fetchColumn();


$stmt = $pdo->query("
    SELECT COUNT(*) 
    FROM applications 
    WHERE status IN ('shortlisted','interview')
");
$advancedApps = (int) $stmt->fetchColumn();

$stmt = $pdo->query("
    SELECT COUNT(*) 
    FROM applications 
    WHERE status = 'hired'
");
$hiredApps = (int) $stmt->fetchColumn();

function percent($part, $total) {
    if ($total <= 0) return 0;
    return round(($part / $total) * 100);
}

$conversionAppliedPercent   = percent($applicantsWithApps, $totalApplicants);
$conversionAdvancedPercent  = percent($advancedApps, $totalAppsAll);
$conversionHiredPercent     = percent($hiredApps, $totalAppsAll);

function barWidth($value) {
    $v = max(0, min(100, (int)$value));
    return $v . '%';
}
?>

<div class="layout">
  <aside class="sidebar">
    <h3>Admin Panel</h3>
    <a href="dashboard.php">Overview</a>
    <a href="users.php">Users Management</a>
    <a href="companies.php">Companies & Approvals</a>
    <a href="job_categories.php">Job Categories</a>
    <a href="jobs.php">Job Postings</a>
    <a href="analytics.php" class="active">Analytics</a>
    <a href="backups.php">Database Backups</a>
  </aside>

  <!-- المحتوى الرئيسي -->
  <main class="main">
    <h1 class="page-title">Analytics Dashboard</h1>
    <p class="text-muted">
      Insights about new jobs, active users, and funnel conversion for PathFinderKSA.
    </p>

    <section class="panel">
      <div class="panel-header">
        <h2>Date Range</h2>
      </div>
      <form method="get" action="analytics.php" class="form-inline" style="display:flex; gap:10px; flex-wrap:wrap;">
        <div>
          <label>From</label>
          <input type="date" name="from" value="<?= htmlspecialchars($from); ?>">
        </div>
        <div>
          <label>To</label>
          <input type="date" name="to" value="<?= htmlspecialchars($to); ?>">
        </div>
        <div style="align-self:flex-end;">
          <button type="submit" class="btn btn-primary">Apply</button>
          <a href="analytics.php" class="btn btn-secondary">Reset</a>
        </div>
      </form>
    </section>

    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-label">New Jobs (range)</div>
        <div class="stat-value"><?= $newJobsRange; ?></div>
        <div class="stat-sub">
          Total jobs in system: <?= (int)$totalJobsAll; ?>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-label">New Users (range)</div>
        <div class="stat-value"><?= $newUsersRange; ?></div>
        <div class="stat-sub">
          Total users: <?= (int)$totalUsers; ?>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-label">New Applications (range)</div>
        <div class="stat-value"><?= $newAppsRange; ?></div>
        <div class="stat-sub">
          Total applications: <?= (int)$totalAppsAll; ?>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-label">Active Users (range)</div>
        <div class="stat-value">
          <?= $activeEmployersRange + $activeApplicantsRange; ?>
        </div>
        <div class="stat-sub">
          Employers: <?= $activeEmployersRange; ?> · Applicants: <?= $activeApplicantsRange; ?>
        </div>
      </div>
    </div>

    <section class="panel">
      <div class="panel-header">
        <h2>User Overview</h2>
      </div>
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-label">Total Applicants</div>
          <div class="stat-value"><?= $totalApplicants; ?></div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Total Employers</div>
          <div class="stat-value"><?= $rolesCounts['employer']; ?></div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Total Admins</div>
          <div class="stat-value"><?= $rolesCounts['admin']; ?></div>
        </div>
      </div>
    </section>

    <section class="panel">
      <div class="panel-header">
        <h2>Conversion Funnel</h2>
        <p class="text-muted" style="margin:0;">
          From registered applicants to hired candidates (overall, not limited to date range).
        </p>
      </div>

      <table class="table">
        <thead>
          <tr>
            <th>Stage</th>
            <th>Count</th>
            <th>Conversion</th>
            <th style="width:40%;">Visual</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td>Registered Applicants</td>
            <td><?= $totalApplicants; ?></td>
            <td>100%</td>
            <td>
              <div class="bar-container">
                <div class="bar-fill" style="width:100%;"></div>
              </div>
            </td>
          </tr>
          <tr>
            <td>Applicants Who Applied</td>
            <td><?= $applicantsWithApps; ?></td>
            <td><?= $conversionAppliedPercent; ?>% of registered</td>
            <td>
              <div class="bar-container">
                <div class="bar-fill" style="width:<?= barWidth($conversionAppliedPercent); ?>"></div>
              </div>
            </td>
          </tr>
          <tr>
            <td>Advanced (Shortlisted / Interview)</td>
            <td><?= $advancedApps; ?></td>
            <td><?= $conversionAdvancedPercent; ?>% of all applications</td>
            <td>
              <div class="bar-container">
                <div class="bar-fill" style="width:<?= barWidth($conversionAdvancedPercent); ?>"></div>
              </div>
            </td>
          </tr>
          <tr>
            <td>Hired</td>
            <td><?= $hiredApps; ?></td>
            <td><?= $conversionHiredPercent; ?>% of all applications</td>
            <td>
              <div class="bar-container">
                <div class="bar-fill" style="width:<?= barWidth($conversionHiredPercent); ?>"></div>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </section>

  </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

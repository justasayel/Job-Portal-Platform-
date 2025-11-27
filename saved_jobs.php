<?php
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'applicant') {
    header('Location: /pathfinderksa/login.php');
    exit;
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar_dashboard.php';

$stmt = $pdo->prepare("
  SELECT s.*,
         j.title,
         j.location,
         j.status AS job_status,
         c.name AS company_name,
         a.status AS application_status,
         a.created_at AS applied_at
  FROM saved_jobs s
  JOIN jobs j ON s.job_id = j.id
  JOIN companies c ON j.company_id = c.id
  LEFT JOIN applications a
         ON a.job_id = s.job_id
        AND a.applicant_id = s.applicant_id
  WHERE s.applicant_id = :id
  ORDER BY s.created_at DESC
");
$stmt->execute(['id' => $_SESSION['user_id']]);
$saved = $stmt->fetchAll();
?>
<div class="layout">
  <aside class="sidebar">
    <h3>Applicant Dashboard</h3>
    <a href="dashboard.php">Jobs</a>
    <a href="saved_jobs.php" class="active">Saved Jobs</a>
    <a href="profile.php">Profile</a>
  </aside>

  <main class="main">
    <h2 class="section-title">Saved Jobs</h2>
    <p class="text-muted" style="font-size:13px;margin-bottom:14px;">
      These are the jobs you have bookmarked. You can view details, apply, or remove from favorites.
    </p>

    <div class="card">
      <table class="table">
        <thead>
          <tr>
            <th>Job</th>
            <th>Company</th>
            <th>Location</th>
            <th>Job Status</th>
            <th>Application</th>
            <th>Saved On</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$saved): ?>
            <tr>
              <td colspan="7" style="font-size:13px;color:#9ca3af;">
                You have no saved jobs yet. Browse jobs and click “Save”.
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($saved as $row): ?>
              <tr>
                <td><?= htmlspecialchars($row['title']); ?></td>
                <td><?= htmlspecialchars($row['company_name']); ?></td>
                <td><?= htmlspecialchars($row['location']); ?></td>
                <td>
                  <span class="chip chip-status chip-<?= $row['job_status']; ?>">
                    <?= ucfirst($row['job_status']); ?>
                  </span>
                </td>
                <td>
                  <?php if ($row['application_status']): ?>
                    <span class="badge-status badge-<?= $row['application_status']; ?>">
                      <?= ucfirst($row['application_status']); ?>
                    </span>
                    <div style="font-size:11px;color:#6b7280;">
                      <?= date('M d, Y', strtotime($row['applied_at'])); ?>
                    </div>
                  <?php else: ?>
                    <span class="text-muted" style="font-size:12px;">Not applied</span>
                  <?php endif; ?>
                </td>
                <td><?= date('M d, Y', strtotime($row['created_at'])); ?></td>
                <td style="white-space:nowrap;">
                  <a href="/pathfinderksa/job_details.php?id=<?= $row['job_id']; ?>"
                     class="btn-outline"
                     style="font-size:12px;margin-right:4px;">
                    Details
                  </a>

                  <form method="post" action="apply_job.php" style="display:inline;">
                    <input type="hidden" name="job_id" value="<?= $row['job_id']; ?>">
                    <button type="submit" class="btn-primary" style="font-size:12px;margin-right:4px;">
                      Apply
                    </button>
                  </form>

                  <form method="post" action="save_job.php" style="display:inline;">
                    <input type="hidden" name="job_id" value="<?= $row['job_id']; ?>">
                    <input type="hidden" name="remove" value="1">
                    <button type="submit" class="btn-outline" style="font-size:12px;">
                      Remove
                    </button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

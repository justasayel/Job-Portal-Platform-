<?php
require_once __DIR__ . '/config/db.php';

$job_id = (int)($_GET['id'] ?? 0);
if (!$job_id) {
    header('Location: /pathfinderksa/index.php');
    exit;
}

$stmt = $pdo->prepare("
  SELECT j.*,
         c.name AS company_name,
         c.website,
         c.contact_email,
         c.logo,
         cat.name AS category_name
  FROM jobs j
  JOIN companies c ON j.company_id = c.id
  LEFT JOIN job_categories cat ON j.category_id = cat.id
  WHERE j.id = :id
  LIMIT 1
");
$stmt->execute(['id' => $job_id]);
$job = $stmt->fetch();

if (!$job) {
    header('Location: /pathfinderksa/index.php');
    exit;
}

// other jobs from same company
$stmtOthers = $pdo->prepare("
  SELECT j.id, j.title, j.location, j.status
  FROM jobs j
  WHERE j.company_id = :cid
    AND j.id != :jid
  ORDER BY j.created_at DESC
  LIMIT 10
");
$stmtOthers->execute([
    'cid' => $job['company_id'],
    'jid' => $job_id
]);
$otherJobs = $stmtOthers->fetchAll();

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar_dashboard.php';
?>

<style>
  .job-details-wrapper {
      max-width: 1120px;
      margin: 32px auto 48px;
      padding: 0 16px;
  }

  .job-details-header {
      font-size: 14px;
      margin-bottom: 12px;
      color: #9ca3af;
  }

  .job-details-header a {
      text-decoration: none;
      color: #22c55e;
      transition: opacity 0.15s ease;
  }

  .job-details-header a:hover {
      opacity: 0.8;
  }

  .job-details-grid {
      display: grid;
      grid-template-columns: minmax(0, 2fr) minmax(0, 1.4fr);
      gap: 20px;
  }

  @media (max-width: 900px) {
      .job-details-grid {
          grid-template-columns: 1fr;
      }
  }

  .job-card {
      background: #020617;
      border-radius: 18px;
      padding: 18px 20px;
      border: 1px solid #111827;
      box-shadow: 0 22px 40px rgba(0, 0, 0, 0.65);
  }

  .job-card-square {
      min-height: 210px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
  }

  .job-main-title {
      font-size: 20px;
      font-weight: 600;
      margin-bottom: 6px;
  }

  .job-main-subtitle {
      font-size: 13px;
      color: #9ca3af;
      margin-bottom: 4px;
  }

  .job-meta-inline {
      font-size: 12px;
      color: #6b7280;
  }

  .job-chip {
      display: inline-flex;
      align-items: center;
      padding: 3px 10px;
      border-radius: 999px;
      font-size: 11px;
      background: #0f172a;
      border: 1px solid #1f2937;
      color: #e5e7eb;
  }

  .job-chip-primary {
      background: rgba(34, 197, 94, 0.08);
      border-color: rgba(34, 197, 94, 0.6);
      color: #bbf7d0;
  }

  .job-chip-status-open {
      background: rgba(34, 197, 94, 0.12);
      border-color: #22c55e;
      color: #bbf7d0;
  }

  .job-main-actions {
      margin-top: 18px;
      display: flex;
      gap: 10px;
      flex-wrap: wrap;
  }

  .btn-primary {
      padding: 8px 18px;
      border-radius: 999px;
      border: none;
      font-size: 13px;
      font-weight: 500;
      background: #22c55e;
      color: #020617;
      cursor: pointer;
  }

  .btn-outline {
      padding: 8px 18px;
      border-radius: 999px;
      font-size: 13px;
      font-weight: 500;
      background: transparent;
      border: 1px solid #374151;
      color: #e5e7eb;
      cursor: pointer;
  }

  .job-snapshot-list {
      font-size: 13px;
      color: #e5e7eb;
      display: grid;
      grid-template-columns: 1fr;
      row-gap: 10px;
  }

  .job-snapshot-item-label {
      font-size: 11px;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      color: #6b7280;
      margin-bottom: 2px;
  }

  .job-description-card {
      grid-column: 1 / -1;
      margin-top: 10px;
      font-size: 13px;
      color: #e5e7eb;
      white-space: pre-line;
  }

  .job-description-title {
      font-size: 14px;
      font-weight: 600;
      margin-bottom: 10px;
  }

  .company-header {
      display: flex;
      align-items: center;
      gap: 10px;
      margin-bottom: 8px;
  }

  .company-logo {
      width: 38px;
      height: 38px;
      border-radius: 12px;
      object-fit: cover;
      background: #0b1120;
      border: 1px solid #1f2937;
  }

  .company-name {
      font-size: 14px;
      font-weight: 600;
  }

  .company-meta {
      font-size: 12px;
      color: #9ca3af;
  }

  .job-other-openings-title {
      font-size: 14px;
      font-weight: 600;
      margin-bottom: 10px;
  }

  .other-jobs-grid {
      display: grid;
      grid-template-columns: 1fr;
      gap: 10px;
  }

  .other-job-card {
      padding: 10px 12px;
      border-radius: 14px;
      background: #020617;
      border: 1px solid #111827;
      display: flex;
      flex-direction: column;
      gap: 4px;
  }

  .other-job-title {
      font-size: 13px;
      font-weight: 500;
  }

  .other-job-meta {
      font-size: 11px;
      color: #6b7280;
  }

  .other-job-footer {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-top: 4px;
      font-size: 11px;
  }

  .other-job-link {
      color: #22c55e;
      text-decoration: none;
      font-weight: 500;
  }

  .other-job-link:hover {
      text-decoration: underline;
  }
</style>

<div class="job-details-wrapper">
  <div class="job-details-header">
    <a href="/pathfinderksa/index.php">&larr; Back to all jobs</a>
  </div>

  <div class="job-details-grid">
    <!-- Main job card -->
    <div class="job-card job-card-square">
      <div>
        <div class="job-main-title">
          <?= htmlspecialchars($job['title']); ?>
        </div>
        <div class="job-main-subtitle">
          <?= htmlspecialchars($job['company_name']); ?> ·
          <?= htmlspecialchars($job['location']); ?>
        </div>

        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px;">
          <?php if (!empty($job['category_name'])): ?>
            <span class="job-chip job-chip-primary">
              <?= htmlspecialchars($job['category_name']); ?>
            </span>
          <?php endif; ?>

          <span class="job-chip job-chip-status-open">
            <?= ucfirst($job['status']); ?>
          </span>
        </div>
      </div>

      <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'applicant'): ?>
        <div class="job-main-actions">
          <form method="post" action="/pathfinderksa/applicant/apply_job.php">
            <input type="hidden" name="job_id" value="<?= $job['id']; ?>">
            <button type="submit" class="btn-primary">Apply now</button>
          </form>
          <form method="post" action="/pathfinderksa/applicant/save_job.php">
            <input type="hidden" name="job_id" value="<?= $job['id']; ?>">
            <button type="submit" class="btn-outline">Save job</button>
          </form>
        </div>
      <?php else: ?>
        <div class="job-main-actions">
          <a href="/pathfinderksa/login.php" class="btn-primary" style="text-decoration:none;display:inline-flex;align-items:center;justify-content:center;">
            Login to apply
          </a>
        </div>
      <?php endif; ?>
    </div>

    <!-- Snapshot / quick info card -->
    <div class="job-card job-card-square">
      <div class="job-snapshot-list">
        <div>
          <div class="job-snapshot-item-label">Location</div>
          <div><?= htmlspecialchars($job['location']); ?></div>
        </div>

        <?php if (!empty($job['category_name'])): ?>
          <div>
            <div class="job-snapshot-item-label">Category</div>
            <div><?= htmlspecialchars($job['category_name']); ?></div>
          </div>
        <?php endif; ?>

        <?php if ($job['salary_min'] || $job['salary_max']): ?>
          <div>
            <div class="job-snapshot-item-label">Salary Range</div>
            <div>
              <?= $job['salary_min'] ? number_format($job['salary_min']) : 'N/A'; ?>
              –
              <?= $job['salary_max'] ? number_format($job['salary_max']) : 'N/A'; ?> SAR
            </div>
          </div>
        <?php endif; ?>

        <div>
          <div class="job-snapshot-item-label">Status</div>
          <div><?= ucfirst($job['status']); ?></div>
        </div>

        <div>
          <div class="job-snapshot-item-label">Posted on</div>
          <div><?= date('M d, Y', strtotime($job['created_at'])); ?></div>
        </div>
      </div>
    </div>

    <!-- Description card (full-width) -->
    <div class="job-card job-description-card">
      <div class="job-description-title">Job Description</div>
      <?= nl2br(htmlspecialchars($job['description'])); ?>
    </div>

    <!-- Company profile card -->
    <div class="job-card job-card-square">
      <div class="company-header">
        <?php if (!empty($job['logo'])): ?>
          <img src="<?= htmlspecialchars($job['logo']); ?>" alt="Logo" class="company-logo">
        <?php else: ?>
          <div class="company-logo"></div>
        <?php endif; ?>
        <div>
          <div class="company-name">
            <?= htmlspecialchars($job['company_name']); ?>
          </div>
          <div class="company-meta">Company Profile</div>
        </div>
      </div>

      <div style="font-size:13px;margin-top:10px;">
        <?php if ($job['website']): ?>
          <div style="margin-bottom:6px;">
            <span style="color:#9ca3af;">Website:</span>
            <a href="<?= htmlspecialchars($job['website']); ?>" target="_blank" style="color:#22c55e;text-decoration:none;">
              <?= htmlspecialchars($job['website']); ?>
            </a>
          </div>
        <?php endif; ?>

        <?php if ($job['contact_email']): ?>
          <div>
            <span style="color:#9ca3af;">Contact:</span>
            <span><?= htmlspecialchars($job['contact_email']); ?></span>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Other openings card -->
    <div class="job-card job-card-square">
      <div class="job-other-openings-title">
        Other openings from this company
      </div>

      <?php if (!$otherJobs): ?>
        <p style="font-size:13px;color:#9ca3af;margin:0;">
          No other openings at the moment.
        </p>
      <?php else: ?>
        <div class="other-jobs-grid">
          <?php foreach ($otherJobs as $o): ?>
            <div class="other-job-card">
              <div class="other-job-title">
                <a href="/pathfinderksa/job_details.php?id=<?= $o['id']; ?>" class="other-job-link">
                  <?= htmlspecialchars($o['title']); ?>
                </a>
              </div>
              <div class="other-job-meta">
                <?= htmlspecialchars($o['location']); ?>
              </div>
              <div class="other-job-footer">
                <span class="job-chip" style="padding:2px 8px;">
                  <?= ucfirst($o['status']); ?>
                </span>
                <a href="/pathfinderksa/job_details.php?id=<?= $o['id']; ?>" class="other-job-link">
                  View
                </a>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

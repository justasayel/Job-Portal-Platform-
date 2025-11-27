<?php
require_once __DIR__ . '/config/db.php';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar_public.php';

session_start();

// ===== Language handling =====
if (isset($_GET['lang'])) {
    $lang = $_GET['lang'] === 'ar' ? 'ar' : 'en';
    $_SESSION['lang'] = $lang;
} else {
    $lang = $_SESSION['lang'] ?? 'en';
}
$isArabic = ($lang === 'ar');

// ===== Text dictionary =====
$text = [
    'en' => [
        'hero_title'      => 'Find your next opportunity in Saudi Arabia',
        'hero_sub'        => 'Browse curated roles from leading Saudi companies like STC, SABIC, Aramco, NEOM, and more.',
        'label_title'     => 'Job title or company',
        'ph_title'        => 'e.g. Cybersecurity, STC',
        'label_location'  => 'Location',
        'ph_location'     => 'Riyadh, Jeddah...',
        'search_btn'      => 'Search',
        'section_title'   => 'Open Jobs',
        'status_open'     => 'Open',
        'status_closed'   => 'Closed',
        'posted_prefix'   => 'Posted',
        'details_btn'     => 'Details',
        'apply_btn'       => 'Apply',
        'no_jobs'         => 'No jobs found.',
        'lang_en'         => 'English',
        'lang_ar'         => 'العربية'
    ],
    'ar' => [
        'hero_title'      => 'اعثر على فرصتك الوظيفية القادمة في السعودية',
        'hero_sub'        => 'استعرض الوظائف المميزة من أبرز الشركات السعودية مثل STC، سابك، أرامكو، نيوم وغيرها.',
        'label_title'     => 'المسمّى الوظيفي أو الشركة',
        'ph_title'        => 'مثال: الأمن السيبراني، STC',
        'label_location'  => 'الموقع',
        'ph_location'     => 'الرياض، جدة...',
        'search_btn'      => 'بحث',
        'section_title'   => 'الوظائف المتاحة',
        'status_open'     => 'متاحة',
        'status_closed'   => 'مغلقة',
        'posted_prefix'   => 'نُشرت في',
        'details_btn'     => 'تفاصيل',
        'apply_btn'       => 'تقديم',
        'no_jobs'         => 'لا توجد وظائف حالياً.',
        'lang_en'         => 'English',
        'lang_ar'         => 'العربية'
    ],
];

$t = $text[$lang];

// ===== Jobs query =====
$q = trim($_GET['q'] ?? '');
$location = trim($_GET['location'] ?? '');
$conditions = ["j.status = 'open'"];
$params = [];

if ($q !== '') {
    $conditions[] = "(j.title LIKE :q OR c.name LIKE :q)";
    $params['q'] = "%$q%";
}
if ($location !== '') {
    $conditions[] = "j.location LIKE :loc";
    $params['loc'] = "%$location%";
}
$where = 'WHERE ' . implode(' AND ', $conditions);

$sql = "
  SELECT j.*, c.name AS company_name
  FROM jobs j
  JOIN companies c ON j.company_id = c.id
  $where
  ORDER BY j.created_at DESC
  LIMIT 30
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$jobs = $stmt->fetchAll();
?>

<style>
  body {
      <?php if ($isArabic): ?>
      direction: rtl;
      text-align: right;
      font-family: 'Tajawal', sans-serif;
      <?php else: ?>
      direction: ltr;
      text-align: left;
      <?php endif; ?>
  }

  .landing-wrapper {
      max-width: 1120px;
      margin: 32px auto 48px;
      padding: 0 16px;
  }

  .landing-hero {
      border-radius: 22px;
      padding: 20px 22px;
      background: radial-gradient(circle at top <?= $isArabic ? 'right' : 'left'; ?>, rgba(56,189,248,0.18), transparent 40%),
                  radial-gradient(circle at bottom <?= $isArabic ? 'left' : 'right'; ?>, rgba(34,197,94,0.15), transparent 45%),
                  #020617;
      border: 1px solid #111827;
      box-shadow: 0 22px 40px rgba(0,0,0,0.65);
      position: relative;
  }

  .landing-hero .card-title {
      font-size: 20px;
      font-weight: 600;
  }

  .landing-hero .text-muted {
      font-size: 13px;
      color: #9ca3af;
  }

  .lang-toggle {
      position: absolute;
      top: 14px;
      <?php echo $isArabic ? 'left' : 'right'; ?>: 18px;
      display: flex;
      gap: 6px;
      font-size: 11px;
  }

  .lang-toggle a {
      padding: 4px 10px;
      border-radius: 999px;
      text-decoration: none;
      border: 1px solid #1f2937;
      color: #e5e7eb;
      background: #020617;
      opacity: 0.7;
  }

  .lang-toggle a.active {
      border-color: #22c55e;
      background: rgba(34,197,94,0.16);
      opacity: 1;
  }

  .filter-card {
      border-radius: 18px;
      padding: 16px 18px;
      background: #020617;
      border: 1px solid #111827;
      box-shadow: 0 16px 32px rgba(0,0,0,0.6);
      margin-top: 16px;
  }

  .filter-row {
      display: grid;
      grid-template-columns: minmax(0, 2fr) minmax(0, 1.5fr) auto;
      gap: 12px;
      align-items: flex-end;
  }

  @media (max-width: 800px) {
      .filter-row {
          grid-template-columns: 1fr;
      }
  }

  .filter-field label {
      font-size: 12px;
      color: #9ca3af;
      margin-bottom: 4px;
      display: block;
  }

  .filter-actions {
      display: flex;
      <?php echo $isArabic ? 'justify-content: flex-start;' : 'justify-content: flex-end;'; ?>
  }

  .section-title {
      font-size: 18px;
      font-weight: 600;
      margin: 22px 0 10px;
  }

  /*===== JOB CARDS =====*/
  .jobs-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(260px, 340px));
      gap: 18px;
      justify-content: flex-start;
      margin-top: 8px;
  }

  .job-card {
      background: #020617;
      border-radius: 24px;
      border: 1px solid #111827;
      padding: 16px 18px 14px;
      box-shadow: 0 20px 36px rgba(0,0,0,0.65);
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      min-height: 190px;
  }

  .job-card-header {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      gap: 10px;
  }

  .job-title {
      font-size: 16px;
      font-weight: 600;
      margin-bottom: 4px;
  }

  .job-company {
      font-size: 13px;
      color: #e5e7eb;
  }

  .job-location {
      font-size: 12px;
      color: #9ca3af;
      margin-top: 2px;
  }

  .job-status-pill {
      padding: 4px 14px;
      border-radius: 999px;
      font-size: 12px;
      border: 1px solid #22c55e;
      background: rgba(34,197,94,0.12);
      color: #bbf7d0;
      white-space: nowrap;
  }

  .job-card-footer {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-top: 16px;
      gap: 10px;
  }

  .job-posted {
      font-size: 11px;
      color: #6b7280;
      white-space: nowrap;
  }

  .job-actions {
      display: flex;
      gap: 8px;
      align-items: center;
  }

  .job-actions .btn-outline,
  .job-actions .btn-primary {
      border-radius: 999px;
      padding: 6px 16px;
      font-size: 12px;
  }
</style>

<div class="landing-wrapper">

  <!-- Hero -->
  <div class="landing-hero">
    <div class="lang-toggle">
      <a href="?lang=ar" class="<?= $isArabic ? 'active' : '' ?>"><?= $t['lang_ar']; ?></a>
      <a href="?lang=en" class="<?= !$isArabic ? 'active' : '' ?>"><?= $t['lang_en']; ?></a>
    </div>

    <h1 class="card-title"><?= htmlspecialchars($t['hero_title']); ?></h1>
    <p class="text-muted" style="margin-top:6px;">
      <?= htmlspecialchars($t['hero_sub']); ?>
    </p>
  </div>

  <!-- Search / Filters -->
  <form class="filter-card" method="get">
    <input type="hidden" name="lang" value="<?= $lang; ?>">
    <div class="filter-row">
      <div class="filter-field">
        <label><?= htmlspecialchars($t['label_title']); ?></label>
        <input class="form-control" type="text" name="q"
               placeholder="<?= htmlspecialchars($t['ph_title']); ?>"
               value="<?= htmlspecialchars($q); ?>">
      </div>
      <div class="filter-field">
        <label><?= htmlspecialchars($t['label_location']); ?></label>
        <input class="form-control" type="text" name="location"
               placeholder="<?= htmlspecialchars($t['ph_location']); ?>"
               value="<?= htmlspecialchars($location); ?>">
      </div>
      <div class="filter-actions">
        <button type="submit" class="btn-primary"><?= htmlspecialchars($t['search_btn']); ?></button>
      </div>
    </div>
  </form>

  <!-- Jobs -->
  <h2 class="section-title"><?= htmlspecialchars($t['section_title']); ?></h2>

  <div class="jobs-grid">
    <?php foreach ($jobs as $job): ?>
      <div class="job-card">
        <div class="job-card-header">
          <div>
            <div class="job-title"><?= htmlspecialchars($job['title']); ?></div>
            <div class="job-company"><?= htmlspecialchars($job['company_name']); ?></div>
            <div class="job-location"><?= htmlspecialchars($job['location']); ?></div>
          </div>

          <span class="job-status-pill">
            <?= $job['status'] === 'open' ? $t['status_open'] : $t['status_closed']; ?>
          </span>
        </div>

        <div class="job-card-footer">
          <span class="job-posted">
            <?= htmlspecialchars($t['posted_prefix']); ?>
            <?= date('M d, Y', strtotime($job['created_at'])); ?>
          </span>

          <div class="job-actions">
            <a href="/pathfinderksa/job_details.php?id=<?= $job['id']; ?>" class="btn-outline">
              <?= htmlspecialchars($t['details_btn']); ?>
            </a>
            <a href="/pathfinderksa/login.php" class="btn-primary">
              <?= htmlspecialchars($t['apply_btn']); ?>
            </a>
          </div>
        </div>
      </div>
    <?php endforeach; ?>

    <?php if (!count($jobs)): ?>
      <p class="text-muted"><?= htmlspecialchars($t['no_jobs']); ?></p>
    <?php endif; ?>
  </div>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

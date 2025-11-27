<?php
require_once __DIR__ . '/../config/db.php';

// Language
$lang = 'en';
if (isset($_GET['lang']) && $_GET['lang'] === 'ar') {
    $lang = 'ar';
}
if (isset($_POST['lang']) && $_POST['lang'] === 'ar') {
    $lang = 'ar';
}

function t($en, $ar)
{
    global $lang;
    return $lang === 'ar' ? $ar : $en;
}

if ($lang === 'ar') {
    include __DIR__ . '/../includes/header_ar.php';
} else {
    include __DIR__ . '/../includes/header.php';
}

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'employer') {
    $loginPage = $lang === 'ar' ? '/pathfinderksa/login_ar.php' : '/pathfinderksa/login.php';
    header('Location: ' . $loginPage);
    exit;
}

if ($lang === 'ar') {
    include __DIR__ . '/../includes/navbar_dashboard_ar.php';
} else {
    include __DIR__ . '/../includes/navbar_dashboard.php';
}

$stmtCompany = $pdo->prepare("SELECT * FROM companies WHERE user_id = :uid LIMIT 1");
$stmtCompany->execute(['uid' => $_SESSION['user_id']]);
$company = $stmtCompany->fetch(PDO::FETCH_ASSOC);
$company_id = $company['id'] ?? 0;

if (!$company_id) {
    echo '<div class="layout"><main class="main"><div class="card" style="margin-top:20px;">'
        . htmlspecialchars(
            $lang === 'ar'
                ? 'لم يتم العثور على شركة مرتبطة بهذا الحساب.'
                : 'No company linked to this employer account.'
        )
        . '</div></main></div>';
    include __DIR__ . '/../includes/footer.php';
    exit;
}

$stmtJobs = $pdo->prepare("
    SELECT j.*,
        (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id) AS applications_count
    FROM jobs j
    WHERE j.company_id = :cid
    ORDER BY j.created_at DESC
");
$stmtJobs->execute(['cid' => $company_id]);
$jobs = $stmtJobs->fetchAll(PDO::FETCH_ASSOC);

$currentParams = $_GET;
$currentParams['lang'] = ($lang === 'ar') ? 'en' : 'ar';
$toggleUrl = strtok($_SERVER['REQUEST_URI'], '?') . '?' . http_build_query($currentParams);
?>
<div class="layout">
    <aside class="sidebar">
        <h3><?= t('Employer Dashboard', 'لوحة صاحب العمل'); ?></h3>
        <a href="dashboard.php?lang=<?= htmlspecialchars($lang); ?>">
            <?= t('Jobs', 'الوظائف'); ?>
        </a>
        <a href="create_job.php?lang=<?= htmlspecialchars($lang); ?>">
            <?= t('Post New Job', 'إضافة وظيفة جديدة'); ?>
        </a>
        <a href="company_profile.php?lang=<?= htmlspecialchars($lang); ?>">
            <?= t('Company Profile', 'ملف الشركة'); ?>
        </a>
        <a href="job_performance.php?lang=<?= htmlspecialchars($lang); ?>" class="active">
            <?= t('Job Performance', 'أداء الوظائف'); ?>
        </a>
    </aside>

    <main class="main">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
            <h2 class="section-title">
                <?= t('Job Performance Metrics', 'مؤشرات أداء الوظائف'); ?>
            </h2>
            <a href="<?= htmlspecialchars($toggleUrl); ?>" class="btn-outline">
                <?= $lang === 'ar' ? 'English' : 'عربي'; ?>
            </a>
        </div>

        <div class="card">
            <table class="table">
                <thead>
                    <tr>
                        <th><?= t('Job Title', 'عنوان الوظيفة'); ?></th>
                        <th><?= t('Status', 'الحالة'); ?></th>
                        <th><?= t('Views', 'المشاهدات'); ?></th>
                        <th><?= t('Applications', 'عدد المتقدمين'); ?></th>
                        <th><?= t('Conversion', 'نسبة التحويل'); ?></th>
                        <th><?= t('Created At', 'تاريخ الإنشاء'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!count($jobs)): ?>
                        <tr>
                            <td colspan="6" class="text-muted">
                                <?= t('No jobs created yet.', 'لا توجد وظائف حتى الآن.'); ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($jobs as $job): ?>
                            <?php
                            $views  = (int)($job['views'] ?? 0);
                            $apps   = (int)($job['applies'] ?? $job['applications_count'] ?? 0);
                            $conv   = $views > 0 ? round(($apps / $views) * 100, 1) : 0;
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($job['title']); ?></td>
                                <td><?= $job['status'] === 'open' ? t('Open', 'مفتوحة') : t('Closed', 'مغلقة'); ?></td>
                                <td><?= $views; ?></td>
                                <td><?= $apps; ?></td>
                                <td><?= $conv; ?>%</td>
                                <td><?= date('M d, Y', strtotime($job['created_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

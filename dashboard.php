<?php
require_once __DIR__ . '/../config/db.php';
session_start();

$lang = 'en';
if (isset($_GET['lang']) && $_GET['lang'] === 'ar') {
    $lang = 'ar';
}

function t($en, $ar)
{
    global $lang;
    return $lang === 'ar' ? $ar : $en;
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar_dashboard.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'employer') {
    header('Location: /pathfinderksa/login.php');
    exit;
}

$stmtCompany = $pdo->prepare("SELECT * FROM companies WHERE user_id = :uid LIMIT 1");
$stmtCompany->execute(['uid' => $_SESSION['user_id']]);
$company    = $stmtCompany->fetch(PDO::FETCH_ASSOC);
$company_id = $company['id'] ?? 0;

$flash_message = '';
$flash_type    = '';

if ($company_id && isset($_GET['action'], $_GET['job_id'])) {
    $job_id = (int)$_GET['job_id'];
    $action = $_GET['action'];

    $stmtCheck = $pdo->prepare("SELECT * FROM jobs WHERE id = :id AND company_id = :cid");
    $stmtCheck->execute(['id' => $job_id, 'cid' => $company_id]);
    $jobRow = $stmtCheck->fetch(PDO::FETCH_ASSOC);

    if ($jobRow) {
        if ($action === 'toggle') {
            $newStatus = ($jobRow['status'] === 'open') ? 'closed' : 'open';
            $stmtUpd   = $pdo->prepare("UPDATE jobs SET status = :st WHERE id = :id");
            $stmtUpd->execute(['st' => $newStatus, 'id' => $job_id]);

            $flash_message = t('Job status updated.', 'تم تحديث حالة الوظيفة.');
            $flash_type    = 'success';

        } elseif ($action === 'delete') {
            $stmtDel = $pdo->prepare("DELETE FROM jobs WHERE id = :id");
            $stmtDel->execute(['id' => $job_id]);

            $flash_message = t('Job deleted successfully.', 'تم حذف الوظيفة بنجاح.');
            $flash_type    = 'success';

        } elseif ($action === 'duplicate') {
            $stmtDup = $pdo->prepare("
                INSERT INTO jobs (company_id, category_id, title, description, location, salary_min, salary_max, status, created_at)
                VALUES (:company_id, :category_id, :title, :description, :location, :salary_min, :salary_max, 'open', NOW())
            ");
            $stmtDup->execute([
                'company_id'  => $jobRow['company_id'],
                'category_id' => $jobRow['category_id'],
                'title'       => $jobRow['title'] . ' (Copy)',
                'description' => $jobRow['description'],
                'location'    => $jobRow['location'],
                'salary_min'  => $jobRow['salary_min'],
                'salary_max'  => $jobRow['salary_max'],
            ]);

            $flash_message = t('Job duplicated successfully.', 'تم نسخ الوظيفة بنجاح.');
            $flash_type    = 'success';
        }
    } else {
        $flash_message = t('Job not found or access denied.', 'الوظيفة غير موجودة أو لا تملك صلاحية الوصول إليها.');
        $flash_type    = 'error';
    }
}

$status = $_GET['status'] ?? 'all';
$params = ['cid' => $company_id];
$where  = "WHERE j.company_id = :cid";

if ($status === 'open' || $status === 'closed') {
    $where            .= " AND j.status = :status";
    $params['status'] = $status;
}

$sqlJobs = "
    SELECT j.*,
           (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id) AS applications_count
    FROM jobs j
    $where
    ORDER BY j.created_at DESC
";
$stmtJobs = $pdo->prepare($sqlJobs);
$stmtJobs->execute($params);
$jobs = $stmtJobs->fetchAll(PDO::FETCH_ASSOC);

$totalApplicationsStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM applications a
    JOIN jobs j ON a.job_id = j.id
    WHERE j.company_id = :cid
");
$totalApplicationsStmt->execute(['cid' => $company_id]);
$total_applications = (int)$totalApplicationsStmt->fetchColumn();

$openJobsStmt = $pdo->prepare("
    SELECT COUNT(*) FROM jobs
    WHERE company_id = :cid AND status = 'open'
");
$openJobsStmt->execute(['cid' => $company_id]);
$open_jobs = (int)$openJobsStmt->fetchColumn();

$deleteConfirm = $lang === 'ar'
    ? 'هل أنت متأكد من حذف هذه الوظيفة؟'
    : 'Are you sure you want to delete this job?';

$currentParams           = $_GET;
$currentParams['lang']   = ($lang === 'ar') ? 'en' : 'ar';
$toggleUrl               = strtok($_SERVER['REQUEST_URI'], '?') . '?' . http_build_query($currentParams);
?>
<div class="layout">
    <aside class="sidebar">
        <h3><?= t('Employer Dashboard', 'لوحة صاحب العمل'); ?></h3>

        <a href="dashboard.php?lang=<?= htmlspecialchars($lang); ?>" class="active">
            <?= t('Jobs', 'الوظائف'); ?>
        </a>

        <a href="create_job.php?lang=<?= htmlspecialchars($lang); ?>">
            <?= t('Post New Job', 'إضافة وظيفة جديدة'); ?>
        </a>

        <a href="company_profile.php?lang=<?= htmlspecialchars($lang); ?>">
            <?= t('Company Profile', 'ملف الشركة'); ?>
        </a>
    </aside>

    <main class="main">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
            <h2 class="section-title">
                <?= t('Your Job Postings', 'إعلانات الوظائف الخاصة بك'); ?>
            </h2>
            <a href="<?= htmlspecialchars($toggleUrl); ?>" class="btn-outline">
                <?= $lang === 'ar' ? 'English' : 'عربي'; ?>
            </a>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label"><?= t('Company', 'الشركة'); ?></div>
                <div class="stat-value">
                    <?= htmlspecialchars($company['name'] ?? t('Pending approval', 'بانتظار الموافقة')); ?>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-label"><?= t('Jobs Posted', 'عدد الوظائف المنشورة'); ?></div>
                <div class="stat-value"><?= count($jobs); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label"><?= t('Open Jobs', 'الوظائف المفتوحة'); ?></div>
                <div class="stat-value"><?= $open_jobs; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label"><?= t('Total Applications', 'إجمالي المتقدمين'); ?></div>
                <div class="stat-value"><?= $total_applications; ?></div>
            </div>
        </div>

        <?php if ($flash_message): ?>
            <div class="card" style="margin:12px 0; border-left:3px solid <?= $flash_type === 'success' ? '#17e89b' : '#ff5b5b'; ?>;">
                <span style="font-size:13px; color:<?= $flash_type === 'success' ? '#a6ffdd' : '#ffb3b3'; ?>">
                    <?= htmlspecialchars($flash_message); ?>
                </span>
            </div>
        <?php endif; ?>

        <form class="card" method="get" style="margin-bottom:18px; display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap;">
            <input type="hidden" name="lang" value="<?= htmlspecialchars($lang); ?>">
            <div class="form-group">
                <label><?= t('Filter by status', 'تصفية حسب الحالة'); ?></label>
                <select name="status" class="form-select" style="min-width:160px;">
                    <option value="all"    <?= $status === 'all' ? 'selected' : ''; ?>><?= t('All', 'الكل'); ?></option>
                    <option value="open"   <?= $status === 'open' ? 'selected' : ''; ?>><?= t('Open', 'مفتوحة'); ?></option>
                    <option value="closed" <?= $status === 'closed' ? 'selected' : ''; ?>><?= t('Closed', 'مغلقة'); ?></option>
                </select>
            </div>
            <button type="submit" class="btn-primary" style="margin-top:4px;">
                <?= t('Apply Filter', 'تطبيق التصفية'); ?>
            </button>
        </form>

        <div class="card">
            <table class="table">
                <thead>
                    <tr>
                        <th><?= t('Job Title', 'عنوان الوظيفة'); ?></th>
                        <th><?= t('Status', 'الحالة'); ?></th>
                        <th><?= t('Applications', 'عدد المتقدمين'); ?></th>
                        <th><?= t('Created At', 'تاريخ الإنشاء'); ?></th>
                        <th><?= t('Actions', 'الإجراءات'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!count($jobs)): ?>
                        <tr>
                            <td colspan="5" class="text-muted">
                                <?= t('No jobs created yet.', 'لا توجد وظائف حتى الآن.'); ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($jobs as $job): ?>
                            <tr>
                                <td><?= htmlspecialchars($job['title']); ?></td>
                                <td><?= $job['status'] === 'open' ? t('Open', 'مفتوحة') : t('Closed', 'مغلقة'); ?></td>
                                <td><?= (int)$job['applications_count']; ?></td>
                                <td><?= date('M d, Y', strtotime($job['created_at'])); ?></td>
                                <td>
                                    <a href="view_applicants.php?job_id=<?= $job['id']; ?>&lang=<?= $lang; ?>">
                                        <?= t('View Applicants', 'عرض المتقدمين'); ?>
                                    </a>
                                    &nbsp;|&nbsp;
                                    <a href="create_job.php?edit_id=<?= $job['id']; ?>&lang=<?= $lang; ?>">
                                        <?= t('Edit', 'تعديل'); ?>
                                    </a>
                                    &nbsp;|&nbsp;
                                    <a href="dashboard.php?action=toggle&job_id=<?= $job['id']; ?>&lang=<?= $lang; ?>">
                                        <?= $job['status'] === 'open' ? t('Close', 'إغلاق') : t('Reopen', 'إعادة فتح'); ?>
                                    </a>
                                    &nbsp;|&nbsp;
                                    <a href="dashboard.php?action=duplicate&job_id=<?= $job['id']; ?>&lang=<?= $lang; ?>">
                                        <?= t('Duplicate', 'نسخ'); ?>
                                    </a>
                                    &nbsp;|&nbsp;
                                    <a href="dashboard.php?action=delete&job_id=<?= $job['id']; ?>&lang=<?= $lang; ?>"
                                       style="color:#ff5b5b;"
                                       onclick="return confirm('<?= htmlspecialchars($deleteConfirm, ENT_QUOTES, 'UTF-8'); ?>');">
                                        <?= t('Delete', 'حذف'); ?>
                                    </a>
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

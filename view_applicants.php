<?php
require_once __DIR__ . '/../config/db.php';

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

$job_id = (int)($_GET['job_id'] ?? ($_POST['job_id'] ?? 0));

$stmtJob = $pdo->prepare("
    SELECT j.*, c.name AS company_name, c.user_id AS company_user_id
    FROM jobs j
    JOIN companies c ON j.company_id = c.id
    WHERE j.id = :job_id
    LIMIT 1
");
$stmtJob->execute(['job_id' => $job_id]);
$job = $stmtJob->fetch(PDO::FETCH_ASSOC);

if (!$job || $job['company_user_id'] != $_SESSION['user_id']) {
    echo '<div class="layout"><main class="main"><div class="card" style="margin-top:20px;">'
        . htmlspecialchars(
            $lang === 'ar'
                ? 'الوظيفة غير موجودة أو لا تملك صلاحية الوصول إليها.'
                : 'Job not found or access denied.'
        )
        . '</div></main></div>';
    include __DIR__ . '/../includes/footer.php';
    exit;
}

$update_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['app_id'], $_POST['status'])) {
    $app_id = (int)$_POST['app_id'];
    $status = $_POST['status'];
    $allowed = ['submitted', 'shortlisted', 'interview', 'rejected', 'hired'];

    if (in_array($status, $allowed, true)) {
        $stmtUpdate = $pdo->prepare("
            UPDATE applications
            SET status = :status
            WHERE id = :id AND job_id = :job_id
        ");
        $stmtUpdate->execute([
            'status' => $status,
            'id'     => $app_id,
            'job_id' => $job_id
        ]);
        $update_message = $lang === 'ar'
            ? 'تم تحديث حالة المتقدم.'
            : 'Application status updated.';
    }
}

$statusFilter = $_GET['status'] ?? 'all';

$conditions = ["a.job_id = :job_id"];
$params = ['job_id' => $job_id];

if ($statusFilter !== 'all') {
    $conditions[] = "a.status = :status";
    $params['status'] = $statusFilter;
}

$whereSql = 'WHERE ' . implode(' AND ', $conditions);
$stmtApps = $pdo->prepare("
    SELECT a.*, u.name, u.email
    FROM applications a
    JOIN users u ON a.applicant_id = u.id
    $whereSql
    ORDER BY a.created_at DESC
");
$stmtApps->execute($params);
$apps = $stmtApps->fetchAll(PDO::FETCH_ASSOC);

$currentParams = $_GET;
$currentParams['lang'] = ($lang === 'ar') ? 'en' : 'ar';
$toggleUrl = strtok($_SERVER['REQUEST_URI'], '?') . '?' . http_build_query($currentParams);

function badgeClass($status)
{
    switch ($status) {
        case 'shortlisted': return 'badge-shortlisted';
        case 'interview':   return 'badge-interview';
        case 'rejected':    return 'badge-rejected';
        case 'hired':       return 'badge-hired';
        default:            return 'badge-submitted';
    }
}
?>
<div class="layout">
    <aside class="sidebar">
        <h3><?= t('Employer Dashboard', 'لوحة صاحب العمل'); ?></h3>
        <a href="dashboard.php?job_id=<?= $job_id; ?>&lang=<?= htmlspecialchars($lang); ?>">
            <?= t('Jobs', 'الوظائف'); ?>
        </a>
        <a href="#" class="active">
            <?= t('Applicants', 'المتقدمون'); ?>
        </a>
    </aside>

    <main class="main">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
            <h2 class="section-title">
                <?= t('Applicants for:', 'المتقدمون على:'); ?>
                <?= htmlspecialchars($job['title']); ?>
            </h2>
            <a href="<?= htmlspecialchars($toggleUrl); ?>" class="btn-outline">
                <?= $lang === 'ar' ? 'English' : 'عربي'; ?>
            </a>
        </div>

        <?php if ($update_message): ?>
            <div class="card" style="margin:12px 0; border-<?= $lang === 'ar' ? 'right' : 'left'; ?>:3px solid #17e89b;">
                <span style="color:#a6ffdd; font-size:13px;"><?= htmlspecialchars($update_message); ?></span>
            </div>
        <?php endif; ?>

        <form class="card" method="get" style="margin-bottom:18px; display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap;">
            <input type="hidden" name="job_id" value="<?= (int)$job_id; ?>">
            <input type="hidden" name="lang" value="<?= htmlspecialchars($lang); ?>">
            <div class="form-group">
                <label><?= t('Filter by status', 'تصفية حسب حالة الطلب'); ?></label>
                <select name="status" class="form-select" style="min-width:160px;">
                    <option value="all"        <?= $statusFilter === 'all' ? 'selected' : ''; ?>><?= t('All', 'الكل'); ?></option>
                    <option value="submitted"  <?= $statusFilter === 'submitted' ? 'selected' : ''; ?>><?= t('Submitted', 'تم الإرسال'); ?></option>
                    <option value="shortlisted"<?= $statusFilter === 'shortlisted' ? 'selected' : ''; ?>><?= t('Shortlisted', 'قائمة مختصرة'); ?></option>
                    <option value="interview"  <?= $statusFilter === 'interview' ? 'selected' : ''; ?>><?= t('Interview', 'مقابلة'); ?></option>
                    <option value="rejected"   <?= $statusFilter === 'rejected' ? 'selected' : ''; ?>><?= t('Rejected', 'مرفوض'); ?></option>
                    <option value="hired"      <?= $statusFilter === 'hired' ? 'selected' : ''; ?>><?= t('Hired', 'تم التوظيف'); ?></option>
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
                        <th><?= t('Applicant', 'المتقدم'); ?></th>
                        <th><?= t('Email', 'البريد الإلكتروني'); ?></th>
                        <th><?= t('Status', 'الحالة'); ?></th>
                        <th><?= t('Applied At', 'تاريخ التقديم'); ?></th>
                        <th><?= t('Update Status', 'تحديث الحالة'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!count($apps)): ?>
                        <tr>
                            <td colspan="5" class="text-muted">
                                <?= t('No applications yet.', 'لا يوجد متقدمون حتى الآن.'); ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($apps as $app): ?>
                            <tr>
                                <td><?= htmlspecialchars($app['name']); ?></td>
                                <td><?= htmlspecialchars($app['email']); ?></td>
                                <td>
                                    <span class="badge-status <?= badgeClass($app['status']); ?>">
                                        <?php
                                        $st = $app['status'];
                                        echo htmlspecialchars(
                                            $st === 'submitted'  ? t('Submitted', 'تم الإرسال') :
                                            ($st === 'shortlisted' ? t('Shortlisted', 'قائمة مختصرة') :
                                            ($st === 'interview'   ? t('Interview', 'مقابلة') :
                                            ($st === 'rejected'    ? t('Rejected', 'مرفوض') :
                                                                      t('Hired', 'تم التوظيف'))))
                                        );
                                        ?>
                                    </span>
                                </td>
                                <td><?= date('M d, Y', strtotime($app['created_at'])); ?></td>
                                <td>
                                    <form method="post" style="display:flex; gap:4px; align-items:center; flex-wrap:wrap;">
                                        <input type="hidden" name="app_id" value="<?= (int)$app['id']; ?>">
                                        <input type="hidden" name="job_id" value="<?= (int)$job_id; ?>">
                                        <input type="hidden" name="lang" value="<?= htmlspecialchars($lang); ?>">
                                        <select name="status" class="form-select" style="max-width:150px;">
                                            <option value="submitted"   <?= $app['status'] === 'submitted'   ? 'selected' : ''; ?>><?= t('Submitted', 'تم الإرسال'); ?></option>
                                            <option value="shortlisted" <?= $app['status'] === 'shortlisted' ? 'selected' : ''; ?>><?= t('Shortlisted', 'قائمة مختصرة'); ?></option>
                                            <option value="interview"   <?= $app['status'] === 'interview'   ? 'selected' : ''; ?>><?= t('Interview', 'مقابلة'); ?></option>
                                            <option value="rejected"    <?= $app['status'] === 'rejected'    ? 'selected' : ''; ?>><?= t('Rejected', 'مرفوض'); ?></option>
                                            <option value="hired"       <?= $app['status'] === 'hired'       ? 'selected' : ''; ?>><?= t('Hired', 'تم التوظيف'); ?></option>
                                        </select>
                                        <button type="submit" class="btn-primary" style="font-size:11px; padding:6px 10px;">
                                            <?= t('Save', 'حفظ'); ?>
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

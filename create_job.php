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

$error = '';
$success = '';

$stmtCompany = $pdo->prepare("SELECT * FROM companies WHERE user_id = :uid LIMIT 1");
$stmtCompany->execute(['uid' => $_SESSION['user_id']]);
$company = $stmtCompany->fetch(PDO::FETCH_ASSOC);
$company_id = $company['id'] ?? 0;

if (!$company_id || ($company['status'] ?? '') !== 'approved') {
    $error = $lang === 'ar'
        ? 'يجب أن تتم الموافقة على شركتك من قبل الأدمن قبل نشر الوظائف.'
        : 'Your company must be approved by admin before posting jobs.';
}

$stmtCat = $pdo->query("SELECT * FROM job_categories ORDER BY name");
$categories = $stmtCat->fetchAll(PDO::FETCH_ASSOC);

$edit_mode = false;
$edit_job = null;
if ($company_id && isset($_GET['edit_id'])) {
    $edit_id = (int)$_GET['edit_id'];
    $stmtJob = $pdo->prepare("
        SELECT * FROM jobs
        WHERE id = :id AND company_id = :cid
        LIMIT 1
    ");
    $stmtJob->execute([
        'id'  => $edit_id,
        'cid' => $company_id
    ]);
    $edit_job = $stmtJob->fetch(PDO::FETCH_ASSOC);
    if ($edit_job) {
        $edit_mode = true;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $company_id && ($company['status'] ?? '') === 'approved') {
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $location    = trim($_POST['location'] ?? '');
    $salary_min  = $_POST['salary_min'] !== '' ? $_POST['salary_min'] : null;
    $salary_max  = $_POST['salary_max'] !== '' ? $_POST['salary_max'] : null;
    $category_id = $_POST['category_id'] !== '' ? (int)$_POST['category_id'] : null;
    $job_id      = isset($_POST['job_id']) ? (int)$_POST['job_id'] : 0;

    if (!$title || !$description || !$location) {
        $error = $lang === 'ar'
            ? 'الرجاء تعبئة جميع الحقول المطلوبة.'
            : 'Please fill in all required fields.';
    } else {
        if ($job_id > 0) {
            $stmt = $pdo->prepare("
                UPDATE jobs
                SET category_id = :category_id,
                    title = :title,
                    description = :description,
                    location = :location,
                    salary_min = :salary_min,
                    salary_max = :salary_max
                WHERE id = :id AND company_id = :company_id
            ");
            $stmt->execute([
                'category_id' => $category_id,
                'title'       => $title,
                'description' => $description,
                'location'    => $location,
                'salary_min'  => $salary_min,
                'salary_max'  => $salary_max,
                'id'          => $job_id,
                'company_id'  => $company_id,
            ]);
            $success = $lang === 'ar'
                ? 'تم تحديث بيانات الوظيفة بنجاح.'
                : 'Job updated successfully.';

            if ($edit_job) {
                $edit_job['title']       = $title;
                $edit_job['description'] = $description;
                $edit_job['location']    = $location;
                $edit_job['salary_min']  = $salary_min;
                $edit_job['salary_max']  = $salary_max;
                $edit_job['category_id'] = $category_id;
            }
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO jobs (company_id, category_id, title, description, location, salary_min, salary_max, status)
                VALUES (:company_id, :category_id, :title, :description, :location, :salary_min, :salary_max, 'open')
            ");
            $stmt->execute([
                'company_id'  => $company_id,
                'category_id' => $category_id,
                'title'       => $title,
                'description' => $description,
                'location'    => $location,
                'salary_min'  => $salary_min,
                'salary_max'  => $salary_max,
            ]);
            $success = $lang === 'ar'
                ? 'تم نشر الوظيفة بنجاح.'
                : 'Job posted successfully.';
        }
    }
}

function field_value($edit_job, $key)
{
    return $edit_job[$key] ?? '';
}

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
        <a href="create_job.php?lang=<?= htmlspecialchars($lang); ?>" class="active">
            <?= $edit_mode ? t('Edit Job', 'تعديل وظيفة') : t('Post New Job', 'إضافة وظيفة جديدة'); ?>
        </a>
        <a href="company_profile.php?lang=<?= htmlspecialchars($lang); ?>">
            <?= t('Company Profile', 'ملف الشركة'); ?>
        </a>
    </aside>

    <main class="main">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
            <h2 class="section-title">
                <?= $edit_mode ? t('Edit Job', 'تعديل وظيفة') : t('Post New Job', 'إضافة وظيفة جديدة'); ?>
            </h2>
            <a href="<?= htmlspecialchars($toggleUrl); ?>" class="btn-outline">
                <?= $lang === 'ar' ? 'English' : 'عربي'; ?>
            </a>
        </div>

        <?php if ($error && !$success): ?>
            <div class="card" style="margin-bottom:12px; border-<?= $lang === 'ar' ? 'right' : 'left'; ?>:3px solid #ff5b5b;">
                <span style="color:#ffb3b3; font-size:13px;"><?= htmlspecialchars($error); ?></span>
            </div>
        <?php elseif ($success): ?>
            <div class="card" style="margin-bottom:12px; border-<?= $lang === 'ar' ? 'right' : 'left'; ?>:3px solid #17e89b;">
                <span style="color:#a6ffdd; font-size:13px;"><?= htmlspecialchars($success); ?></span>
            </div>
        <?php endif; ?>

        <div class="card">
            <form method="post">
                <input type="hidden" name="lang" value="<?= htmlspecialchars($lang); ?>">
                <?php if ($edit_mode && $edit_job): ?>
                    <input type="hidden" name="job_id" value="<?= (int)$edit_job['id']; ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label><?= t('Job Title', 'عنوان الوظيفة'); ?> *</label>
                    <input class="form-control" type="text" name="title" required
                           value="<?= htmlspecialchars($edit_mode ? field_value($edit_job, 'title') : ''); ?>">
                </div>

                <div class="form-group">
                    <label><?= t('Category', 'التصنيف الوظيفي'); ?></label>
                    <select name="category_id" class="form-select">
                        <option value=""><?= t('Select category', 'اختر التصنيف'); ?></option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id']; ?>"
                                <?= ($edit_mode && (int)$edit_job['category_id'] === (int)$cat['id']) ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label><?= t('Location', 'الموقع'); ?> *</label>
                    <input class="form-control" type="text" name="location" required
                           placeholder="<?= $lang === 'ar' ? 'الرياض، جدة، ...' : 'Riyadh, Jeddah, ...'; ?>"
                           value="<?= htmlspecialchars($edit_mode ? field_value($edit_job, 'location') : ''); ?>">
                </div>

                <div class="form-group">
                    <label><?= t('Salary Range (optional)', 'نطاق الراتب (اختياري)'); ?></label>
                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                        <input class="form-control" style="flex:1;" type="number" step="0.01" name="salary_min"
                               placeholder="<?= t('Min', 'الحد الأدنى'); ?>"
                               value="<?= htmlspecialchars($edit_mode ? field_value($edit_job, 'salary_min') : ''); ?>">
                        <input class="form-control" style="flex:1;" type="number" step="0.01" name="salary_max"
                               placeholder="<?= t('Max', 'الحد الأعلى'); ?>"
                               value="<?= htmlspecialchars($edit_mode ? field_value($edit_job, 'salary_max') : ''); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label><?= t('Job Description', 'وصف الوظيفة'); ?> *</label>
                    <textarea class="form-control" name="description" rows="6" required><?= htmlspecialchars($edit_mode ? field_value($edit_job, 'description') : ''); ?></textarea>
                </div>

                <button type="submit" class="btn-primary" style="margin-top:10px;">
                    <?= $edit_mode ? t('Save Changes', 'حفظ التعديلات') : t('Post Job', 'نشر الوظيفة'); ?>
                </button>
            </form>
        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

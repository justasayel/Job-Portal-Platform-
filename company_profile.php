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

$stmtCompany = $pdo->prepare("SELECT * FROM companies WHERE user_id = :uid LIMIT 1");
$stmtCompany->execute(['uid' => $_SESSION['user_id']]);
$company = $stmtCompany->fetch(PDO::FETCH_ASSOC);

if (!$company) {
    $company = [
        'id'            => null,
        'name'          => '',
        'logo'          => null,
        'website'       => '',
        'contact_email' => $_SESSION['user_name'] ?? ''
    ];
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name          = trim($_POST['name'] ?? '');
    $website       = trim($_POST['website'] ?? '');
    $contact_email = trim($_POST['contact_email'] ?? '');

    if (!$name) {
        $error = $lang === 'ar'
            ? 'اسم الشركة مطلوب.'
            : 'Company name is required.';
    } else {
        $logoPath = $company['logo'];

        if (!empty($_FILES['logo']['name']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../assets/uploads/logos/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $extension = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
            $newName   = 'logo_' . $company['id'] . '_' . time() . '.' . $extension;
            $target    = $uploadDir . $newName;

            if (move_uploaded_file($_FILES['logo']['tmp_name'], $target)) {
                $logoPath = '/pathfinderksa/assets/uploads/logos/' . $newName;
            } else {
                $error = $lang === 'ar'
                    ? 'حدث خطأ أثناء رفع الشعار.'
                    : 'Error while uploading logo.';
            }
        }

        if (!$error) {
            $stmtUpd = $pdo->prepare("
                UPDATE companies
                SET name = :name,
                    website = :website,
                    contact_email = :contact_email,
                    logo = :logo
                WHERE id = :id
            ");
            $stmtUpd->execute([
                'name'          => $name,
                'website'       => $website,
                'contact_email' => $contact_email,
                'logo'          => $logoPath,
                'id'            => $company['id'],
            ]);

            $success = $lang === 'ar'
                ? 'تم تحديث ملف الشركة بنجاح.'
                : 'Company profile updated successfully.';

            $company['name']          = $name;
            $company['website']       = $website;
            $company['contact_email'] = $contact_email;
            $company['logo']          = $logoPath;
        }
    }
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
        <a href="create_job.php?lang=<?= htmlspecialchars($lang); ?>">
            <?= t('Post New Job', 'إضافة وظيفة جديدة'); ?>
        </a>
        <a href="company_profile.php?lang=<?= htmlspecialchars($lang); ?>" class="active">
            <?= t('Company Profile', 'ملف الشركة'); ?>
        </a>
    </aside>

    <main class="main">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
            <h2 class="section-title">
                <?= t('Company Profile', 'ملف الشركة'); ?>
            </h2>
            <a href="<?= htmlspecialchars($toggleUrl); ?>" class="btn-outline">
                <?= $lang === 'ar' ? 'English' : 'عربي'; ?>
            </a>
        </div>

        <?php if ($error): ?>
            <div class="card" style="margin-bottom:12px; border-<?= $lang === 'ar' ? 'right' : 'left'; ?>:3px solid #ff5b5b;">
                <span style="color:#ffb3b3; font-size:13px;"><?= htmlspecialchars($error); ?></span>
            </div>
        <?php elseif ($success): ?>
            <div class="card" style="margin-bottom:12px; border-<?= $lang === 'ar' ? 'right' : 'left'; ?>:3px solid #17e89b;">
                <span style="color:#a6ffdd; font-size:13px;"><?= htmlspecialchars($success); ?></span>
            </div>
        <?php endif; ?>

        <div class="card">
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="lang" value="<?= htmlspecialchars($lang); ?>">

                <div class="form-group">
                    <label><?= t('Company Name', 'اسم الشركة'); ?> *</label>
                    <input class="form-control" type="text" name="name" required
                           value="<?= htmlspecialchars($company['name'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label><?= t('Website', 'الموقع الإلكتروني'); ?></label>
                    <input class="form-control" type="url" name="website"
                           placeholder="<?= $lang === 'ar' ? 'مثال: https://example.com' : 'e.g. https://example.com'; ?>"
                           value="<?= htmlspecialchars($company['website'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label><?= t('Contact Email', 'بريد التواصل'); ?></label>
                    <input class="form-control" type="email" name="contact_email"
                           value="<?= htmlspecialchars($company['contact_email'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label><?= t('Company Logo', 'شعار الشركة'); ?></label>
                    <?php if (!empty($company['logo'])): ?>
                        <div style="margin-bottom:8px;">
                            <img src="<?= htmlspecialchars($company['logo']); ?>" alt="Logo"
                                 style="max-height:60px; border-radius:8px;">
                        </div>
                    <?php endif; ?>
                    <input class="form-control" type="file" name="logo" accept="image/*">
                    <small class="text-muted">
                        <?= t('Optional. Upload PNG/JPG logo.', 'اختياري. قم برفع شعار بصيغة PNG أو JPG.'); ?>
                    </small>
                </div>

                <button type="submit" class="btn-primary" style="margin-top:10px;">
                    <?= t('Save Profile', 'حفظ الملف'); ?>
                </button>
            </form>
        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

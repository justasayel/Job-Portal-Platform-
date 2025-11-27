<?php
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'applicant') {
    header('Location: /pathfinderksa/login.php');
    exit;
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar_dashboard.php';

$error = '';
$success = '';

$stmtUser = $pdo->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
$stmtUser->execute(['id' => $_SESSION['user_id']]);
$user = $stmtUser->fetch();

$stmtProfile = $pdo->prepare("
    SELECT * FROM applicant_profiles
    WHERE user_id = :id
    LIMIT 1
");
$stmtProfile->execute(['id' => $_SESSION['user_id']]);
$profile = $stmtProfile->fetch();
$uploadWebPath = 'uploads/resumes';
$uploadDir = __DIR__ . '/../assets/' . $uploadWebPath;
if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0775, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['password_confirm'] ?? '';

    $phone     = trim($_POST['phone'] ?? '');
    $city      = trim($_POST['city'] ?? '');
    $headline  = trim($_POST['headline'] ?? '');
    $skills    = trim($_POST['skills'] ?? '');
    $education = trim($_POST['education'] ?? '');
    $experience = trim($_POST['experience'] ?? '');
    $portfolio_url = trim($_POST['portfolio_url'] ?? '');
    $jobAlertKeywords = trim($_POST['job_alert_keywords'] ?? '');
    $jobAlertLocation = trim($_POST['job_alert_location'] ?? '');

    $resumeRelative = $profile['resume_path'] ?? null;

    if (!$name || !$email) {
        $error = 'Name and email are required.';
    } elseif ($pass && $pass !== $pass2) {
        $error = 'Passwords do not match.';
    }
    if (!$error && isset($_FILES['resume']) && $_FILES['resume']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['resume']['error'] === UPLOAD_ERR_OK) {
            $allowed = ['pdf','doc','docx'];
            $ext = strtolower(pathinfo($_FILES['resume']['name'], PATHINFO_EXTENSION));

            if (!in_array($ext, $allowed, true)) {
                $error = 'Resume must be a PDF or Word document (.pdf, .doc, .docx).';
            } elseif ($_FILES['resume']['size'] > 5 * 1024 * 1024) {
                $error = 'Resume file must be smaller than 5 MB.';
            } else {
                $newName = 'cv_' . $_SESSION['user_id'] . '_' . time() . '.' . $ext;
                $target = $uploadDir . '/' . $newName;
                if (!move_uploaded_file($_FILES['resume']['tmp_name'], $target)) {
                    $error = 'Failed to upload resume file.';
                } else {
                    $resumeRelative = $uploadWebPath . '/' . $newName; // assets/uploads/resumes/...
                }
            }
        } else {
            $error = 'Error while uploading resume.';
        }
    }

    if (!$error) {
        $chk = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = :e AND id != :id");
        $chk->execute(['e' => $email, 'id' => $user['id']]);

        if ($chk->fetchColumn()) {
            $error = 'Email already in use.';
        } else {
            $sqlUser = "UPDATE users SET name = :n, email = :e";
            $paramsUser = ['n' => $name, 'e' => $email, 'id' => $user['id']];

            if ($pass) {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $sqlUser .= ", password = :p";
                $paramsUser['p'] = $hash;
            }
            $sqlUser .= " WHERE id = :id";

            $updUser = $pdo->prepare($sqlUser);
            $updUser->execute($paramsUser);

            $_SESSION['user_name'] = $name;

            if ($profile) {
                $sqlProf = "
                    UPDATE applicant_profiles
                    SET phone = :phone,
                        city = :city,
                        headline = :headline,
                        skills = :skills,
                        education = :education,
                        experience = :experience,
                        portfolio_url = :portfolio_url,
                        job_alert_keywords = :jobk,
                        job_alert_location = :jobloc
                ";

                $paramsProf = [
                    'phone' => $phone,
                    'city' => $city,
                    'headline' => $headline,
                    'skills' => $skills,
                    'education' => $education,
                    'experience' => $experience,
                    'portfolio_url' => $portfolio_url,
                    'jobk' => $jobAlertKeywords,
                    'jobloc' => $jobAlertLocation,
                    'uid' => $user['id'],
                ];

                if ($resumeRelative) {
                    $sqlProf .= ", resume_path = :resume_path";
                    $paramsProf['resume_path'] = $resumeRelative;
                }

                $sqlProf .= " WHERE user_id = :uid";

                $updProf = $pdo->prepare($sqlProf);
                $updProf->execute($paramsProf);
            } else {
                $cols = "user_id, phone, city, headline, skills, education, experience, portfolio_url, job_alert_keywords, job_alert_location";
                $vals = ":uid, :phone, :city, :headline, :skills, :education, :experience, :portfolio_url, :jobk, :jobloc";
                $paramsProf = [
                    'uid' => $user['id'],
                    'phone' => $phone,
                    'city' => $city,
                    'headline' => $headline,
                    'skills' => $skills,
                    'education' => $education,
                    'experience' => $experience,
                    'portfolio_url' => $portfolio_url,
                    'jobk' => $jobAlertKeywords,
                    'jobloc' => $jobAlertLocation,
                ];

                if ($resumeRelative) {
                    $cols .= ", resume_path";
                    $vals .= ", :resume_path";
                    $paramsProf['resume_path'] = $resumeRelative;
                }

                $sqlProf = "INSERT INTO applicant_profiles ($cols) VALUES ($vals)";
                $insProf = $pdo->prepare($sqlProf);
                $insProf->execute($paramsProf);
            }

            $success = 'Profile updated successfully.';
            // reload fresh data
            $stmtUser->execute(['id' => $_SESSION['user_id']]);
            $user = $stmtUser->fetch();
            $stmtProfile->execute(['id' => $_SESSION['user_id']]);
            $profile = $stmtProfile->fetch();
        }
    }
}
?>
<div class="layout">
  <aside class="sidebar">
    <h3>Applicant Dashboard</h3>
    <a href="dashboard.php">Jobs</a>
    <a href="saved_jobs.php">Saved Jobs</a>
    <a href="profile.php" class="active">Profile</a>
  </aside>

  <main class="main">
    <h2 class="section-title">My Profile</h2>

    <?php if ($error): ?>
      <div class="card" style="margin-bottom:12px;border-left:3px solid #ff5b5b;">
        <span style="color:#ffb3b3;font-size:13px;"><?= htmlspecialchars($error); ?></span>
      </div>
    <?php elseif ($success): ?>
      <div class="card" style="margin-bottom:12px;border-left:3px solid #22c55e;">
        <span style="color:#bbf7d0;font-size:13px;"><?= htmlspecialchars($success); ?></span>
      </div>
    <?php endif; ?>

    <div class="card">
      <form method="post" enctype="multipart/form-data">
        <!-- Basic info -->
        <div class="form-group">
          <label>Full Name</label>
          <input class="form-control" type="text" name="name" required
                 value="<?= htmlspecialchars($user['name'] ?? ''); ?>">
        </div>

        <div class="form-group">
          <label>Email</label>
          <input class="form-control" type="email" name="email" required
                 value="<?= htmlspecialchars($user['email'] ?? ''); ?>">
        </div>

        <div class="form-group">
          <label>Phone</label>
          <input class="form-control" type="text" name="phone"
                 placeholder="+9665..."
                 value="<?= htmlspecialchars($profile['phone'] ?? ''); ?>">
        </div>

        <div class="form-group">
          <label>City</label>
          <input class="form-control" type="text" name="city"
                 placeholder="Riyadh, Dammam..."
                 value="<?= htmlspecialchars($profile['city'] ?? ''); ?>">
        </div>

        <div class="form-group">
          <label>Headline</label>
          <input class="form-control" type="text" name="headline"
                 placeholder="Fresh CS Graduate - Cybersecurity focus"
                 value="<?= htmlspecialchars($profile['headline'] ?? ''); ?>">
        </div>

        <!-- Skills / Education / Experience -->
        <div class="form-group">
          <label>Key Skills</label>
          <textarea class="form-control" name="skills" rows="3"
                    placeholder="Cybersecurity, Python, Network Security, Linux"><?= htmlspecialchars($profile['skills'] ?? ''); ?></textarea>
        </div>

        <div class="form-group">
          <label>Education</label>
          <textarea class="form-control" name="education" rows="3"
                    placeholder="BSc Computer Science - IAU, 2025"><?= htmlspecialchars($profile['education'] ?? ''); ?></textarea>
        </div>

        <div class="form-group">
          <label>Experience</label>
          <textarea class="form-control" name="experience" rows="3"
                    placeholder="6-month internship at SABIC (Cybersecurity trainee)"><?= htmlspecialchars($profile['experience'] ?? ''); ?></textarea>
        </div>

        <!-- CV + Portfolio -->
        <div class="form-group">
          <label>Resume / CV (PDF / Word)</label>
          <input class="form-control" type="file" name="resume" accept=".pdf,.doc,.docx">
          <?php if (!empty($profile['resume_path'])): ?>
            <div style="margin-top:6px;font-size:12px;">
              Current file:
              <a href="/pathfinderksa/assets/<?= htmlspecialchars($profile['resume_path']); ?>" target="_blank">
                View uploaded resume
              </a>
            </div>
          <?php endif; ?>
        </div>

        <div class="form-group">
          <label>Portfolio / GitHub / LinkedIn URL</label>
          <input class="form-control" type="url" name="portfolio_url"
                 placeholder="https://github.com/username"
                 value="<?= htmlspecialchars($profile['portfolio_url'] ?? ''); ?>">
        </div>

        <h3 class="mt-4" style="font-size:15px;margin-bottom:6px;">Job Alerts</h3>
        <p style="font-size:12px;color:#9ca3af;margin-top:0;margin-bottom:10px;">
          These preferences are used as default filters on your Jobs dashboard.
        </p>

        <div class="form-group">
          <label>Alert Keywords</label>
          <input class="form-control" type="text" name="job_alert_keywords"
                 placeholder="Cybersecurity Analyst; SOC; Blue Team"
                 value="<?= htmlspecialchars($profile['job_alert_keywords'] ?? ''); ?>">
        </div>

        <div class="form-group">
          <label>Preferred Location</label>
          <input class="form-control" type="text" name="job_alert_location"
                 placeholder="Riyadh, Eastern Province..."
                 value="<?= htmlspecialchars($profile['job_alert_location'] ?? ''); ?>">
        </div>

        <h3 class="mt-4" style="font-size:15px;margin-bottom:6px;">Security</h3>
        <p style="font-size:12px;color:#9ca3af;margin-top:0;margin-bottom:10px;">
          Leave password fields empty if you do not want to change your password.
        </p>

        <div class="form-group">
          <label>New Password (optional)</label>
          <input class="form-control" type="password" name="password">
        </div>

        <div class="form-group">
          <label>Confirm New Password</label>
          <input class="form-control" type="password" name="password_confirm">
        </div>

        <button type="submit" class="btn-primary" style="margin-top:10px;">Save Changes</button>
      </form>
    </div>
  </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

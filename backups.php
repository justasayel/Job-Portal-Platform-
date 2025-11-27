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


$backupDir = realpath(__DIR__ . '/../backups');


if ($backupDir === false) {
    $backupDirPath = __DIR__ . '/../backups';
    if (!is_dir($backupDirPath)) {
        mkdir($backupDirPath, 0775, true);
    }
    $backupDir = realpath($backupDirPath);
}


function inBackupDir($backupDir, $filePath) {
    $realBase = realpath($backupDir);
    $realUserPath = realpath($filePath);
    if ($realBase === false || $realUserPath === false) return false;
    return strncmp($realBase, $realUserPath, strlen($realBase)) === 0;
}

if (isset($_GET['download'])) {
    $file = basename($_GET['download']);
    $filePath = $backupDir . DIRECTORY_SEPARATOR . $file;

    if (is_file($filePath) && inBackupDir($backupDir, $filePath)) {
        header('Content-Type: application/sql');
        header('Content-Disposition: attachment; filename="' . $file . '"');
        header('Content-Length: ' . filesize($filePath));
        readfile($filePath);
        exit;
    } else {
        $errors[] = "Backup file not found.";
    }
}


if (isset($_GET['delete'])) {
    $file = basename($_GET['delete']);
    $filePath = $backupDir . DIRECTORY_SEPARATOR . $file;

    if (is_file($filePath) && inBackupDir($backupDir, $filePath)) {
        if (unlink($filePath)) {
            $messages[] = "Backup deleted successfully.";
        } else {
            $errors[] = "Unable to delete backup file.";
        }
    } else {
        $errors[] = "Backup file not found.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_backup') {

    if (!function_exists('shell_exec')) {
        $errors[] = "shell_exec is disabled on this server. Please contact hosting support or create backups via phpMyAdmin.";
    } else {

        $host = defined('DB_HOST') ? DB_HOST : 'localhost';
        $db   = defined('DB_NAME') ? DB_NAME : 'pathfinder_db';
        $user = defined('DB_USER') ? DB_USER : 'root';
        $pass = defined('DB_PASS') ? DB_PASS : '';

        $timestamp = date('Y-m-d_H-i-s');
        $fileName  = $db . '_' . $timestamp . '.sql';
        $filePath  = $backupDir . DIRECTORY_SEPARATOR . $fileName;

        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0775, true);
        }

        $mysqldumpBin = 'mysqldump';

        $cmd = sprintf(
            '%s -h %s -u %s -p%s %s > %s 2>&1',
            $mysqldumpBin,
            escapeshellarg($host),
            escapeshellarg($user),
            escapeshellarg($pass),
            escapeshellarg($db),
            escapeshellarg($filePath)
        );

        $output = shell_exec($cmd);

        if (is_file($filePath) && filesize($filePath) > 0) {
            $messages[] = "Backup created successfully: " . htmlspecialchars($fileName);
        } else {
            $errors[] = "Backup failed. Check server configuration or mysqldump path.";
            if ($output) {
                $errors[] = "mysqldump output: " . htmlspecialchars($output);
            }
        }
    }
}

$backups = [];
if (is_dir($backupDir)) {
    $files = scandir($backupDir);
    foreach ($files as $f) {
        if ($f === '.' || $f === '..') continue;
        $filePath = $backupDir . DIRECTORY_SEPARATOR . $f;
        if (is_file($filePath) && preg_match('/\.sql$/i', $f)) {
            $backups[] = [
                'name' => $f,
                'size' => filesize($filePath),
                'time' => filemtime($filePath),
            ];
        }
    }
}

usort($backups, function($a, $b) {
    return $b['time'] <=> $a['time'];
});

function formatBytes($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);
    return round($bytes, $precision) . ' ' . $units[$pow];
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
    <a href="analytics.php">Analytics</a>
    <a href="backups.php" class="active">Database Backups</a>
  </aside>

  <main class="main">
    <h1 class="page-title">Database Backups</h1>
    <p class="text-muted">
      Create and manage SQL backups of the PathFinderKSA database.
    </p>
    <?php if ($messages): ?>
      <div class="alert alert-success">
        <?php foreach ($messages as $m): ?>
          <div><?= htmlspecialchars($m); ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($errors): ?>
      <div class="alert alert-danger">
        <?php foreach ($errors as $e): ?>
          <div><?= htmlspecialchars($e); ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <section class="panel">
      <div class="panel-header">
        <h2>Create Backup</h2>
      </div>
      <form method="post" action="backups.php">
        <input type="hidden" name="action" value="create_backup">
        <p class="text-muted">
          This will run <code>mysqldump</code> and create a <code>.sql</code> file in the <strong>backups/</strong> folder.
        </p>
        <button type="submit" class="btn btn-primary">Create Backup Now</button>
      </form>
    </section>

    <section class="panel">
      <div class="panel-header">
        <h2>Existing Backups</h2>
      </div>
      <table class="table">
        <thead>
          <tr>
            <th>File Name</th>
            <th>Size</th>
            <th>Created at</th>
            <th style="width:180px;">Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php if ($backups): ?>
          <?php foreach ($backups as $b): ?>
            <tr>
              <td><?= htmlspecialchars($b['name']); ?></td>
              <td><?= formatBytes($b['size']); ?></td>
              <td><?= date('Y-m-d H:i:s', $b['time']); ?></td>
              <td>
                <a href="backups.php?download=<?= urlencode($b['name']); ?>"
                   class="btn btn-sm btn-outline-primary">
                  Download
                </a>
                <a href="backups.php?delete=<?= urlencode($b['name']); ?>"
                   class="btn btn-sm btn-outline-danger"
                   onclick="return confirm('Delete this backup file?');">
                  Delete
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="4" class="text-muted">No backups found yet.</td>
          </tr>
        <?php endif; ?>
        </tbody>
      </table>
    </section>

  </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

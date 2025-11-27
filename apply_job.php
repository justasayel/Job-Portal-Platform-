<?php
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'applicant') {
    header('Location: /pathfinderksa/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $job_id = (int)($_POST['job_id'] ?? 0);

    if ($job_id) {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM applications
            WHERE job_id = :j AND applicant_id = :a
        ");
        $stmt->execute([
            'j' => $job_id,
            'a' => $_SESSION['user_id']
        ]);

        if (!$stmt->fetchColumn()) {
            $ins = $pdo->prepare("
                INSERT INTO applications (job_id, applicant_id, status)
                VALUES (:j, :a, 'submitted')
            ");
            $ins->execute([
                'j' => $job_id,
                'a' => $_SESSION['user_id']
            ]);
        }
    }
}

header('Location: /pathfinderksa/applicant/dashboard.php');
exit;

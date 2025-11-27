<?php
require_once __DIR__ . '/config/db.php';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar_public.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if (!$email || !$pass) {
        $error = 'Please fill in all fields.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if ($user && (hash('sha256',$pass) === $user['password'] || password_verify($pass,$user['password']))) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role'];

            if ($user['role'] === 'admin')      header('Location: /pathfinderksa/admin/dashboard.php');
            elseif ($user['role'] === 'employer') header('Location: /pathfinderksa/employer/dashboard.php');
            else                                 header('Location: /pathfinderksa/applicant/dashboard.php');
            exit;
        } else {
            $error = 'Invalid credentials.';
        }
    }
}
?>
<div class="container">
  <div class="card" style="max-width:420px;margin:40px auto;">
    <h2 class="section-title">Login</h2>
    <?php if ($error): ?>
      <p class="text-muted" style="color:#fecaca;"><?= htmlspecialchars($error); ?></p>
    <?php endif; ?>
    <form method="post">
      <div class="form-group">
        <label>Email</label>
        <input class="form-control" type="email" name="email" required>
      </div>
      <div class="form-group">
        <label>Password</label>
        <input class="form-control" type="password" name="password" required>
      </div>
      <button type="submit" class="btn-primary" style="margin-top:10px;">Login</button>
    </form>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>

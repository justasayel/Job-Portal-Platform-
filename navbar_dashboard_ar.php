<header class="topbar">
  <div class="topbar-inner">
    <a href="/pathfinderksa/index_ar.php" class="brand">
      <img src="/pathfinderksa/assets/img/logo-pathfinder.png" alt="PathFinderKSA Logo" class="brand-logo">
      <span class="brand-text">PathFinder KSA</span>
    </a>
    <nav class="topnav">
      <span class="topnav-user">
        <?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?>
      </span>
      <a href="/pathfinderksa/logout.php">تسجيل الخروج</a>
    </nav>
  </div>
</header>

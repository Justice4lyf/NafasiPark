<?php
require_once __DIR__ . '/functions.php';
$page = $page ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($title) ? e($title) . ' · ' : '' ?><?= APP_NAME ?></title>
<link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/css/darkmode.css">
<link rel="icon" href="<?= BASE_URL ?>/assets/images/logo.png">
<script>
  // Apply saved theme before paint to avoid flash
  (function () {
    if (localStorage.getItem('np-theme') === 'dark') {
      document.documentElement.classList.add('dark-mode');
    }
  })();
</script>
</head>
<body class="public">
<header class="site-header">
  <div class="container header-inner">
    <a class="brand" href="<?= BASE_URL ?>/index.php">
      <img src="<?= BASE_URL ?>/assets/images/logo.png" alt="logo" class="brand-logo">
      <span class="brand-text">
        <strong>NafasiPark</strong>
        <small>Smart Parking. Better Cities.</small>
      </span>
    </a>

    <nav class="main-nav" id="mainNav">
      <a href="<?= BASE_URL ?>/index.php"    class="<?= $page==='home'?'active':'' ?>">Home</a>
      <a href="<?= BASE_URL ?>/stations.php" class="<?= $page==='stations'?'active':'' ?>">Stations</a>
      <a href="<?= BASE_URL ?>/services.php" class="<?= $page==='services'?'active':'' ?>">Services</a>
      <a href="<?= BASE_URL ?>/about.php"    class="<?= $page==='about'?'active':'' ?>">About</a>
      <a href="<?= BASE_URL ?>/contact.php"  class="<?= $page==='contact'?'active':'' ?>">Contact</a>
    </nav>

    <div class="header-actions">
      <button class="theme-toggle" id="themeToggle" title="Toggle light / dark mode" aria-label="Toggle theme">
        <span class="t-sun">☀</span><span class="t-moon">☾</span>
      </button>
      <?php if (is_logged_in()): ?>
        <a class="btn btn-ghost" href="<?= BASE_URL ?>/<?= is_admin()?'admin_dashboard.php':'user_dashboard.php' ?>">Dashboard</a>
        <a class="btn btn-primary" href="<?= BASE_URL ?>/logout.php">Logout</a>
      <?php else: ?>
        <a class="btn btn-ghost" href="<?= BASE_URL ?>/login.php">Login</a>
        <a class="btn btn-primary" href="<?= BASE_URL ?>/register.php">Sign Up</a>
      <?php endif; ?>
      <button class="nav-burger" id="navBurger" aria-label="Menu">☰</button>
    </div>
  </div>
</header>

<?php if ($flash = get_flash()): ?>
  <div class="container"><div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div></div>
<?php endif; ?>

<?php
require_once __DIR__ . '/php/functions.php';
$title = 'Login';

if (is_logged_in()) {
    redirect(is_admin() ? 'admin_dashboard.php' : 'user_dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');     // email or phone
    $pass  = $_POST['password'] ?? '';

    $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE email = ? OR phone = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'ss', $login, $login);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($user && password_verify($pass, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role']    = $user['role'];
        $_SESSION['name']    = $user['full_name'];
        redirect($user['role'] === 'admin' ? 'admin_dashboard.php' : 'user_dashboard.php');
    } else {
        $error = 'Invalid email/phone or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login · NafasiPark</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/css/darkmode.css">
<script>(function(){if(localStorage.getItem('np-theme')==='dark')document.documentElement.classList.add('dark-mode');})();</script>
</head>
<body>
<div class="auth-wrap">
  <div class="auth-art">
    <a class="brand" href="<?= BASE_URL ?>/index.php" style="margin-bottom:30px;">
      <img src="<?= BASE_URL ?>/assets/images/logo.png" class="brand-logo" alt="">
      <span class="brand-text"><strong style="color:#fff;">NafasiPark</strong><small style="color:#cdd7e6;">Smart Parking. Better Cities.</small></span>
    </a>
    <h2>Welcome Back!</h2>
    <p>Login to start a parking session, track your time and pay a fair rate.
       Smart parking. Less traffic. Cleaner cities.</p>
  </div>

  <div class="auth-form-side">
    <div class="auth-card card">
      <div class="brand" style="justify-content:center;">
        <img src="<?= BASE_URL ?>/assets/images/logo.png" class="brand-logo" alt="">
        <span class="brand-text"><strong>NafasiPark</strong></span>
      </div>
      <h3 class="center">Login to your account</h3>
      <?php if ($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>
      <form method="post">
        <div class="form-group">
          <label>Email or Phone</label>
          <input class="input" type="text" name="login" placeholder="Enter your email or phone" required>
        </div>
        <div class="form-group">
          <label>Password</label>
          <input class="input" type="password" name="password" placeholder="Enter your password" required>
        </div>
        <button class="btn btn-primary btn-block">Login</button>
      </form>
      <p class="center muted" style="margin-top:16px;">Don't have an account?
         <a href="<?= BASE_URL ?>/register.php" style="color:var(--pink);font-weight:600;">Sign Up</a></p>
      <div class="card" style="background:var(--card-2);margin-top:16px;font-size:13px;">
        <strong>Demo accounts</strong><br>
        Admin: <code>admin@nafasipark.com</code> / <code>admin123</code><br>
        User: <code>pascal@nafasipark.com</code> / <code>user123</code>
      </div>
    </div>
  </div>
</div>
<script src="<?= BASE_URL ?>/js/main.js"></script>
</body>
</html>

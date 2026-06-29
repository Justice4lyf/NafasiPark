<?php
require_once __DIR__ . '/php/functions.php';
$title = 'Sign Up';

if (is_logged_in()) {
    redirect(is_admin() ? 'admin_dashboard.php' : 'user_dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';

    if (!$name || !$email || !$pass) {
        $error = 'Please fill in all required fields.';
    } elseif ($pass !== $pass2) {
        $error = 'Passwords do not match.';
    } elseif (strlen($pass) < 5) {
        $error = 'Password must be at least 5 characters.';
    } else {
        $check = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($check, 's', $email);
        mysqli_stmt_execute($check);
        if (mysqli_fetch_assoc(mysqli_stmt_get_result($check))) {
            $error = 'An account with that email already exists.';
        } else {
            $hash = password_hash($pass, PASSWORD_BCRYPT);
            $stmt = mysqli_prepare($conn, "INSERT INTO users (full_name, email, phone, password, role) VALUES (?,?,?,?,'user')");
            mysqli_stmt_bind_param($stmt, 'ssss', $name, $email, $phone, $hash);
            mysqli_stmt_execute($stmt);
            $_SESSION['user_id'] = mysqli_insert_id($conn);
            $_SESSION['role'] = 'user';
            $_SESSION['name'] = $name;
            set_flash('Welcome to NafasiPark, ' . $name . '!');
            redirect('user_dashboard.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sign Up · NafasiPark</title>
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
    <h2>Join NafasiPark</h2>
    <p>Create your account and start parking smarter today. Safe, secure and fair.</p>
  </div>

  <div class="auth-form-side">
    <div class="auth-card card">
      <h3 class="center">Create your account</h3>
      <?php if ($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>
      <form method="post">
        <div class="form-group"><label>Full Name *</label><input class="input" type="text" name="full_name" required></div>
        <div class="form-group"><label>Email *</label><input class="input" type="email" name="email" required></div>
        <div class="form-group"><label>Phone</label><input class="input" type="text" name="phone"></div>
        <div class="form-group"><label>Password *</label><input class="input" type="password" name="password" required></div>
        <div class="form-group"><label>Confirm Password *</label><input class="input" type="password" name="password2" required></div>
        <button class="btn btn-primary btn-block">Sign Up</button>
      </form>
      <p class="center muted" style="margin-top:16px;">Already have an account?
         <a href="<?= BASE_URL ?>/login.php" style="color:var(--pink);font-weight:600;">Login</a></p>
    </div>
  </div>
</div>
<script src="<?= BASE_URL ?>/js/main.js"></script>
</body>
</html>

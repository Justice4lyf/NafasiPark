<?php
require_once __DIR__ . '/php/functions.php';
$page = 'contact';
$title = 'Contact Us';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $message = trim($_POST['message'] ?? '');
    if ($name && $message) {
        $stmt = mysqli_prepare($conn, "INSERT INTO contact_messages (name, email, message) VALUES (?,?,?)");
        mysqli_stmt_bind_param($stmt, 'sss', $name, $email, $message);
        mysqli_stmt_execute($stmt);
        set_flash('Thanks ' . $name . ', your message has been received!');
        redirect('contact.php');
    } else {
        set_flash('Please fill in your name and message.', 'error');
    }
}
require __DIR__ . '/php/header.php';
?>

<section class="page-banner" style="--banner-img:url('<?= BASE_URL ?>/assets/images/contact-bg.png');">
  <div class="container"><h1>Contact Us</h1><p>We would love to hear from you.</p></div>
</section>

<section class="section">
  <div class="container grid grid-2">
    <div class="card">
      <h3>Get in touch</h3>
      <div class="kv"><span class="k">📞 Phone</span><span>+255 700 000 000</span></div>
      <div class="kv"><span class="k">✉ Email</span><span>info@nafasipark.com</span></div>
      <div class="kv"><span class="k">📍 Address</span><span>Mwenge, Dar es Salaam, Tanzania</span></div>
      <div class="kv"><span class="k">🕐 Hours</span><span>24/7 (most stations)</span></div>
      <img class="map-embed" style="margin-top:18px;min-height:220px;" src="<?= BASE_URL ?>/assets/images/map.png" alt="Map">
    </div>

    <div class="card">
      <h3>Send a message</h3>
      <form method="post">
        <div class="form-group">
          <label>Name</label>
          <input class="input" type="text" name="name" required>
        </div>
        <div class="form-group">
          <label>Email (optional)</label>
          <input class="input" type="email" name="email">
        </div>
        <div class="form-group">
          <label>Message</label>
          <textarea class="input" name="message" required></textarea>
        </div>
        <button class="btn btn-primary btn-block">Send Message</button>
      </form>
    </div>
  </div>
</section>

<?php require __DIR__ . '/php/footer.php'; ?>

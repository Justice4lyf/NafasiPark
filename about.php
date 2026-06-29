<?php
require_once __DIR__ . '/php/functions.php';
$page = 'about';
$title = 'About Us';
require __DIR__ . '/php/header.php';
?>

<section class="page-banner" style="--banner-img:url('<?= BASE_URL ?>/assets/images/dashboard-bg.png');">
  <div class="container"><h1>About NafasiPark</h1><p>Organized parking for cleaner, less congested cities.</p></div>
</section>

<section class="section">
  <div class="container grid grid-2">
    <div class="card">
      <h3>Our Mission</h3>
      <p class="muted">To reduce traffic and roadside congestion through organized, well-managed
         parking stations. By giving every car a proper place to park, we keep streets clear,
         cities cleaner, and journeys faster.</p>
    </div>
    <div class="card">
      <h3>How It Works</h3>
      <ol class="muted" style="padding-left:18px;line-height:2;">
        <li><strong>Park</strong> — drive into the nearest station and start a session.</li>
        <li><strong>Track</strong> — the system records your start time automatically.</li>
        <li><strong>Pay fair</strong> — when you leave, you pay a fair rate based on duration.</li>
      </ol>
    </div>
  </div>

  <div class="container">
    <div class="section-head" style="margin-top:50px;"><span class="eyebrow">Damage Policy</span><h2>Company Damage Policy</h2></div>
    <div class="policy-banner">
      <div class="p-icon">📜</div>
      <div>
        <p class="muted" style="margin:0;">NafasiPark is fully responsible for any vehicle damage caused by our station
           infrastructure or staff. Claims are honored subject to our terms &amp; conditions and
           with reasonable proof of the incident. Our trained guards and CCTV coverage help us
           verify and resolve every claim fairly.</p>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/php/footer.php'; ?>

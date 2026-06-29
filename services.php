<?php
require_once __DIR__ . '/php/functions.php';
$page = 'services';
$title = 'Services';
require __DIR__ . '/php/header.php';
?>

<section class="page-banner" style="--banner-img:url('<?= BASE_URL ?>/assets/images/services-bg.png');">
  <div class="container"><h1>Services Offered</h1><p>Everything you need for safe, fair and clean parking.</p></div>
</section>

<section class="section">
  <div class="container">
    <div class="grid grid-2">
      <div class="card">
        <div class="feature-icon">🅿️</div>
        <h3>Standard Parking</h3>
        <p class="muted">Pay by duration. Short stays at the normal rate, long stays at a
           discounted rate, with a fair maximum daily cap so you are never overcharged.</p>
      </div>
      <div class="card">
        <div class="feature-icon">🚿</div>
        <h3>Premium Car Cleaning</h3>
        <p class="muted">Book a professional car wash &amp; cleaning at your station while you
           are parked. Fixed premium fee of <?= tzs(CLEANING_FEE) ?>.</p>
      </div>
      <div class="card">
        <div class="feature-icon">👮</div>
        <h3>Security Monitoring</h3>
        <p class="muted">Trained guards and CCTV cameras at every station — included free with
           every parking session.</p>
      </div>
      <div class="card">
        <div class="feature-icon">🌙</div>
        <h3>24/7 Access</h3>
        <p class="muted">Most of our stations are open day and night so you can park and leave
           whenever you need to (availability depends on station).</p>
      </div>
    </div>

    <!-- Pricing -->
    <div class="section-head" style="margin-top:60px;"><span class="eyebrow">Pricing</span><h2>Simple, fair pricing</h2></div>
    <div class="grid grid-3">
      <div class="card center"><h3><?= tzs(RATE_SHORT) ?>/hr</h3><p class="muted">Short stay (≤ 2 hours)</p></div>
      <div class="card center"><h3><?= tzs(RATE_LONG) ?>/hr</h3><p class="muted">Long stay (&gt; 4 hours, discounted)</p></div>
      <div class="card center"><h3><?= tzs(DAILY_CAP) ?></h3><p class="muted">Maximum daily cap</p></div>
    </div>

    <!-- Security & protection -->
    <div class="section-head" style="margin-top:60px;"><span class="eyebrow">Security &amp; Protection</span><h2>Your vehicle is protected</h2></div>
    <div class="policy-banner">
      <div class="p-icon">🛡️</div>
      <div>
        <p class="muted" style="margin:0;">All stations have trained guards and CCTV cameras monitoring around the clock.
           <strong>NafasiPark takes responsibility for vehicle damage caused by station
           infrastructure or staff</strong> (subject to terms &amp; conditions, proof required).</p>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/php/footer.php'; ?>

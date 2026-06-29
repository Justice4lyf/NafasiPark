<?php
require_once __DIR__ . '/php/functions.php';
$page = 'home';
$title = 'Smart Parking';

// pull a few stations + latest news for the homepage
$stations = mysqli_query($conn, "SELECT * FROM stations ORDER BY available_slots DESC LIMIT 4");
$news = mysqli_query($conn, "SELECT * FROM news ORDER BY created_at DESC LIMIT 3");
require __DIR__ . '/php/header.php';
?>

<section class="hero">
  <div class="container hero-inner">
    <h1>Smart parking.<br><span class="accent">Less traffic.</span><br>Cleaner cities.</h1>
    <p>NafasiPark provides safe, secure and convenient parking stations across
       the city. Park smart, pay fair.</p>
    <div class="hero-actions">
      <a href="<?= BASE_URL ?>/stations.php" class="btn btn-primary">Find Nearest Station</a>
      <a href="<?= BASE_URL ?>/services.php" class="btn btn-ghost">View Services</a>
    </div>
  </div>
</section>

<!-- Feature cards -->
<section class="section">
  <div class="container">
    <div class="grid grid-4">
      <div class="feature-card">
        <div class="feature-icon">🛡</div>
        <h3>Safe &amp; Secure</h3>
        <p>24/7 security with trained guards and CCTV cameras.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon">🕐</div>
        <h3>24/7 Access</h3>
        <p>Most stations are open day and night.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon">💲</div>
        <h3>Fair Pricing</h3>
        <p>Pay by duration with transparent, capped rates.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon">🚗</div>
        <h3>Premium Cleaning</h3>
        <p>Get your car cleaned at affordable rates.</p>
      </div>
    </div>
  </div>
</section>

<!-- Parking stations background -->
<section class="section" style="background:var(--bg-2);border-top:1px solid var(--border);border-bottom:1px solid var(--border);">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow">Our Stations</span>
      <h2>Local parking stations across the city</h2>
      <p>We provide multiple local parking stations across the city to reduce
         roadside parking and traffic jams.</p>
    </div>
    <div class="station-list">
      <?php while ($s = mysqli_fetch_assoc($stations)):
        $low = $s['available_slots'] <= 12; ?>
        <div class="station-row">
          <img class="station-thumb" src="<?= BASE_URL ?>/assets/images/station.png" alt="">
          <div>
            <div class="station-name"><?= e($s['name']) ?></div>
            <div class="station-meta">📍 <?= e($s['location']) ?> · <?= e($s['distance_text']) ?></div>
          </div>
          <div class="station-stats">
            <span class="slot-pill <?= $low?'low':'' ?>"><?= (int)$s['available_slots'] ?>/<?= (int)$s['total_slots'] ?> available</span>
            <div class="rate-text"><?= tzs($s['hourly_rate']) ?> / hour</div>
          </div>
        </div>
      <?php endwhile; ?>
    </div>
    <div class="center" style="margin-top:24px;">
      <a href="<?= BASE_URL ?>/stations.php" class="btn btn-ghost">View all stations</a>
    </div>
  </div>
</section>

<!-- Damage policy -->
<section class="section">
  <div class="container">
    <div class="policy-banner">
      <div class="p-icon">🛡️</div>
      <div>
        <h3 style="margin:0 0 4px;">Vehicle Safety Guaranteed</h3>
        <p class="muted" style="margin:0;">NafasiPark takes responsibility for any damage caused by our
           station infrastructure or staff (subject to terms &amp; conditions, proof required).</p>
      </div>
      <a href="<?= BASE_URL ?>/about.php" class="btn btn-primary" style="margin-left:auto;">Read Policy</a>
    </div>
  </div>
</section>

<!-- Latest news -->
<section class="section" style="background:var(--bg-2);border-top:1px solid var(--border);">
  <div class="container">
    <div class="section-head"><span class="eyebrow">News</span><h2>Recent News &amp; Updates</h2></div>
    <div class="grid grid-3">
      <?php while ($n = mysqli_fetch_assoc($news)): ?>
        <div class="card">
          <h3><?= e($n['title']) ?></h3>
          <p class="muted"><?= e($n['body']) ?></p>
          <small class="muted"><?= date('M d, Y', strtotime($n['created_at'])) ?></small>
        </div>
      <?php endwhile; ?>
    </div>
  </div>
</section>

<?php require __DIR__ . '/php/footer.php'; ?>

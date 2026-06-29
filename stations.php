<?php
require_once __DIR__ . '/php/functions.php';
$page = 'stations';
$title = 'Find Nearest Station';

$search = trim($_GET['q'] ?? '');
$sql = "SELECT * FROM stations";
if ($search !== '') {
    $safe = mysqli_real_escape_string($conn, $search);
    $sql .= " WHERE name LIKE '%$safe%' OR location LIKE '%$safe%'";
}
$sql .= " ORDER BY name ASC";
$stations = mysqli_query($conn, $sql);
require __DIR__ . '/php/header.php';
?>

<section class="page-banner" style="--banner-img:url('<?= BASE_URL ?>/assets/images/services-bg.png');">
  <div class="container">
    <h1>Find Nearest Station</h1>
    <p>Choose a parking station near you. Distances are estimates.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <form class="inline-form" method="get" style="margin-bottom:24px;max-width:520px;">
      <div class="form-group">
        <input class="input" type="text" name="q" value="<?= e($search) ?>" placeholder="Search station or location...">
      </div>
      <button class="btn btn-primary">Search</button>
    </form>

    <div class="station-list">
      <?php if (mysqli_num_rows($stations) === 0): ?>
        <p class="muted">No stations found.</p>
      <?php endif; ?>
      <?php while ($s = mysqli_fetch_assoc($stations)):
        $low = $s['available_slots'] <= 12; ?>
        <div class="station-row">
          <img class="station-thumb" src="<?= BASE_URL ?>/assets/images/station.png" alt="">
          <div>
            <div class="station-name"><?= e($s['name']) ?>
              <?php if ($s['is_open_24h']): ?><span class="badge badge-completed" style="margin-left:6px;">24/7</span><?php endif; ?>
            </div>
            <div class="station-meta">📍 <?= e($s['location']) ?> · <?= e($s['distance_text']) ?></div>
            <div class="station-meta">Total slots: <?= (int)$s['total_slots'] ?></div>
          </div>
          <div class="station-stats">
            <span class="slot-pill <?= $low?'low':'' ?>"><?= (int)$s['available_slots'] ?>/<?= (int)$s['total_slots'] ?> available</span>
            <div class="rate-text"><?= tzs($s['hourly_rate']) ?> / hour</div>
            <a class="btn btn-primary btn-sm" style="margin-top:8px;" href="<?= BASE_URL ?>/<?= is_logged_in()?'user_dashboard.php?view=park&station='.$s['id']:'login.php' ?>">Park Now</a>
          </div>
        </div>
      <?php endwhile; ?>
    </div>

    <!-- Location map system -->
    <div class="section-head" style="margin-top:60px;"><span class="eyebrow">Location Map</span><h2>Where to find us</h2></div>
    <img class="map-embed" src="<?= BASE_URL ?>/assets/images/map.png" alt="Map of station locations">
    <div class="address-list">
      <?php
      $all = mysqli_query($conn, "SELECT name, location FROM stations ORDER BY name");
      while ($a = mysqli_fetch_assoc($all)): ?>
        <div class="addr">📍 <strong><?= e($a['name']) ?></strong> — <?= e($a['location']) ?></div>
      <?php endwhile; ?>
    </div>
  </div>
</section>

<?php require __DIR__ . '/php/footer.php'; ?>

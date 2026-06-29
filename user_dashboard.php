<?php
require_once __DIR__ . '/php/functions.php';
require_login();
if (is_admin()) redirect('admin_dashboard.php');

$user = current_user($conn);
$uid  = (int)$user['id'];
$view = $_GET['view'] ?? 'dashboard';

/* ============================================================
   ACTION HANDLERS
   ============================================================ */
$action = $_POST['action'] ?? ($_GET['action'] ?? '');

// --- Start parking session ---
if ($action === 'park' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $sid = (int)($_POST['station_id'] ?? 0);
    // block if user already has an active session
    $hasActive = scalar($conn, "SELECT COUNT(*) FROM sessions WHERE user_id=$uid AND status='active'");
    $st = mysqli_query($conn, "SELECT * FROM stations WHERE id=$sid");
    $station = mysqli_fetch_assoc($st);
    if ($hasActive > 0) {
        set_flash('You already have an active session. End it before starting a new one.', 'error');
    } elseif (!$station) {
        set_flash('Please choose a valid station.', 'error');
    } elseif ($station['available_slots'] < 1) {
        set_flash('Sorry, that station is full.', 'error');
    } else {
        $slot = chr(65 + rand(0, 5)) . str_pad(rand(1, 40), 2, '0', STR_PAD_LEFT);
        $now  = date('Y-m-d H:i:s');
        $stmt = mysqli_prepare($conn, "INSERT INTO sessions (user_id, station_id, slot_code, start_time, status) VALUES (?,?,?,?, 'active')");
        mysqli_stmt_bind_param($stmt, 'iiss', $uid, $sid, $slot, $now);
        mysqli_stmt_execute($stmt);
        mysqli_query($conn, "UPDATE stations SET available_slots = GREATEST(available_slots-1,0) WHERE id=$sid");
        set_flash('Parking session started at ' . $station['name'] . ' (slot ' . $slot . ').');
    }
    redirect('user_dashboard.php?view=sessions');
}

// --- End / leave parking session ---
if ($action === 'end_session') {
    $sessId = (int)($_POST['session_id'] ?? $_GET['session_id'] ?? 0);
    $res = mysqli_query($conn, "SELECT s.*, st.hourly_rate, st.name AS station_name
                                FROM sessions s JOIN stations st ON st.id=s.station_id
                                WHERE s.id=$sessId AND s.user_id=$uid AND s.status='active'");
    $sess = mysqli_fetch_assoc($res);
    if ($sess) {
        $end = date('Y-m-d H:i:s');
        $charge = calculate_charge($sess['start_time'], $end, $sess['hourly_rate']);
        mysqli_query($conn, "UPDATE sessions SET end_time='$end', amount=$charge, status='completed' WHERE id=$sessId");
        mysqli_query($conn, "UPDATE stations SET available_slots = LEAST(available_slots+1, total_slots) WHERE id=" . (int)$sess['station_id']);
        // create a due payment with 14-day grace
        $due = date('Y-m-d', strtotime('+' . PAYMENT_GRACE_DAYS . ' days'));
        $note = 'Parking at ' . $sess['station_name'];
        $stmt = mysqli_prepare($conn, "INSERT INTO payments (user_id, session_id, amount, status, due_date, note) VALUES (?,?,?, 'due', ?, ?)");
        mysqli_stmt_bind_param($stmt, 'iiiss', $uid, $sessId, $charge, $due, $note);
        mysqli_stmt_execute($stmt);
        set_flash('Session ended. Duration ' . duration_text($sess['start_time'], $end) . ' — charge ' . tzs($charge) . '. Pay within ' . PAYMENT_GRACE_DAYS . ' days.');
    }
    redirect('user_dashboard.php?view=sessions');
}

// --- Pay a due payment (simulation) ---
if ($action === 'pay') {
    $pid = (int)($_POST['payment_id'] ?? $_GET['payment_id'] ?? 0);
    $now = date('Y-m-d H:i:s');
    mysqli_query($conn, "UPDATE payments SET status='paid', paid_at='$now' WHERE id=$pid AND user_id=$uid AND status='due'");
    set_flash('Payment successful! Thank you. (This is a demo — no real money charged.)');
    redirect('user_dashboard.php?view=payments');
}

// --- Request car cleaning ---
if ($action === 'cleaning' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $sid  = (int)($_POST['station_id'] ?? 0);
    $time = $_POST['preferred_time'] ?? '';
    $time = $time ? date('Y-m-d H:i:s', strtotime($time)) : date('Y-m-d H:i:s');
    if ($sid) {
        $fee = CLEANING_FEE;
        $stmt = mysqli_prepare($conn, "INSERT INTO cleaning_requests (user_id, station_id, preferred_time, fee) VALUES (?,?,?,?)");
        mysqli_stmt_bind_param($stmt, 'iisi', $uid, $sid, $time, $fee);
        mysqli_stmt_execute($stmt);
        // add cleaning fee as a due payment
        $due = date('Y-m-d', strtotime('+' . PAYMENT_GRACE_DAYS . ' days'));
        $stmt2 = mysqli_prepare($conn, "INSERT INTO payments (user_id, amount, status, due_date, note) VALUES (?,?, 'due', ?, 'Premium car cleaning')");
        mysqli_stmt_bind_param($stmt2, 'iis', $uid, $fee, $due);
        mysqli_stmt_execute($stmt2);
        set_flash('Cleaning requested (' . tzs($fee) . '). Our team will take care of it.');
    }
    redirect('user_dashboard.php?view=cleaning');
}

// --- Update profile / upload picture ---
if ($action === 'profile' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['full_name'] ?? $user['full_name']);
    $phone = trim($_POST['phone'] ?? $user['phone']);
    $img = handle_profile_upload('profile_image');
    if ($img) {
        $stmt = mysqli_prepare($conn, "UPDATE users SET full_name=?, phone=?, profile_image=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'sssi', $name, $phone, $img, $uid);
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE users SET full_name=?, phone=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'ssi', $name, $phone, $uid);
    }
    mysqli_stmt_execute($stmt);
    $_SESSION['name'] = $name;
    set_flash('Profile updated.');
    redirect('user_dashboard.php?view=profile');
}

/* ============================================================
   DATA FOR VIEWS
   ============================================================ */
$activeSess = mysqli_fetch_assoc(mysqli_query($conn,
  "SELECT s.*, st.name AS station_name, st.hourly_rate FROM sessions s
   JOIN stations st ON st.id=s.station_id
   WHERE s.user_id=$uid AND s.status='active' ORDER BY s.id DESC LIMIT 1"));

$stat_active   = scalar($conn, "SELECT COUNT(*) FROM sessions WHERE user_id=$uid AND status='active'");
$stat_total    = scalar($conn, "SELECT COUNT(*) FROM sessions WHERE user_id=$uid");
$stat_spent    = scalar($conn, "SELECT COALESCE(SUM(amount),0) FROM payments WHERE user_id=$uid AND status='paid'");
$stat_due      = scalar($conn, "SELECT COALESCE(SUM(amount),0) FROM payments WHERE user_id=$uid AND status='due'");

$avatar = profile_image_url($user['profile_image']);
$flash = get_flash();

function nav_item($key, $cur, $label, $icon, $base) {
    $a = $key === $cur ? 'active' : '';
    echo "<a class='$a' href='{$base}/user_dashboard.php?view=$key'><span class='ic'>$icon</span> $label</a>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard · NafasiPark</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/css/darkmode.css">
<script>(function(){if(localStorage.getItem('np-theme')==='dark')document.documentElement.classList.add('dark-mode');})();</script>
</head>
<body class="dash">
<div class="dash-shell">
  <!-- Sidebar -->
  <aside class="sidebar">
    <a class="brand" href="<?= BASE_URL ?>/index.php">
      <img src="<?= BASE_URL ?>/assets/images/logo.png" class="brand-logo" alt="">
      <span class="brand-text"><strong>NafasiPark</strong></span>
    </a>
    <nav class="side-nav">
      <?php
      nav_item('dashboard','park'===$view?'':$view,'Dashboard','🏠',BASE_URL);
      nav_item('park',$view,'Park Now','🅿️',BASE_URL);
      nav_item('sessions',$view,'My Sessions','🕐',BASE_URL);
      nav_item('cleaning',$view,'Cleaning Service','🚿',BASE_URL);
      nav_item('payments',$view,'Payments','💳',BASE_URL);
      nav_item('news',$view,'News & Updates','📰',BASE_URL);
      nav_item('profile',$view,'Profile','👤',BASE_URL);
      ?>
    </nav>
    <div class="side-foot side-nav">
      <a href="<?= BASE_URL ?>/logout.php"><span class="ic">↩</span> Logout</a>
    </div>
  </aside>

  <!-- Main -->
  <main class="dash-main">
    <div class="topbar">
      <button class="theme-toggle" id="themeToggle" title="Toggle theme"><span class="t-sun">☀</span><span class="t-moon">☾</span></button>
      <h1><?= ucfirst($view === 'dashboard' ? 'Dashboard' : str_replace('_',' ',$view)) ?></h1>
      <div class="spacer"></div>
      <div class="user-chip">
        <img src="<?= e($avatar) ?>" alt="">
        <span><?= e($user['full_name']) ?></span>
      </div>
    </div>

    <div class="dash-content">
      <?php if ($flash): ?><div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div><?php endif; ?>

      <?php /* ===================== DASHBOARD ===================== */
      if ($view === 'dashboard'): ?>
        <h2>Welcome back, <?= e(explode(' ', $user['full_name'])[0]) ?>! 👋</h2>
        <p class="muted">Here's what's happening with your parking.</p>

        <div class="stat-grid">
          <div class="stat-card"><div class="label">Active Session</div><div class="value pink"><?= (int)$stat_active ?></div><div class="sub">running now</div></div>
          <div class="stat-card"><div class="label">Total Sessions</div><div class="value"><?= (int)$stat_total ?></div><div class="sub">all time</div></div>
          <div class="stat-card"><div class="label">Total Spent</div><div class="value"><?= tzs($stat_spent) ?></div><div class="sub">paid</div></div>
          <div class="stat-card"><div class="label">Amount Due</div><div class="value" style="color:var(--amber)"><?= tzs($stat_due) ?></div><div class="sub">outstanding</div></div>
        </div>

        <div class="dash-grid">
          <div class="card">
            <div class="section-title"><h2>Active Parking Session</h2></div>
            <?php if ($activeSess):
              $charge = calculate_charge($activeSess['start_time'], time(), $activeSess['hourly_rate']); ?>
              <div class="kv"><span class="k">Station</span><strong><?= e($activeSess['station_name']) ?></strong></div>
              <div class="kv"><span class="k">Slot</span><strong><?= e($activeSess['slot_code']) ?></strong></div>
              <div class="kv"><span class="k">Start Time</span><span><?= date('M d, Y · H:i', strtotime($activeSess['start_time'])) ?></span></div>
              <div class="kv"><span class="k">Duration</span><span><?= duration_text($activeSess['start_time'], time()) ?></span></div>
              <div class="kv"><span class="k">Live Charge</span><strong style="color:var(--pink)"><?= tzs($charge) ?></strong></div>
              <form method="post" style="margin-top:14px;">
                <input type="hidden" name="action" value="end_session">
                <input type="hidden" name="session_id" value="<?= (int)$activeSess['id'] ?>">
                <button class="btn btn-primary" data-confirm="End this parking session now?">End Session</button>
              </form>
            <?php else: ?>
              <p class="muted">No active session. Head to <a href="?view=park" style="color:var(--pink)">Park Now</a> to start one.</p>
            <?php endif; ?>
          </div>

          <div class="card">
            <div class="section-title"><h2>News &amp; Updates</h2><a href="?view=news" class="muted">View all</a></div>
            <?php $news = mysqli_query($conn, "SELECT * FROM news ORDER BY created_at DESC LIMIT 4");
            while ($n = mysqli_fetch_assoc($news)): ?>
              <div class="news-item"><h4><?= e($n['title']) ?></h4>
                <div class="date"><?= date('M d, Y', strtotime($n['created_at'])) ?></div></div>
            <?php endwhile; ?>
          </div>
        </div>

      <?php /* ===================== PARK NOW ===================== */
      elseif ($view === 'park'): ?>
        <div class="card">
          <h2>Start a Parking Session</h2>
          <p class="muted">Select a station and click Park Now. Your start time is recorded automatically.</p>
          <?php if ($activeSess): ?>
            <div class="flash flash-info">You have an active session at <strong><?= e($activeSess['station_name']) ?></strong>. End it before starting a new one.</div>
          <?php else: ?>
            <form method="post">
              <input type="hidden" name="action" value="park">
              <div class="form-group">
                <label>Choose station</label>
                <select class="input" name="station_id" required>
                  <option value="">-- select a station --</option>
                  <?php $opts = mysqli_query($conn, "SELECT * FROM stations ORDER BY name");
                  $pre = (int)($_GET['station'] ?? 0);
                  while ($o = mysqli_fetch_assoc($opts)): ?>
                    <option value="<?= (int)$o['id'] ?>" <?= $pre===(int)$o['id']?'selected':'' ?> <?= $o['available_slots']<1?'disabled':'' ?>>
                      <?= e($o['name']) ?> — <?= (int)$o['available_slots'] ?>/<?= (int)$o['total_slots'] ?> free · <?= tzs($o['hourly_rate']) ?>/hr<?= $o['available_slots']<1?' (FULL)':'' ?>
                    </option>
                  <?php endwhile; ?>
                </select>
              </div>
              <button class="btn btn-primary">🅿️ Park Now</button>
            </form>
          <?php endif; ?>
        </div>

        <div class="card" style="margin-top:22px;">
          <h3>Available Stations</h3>
          <div class="station-list">
            <?php $sts = mysqli_query($conn, "SELECT * FROM stations ORDER BY available_slots DESC");
            while ($s = mysqli_fetch_assoc($sts)): $low=$s['available_slots']<=12; ?>
              <div class="station-row">
                <img class="station-thumb" src="<?= BASE_URL ?>/assets/images/station.png" alt="">
                <div><div class="station-name"><?= e($s['name']) ?></div>
                  <div class="station-meta">📍 <?= e($s['location']) ?> · <?= e($s['distance_text']) ?></div></div>
                <div class="station-stats"><span class="slot-pill <?= $low?'low':'' ?>"><?= (int)$s['available_slots'] ?>/<?= (int)$s['total_slots'] ?></span>
                  <div class="rate-text"><?= tzs($s['hourly_rate']) ?> / hour</div></div>
              </div>
            <?php endwhile; ?>
          </div>
        </div>

      <?php /* ===================== MY SESSIONS ===================== */
      elseif ($view === 'sessions'): ?>
        <div class="card">
          <div class="section-title"><h2>My Parking Sessions</h2></div>
          <div class="table-wrap">
            <table class="data">
              <thead><tr><th>Station</th><th>Slot</th><th>Start</th><th>End</th><th>Duration</th><th>Amount</th><th>Status</th><th></th></tr></thead>
              <tbody>
              <?php $rows = mysqli_query($conn, "SELECT s.*, st.name AS station_name FROM sessions s
                    JOIN stations st ON st.id=s.station_id WHERE s.user_id=$uid ORDER BY s.id DESC");
              if (mysqli_num_rows($rows)===0) echo "<tr><td colspan='8' class='muted'>No sessions yet.</td></tr>";
              while ($r = mysqli_fetch_assoc($rows)):
                $isActive = $r['status']==='active';
                $end = $isActive ? time() : $r['end_time'];
                $amt = $isActive ? calculate_charge($r['start_time'], time()) : $r['amount']; ?>
                <tr>
                  <td><?= e($r['station_name']) ?></td>
                  <td><?= e($r['slot_code']) ?></td>
                  <td><?= date('M d, H:i', strtotime($r['start_time'])) ?></td>
                  <td><?= $isActive ? '<span class="muted">—</span>' : date('M d, H:i', strtotime($r['end_time'])) ?></td>
                  <td><?= duration_text($r['start_time'], $end) ?></td>
                  <td><?= tzs($amt) ?></td>
                  <td><span class="badge badge-<?= e($r['status']) ?>"><?= ucfirst($r['status']) ?></span></td>
                  <td><?php if ($isActive): ?>
                    <a class="btn btn-primary btn-sm" data-confirm="End this session now?"
                       href="?action=end_session&session_id=<?= (int)$r['id'] ?>">End / Leave</a>
                  <?php endif; ?></td>
                </tr>
              <?php endwhile; ?>
              </tbody>
            </table>
          </div>
        </div>

      <?php /* ===================== CLEANING ===================== */
      elseif ($view === 'cleaning'): ?>
        <div class="dash-grid">
          <div class="card">
            <h2>Request Car Cleaning</h2>
            <p class="muted">Premium car cleaning at your station. Fixed fee: <strong><?= tzs(CLEANING_FEE) ?></strong>.</p>
            <form method="post">
              <input type="hidden" name="action" value="cleaning">
              <div class="form-group"><label>Station</label>
                <select class="input" name="station_id" required>
                  <option value="">-- select station --</option>
                  <?php $sts=mysqli_query($conn,"SELECT * FROM stations ORDER BY name");
                  while($o=mysqli_fetch_assoc($sts)): ?>
                    <option value="<?= (int)$o['id'] ?>"><?= e($o['name']) ?></option>
                  <?php endwhile; ?>
                </select></div>
              <div class="form-group"><label>Preferred time</label>
                <input class="input" type="datetime-local" name="preferred_time"></div>
              <button class="btn btn-primary">Book Cleaning (<?= tzs(CLEANING_FEE) ?>)</button>
            </form>
          </div>
          <div class="card">
            <h3>My Cleaning Requests</h3>
            <?php $cr = mysqli_query($conn, "SELECT c.*, st.name AS station_name FROM cleaning_requests c
                  JOIN stations st ON st.id=c.station_id WHERE c.user_id=$uid ORDER BY c.id DESC");
            if (mysqli_num_rows($cr)===0) echo "<p class='muted'>No requests yet.</p>";
            while ($c = mysqli_fetch_assoc($cr)): ?>
              <div class="news-item">
                <h4><?= e($c['station_name']) ?> <span class="badge badge-<?= e($c['status']) ?>" style="margin-left:6px;"><?= ucfirst(str_replace('_',' ',$c['status'])) ?></span></h4>
                <div class="date"><?= $c['preferred_time'] ? date('M d, Y · H:i', strtotime($c['preferred_time'])) : '—' ?> · <?= tzs($c['fee']) ?></div>
              </div>
            <?php endwhile; ?>
          </div>
        </div>

      <?php /* ===================== PAYMENTS ===================== */
      elseif ($view === 'payments'): ?>
        <div class="stat-grid" style="grid-template-columns:repeat(3,1fr);">
          <div class="stat-card"><div class="label">Total Paid</div><div class="value" style="color:var(--green)"><?= tzs($stat_spent) ?></div></div>
          <div class="stat-card"><div class="label">Total Due</div><div class="value" style="color:var(--amber)"><?= tzs($stat_due) ?></div></div>
          <div class="stat-card"><div class="label">Grace Period</div><div class="value"><?= PAYMENT_GRACE_DAYS ?> days</div><div class="sub">to settle</div></div>
        </div>
        <div class="card">
          <div class="section-title"><h2>Payments</h2></div>
          <div class="table-wrap">
            <table class="data">
              <thead><tr><th>Note</th><th>Amount</th><th>Due Date</th><th>Status</th><th></th></tr></thead>
              <tbody>
              <?php $pays = mysqli_query($conn, "SELECT * FROM payments WHERE user_id=$uid ORDER BY id DESC");
              if (mysqli_num_rows($pays)===0) echo "<tr><td colspan='5' class='muted'>No payments.</td></tr>";
              while ($p = mysqli_fetch_assoc($pays)): ?>
                <tr>
                  <td><?= e($p['note']) ?></td>
                  <td><?= tzs($p['amount']) ?></td>
                  <td><?= $p['due_date'] ? date('M d, Y', strtotime($p['due_date'])) : '—' ?></td>
                  <td><span class="badge badge-<?= e($p['status']) ?>"><?= ucfirst($p['status']) ?></span></td>
                  <td><?php if ($p['status']==='due'): ?>
                    <form method="post"><input type="hidden" name="action" value="pay">
                      <input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>">
                      <button class="btn btn-primary btn-sm">Pay</button></form>
                  <?php else: ?><span class="muted">Paid <?= $p['paid_at']?date('M d',strtotime($p['paid_at'])):'' ?></span><?php endif; ?></td>
                </tr>
              <?php endwhile; ?>
              </tbody>
            </table>
          </div>
        </div>

      <?php /* ===================== NEWS ===================== */
      elseif ($view === 'news'): ?>
        <div class="card">
          <h2>News &amp; Updates</h2>
          <?php $news = mysqli_query($conn, "SELECT * FROM news ORDER BY created_at DESC");
          while ($n = mysqli_fetch_assoc($news)): ?>
            <div class="news-item"><h4><?= e($n['title']) ?></h4>
              <p class="muted" style="margin:4px 0;"><?= e($n['body']) ?></p>
              <div class="date"><?= date('M d, Y', strtotime($n['created_at'])) ?></div></div>
          <?php endwhile; ?>
        </div>

      <?php /* ===================== PROFILE ===================== */
      elseif ($view === 'profile'): ?>
        <div class="dash-grid">
          <div class="card center">
            <img class="avatar-lg" src="<?= e($avatar) ?>" alt="">
            <h3 style="margin:14px 0 2px;"><?= e($user['full_name']) ?></h3>
            <p class="muted"><?= e($user['email']) ?></p>
            <p class="muted"><?= e($user['phone']) ?></p>
          </div>
          <div class="card">
            <h3>Edit Profile</h3>
            <form method="post" enctype="multipart/form-data">
              <input type="hidden" name="action" value="profile">
              <div class="form-group"><label>Full Name</label><input class="input" name="full_name" value="<?= e($user['full_name']) ?>"></div>
              <div class="form-group"><label>Phone</label><input class="input" name="phone" value="<?= e($user['phone']) ?>"></div>
              <div class="form-group"><label>Profile Picture</label><input class="input" type="file" name="profile_image" accept="image/*"></div>
              <button class="btn btn-primary">Save Changes</button>
            </form>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </main>
</div>
<script src="<?= BASE_URL ?>/js/main.js"></script>
</body>
</html>

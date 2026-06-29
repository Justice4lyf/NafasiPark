<?php
require_once __DIR__ . '/php/functions.php';
require_admin();

$user = current_user($conn);
$uid  = (int)$user['id'];
$view = $_GET['view'] ?? 'dashboard';
$action = $_POST['action'] ?? ($_GET['action'] ?? '');

/* ============================================================
   ACTION HANDLERS
   ============================================================ */

// --- Add / edit station ---
if ($action === 'save_station' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id    = (int)($_POST['id'] ?? 0);
    $name  = trim($_POST['name'] ?? '');
    $loc   = trim($_POST['location'] ?? '');
    $dist  = trim($_POST['distance_text'] ?? '');
    $total = (int)($_POST['total_slots'] ?? 40);
    $avail = (int)($_POST['available_slots'] ?? $total);
    $rate  = (int)($_POST['hourly_rate'] ?? RATE_SHORT);
    $h24   = isset($_POST['is_open_24h']) ? 1 : 0;
    if ($avail > $total) $avail = $total;

    if ($name && $loc) {
        if ($id > 0) {
            $stmt = mysqli_prepare($conn, "UPDATE stations SET name=?, location=?, distance_text=?, total_slots=?, available_slots=?, hourly_rate=?, is_open_24h=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, 'sssiiiii', $name, $loc, $dist, $total, $avail, $rate, $h24, $id);
            mysqli_stmt_execute($stmt);
            set_flash('Station updated.');
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO stations (name, location, distance_text, total_slots, available_slots, hourly_rate, is_open_24h) VALUES (?,?,?,?,?,?,?)");
            mysqli_stmt_bind_param($stmt, 'sssiiii', $name, $loc, $dist, $total, $avail, $rate, $h24);
            mysqli_stmt_execute($stmt);
            set_flash('Station added.');
        }
    } else {
        set_flash('Name and location are required.', 'error');
    }
    redirect('admin_dashboard.php?view=stations');
}

// --- Delete station ---
if ($action === 'delete_station') {
    $id = (int)($_GET['id'] ?? 0);
    mysqli_query($conn, "DELETE FROM stations WHERE id=$id");
    set_flash('Station removed.');
    redirect('admin_dashboard.php?view=stations');
}

// --- Post news ---
if ($action === 'post_news' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $t = trim($_POST['title'] ?? '');
    $b = trim($_POST['body'] ?? '');
    if ($t && $b) {
        $stmt = mysqli_prepare($conn, "INSERT INTO news (title, body) VALUES (?,?)");
        mysqli_stmt_bind_param($stmt, 'ss', $t, $b);
        mysqli_stmt_execute($stmt);
        set_flash('News posted.');
    }
    redirect('admin_dashboard.php?view=news');
}
if ($action === 'delete_news') {
    $id = (int)($_GET['id'] ?? 0);
    mysqli_query($conn, "DELETE FROM news WHERE id=$id");
    set_flash('News deleted.');
    redirect('admin_dashboard.php?view=news');
}

// --- Update cleaning request status ---
if ($action === 'cleaning_status') {
    $id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
    $status = $_POST['status'] ?? $_GET['status'] ?? 'pending';
    $allowed = ['pending','in_progress','completed','cancelled'];
    if (in_array($status, $allowed, true)) {
        $stmt = mysqli_prepare($conn, "UPDATE cleaning_requests SET status=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'si', $status, $id);
        mysqli_stmt_execute($stmt);
        set_flash('Cleaning request updated.');
    }
    redirect('admin_dashboard.php?view=cleaning');
}

// --- Mark a payment paid (admin) ---
if ($action === 'mark_paid') {
    $id = (int)($_GET['id'] ?? 0);
    $now = date('Y-m-d H:i:s');
    mysqli_query($conn, "UPDATE payments SET status='paid', paid_at='$now' WHERE id=$id");
    set_flash('Payment marked as paid.');
    redirect('admin_dashboard.php?view=payments');
}

// --- Profile update ---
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
    redirect('admin_dashboard.php?view=profile');
}

/* ============================================================
   STATS
   ============================================================ */
$s_stations = scalar($conn, "SELECT COUNT(*) FROM stations");
$s_users    = scalar($conn, "SELECT COUNT(*) FROM users WHERE role='user'");
$s_active   = scalar($conn, "SELECT COUNT(*) FROM sessions WHERE status='active'");
$s_revenue  = scalar($conn, "SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='paid'");

$avatar = profile_image_url($user['profile_image']);
$flash = get_flash();

// station being edited (if any)
$editStation = null;
if ($view === 'stations' && isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $editStation = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM stations WHERE id=$eid"));
}

function anav($key, $cur, $label, $icon, $base) {
    $a = $key === $cur ? 'active' : '';
    echo "<a class='$a' href='{$base}/admin_dashboard.php?view=$key'><span class='ic'>$icon</span> $label</a>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin · NafasiPark</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/css/darkmode.css">
<script>(function(){if(localStorage.getItem('np-theme')==='dark')document.documentElement.classList.add('dark-mode');})();</script>
</head>
<body class="dash">
<div class="dash-shell">
  <aside class="sidebar">
    <a class="brand" href="<?= BASE_URL ?>/index.php">
      <img src="<?= BASE_URL ?>/assets/images/logo.png" class="brand-logo" alt="">
      <span class="brand-text"><strong>NafasiPark</strong><small>Admin</small></span>
    </a>
    <nav class="side-nav">
      <?php
      anav('dashboard',$view,'Dashboard','📊',BASE_URL);
      anav('stations',$view,'Stations','🅿️',BASE_URL);
      anav('sessions',$view,'Active Sessions','🕐',BASE_URL);
      anav('users',$view,'Users','👥',BASE_URL);
      anav('payments',$view,'Payments','💳',BASE_URL);
      anav('cleaning',$view,'Cleaning Requests','🚿',BASE_URL);
      anav('news',$view,'News','📰',BASE_URL);
      anav('messages',$view,'Messages','✉️',BASE_URL);
      anav('profile',$view,'Profile','👤',BASE_URL);
      ?>
    </nav>
    <div class="side-foot side-nav"><a href="<?= BASE_URL ?>/logout.php"><span class="ic">↩</span> Logout</a></div>
  </aside>

  <main class="dash-main">
    <div class="topbar">
      <button class="theme-toggle" id="themeToggle" title="Toggle theme"><span class="t-sun">☀</span><span class="t-moon">☾</span></button>
      <h1>Admin Dashboard</h1>
      <div class="spacer"></div>
      <div class="user-chip"><img src="<?= e($avatar) ?>" alt=""><span><?= e($user['full_name']) ?></span></div>
    </div>

    <div class="dash-content">
      <?php if ($flash): ?><div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div><?php endif; ?>

      <?php /* ===================== DASHBOARD ===================== */
      if ($view === 'dashboard'): ?>
        <h2>Overview</h2>
        <div class="stat-grid">
          <div class="stat-card"><div class="label">Stations</div><div class="value pink"><?= (int)$s_stations ?></div></div>
          <div class="stat-card"><div class="label">Users</div><div class="value"><?= (int)$s_users ?></div></div>
          <div class="stat-card"><div class="label">Active Sessions</div><div class="value"><?= (int)$s_active ?></div></div>
          <div class="stat-card"><div class="label">Total Revenue</div><div class="value" style="color:var(--green)"><?= tzs($s_revenue) ?></div></div>
        </div>
        <div class="dash-grid">
          <div class="card">
            <div class="section-title"><h2>Top Stations (by usage)</h2></div>
            <?php $top = mysqli_query($conn, "SELECT st.name, COUNT(s.id) c FROM stations st
                  LEFT JOIN sessions s ON s.station_id=st.id GROUP BY st.id ORDER BY c DESC LIMIT 5");
            while ($t = mysqli_fetch_assoc($top)): ?>
              <div class="kv"><span class="k"><?= e($t['name']) ?></span><strong><?= (int)$t['c'] ?> sessions</strong></div>
            <?php endwhile; ?>
          </div>
          <div class="card">
            <div class="section-title"><h2>Recent Activity</h2></div>
            <?php $ra = mysqli_query($conn, "SELECT s.start_time, u.full_name, st.name AS station_name
                  FROM sessions s JOIN users u ON u.id=s.user_id JOIN stations st ON st.id=s.station_id
                  ORDER BY s.id DESC LIMIT 5");
            while ($r = mysqli_fetch_assoc($ra)): ?>
              <div class="news-item"><h4><?= e($r['full_name']) ?> · <?= e($r['station_name']) ?></h4>
                <div class="date"><?= date('M d, Y · H:i', strtotime($r['start_time'])) ?></div></div>
            <?php endwhile; ?>
          </div>
        </div>

      <?php /* ===================== STATIONS ===================== */
      elseif ($view === 'stations'): ?>
        <div class="dash-grid">
          <div class="card">
            <div class="section-title"><h2>All Stations</h2></div>
            <div class="table-wrap"><table class="data">
              <thead><tr><th>Name</th><th>Location</th><th>Slots</th><th>Rate</th><th>24/7</th><th></th></tr></thead>
              <tbody>
              <?php $sts = mysqli_query($conn, "SELECT * FROM stations ORDER BY name");
              while ($s = mysqli_fetch_assoc($sts)): ?>
                <tr>
                  <td><strong><?= e($s['name']) ?></strong><br><small class="muted"><?= e($s['distance_text']) ?></small></td>
                  <td><?= e($s['location']) ?></td>
                  <td><?= (int)$s['available_slots'] ?>/<?= (int)$s['total_slots'] ?></td>
                  <td><?= tzs($s['hourly_rate']) ?></td>
                  <td><?= $s['is_open_24h']?'✅':'—' ?></td>
                  <td style="white-space:nowrap;">
                    <a class="btn btn-ghost btn-sm" href="?view=stations&edit=<?= (int)$s['id'] ?>">Edit</a>
                    <a class="btn btn-danger btn-sm" data-confirm="Remove this station?" href="?action=delete_station&id=<?= (int)$s['id'] ?>">Remove</a>
                  </td>
                </tr>
              <?php endwhile; ?>
              </tbody>
            </table></div>
          </div>

          <div class="card">
            <h3><?= $editStation ? 'Edit Station' : 'Add Station' ?></h3>
            <form method="post">
              <input type="hidden" name="action" value="save_station">
              <input type="hidden" name="id" value="<?= $editStation?(int)$editStation['id']:0 ?>">
              <div class="form-group"><label>Name</label><input class="input" name="name" value="<?= e($editStation['name'] ?? '') ?>" required></div>
              <div class="form-group"><label>Location</label><input class="input" name="location" value="<?= e($editStation['location'] ?? '') ?>" required></div>
              <div class="form-group"><label>Distance estimate</label><input class="input" name="distance_text" placeholder="e.g. 1.2 km away" value="<?= e($editStation['distance_text'] ?? '') ?>"></div>
              <div class="inline-form">
                <div class="form-group"><label>Total slots</label><input class="input" type="number" name="total_slots" value="<?= e($editStation['total_slots'] ?? 40) ?>"></div>
                <div class="form-group"><label>Available</label><input class="input" type="number" name="available_slots" value="<?= e($editStation['available_slots'] ?? 40) ?>"></div>
              </div>
              <div class="form-group"><label>Hourly rate (TZS)</label><input class="input" type="number" name="hourly_rate" value="<?= e($editStation['hourly_rate'] ?? RATE_SHORT) ?>"></div>
              <label style="display:flex;gap:8px;align-items:center;margin-bottom:14px;">
                <input type="checkbox" name="is_open_24h" <?= (!$editStation || $editStation['is_open_24h'])?'checked':'' ?>> Open 24/7</label>
              <button class="btn btn-primary"><?= $editStation?'Update':'Add' ?> Station</button>
              <?php if ($editStation): ?><a class="btn btn-ghost" href="?view=stations">Cancel</a><?php endif; ?>
            </form>
          </div>
        </div>

      <?php /* ===================== ACTIVE SESSIONS ===================== */
      elseif ($view === 'sessions'): ?>
        <div class="card">
          <div class="section-title"><h2>Active Parking Sessions</h2></div>
          <div class="table-wrap"><table class="data">
            <thead><tr><th>User</th><th>Station</th><th>Slot</th><th>Start</th><th>Duration</th><th>Live Charge</th></tr></thead>
            <tbody>
            <?php $rows = mysqli_query($conn, "SELECT s.*, u.full_name, st.name AS station_name, st.hourly_rate
                  FROM sessions s JOIN users u ON u.id=s.user_id JOIN stations st ON st.id=s.station_id
                  WHERE s.status='active' ORDER BY s.start_time");
            if (mysqli_num_rows($rows)===0) echo "<tr><td colspan='6' class='muted'>No active sessions.</td></tr>";
            while ($r = mysqli_fetch_assoc($rows)): ?>
              <tr>
                <td><?= e($r['full_name']) ?></td>
                <td><?= e($r['station_name']) ?></td>
                <td><?= e($r['slot_code']) ?></td>
                <td><?= date('M d, H:i', strtotime($r['start_time'])) ?></td>
                <td><?= duration_text($r['start_time'], time()) ?></td>
                <td><strong style="color:var(--pink)"><?= tzs(calculate_charge($r['start_time'], time(), $r['hourly_rate'])) ?></strong></td>
              </tr>
            <?php endwhile; ?>
            </tbody>
          </table></div>
        </div>

      <?php /* ===================== USERS ===================== */
      elseif ($view === 'users'): ?>
        <div class="card">
          <div class="section-title"><h2>Users</h2></div>
          <div class="table-wrap"><table class="data">
            <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Sessions</th><th>Paid</th><th>Due</th><th>Role</th></tr></thead>
            <tbody>
            <?php $us = mysqli_query($conn, "SELECT u.*,
                  (SELECT COUNT(*) FROM sessions s WHERE s.user_id=u.id) sess,
                  (SELECT COALESCE(SUM(amount),0) FROM payments p WHERE p.user_id=u.id AND p.status='paid') paid,
                  (SELECT COALESCE(SUM(amount),0) FROM payments p WHERE p.user_id=u.id AND p.status='due') due
                  FROM users u ORDER BY u.role DESC, u.full_name");
            while ($u = mysqli_fetch_assoc($us)): ?>
              <tr>
                <td><strong><?= e($u['full_name']) ?></strong></td>
                <td><?= e($u['email']) ?></td>
                <td><?= e($u['phone']) ?></td>
                <td><?= (int)$u['sess'] ?></td>
                <td><?= tzs($u['paid']) ?></td>
                <td><?= tzs($u['due']) ?></td>
                <td><span class="badge <?= $u['role']==='admin'?'badge-active':'badge-completed' ?>"><?= ucfirst($u['role']) ?></span></td>
              </tr>
            <?php endwhile; ?>
            </tbody>
          </table></div>
        </div>

      <?php /* ===================== PAYMENTS ===================== */
      elseif ($view === 'payments'): ?>
        <div class="card">
          <div class="section-title"><h2>All Payments</h2></div>
          <div class="table-wrap"><table class="data">
            <thead><tr><th>User</th><th>Note</th><th>Amount</th><th>Due Date</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php $ps = mysqli_query($conn, "SELECT p.*, u.full_name FROM payments p JOIN users u ON u.id=p.user_id ORDER BY p.id DESC");
            while ($p = mysqli_fetch_assoc($ps)): ?>
              <tr>
                <td><?= e($p['full_name']) ?></td>
                <td><?= e($p['note']) ?></td>
                <td><?= tzs($p['amount']) ?></td>
                <td><?= $p['due_date']?date('M d, Y',strtotime($p['due_date'])):'—' ?></td>
                <td><span class="badge badge-<?= e($p['status']) ?>"><?= ucfirst($p['status']) ?></span></td>
                <td><?php if ($p['status']==='due'): ?>
                  <a class="btn btn-primary btn-sm" href="?action=mark_paid&id=<?= (int)$p['id'] ?>">Mark Paid</a>
                <?php endif; ?></td>
              </tr>
            <?php endwhile; ?>
            </tbody>
          </table></div>
        </div>

      <?php /* ===================== CLEANING ===================== */
      elseif ($view === 'cleaning'): ?>
        <div class="card">
          <div class="section-title"><h2>Cleaning Requests</h2></div>
          <div class="table-wrap"><table class="data">
            <thead><tr><th>User</th><th>Station</th><th>Preferred</th><th>Fee</th><th>Status</th><th>Set Status</th></tr></thead>
            <tbody>
            <?php $cr = mysqli_query($conn, "SELECT c.*, u.full_name, st.name AS station_name
                  FROM cleaning_requests c JOIN users u ON u.id=c.user_id JOIN stations st ON st.id=c.station_id
                  ORDER BY c.id DESC");
            if (mysqli_num_rows($cr)===0) echo "<tr><td colspan='6' class='muted'>No cleaning requests.</td></tr>";
            while ($c = mysqli_fetch_assoc($cr)): ?>
              <tr>
                <td><?= e($c['full_name']) ?></td>
                <td><?= e($c['station_name']) ?></td>
                <td><?= $c['preferred_time']?date('M d, H:i',strtotime($c['preferred_time'])):'—' ?></td>
                <td><?= tzs($c['fee']) ?></td>
                <td><span class="badge badge-<?= e($c['status']) ?>"><?= ucfirst(str_replace('_',' ',$c['status'])) ?></span></td>
                <td>
                  <form method="post" style="display:flex;gap:6px;">
                    <input type="hidden" name="action" value="cleaning_status">
                    <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                    <select class="input" name="status" style="padding:6px;">
                      <?php foreach (['pending','in_progress','completed','cancelled'] as $opt): ?>
                        <option value="<?= $opt ?>" <?= $c['status']===$opt?'selected':'' ?>><?= ucfirst(str_replace('_',' ',$opt)) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <button class="btn btn-ghost btn-sm">Save</button>
                  </form>
                </td>
              </tr>
            <?php endwhile; ?>
            </tbody>
          </table></div>
        </div>

      <?php /* ===================== NEWS ===================== */
      elseif ($view === 'news'): ?>
        <div class="dash-grid">
          <div class="card">
            <div class="section-title"><h2>Posted News</h2></div>
            <?php $news = mysqli_query($conn, "SELECT * FROM news ORDER BY created_at DESC");
            while ($n = mysqli_fetch_assoc($news)): ?>
              <div class="news-item">
                <h4><?= e($n['title']) ?>
                  <a class="btn btn-danger btn-sm" style="float:right;" data-confirm="Delete this news?" href="?action=delete_news&id=<?= (int)$n['id'] ?>">Delete</a></h4>
                <p class="muted" style="margin:4px 0;"><?= e($n['body']) ?></p>
                <div class="date"><?= date('M d, Y', strtotime($n['created_at'])) ?></div>
              </div>
            <?php endwhile; ?>
          </div>
          <div class="card">
            <h3>Post Update</h3>
            <form method="post">
              <input type="hidden" name="action" value="post_news">
              <div class="form-group"><label>Title</label><input class="input" name="title" required></div>
              <div class="form-group"><label>Message</label><textarea class="input" name="body" required></textarea></div>
              <button class="btn btn-primary">Publish</button>
            </form>
          </div>
        </div>

      <?php /* ===================== MESSAGES ===================== */
      elseif ($view === 'messages'): ?>
        <div class="card">
          <div class="section-title"><h2>Contact Messages</h2></div>
          <?php $ms = mysqli_query($conn, "SELECT * FROM contact_messages ORDER BY id DESC");
          if (mysqli_num_rows($ms)===0) echo "<p class='muted'>No messages.</p>";
          while ($m = mysqli_fetch_assoc($ms)): ?>
            <div class="news-item"><h4><?= e($m['name']) ?> <small class="muted">&lt;<?= e($m['email']) ?>&gt;</small></h4>
              <p class="muted" style="margin:4px 0;"><?= e($m['message']) ?></p>
              <div class="date"><?= date('M d, Y · H:i', strtotime($m['created_at'])) ?></div></div>
          <?php endwhile; ?>
        </div>

      <?php /* ===================== PROFILE ===================== */
      elseif ($view === 'profile'): ?>
        <div class="dash-grid">
          <div class="card center">
            <img class="avatar-lg" src="<?= e($avatar) ?>" alt="">
            <h3 style="margin:14px 0 2px;"><?= e($user['full_name']) ?></h3>
            <p class="muted"><?= e($user['email']) ?></p>
            <span class="badge badge-active">Administrator</span>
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

<?php
/**
 * NafasiPark - shared helper functions
 */
require_once __DIR__ . '/config.php';

/* ---------- Output / security helpers ---------- */
function e($str) { return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8'); }

function redirect($path) {
    header('Location: ' . BASE_URL . '/' . ltrim($path, '/'));
    exit;
}

function tzs($amount) {
    return 'TZS ' . number_format((int)$amount);
}

/* ---------- Auth helpers ---------- */
function is_logged_in() { return isset($_SESSION['user_id']); }
function is_admin()     { return is_logged_in() && ($_SESSION['role'] ?? '') === 'admin'; }

function current_user($conn) {
    if (!is_logged_in()) return null;
    $id = (int)$_SESSION['user_id'];
    $res = mysqli_query($conn, "SELECT * FROM users WHERE id = $id LIMIT 1");
    return mysqli_fetch_assoc($res);
}

function require_login() {
    if (!is_logged_in()) redirect('login.php');
}

function require_admin() {
    if (!is_admin()) redirect('login.php');
}

/* ---------- Flash messages ---------- */
function set_flash($msg, $type = 'success') {
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}
function get_flash() {
    if (empty($_SESSION['flash'])) return null;
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- Pricing logic ----------
 * Short stay (<= 2h)  -> RATE_SHORT per hour
 * Long stay  (> 4h)   -> RATE_LONG  per hour
 * In-between (2h-4h)  -> RATE_SHORT per hour
 * Charge is capped per 24h at DAILY_CAP.
 * Hours are always rounded UP (any started hour counts as a full hour),
 * with a minimum of 1 hour.
 */
function calculate_charge($start, $end, $hourly_rate = null) {
    $startTs = is_int($start) ? $start : strtotime($start);
    $endTs   = is_int($end)   ? $end   : strtotime($end);
    if ($endTs <= $startTs) return 0;

    $seconds = $endTs - $startTs;
    $hours   = (int)ceil($seconds / 3600);
    if ($hours < 1) $hours = 1;

    // Choose rate band based on total duration
    if ($hours > 4) {
        $rate = RATE_LONG;
    } else {
        $rate = ($hourly_rate !== null) ? (int)$hourly_rate : RATE_SHORT;
    }

    $charge = $hours * $rate;

    // Apply daily cap (per full/partial 24h window)
    $days = (int)ceil($seconds / 86400);
    if ($days < 1) $days = 1;
    $maxCharge = $days * DAILY_CAP;
    if ($charge > $maxCharge) $charge = $maxCharge;

    return $charge;
}

/* Human readable duration between two times */
function duration_text($start, $end) {
    $startTs = is_int($start) ? $start : strtotime($start);
    $endTs   = is_int($end)   ? $end   : strtotime($end);
    if ($endTs <= $startTs) return '0h 00m';
    $mins = (int)round(($endTs - $startTs) / 60);
    $h = intdiv($mins, 60);
    $m = $mins % 60;
    return sprintf('%dh %02dm', $h, $m);
}

/* ---------- Profile image upload ---------- */
function handle_profile_upload($field = 'profile_image') {
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    $type = mime_content_type($_FILES[$field]['tmp_name']);
    if (!isset($allowed[$type])) return null;
    if ($_FILES[$field]['size'] > 3 * 1024 * 1024) return null; // 3MB cap

    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0777, true);
    $name = 'pf_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$type];
    if (move_uploaded_file($_FILES[$field]['tmp_name'], UPLOAD_DIR . $name)) {
        return $name;
    }
    return null;
}

function profile_image_url($filename) {
    if ($filename && file_exists(UPLOAD_DIR . $filename)) {
        return UPLOAD_URL . $filename;
    }
    return BASE_URL . '/assets/images/avatar.png';
}

/* ---------- Small query helpers ---------- */
function scalar($conn, $sql, $default = 0) {
    $res = mysqli_query($conn, $sql);
    if ($res && $row = mysqli_fetch_row($res)) return $row[0];
    return $default;
}

<?php
/**
 * NafasiPark - Database configuration & app bootstrap
 * Edit the credentials below if your XAMPP MySQL uses a password.
 */

// ---- Database credentials (XAMPP defaults) ----
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'nafasipark');

// ---- App constants ----
define('APP_NAME', 'NafasiPark');
define('BASE_URL', '/nafasi');                 // change if installed in another folder
define('UPLOAD_DIR', __DIR__ . '/../assets/uploads/profile_pictures/');
define('UPLOAD_URL', BASE_URL . '/assets/uploads/profile_pictures/');

// ---- Pricing rules (TZS) ----
define('RATE_SHORT', 1000);   // <= 2 hours: normal rate per hour
define('RATE_LONG', 700);     // > 4 hours: discounted rate per hour
define('DAILY_CAP', 10000);   // maximum charge per day
define('CLEANING_FEE', 15000);// fixed premium cleaning fee
define('PAYMENT_GRACE_DAYS', 14); // pay within 7-14 days

// ---- Connect ----
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if (!$conn) {
    die('Database connection failed: ' . mysqli_connect_error() .
        '<br>Make sure MySQL is running in XAMPP and you have imported database/nafasipark.sql');
}
mysqli_set_charset($conn, 'utf8mb4');

// ---- Session ----
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

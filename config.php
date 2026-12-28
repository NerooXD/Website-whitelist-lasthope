<?php
// ==============================
// KONFIGURASI DATABASE
// Ganti sesuai database server kamu
// ==============================
define('DB_HOST', '31.58.143.107');   // IP/host database (bukan localhost kalau DB di server lain)
define('DB_USER', 'u28_2FCtqSLxFT');
define('DB_PASS', 'WwUGSs^eJruUzlXxgNooa=Lu');
define('DB_NAME', 's28_Juanjut');
define('DB_PORT', 3306);

// Timeout koneksi (detik) - biar tidak loading terus
define('DB_TIMEOUT', 5);

mysqli_report(MYSQLI_REPORT_OFF);

$conn = null;
$db_error = '';

function getDB() {
    global $conn, $db_error;

    if ($conn instanceof mysqli) {
        return $conn;
    }

    if (!function_exists('mysqli_init')) {
        $db_error = 'Ekstensi MySQLi tidak tersedia di hosting ini.';
        return null;
    }

    $mysqli = mysqli_init();
    if (!$mysqli) {
        $db_error = 'Gagal init MySQLi.';
        return null;
    }

    // Timeout biar tidak hang
    $mysqli->options(MYSQLI_OPT_CONNECT_TIMEOUT, DB_TIMEOUT);

    $ok = @$mysqli->real_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);

    if (!$ok) {
        $db_error = 'Koneksi database gagal: ' . ($mysqli->connect_error ?: 'timeout / host tidak bisa dijangkau');
        return null;
    }

    $mysqli->set_charset('utf8mb4');
    $conn = $mysqli;
    return $conn;
}

<?php
// Mulai session di setiap halaman
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// --- KONFIGURASI WAJIB ---
// Ganti ini sesuai dengan nama folder proyek Anda di htdocs
define('BASE_URL', 'http://localhost/tabungan-bootstrap');

// --- PENGATURAN DATABASE ---
$db_host = 'localhost';
$db_name = 'tabungan'; // <-- Ganti ini
$db_user = 'root';                 // <-- Ganti ini (biasanya 'root')
$db_pass = '';                     // <-- Ganti ini (kosong jika XAMPP default)

$dsn = "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     $pdo = new PDO($dsn, $db_user, $db_pass, $options);
} catch (\PDOException $e) {
     // Jika koneksi gagal, hentikan skrip dan tampilkan error
     throw new \PDOException($e->getMessage(), (int)$e->getCode());
}

// Sekarang, variabel $pdo sudah bisa dipakai di semua file
// yang meng-include file config.php ini.
?>
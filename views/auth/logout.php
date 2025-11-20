<?php
// Ambil BASE_URL dari config
require_once '../../src/config/database.php';
// session_start() sudah ada di dalam database.php

// 1. Hancurkan semua data session
session_unset();
session_destroy();

// 2. Redirect kembali ke halaman login dengan pesan sukses
header("Location: " . BASE_URL . "/views/auth/login.php?status=logout");
exit;
?>
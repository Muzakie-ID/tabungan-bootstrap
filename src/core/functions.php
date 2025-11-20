<?php
/**
 * Mengubah angka menjadi format Rupiah.
 *
 * @param float $number Angka yang akan diformat.
 * @return string String dalam format "Rp 1.234.567".
 */
function formatRupiah($number) {
    return 'Rp ' . number_format($number, 0, ',', '.');
}

// Anda bisa tambahkan fungsi helper lain di sini nanti
?>
/* ------------------------------------------------------------------- */
/* 1. "Si Mesin" - Fungsi untuk memformat angka menjadi Rupiah
/* ------------------------------------------------------------------- */
// Fungsi ini akan mengubah "10000" menjadi "10.000"
function formatRupiah(angka, prefix) {
    let number_string = angka.replace(/[^,\d]/g, '').toString(),
        split = number_string.split(','),
        sisa = split[0].length % 3,
        rupiah = split[0].substr(0, sisa),
        ribuan = split[0].substr(sisa).match(/\d{3}/gi);

    // tambahkan titik jika yang di input sudah menjadi angka ribuan
    if (ribuan) {
        separator = sisa ? '.' : '';
        rupiah += separator + ribuan.join('.');
    }

    rupiah = split[1] != undefined ? rupiah + ',' + split[1] : rupiah;
    return prefix == undefined ? rupiah : (rupiah ? 'Rp. ' + rupiah : '');
}

/* ------------------------------------------------------------------- */
/* 2. "Si Pemasang" - Kode untuk mencari & memasang mesin
/* ------------------------------------------------------------------- */
// Jalankan kode ini saat seluruh halaman HTML selesai dimuat
document.addEventListener('DOMContentLoaded', function() {
    
    // 1. Cari SEMUA input yang memiliki kelas 'format-rupiah'
    const inputElements = document.querySelectorAll('.format-rupiah');

    // 2. Looping (ulangi) untuk setiap input yang ditemukan
    inputElements.forEach(function(inputEl) {
        
        // 3. Pasang "event listener" di setiap input
        // 'input' berarti "setiap kali ada perubahan" (mengetik, paste, hapus)
        inputEl.addEventListener('input', function(e) {
            
            // 4. Ambil nilai saat ini, format, dan kembalikan lagi
            // Kita simpan posisi kursor agar tidak loncat-loncat
            let cursorPosition = e.target.selectionStart;
            let originalValue = e.target.value;
            let formattedValue = formatRupiah(originalValue);
            
            // 5. Kembalikan nilai yang sudah diformat ke dalam input
            e.target.value = formattedValue;

            // 6. Kembalikan kursor ke posisi yang benar
            // Ini adalah UX magic agar kursor tidak lompat ke akhir
            let newCursorPosition = cursorPosition + (formattedValue.length - originalValue.length);
            e.target.setSelectionRange(newCursorPosition, newCursorPosition);
        });
    });

});
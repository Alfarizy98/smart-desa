@include('errors.halaman', [
    'kode' => 429, 'judul' => 'Terlalu Banyak Permintaan', 'ikon' => 'bi-speedometer2', 'tint' => 'tint-amber', 'varian' => 'warning',
    'pesan' => 'Anda mengirim terlalu banyak permintaan dalam waktu singkat. Tunggu sekitar satu menit, lalu coba lagi.',
    'aksi' => ['muat-ulang', 'beranda'],
])

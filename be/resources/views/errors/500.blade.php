@include('errors.halaman', [
    'kode' => 500, 'judul' => 'Terjadi Kesalahan pada Server', 'ikon' => 'bi-tools', 'tint' => 'tint-rose', 'varian' => 'danger',
    'pesan' => 'Maaf, ada gangguan di sistem kami dan kejadian ini sudah tercatat. Silakan muat ulang beberapa saat lagi; bila masih terjadi, hubungi operator desa.',
    'aksi' => ['muat-ulang', 'beranda'],
])

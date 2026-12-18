{{-- Cadangan untuk kode 5xx lain yang tidak punya halaman khusus. --}}
@include('errors.halaman', [
    'kode' => $exception->getStatusCode(), 'judul' => 'Layanan Sedang Terganggu', 'ikon' => 'bi-tools', 'tint' => 'tint-rose', 'varian' => 'danger',
    'pesan' => 'Server sedang tidak dapat melayani permintaan. Silakan muat ulang beberapa saat lagi; bila masih terjadi, hubungi operator desa.',
    'aksi' => ['muat-ulang', 'beranda'],
])

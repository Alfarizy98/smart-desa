@include('errors.halaman', [
    'kode' => 401, 'judul' => 'Perlu Masuk Terlebih Dahulu', 'ikon' => 'bi-person-lock', 'tint' => 'tint-amber', 'varian' => 'warning',
    'pesan' => 'Halaman ini hanya bisa dibuka setelah Anda masuk dengan akun perangkat desa. Silakan masuk, lalu coba lagi.',
    'aksi' => ['masuk', 'beranda'],
])

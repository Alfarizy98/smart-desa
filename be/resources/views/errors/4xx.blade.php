{{-- Cadangan untuk kode 4xx lain yang tidak punya halaman khusus. --}}
@include('errors.halaman', [
    'kode' => $exception->getStatusCode(), 'judul' => 'Permintaan Tidak Dapat Diproses', 'ikon' => 'bi-exclamation-circle', 'tint' => 'tint-amber', 'varian' => 'warning',
    'pesan' => 'Permintaan Anda tidak dapat diproses. Periksa kembali alamat atau data yang dikirim, lalu coba lagi.',
    'aksi' => ['kembali', 'beranda'],
])

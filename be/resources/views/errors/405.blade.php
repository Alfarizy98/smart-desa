@include('errors.halaman', [
    'kode' => 405, 'judul' => 'Permintaan Tidak Didukung', 'ikon' => 'bi-signpost-split', 'tint' => 'tint-amber', 'varian' => 'warning',
    'pesan' => 'Alamat ini tidak bisa dibuka dengan cara tersebut. Biasanya terjadi karena membuka ulang tautan hasil kirim formulir — kembali ke halaman sebelumnya lalu ulangi dari menu.',
    'aksi' => ['kembali', 'beranda'],
])

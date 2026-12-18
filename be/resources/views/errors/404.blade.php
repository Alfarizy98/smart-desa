@include('errors.halaman', [
    'kode' => 404, 'judul' => 'Halaman Tidak Ditemukan', 'ikon' => 'bi-compass', 'tint' => 'tint-green',
    'pesan' => 'Halaman atau data yang Anda cari tidak tersedia — mungkin sudah dipindahkan, dihapus, atau alamat yang dimasukkan keliru.',
    'aksi' => ['beranda', 'kembali'],
])

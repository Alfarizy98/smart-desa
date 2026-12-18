@php
  // abort(403, 'Pesan khusus') boleh menimpa penjelasan default (mis. dari hak akses);
  // pesan bawaan framework yang berbahasa Inggris diabaikan.
  $khusus = trim(($exception ?? null)?->getMessage() ?? '');
  $khusus = in_array($khusus, ['', 'Forbidden', 'This action is unauthorized.', 'Invalid signature.'], true) ? null : $khusus;
@endphp
@include('errors.halaman', [
    'kode' => 403, 'judul' => 'Akses Ditolak', 'ikon' => 'bi-shield-lock', 'tint' => 'tint-amber', 'varian' => 'warning',
    'pesan' => $khusus ?? 'Anda tidak memiliki izin untuk membuka halaman ini. Hubungi administrator desa apabila Anda merasa seharusnya memiliki akses.',
    'aksi' => ['beranda', 'masuk', 'kembali'],
])

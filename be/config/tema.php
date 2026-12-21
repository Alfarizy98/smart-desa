<?php

return [
    /*
     | Tema web desa (Pengaturan → Tema Web).
     | Tema bawaan: resources/themes/<slug>. Tema unggahan (.zip): storage/app/tema/<slug>.
     */
    'folder_bawaan' => resource_path('themes'),
    'folder_unggahan' => storage_path('app/tema'),

    /* Unggahan paket tema (.zip) */
    'maks_zip_kb' => 10240,

    /*
     | Lisensi tema premium (ECDSA P-256). Kunci PUBLIK dipasang di semua server desa;
     | kunci PRIVAT hanya di mesin penjual (php artisan tema:lisensi). Buat baru: php artisan tema:kunci
     | Nilai = PEM yang di-base64 (satu baris).
     */
    'kunci_publik' => env('SD_TEMA_KUNCI_PUBLIK', 'LS0tLS1CRUdJTiBQVUJMSUMgS0VZLS0tLS0KTUZrd0V3WUhLb1pJemowQ0FRWUlLb1pJemowREFRY0RRZ0FFdEVoVEU5RW5lVlgwQWtjSG44bnZnREMrd3VOdwpjWGR2NGpXN3Z5ekE3bG85aTQwT2xWQnhtY2c3WUFBRUI1TUkzVHYxK0pkcWtGQTkrYkYrdU92QWxnPT0KLS0tLS1FTkQgUFVCTElDIEtFWS0tLS0tCg=='),
    'kunci_privat' => env('SD_TEMA_KUNCI_PRIVAT'),
];

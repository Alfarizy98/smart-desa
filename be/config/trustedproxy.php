<?php

/*
 | Proxy yang dipercaya (Nginx, load balancer, Cloudflare) untuk memberi tahu IP asli
 | pengunjung dan apakah alamatnya HTTPS. Isi TRUSTED_PROXIES dengan IP/rentang proxy,
 | dipisah koma, mis. 127.0.0.1 atau 10.0.0.0/8. Kosong = tidak ada (bawaan).
 | "*" hanya bila server TIDAK bisa diakses langsung tanpa lewat proxy: kalau bisa,
 | pengunjung dapat memalsukan IP dan lolos dari pembatas percobaan login.
 */
return [
    'proxies' => env('TRUSTED_PROXIES') ?: null,
];

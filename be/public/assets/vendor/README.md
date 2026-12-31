Pustaka pihak ketiga yang disimpan di server sendiri karena memuat potongan skripnya sendiri
(plugin, worker, modul), sehingga keasliannya tidak bisa diperiksa lewat atribut `integrity`.
Diambil dari paket npm resmi dan sha512-nya dicocokkan: tinymce 6.8.5 (MIT), pdfjs-dist 4.10.38
legacy (Apache-2.0), maplibre-gl 6.23.1 (BSD-3-Clause). Berkas .mjs diberi akhiran .js karena
sebagian web server tidak mengirim jenis file yang benar untuk .mjs.
Versi baru = folder baru, lalu ubah alamatnya di baca-pdf.js, peta-dasar.js, dan view yang memuat TinyMCE.

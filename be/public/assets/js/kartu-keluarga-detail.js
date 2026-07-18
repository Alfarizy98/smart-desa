/* ==========================================================================
   Smart Desa — Village Information System
   kartu-keluarga-detail.js · UX-only untuk halaman Rincian Kartu Keluarga.

   Halaman statis (siap Blade). Data KK & anggota dirender server-side.
   File ini hanya menangani: auto-buka modal "Tambah Anggota" ketika halaman
   dibuka dari aksi "Tambah Anggota" di daftar KK (hash #tambah-anggota).
   ========================================================================== */
(function () {
  "use strict";

  document.addEventListener("DOMContentLoaded", () => {
    if (window.location.hash !== "#tambah-anggota") return;
    const el = document.getElementById("addAnggotaModal");
    if (!el || typeof bootstrap === "undefined") return;
    bootstrap.Modal.getOrCreateInstance(el).show();
  });
})();

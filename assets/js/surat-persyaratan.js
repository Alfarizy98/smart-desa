/* ==========================================================================
   Smart Desa — Village Information System
   surat-persyaratan.js · UX-only untuk halaman Daftar Persyaratan.

   Halaman statis (siap Blade). CRUD ditangani server (route surat.persyaratan.*).
   File ini hanya membersihkan isian modal Tambah saat ditutup.
   ========================================================================== */
(function () {
  "use strict";

  document.addEventListener("DOMContentLoaded", () => {
    const modal = document.getElementById("addPersyaratanModal");
    modal && modal.addEventListener("hidden.bs.modal", () => {
      const form = modal.querySelector("form");
      if (form) form.reset();
    });
  });
})();

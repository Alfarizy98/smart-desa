/* ==========================================================================
   Smart Desa — Village Information System
   pengaduan.js · UX-only untuk halaman Pengaduan Warga.

   Halaman statis (siap Blade). CRUD ditangani server (route pengaduan.*).
   File ini hanya mengisi kode tiket pada modal Hapus sesuai baris yang
   memicunya (data-kode), agar admin tidak salah menghapus tiket.
   ========================================================================== */
(function () {
  "use strict";

  document.addEventListener("DOMContentLoaded", () => {
    const deleteModal = document.getElementById("deleteModal");
    if (!deleteModal) return;

    deleteModal.addEventListener("show.bs.modal", (event) => {
      const trigger = event.relatedTarget;
      const kode = trigger && trigger.dataset ? trigger.dataset.kode : null;
      const target = document.getElementById("deleteKode");
      if (target) target.textContent = kode || "-";
    });
  });
})();

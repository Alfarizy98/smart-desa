/* ==========================================================================
   Smart Desa — Village Information System
   hak-akses.js · UX-only untuk halaman Hak Akses (Pengguna).

   Halaman statis (siap Blade). CRUD ditangani server (route
   pengguna.hak-akses.*). File ini hanya menangani:
     1. Tombol "Pilih Semua" → centang/lepas semua checkbox pada matriks
        izin modul milik tabel yang ditunjuk (data-target).
     2. Reset isian modal Tambah saat ditutup.
   ========================================================================== */
(function () {
  "use strict";

  document.addEventListener("DOMContentLoaded", () => {
    document.querySelectorAll(".js-check-all").forEach((btn) => {
      btn.addEventListener("click", () => {
        const table = document.querySelector(btn.dataset.target);
        if (!table) return;
        const boxes = Array.from(table.querySelectorAll('input[type="checkbox"]'));
        const shouldCheck = boxes.some((b) => !b.checked);
        boxes.forEach((b) => { b.checked = shouldCheck; });
        btn.innerHTML = shouldCheck
          ? '<i class="bi bi-square"></i> Lepas Semua'
          : '<i class="bi bi-check2-square"></i> Pilih Semua';
      });
    });

    const addModal = document.getElementById("addHakModal");
    addModal && addModal.addEventListener("hidden.bs.modal", () => {
      const form = addModal.querySelector("form");
      if (form) form.reset();
      const btn = addModal.querySelector(".js-check-all");
      if (btn) btn.innerHTML = '<i class="bi bi-check2-square"></i> Pilih Semua';
    });
  });
})();

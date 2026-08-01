/* ==========================================================================
   Smart Desa — Village Information System
   web-menu.js · UX-only untuk halaman Menu Navbar (Aplikasi Web).

   Halaman statis (siap Blade). CRUD & urutan ditangani server
   (route web.menu.*, naik/turun = form POST kecil per baris).
   File ini hanya menangani:
     1. Field kondisional target tautan (Beranda/Halaman/Kategori/Tautan Luar)
        mengikuti pilihan Tipe Tautan — pada modal Tambah maupun Ubah.
     2. Reset isian modal Tambah saat ditutup.
   ========================================================================== */
(function () {
  "use strict";

  const $  = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));

  /**
   * Menyalakan toggle kondisional untuk sepasang prefix id (mis. "am"/"em").
   * Struktur mengikuti pola .cond-group yang sudah dipakai di form penduduk:
   * grup ditampilkan (.show) sesuai radio Tipe Tautan yang aktif.
   */
  function wireConditional(prefix) {
    const radios = $$(`input[name="tipe_tautan"]`, $(`#${prefix}TipeGroup`));
    const groups = {
      "Halaman Statis": $(`#${prefix}GrpHalaman`),
      "Kategori Artikel": $(`#${prefix}GrpKategori`),
      "Tautan Luar": $(`#${prefix}GrpLuar`),
    };

    function sync() {
      const checked = radios.find((r) => r.checked);
      const value = checked ? checked.value : "";
      Object.entries(groups).forEach(([key, el]) => {
        el && el.classList.toggle("show", key === value);
      });
    }

    radios.forEach((r) => r.addEventListener("change", sync));
    sync(); // sinkronkan sekali saat load (penting untuk mode Ubah yang sudah terisi)
  }

  document.addEventListener("DOMContentLoaded", () => {
    wireConditional("am");
    wireConditional("em");

    // Bersihkan isian modal Tambah saat ditutup
    const addModal = $("#addMenuModal");
    addModal && addModal.addEventListener("hidden.bs.modal", () => {
      const form = addModal.querySelector("form");
      if (form) form.reset();
      wireConditional("am"); // sinkronkan ulang cond-group setelah reset
    });
  });
})();

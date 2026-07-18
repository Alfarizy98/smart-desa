/* ==========================================================================
   Smart Desa — Village Information System
   mutasi-form.js · UX khusus form Mutasi Penduduk.

   Hanya menangani field kondisional berdasarkan Jenis Mutasi (#fmJenis):
     Pindah Masuk  → tampilkan #condAsal + #condAlasan
     Pindah Keluar → tampilkan #condTujuan + #condAlasan
   Scrollspy, validasi, mode Ubah, dsb. ditangani form-ux.js (generik).
   Tidak ada logika data/CRUD di sini — nilai mode Ubah diisi server (Laravel).
   ========================================================================== */
(function () {
  "use strict";
  const $ = (s, c = document) => c.querySelector(s);

  document.addEventListener("DOMContentLoaded", () => {
    const jenis = $("#fmJenis");
    const condAsal = $("#condAsal");
    const condTujuan = $("#condTujuan");
    const condAlasan = $("#condAlasan");
    if (!jenis || !condAsal || !condTujuan || !condAlasan) return;

    function sync() {
      const v = jenis.value;
      condAsal.classList.toggle("show", v === "Pindah Masuk");
      condTujuan.classList.toggle("show", v === "Pindah Keluar");
      condAlasan.classList.toggle("show", v === "Pindah Masuk" || v === "Pindah Keluar");
    }

    jenis.addEventListener("change", sync);
    /* Sinkronkan saat load & setelah reset agar mode Ubah/Reset tampil benar. */
    sync();
    const form = $("#dataForm");
    if (form) form.addEventListener("reset", () => setTimeout(sync, 0));
  });
})();

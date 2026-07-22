/* ==========================================================================
   Smart Desa — Village Information System
   datepicker.js · Inisialisasi Tempus Dominus untuk semua field tanggal.

   Menginisialisasi setiap `.js-datepicker` (pola input-group resmi Tempus
   Dominus: wrapper + input teks + tombol kalender, lihat referensi docs)
   menjadi date picker. Format nilai tetap `yyyy-MM-dd` (sama seperti
   <input type="date"> native sebelumnya) agar kompatibel dengan validasi
   tanggal Laravel; kalender ditampilkan berbahasa Indonesia.

   Reusable lintas semua halaman form — cukup sertakan Popper + Tempus
   Dominus (CDN) lalu skrip ini setelah bootstrap.bundle.
   ========================================================================== */
(function () {
  "use strict";

  document.addEventListener("DOMContentLoaded", () => {
    if (typeof window.tempusDominus === "undefined") return;

    const icons = {
      type: "icons",
      date: "bi bi-calendar-week",
      up: "bi bi-chevron-up",
      down: "bi bi-chevron-down",
      previous: "bi bi-chevron-left",
      next: "bi bi-chevron-right",
      today: "bi bi-calendar-check",
      clear: "bi bi-trash",
      close: "bi bi-x-lg",
    };

    document.querySelectorAll(".js-datepicker").forEach((el) => {
      new window.tempusDominus.TempusDominus(el, {
        localization: {
          locale: "id",
          format: "yyyy-MM-dd",
        },
        display: {
          theme: "light", // proyek ini light mode saja (lihat design-system.md)
          components: { clock: false },
          icons,
          buttons: { today: true, clear: true, close: true },
        },
      });
    });
  });
})();

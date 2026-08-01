/* ==========================================================================
   Smart Desa — Village Information System
   datepicker.js · Inisialisasi Tempus Dominus untuk field tanggal & waktu.

   Menginisialisasi setiap `.js-datepicker` / `.js-timepicker` (pola input-group
   resmi Tempus Dominus: wrapper + input teks + tombol ikon, lihat referensi
   docs) menjadi date/time picker. Format nilai tetap `yyyy-MM-dd` (tanggal)
   atau `HH:mm` (waktu) — sama seperti <input type="date"> / type="time">
   native sebelumnya — agar kompatibel dengan validasi Laravel; kalender/jam
   ditampilkan berbahasa Indonesia.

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

    document.querySelectorAll(".js-timepicker").forEach((el) => {
      new window.tempusDominus.TempusDominus(el, {
        localization: {
          locale: "id",
          format: "HH:mm",
          hourCycle: "h23",
        },
        display: {
          theme: "light",
          components: {
            calendar: false,
            date: false,
            month: false,
            year: false,
            decades: false,
            clock: true,
            hours: true,
            minutes: true,
            seconds: false,
            useTwentyfourHour: true,
          },
          icons,
          buttons: { today: false, clear: true, close: true },
        },
      });
    });
  });
})();

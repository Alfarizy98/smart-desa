/* ==========================================================================
   Smart Desa — Village Information System
   penduduk-detail.js · UX-only untuk halaman Biodata Penduduk.

   Halaman statis (siap Blade). Data penduduk dirender server-side.
   File ini hanya menangani tombol "Cetak e-KTP" → window.print().
   Aturan @media print di style.css memastikan hanya kartu .ektp yang
   tercetak, pas ukuran kartu ID-1 (85,6 × 53,98 mm).
   ========================================================================== */
(function () {
  "use strict";

  document.addEventListener("DOMContentLoaded", () => {
    document.querySelectorAll(".js-print-ektp").forEach((btn) => {
      btn.addEventListener("click", () => window.print());
    });
  });
})();

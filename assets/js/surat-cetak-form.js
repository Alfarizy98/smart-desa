/* ==========================================================================
   Smart Desa — Village Information System
   surat-cetak-form.js · UX untuk form Buat Surat (langkah 2 dari 3).

   Halaman statis (siap Blade). Nomor urut & data pemohon dirender server.
   File ini hanya menangani validasi klien; pada prototipe statis, tombol
   "Lanjut" menavigasi ke halaman editor surat (di Laravel: POST → redirect).
   ========================================================================== */
(function () {
  "use strict";

  document.addEventListener("DOMContentLoaded", () => {
    const form = document.getElementById("buatSuratForm");
    if (!form) return;

    form.addEventListener("submit", (e) => {
      e.preventDefault();

      if (!form.checkValidity()) {
        form.classList.add("was-validated");
        const firstInvalid = form.querySelector(":invalid");
        if (firstInvalid) firstInvalid.scrollIntoView({ behavior: "smooth", block: "center" });
        return;
      }

      /* -- DEMO STATIS: navigasi ke editor.
         Di Laravel, hapus blok ini — form POST natif lalu server redirect
         ke route('surat.cetak.editor', $drafId). -- */
      window.location.href = "surat-cetak-editor.html";
    });
  });
})();

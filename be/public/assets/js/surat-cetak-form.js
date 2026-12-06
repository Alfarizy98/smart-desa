/* ==========================================================================
   Smart Desa — Village Information System
   surat-cetak-form.js · Form Buat Surat (cetak langkah 2 dari 3).
   File SAMA untuk prototipe HTML & Laravel (be/public/assets/js).

   Validasi lewat SD.formGuard (popup error), TANPA popup konfirmasi:
   "Lanjut" belum menyimpan apa pun — server menyimpan draf di session lalu
   membuka editor. Konfirmasi simpan ada di editor ("Simpan ke Arsip").
   <form data-demo> (HTML statis) → navigasi ke surat-cetak-editor.html.
   ========================================================================== */
(function () {
  "use strict";

  document.addEventListener("DOMContentLoaded", () => {
    const form = document.getElementById("buatSuratForm");
    if (!form || !window.SD) return;

    window.SD.formGuard(form, {
      entity: "surat",
      confirm: false,
      demo: form.hasAttribute("data-demo")
        ? () => { window.location.href = "surat-cetak-editor.html"; }
        : undefined,
    });
  });
})();

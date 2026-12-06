/* ==========================================================================
   Smart Desa — Village Information System
   surat-cetak.js · UX-only untuk halaman daftar Cetak Surat.

   File SAMA untuk prototipe HTML & Laravel. Dropdown pencarian judul surat
   (Tom Select) → navigasi ke form buat surat.
   ========================================================================== */
(function () {
  "use strict";

  document.addEventListener("DOMContentLoaded", () => {
    const el = document.getElementById("cariSurat");
    if (!el || typeof window.TomSelect === "undefined") return;

    new window.TomSelect(el, {
      placeholder: el.dataset.placeholder || "Cari judul surat…",
      searchField: ["text"],
      maxOptions: 100,
      onChange: (value) => {
        // Laravel: value = URL form (route cetak-surat.form). Statis: value = id.
        if (value) window.location.href = /^\d+$/.test(value) ? "surat-cetak-form.html?id=" + value : value;
      },
    });
  });
})();

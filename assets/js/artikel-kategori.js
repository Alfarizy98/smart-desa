/* ==========================================================================
   Smart Desa — Village Information System
   artikel-kategori.js · UX-only untuk halaman Kategori Artikel (Aplikasi Web).

   Halaman statis (siap Blade). CRUD ditangani server (route web.kategori.*).
   File ini hanya menangani slug otomatis dari nama pada modal Tambah
   (berhenti jika slug diubah manual) + reset saat modal ditutup.
   ========================================================================== */
(function () {
  "use strict";

  const $ = (s, c = document) => c.querySelector(s);

  const slugify = (s) => s.toLowerCase()
    .replace(/[^a-z0-9\s-]/g, "")
    .trim()
    .replace(/\s+/g, "-")
    .replace(/-+/g, "-");

  document.addEventListener("DOMContentLoaded", () => {
    const nama = $("#amNama");
    const slug = $("#amSlug");
    const modal = $("#addKategoriModal");
    let slugManual = false;

    if (!nama || !slug) return;

    slug.addEventListener("input", () => { slugManual = slug.value !== ""; });
    nama.addEventListener("input", () => {
      if (!slugManual) slug.value = slugify(nama.value);
    });

    // Bersihkan isian saat modal Tambah ditutup
    modal && modal.addEventListener("hidden.bs.modal", () => {
      const form = modal.querySelector("form");
      if (form) form.reset();
      slugManual = false;
    });
  });
})();

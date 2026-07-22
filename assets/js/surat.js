/* ==========================================================================
   Smart Desa — Village Information System
   surat.js · UX-only untuk halaman Arsip Layanan Surat.

   Halaman statis (siap Blade). File ini hanya menangani:
     1. Tombol "Browse" pada modal Upload PDF → memicu <input type="file">
        tersembunyi dan menampilkan nama berkas terpilih.
     2. Tombol cetak pada toolbar Preview PDF → window.print()
        (aturan @media print di style.css mencetak hanya .letter-sheet, A4).
   ========================================================================== */
(function () {
  "use strict";

  const $ = (s, c = document) => c.querySelector(s);

  document.addEventListener("DOMContentLoaded", () => {

    /* 1. Upload PDF: tombol Browse ↔ input file tersembunyi */
    const browseBtn = $("#btnBrowsePdf");
    const fileInput = $("#uploadPdfInput");
    const fileDisplay = $("#uploadPdfDisplay");
    const uploadModal = $("#uploadPdfModal");
    const uploadError = $("#uploadPdfError");

    browseBtn && browseBtn.addEventListener("click", () => fileInput.click());

    fileInput && fileInput.addEventListener("change", () => {
      const file = fileInput.files && fileInput.files[0];
      if (!file) return;
      if (file.size > 10 * 1024 * 1024) {
        alert("Ukuran berkas melebihi 10 MB.");
        fileInput.value = "";
        fileDisplay.value = "";
        return;
      }
      fileDisplay.value = file.name;
      fileDisplay.setCustomValidity("");
      uploadError.classList.add("d-none");
    });

    // Reset saat modal ditutup
    uploadModal && uploadModal.addEventListener("hidden.bs.modal", () => {
      if (fileInput) fileInput.value = "";
      if (fileDisplay) fileDisplay.value = "";
      uploadError && uploadError.classList.add("d-none");
    });

    const uploadForm = uploadModal && uploadModal.querySelector("form");
    uploadForm && uploadForm.addEventListener("submit", (e) => {
      if (!fileInput.files || !fileInput.files[0]) {
        e.preventDefault();
        uploadError.classList.remove("d-none");
        return;
      }
      /* -- DEMO STATIS: cegah submit --
         HAPUS blok ini di Laravel agar form POST natif ke controller. */
      e.preventDefault();
      alert("Berkas PDF valid — siap diunggah ke arsip (demo, tidak tersimpan).");
      const modal = window.bootstrap && window.bootstrap.Modal.getInstance(uploadModal);
      modal && modal.hide();
    });

    /* 2. Preview PDF: tombol cetak pada toolbar mock */
    document.querySelectorAll(".js-print-pdf").forEach((btn) => {
      btn.addEventListener("click", () => window.print());
    });
  });
})();

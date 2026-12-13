/* ==========================================================================
   Smart Desa — surat.js (BE) · Arsip Layanan Surat
   Salinan dari assets/js/surat.js (FE) tanpa blok DEMO STATIS, ditambah
   pengisian modal per baris lewat data-* (Preview / Upload / Hapus).
   ========================================================================== */
(function () {
  "use strict";

  const $ = (s, c = document) => c.querySelector(s);
  const popup = (title, message) =>
    window.SD && window.SD.alert ? window.SD.alert({ title, message }) : alert(message);

  document.addEventListener("DOMContentLoaded", () => {

    /* 1. Preview PDF → iframe (PDF generate atau PDF bertanda tangan) */
    const previewModal = $("#pdfPreviewModal");
    const frame = $("#pdfPreviewFrame");
    previewModal && previewModal.addEventListener("show.bs.modal", (ev) => {
      const t = ev.relatedTarget; if (!t) return;
      frame.src = t.dataset.src || "about:blank";
      $("#pdfPreviewUnduh").href = t.dataset.unduh || "#";
      $("#pdfPreviewJudul").textContent = t.dataset.judul || "Preview PDF Surat";
    });
    previewModal && previewModal.addEventListener("hidden.bs.modal", () => { frame.src = "about:blank"; });

    /* 2. Upload PDF: isi rincian + action, tombol Browse ↔ input file tersembunyi */
    const uploadModal = $("#uploadPdfModal");
    const uploadForm = $("#uploadPdfForm");
    const browseBtn = $("#btnBrowsePdf");
    const fileInput = $("#uploadPdfInput");
    const fileDisplay = $("#uploadPdfDisplay");
    const uploadError = $("#uploadPdfError");

    uploadModal && uploadModal.addEventListener("show.bs.modal", (ev) => {
      const t = ev.relatedTarget; if (!t) return;
      uploadForm.action = t.dataset.action || "#";
      ["nama", "jenis", "nomor"].forEach((k) => {
        const el = uploadModal.querySelector(`[data-field="${k}"]`);
        if (el) el.textContent = t.dataset[k] || "—";
      });
    });

    browseBtn && browseBtn.addEventListener("click", () => fileInput.click());

    fileInput && fileInput.addEventListener("change", () => {
      const file = fileInput.files && fileInput.files[0];
      if (!file) return;
      if (file.size > 10 * 1024 * 1024) {
        popup("Berkas terlalu besar", "Ukuran berkas melebihi 10 MB.");
        fileInput.value = "";
        fileDisplay.value = "";
        return;
      }
      fileDisplay.value = file.name;
      uploadError.classList.add("d-none");
    });

    uploadModal && uploadModal.addEventListener("hidden.bs.modal", () => {
      fileInput.value = "";
      fileDisplay.value = "";
      uploadError.classList.add("d-none");
    });

    uploadForm && uploadForm.addEventListener("submit", (e) => {
      if (!fileInput.files || !fileInput.files[0]) {
        e.preventDefault();
        uploadError.classList.remove("d-none");
      }
      // valid → POST natif ke surat.pdf.unggah
    });

    /* 3. Hapus arsip: action + nama di modal konfirmasi */
    const deleteModal = $("#deleteModal");
    deleteModal && deleteModal.addEventListener("show.bs.modal", (ev) => {
      const t = ev.relatedTarget; if (!t) return;
      $("#deleteForm").action = t.dataset.action || "#";
      $("#deleteNama").textContent =
        `Surat ${t.dataset.nama || ""} akan dihapus permanen dari arsip dan tidak dapat dikembalikan.`;
    });
  });
})();

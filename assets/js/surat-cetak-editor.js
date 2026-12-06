/* ==========================================================================
   Smart Desa — Village Information System
   surat-cetak-editor.js · Editor Surat (cetak langkah 3 dari 3).
   File SAMA untuk prototipe HTML & Laravel (be/public/assets/js).

   1. TinyMCE (CDN, license_key 'gpl') berisi surat yang kode isiannya SUDAH
      diganti server (App\Support\SuratMerge) — operator hanya menyunting akhir.
      Bila masih ada [kode] tersisa (kode tak dikenal), #statusMsg memberi
      peringatan agar dicek sebelum diterbitkan.
   2. "Pratinjau & Cetak": salin isi editor ke .print-sheet → window.print().
   3. "Simpan ke Arsip" WAJIB lewat SD.formGuard (popup konfirmasi). TinyMCE
      disalin ke <textarea> via triggerSave() SEBELUM validasi (submit natif).
      <form data-demo> (HTML statis) → tidak dikirim.
   ========================================================================== */
(function () {
  "use strict";

  const $ = (s, c = document) => c.querySelector(s);
  const RE_KODE = /\[[a-z0-9_.]+\]/gi;
  const editor = () => window.tinymce && window.tinymce.get("suratEditor");

  function syncPrintSheet() {
    const sheet = $("#printSheet");
    const ed = editor();
    if (sheet && ed) sheet.innerHTML = ed.getContent();
  }

  function cekSisaKode() {
    const msg = $("#statusMsg");
    const ed = editor();
    if (!msg || !ed) return;
    const sisa = [...new Set(ed.getContent().match(RE_KODE) || [])];
    msg.innerHTML = sisa.length
      ? `<i class="bi bi-exclamation-triangle-fill text-warning"></i> Masih ada kode belum terisi: <span class="mono">${sisa.map(window.SD.escapeHtml).join(" ")}</span>`
      : '<i class="bi bi-info-circle"></i> Periksa kembali isi surat sebelum dicetak / diarsipkan.';
  }

  document.addEventListener("DOMContentLoaded", () => {
    /* 1. Editor */
    if (typeof window.tinymce !== "undefined") {
      window.tinymce.init({
        selector: "#suratEditor",
        height: 680,
        menubar: "file edit view insert format tools table",
        plugins: "advlist lists table code image link autolink pagebreak",
        toolbar:
          "undo redo | blocks fontfamily fontsize | bold italic underline | " +
          "alignleft aligncenter alignright alignjustify | bullist numlist | " +
          "table pagebreak | code",
        promotion: false,
        toolbar_mode: "wrap",
        license_key: "gpl",
        content_style:
          "body { font-family: Arial, sans-serif; font-size: 12pt; line-height: 1.6; " +
          "max-width: 720px; margin: 0 auto; padding: 24px; background: #fff; }",
        setup(ed) {
          ed.on("init", () => { syncPrintSheet(); cekSisaKode(); });
          ed.on("change keyup SetContent", cekSisaKode);
        },
      });
    }

    /* 2. Pratinjau & Cetak */
    document.querySelectorAll(".js-print-surat").forEach((b) =>
      b.addEventListener("click", () => { syncPrintSheet(); window.print(); }));
    window.addEventListener("beforeprint", syncPrintSheet);

    /* 3. Simpan ke Arsip */
    const form = $("#editorForm");
    if (form && window.SD) {
      window.SD.formGuard(form, {
        entity: "surat",
        beforeValidate() { if (window.tinymce) window.tinymce.triggerSave(); },
        extraCheck() {
          const ed = editor();
          const teks = ed ? ed.getContent({ format: "text" }).trim() : ($("#suratEditor") || {}).value;
          return teks ? [] : ["Isi surat"];
        },
        detail() { return form.dataset.ringkas || ""; },
        demo: form.hasAttribute("data-demo") ? () => {
          const msg = $("#statusMsg");
          if (msg) msg.innerHTML = '<i class="bi bi-check-circle-fill text-success"></i> Surat tersimpan ke arsip (demo, tidak dikirim ke server).';
        } : undefined,
      });
    }
  });
})();

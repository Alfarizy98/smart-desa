/* ==========================================================================
   Smart Desa — Village Information System
   surat-cetak-editor.js · UX untuk halaman Editor Surat (langkah 3 dari 3).

   1. Inisialisasi TinyMCE Community (self-hosted CDN, lisensi GPL/MIT) dengan
      tombol kustom "Kode Isian" ala OpenSID.
   2. Tombol "Pratinjau & Cetak": salin isi editor ke lembar cetak tersembunyi
      (.print-sheet) lalu window.print() — aturan @media print mencetak hanya
      .letter-sheet dalam ukuran A4.
   3. Submit "Simpan ke Arsip" (demo statis; di Laravel POST natif).
   ========================================================================== */
(function () {
  "use strict";

  var KODE_ISIAN = [
    "logo", "NAma_desa", "SEbutan_desa", "NAma_kecamatan",
    "SEbutan_kabupaten", "NAma_kabupaten", "Alamat_desA", "Kode_pos",
    "NAma_kades", "Jabatan_kades", "NOmor_surat", "TAnggal_surat",
    "NAma_pemohon", "NIk_pemohon", "KEperluan", "kode_desa", "KOde_surat"
  ];

  function syncPrintSheet() {
    var sheet = document.getElementById("printSheet");
    var ed = window.tinymce && window.tinymce.get("suratEditor");
    if (sheet && ed) sheet.innerHTML = ed.getContent();
  }

  document.addEventListener("DOMContentLoaded", function () {

    /* 1. Editor */
    if (typeof window.tinymce !== "undefined") {
      window.tinymce.init({
        selector: "#suratEditor",
        height: 640,
        menubar: "file edit view insert format tools table",
        plugins: "advlist lists table code image link autolink pagebreak",
        toolbar:
          "undo redo | blocks fontfamily fontsize | bold italic underline | " +
          "alignleft aligncenter alignright alignjustify | bullist numlist | " +
          "table pagebreak | kodeisian | code",
        branding: true,
        promotion: false,
        toolbar_mode: "wrap",
        license_key: "gpl",
        content_style:
          "body { font-family: Arial, sans-serif; font-size: 12pt; line-height: 1.6; " +
          "max-width: 720px; margin: 0 auto; padding: 24px; background: #fff; }",
        setup: function (editor) {
          editor.ui.registry.addMenuButton("kodeisian", {
            text: "Kode Isian",
            fetch: function (callback) {
              callback(KODE_ISIAN.map(function (k) {
                return {
                  type: "menuitem",
                  text: "[" + k + "]",
                  onAction: function () { editor.insertContent("[" + k + "]"); },
                };
              }));
            },
          });
          // Isi awal lembar cetak setelah editor siap
          editor.on("init", syncPrintSheet);
        },
      });
    }

    /* 2. Pratinjau & Cetak */
    document.querySelectorAll(".js-print-surat").forEach(function (btn) {
      btn.addEventListener("click", function () {
        syncPrintSheet();
        window.print();
      });
    });
    // Ctrl+P langsung: pastikan lembar cetak selalu sinkron
    window.addEventListener("beforeprint", syncPrintSheet);

    /* 3. Simpan ke Arsip (demo statis) */
    var form = document.getElementById("editorForm");
    form && form.addEventListener("submit", function (e) {
      /* -- DEMO STATIS: cegah navigasi & beri umpan balik.
         HAPUS blok ini di Laravel agar form POST natif ke controller
         (tinymce otomatis menyalin isi editor ke <textarea> saat submit). */
      e.preventDefault();
      alert("Surat valid — siap disimpan ke Arsip Layanan (demo, tidak tersimpan).");
    });
  });
})();

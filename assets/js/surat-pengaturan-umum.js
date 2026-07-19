/* ==========================================================================
   Smart Desa — Village Information System
   surat-pengaturan-umum.js · UX untuk halaman Pengaturan Umum Surat.

   Menginisialisasi editor TinyMCE Community (self-hosted via CDN, TinyMCE 6 /
   lisensi MIT — sama seperti pendekatan OpenSID) untuk template Header &
   Footer surat, plus dua tombol toolbar kustom ala OpenSID:
     • "Salin Template" → sisipkan template standar
     • "Kode Isian"     → sisipkan placeholder [KOde_isian] di posisi kursor
   Nilai tersimpan tetap dikirim sebagai isi <textarea name="..."> (POST biasa
   di Laravel). Di Laravel, kode isian dirender server-side saat cetak surat.
   ========================================================================== */
(function () {
  "use strict";

  /* Daftar kode isian umum (di Laravel bisa dimuat dari server) */
  var KODE_ISIAN = [
    "logo", "NAma_desa", "SEbutan_desa", "NAma_kecamatan",
    "SEbutan_kabupaten", "NAma_kabupaten", "Alamat_desA", "Kode_pos",
    "NAma_kades", "Jabatan_kades", "NOmor_surat", "TAnggal_surat",
    "Catatan_tte", "kode_desa", "KOde_surat"
  ];

  var TEMPLATE_HEADER =
    '<table style="width:100%; border-collapse:collapse;"><tbody><tr>' +
    '<td style="width:90px; text-align:center;">[logo]</td>' +
    '<td style="text-align:center;">' +
    '<p style="margin:0;"><strong>PEMERINTAH [SEbutan_kabupaten] [NAma_kabupaten]</strong></p>' +
    '<p style="margin:0;"><strong>KECAMATAN [NAma_kecamatan]</strong></p>' +
    '<p style="margin:0;"><strong>[SEbutan_desa] [NAma_desa]</strong></p>' +
    '<p style="margin:0; font-style:italic;">[Alamat_desA] &middot; Kode Pos [Kode_pos]</p>' +
    "</td></tr></tbody></table>";

  var TEMPLATE_FOOTER = '' +
      '<p>&nbsp;</p>\n' +
      '<table style="border-collapse: collapse; width: 100%; height: 10px;" border="0">\n' +
      '<tbody>\n' +
      '<tr>\n' +
      '<td style="width: 11.2886%; height: 10px;">[kode_desa]</td>\n' +
      '<td style="width: 78.3174%; height: 10px;">\n' +
      '<p style="text-align: center;">&nbsp;</p>\n' +
      '</td>\n' +
      '<td style="width: 10.3939%; height: 10px; text-align: right;">[KOde_surat]</td>\n' +
      '</tr>\n' +
      '</tbody>\n' +
      '</table>';

  function setupEditor(selector, template) {
    if (typeof window.tinymce === "undefined") return;

    window.tinymce.init({
      selector: selector,
      height: 380,
      menubar: "file edit view insert format tools table",
      plugins: "advlist lists table code image link autolink",
      toolbar:
        "undo redo | blocks fontfamily fontsize | bold italic underline | " +
        "alignleft aligncenter alignright alignjustify | bullist numlist | " +
        "table | salintemplate kodeisian | code",
      branding: true,
      promotion: false,
      toolbar_mode: "wrap",
      license_key: "gpl",
      content_style: "body { font-family: Arial, sans-serif; font-size: 12pt; }",
      setup: function (editor) {
        // Dropdown "Kode Isian" — sisip placeholder di posisi kursor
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

        // Dropdown "Salin Template" — ganti isi dengan template standar
        editor.ui.registry.addMenuButton("salintemplate", {
          text: "Salin Template",
          fetch: function (callback) {
            callback([{
              type: "menuitem",
              text: "Template Standar",
              onAction: function () { editor.setContent(template); },
            }]);
          },
        });
      },
    });
  }

  document.addEventListener("DOMContentLoaded", function () {
    setupEditor("#tplHeader", TEMPLATE_HEADER);
    setupEditor("#tplFooter", TEMPLATE_FOOTER);

    // Tombol "Kembalikan Standar" per tab → isi ulang editor dengan template standar
    document.querySelectorAll("[data-reset-editor]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        var target = btn.getAttribute("data-reset-editor");
        var ed = window.tinymce && window.tinymce.get(target.replace("#", ""));
        if (!ed) return;
        ed.setContent(target === "#tplHeader" ? TEMPLATE_HEADER : TEMPLATE_FOOTER);
      });
    });
  });
})();

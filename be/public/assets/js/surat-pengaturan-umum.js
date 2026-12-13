/* ==========================================================================
   Smart Desa — surat-pengaturan-umum.js (BE) · Pengaturan Umum Surat
   TinyMCE 6 (CDN, license_key 'gpl') untuk template Header & Footer:
     • "Kode Isian" (bertingkat per kelompok) — daftar dari
       <script id="kodeIsianData"> (KodeIsianRegistry::untukEditor()).
     • "Salin Template" / tombol "Kembalikan Standar" → isi dari textarea[data-standar].
   Simpan lewat SD.formGuard (popup konfirmasi); TinyMCE disalin ke textarea
   (triggerSave) sebelum validasi.
   ========================================================================== */
(function () {
  "use strict";

  document.addEventListener("DOMContentLoaded", function () {
    var daftar = [];
    try { daftar = JSON.parse((document.getElementById("kodeIsianData") || {}).textContent || "[]"); } catch (_) { daftar = []; }
    var kelompok = daftar.map(function (k) { return k.kelompok; }).filter(function (g, i, a) { return a.indexOf(g) === i; });

    document.querySelectorAll(".js-tpl-editor").forEach(function (ta) {
      if (typeof window.tinymce === "undefined") return;
      var standar = ta.getAttribute("data-standar") || "";
      window.tinymce.init({
        target: ta,
        height: 380,
        menubar: "file edit view insert format tools table",
        plugins: "advlist lists table code image link autolink",
        toolbar:
          "undo redo | blocks fontfamily fontsize | bold italic underline | " +
          "alignleft aligncenter alignright alignjustify | bullist numlist | " +
          "table | salintemplate kodeisian | code",
        promotion: false,
        toolbar_mode: "wrap",
        license_key: "gpl",
        content_style: "body { font-family: Arial, sans-serif; font-size: 12pt; }",
        setup: function (editor) {
          editor.ui.registry.addMenuButton("kodeisian", {
            text: "Kode Isian",
            fetch: function (cb) {
              cb(kelompok.map(function (g) {
                return {
                  type: "nestedmenuitem", text: g,
                  getSubmenuItems: function () {
                    return daftar.filter(function (k) { return k.kelompok === g; }).map(function (k) {
                      return { type: "menuitem", text: "[" + k.kode + "] — " + k.keterangan,
                        onAction: function () { editor.insertContent("[" + k.kode + "]"); } };
                    });
                  },
                };
              }));
            },
          });
          editor.ui.registry.addMenuButton("salintemplate", {
            text: "Salin Template",
            fetch: function (cb) {
              cb([{ type: "menuitem", text: "Template Standar", onAction: function () { editor.setContent(standar); } }]);
            },
          });
        },
      });
    });

    document.querySelectorAll("[data-reset-editor]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        var ta = document.querySelector(btn.getAttribute("data-reset-editor"));
        var ed = ta && window.tinymce && window.tinymce.get(ta.id);
        if (ed) ed.setContent(ta.getAttribute("data-standar") || "");
      });
    });

    document.querySelectorAll(".js-pengaturan-form").forEach(function (form) {
      window.SD && window.SD.formGuard(form, {
        entity: (form.dataset.label || "pengaturan").toLowerCase() + " surat",
        isEdit: true,
        beforeValidate: function () { if (window.tinymce) window.tinymce.triggerSave(); },
        detail: function () { return "Berlaku untuk surat yang dicetak setelah ini."; },
      });
    });
  });
})();

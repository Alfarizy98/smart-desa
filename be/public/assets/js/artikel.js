/* ==========================================================================
   Smart Desa — Village Information System
   artikel.js · Halaman daftar Artikel (Aplikasi Web) — versi Laravel.

   Pemilihan baris + bulk bar ditangani list-ux.js (#tableBody/#bulkBar).
   File ini:
     1. Modal Hapus (#deleteModal): data-action + data-nama dari tombol.
     2. Aksi massal (Terbitkan / Hapus Terpilih): popup konfirmasi SD.confirm,
        lalu id terpilih disalin ke form tersembunyi dan dikirim natif.
   ========================================================================== */
(function () {
  "use strict";

  const $  = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));

  document.addEventListener("DOMContentLoaded", () => {
    const del = $("#deleteModal");
    del && del.addEventListener("show.bs.modal", (ev) => {
      const t = ev.relatedTarget;
      if (!t) return;
      if (t.dataset.action) $("#deleteForm").action = t.dataset.action;
      $("#deleteNama").textContent = t.dataset.nama || "-";
    });

    const terpilih = () => $$('#tableBody input[type="checkbox"]:checked').map((c) => c.value);

    const AKSI = {
      terbit: {
        form: "#bulkTerbitForm",
        title: (n) => `Terbitkan ${n} artikel?`,
        message: "Artikel draf yang dipilih akan tampil di web publik. Artikel yang sudah terbit tidak berubah.",
        icon: "bi-globe2", tint: "tint-green", confirmText: "Ya, terbitkan", confirmClass: "btn-primary",
      },
      hapus: {
        form: "#bulkHapusForm",
        title: (n) => `Hapus ${n} artikel?`,
        message: "Artikel yang dipilih akan dihapus dari web publik dan tidak dapat dikembalikan.",
        icon: "bi-trash", tint: "tint-rose", confirmText: "Ya, hapus", confirmClass: "btn-danger",
      },
    };

    $$("[data-bulk]").forEach((btn) => btn.addEventListener("click", async () => {
      const ids = terpilih();
      const aksi = AKSI[btn.dataset.bulk];
      if (!ids.length || !aksi) return;
      const ok = await window.SD.confirm({
        title: aksi.title(ids.length), message: aksi.message,
        icon: aksi.icon, tint: aksi.tint, confirmText: aksi.confirmText, confirmClass: aksi.confirmClass,
        cancelText: "Batal",
      });
      if (!ok) return;
      const form = $(aksi.form);
      ids.forEach((id) => {
        const inp = document.createElement("input");
        inp.type = "hidden"; inp.name = "pilih[]"; inp.value = id;
        form.appendChild(inp);
      });
      form.submit();
    }));
  });
})();

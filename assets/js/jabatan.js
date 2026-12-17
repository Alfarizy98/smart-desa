/* ==========================================================================
   Smart Desa — jabatan.js · List master jabatan.
   Filter/urut/pagination = server. JS hanya UX:
   1. Modal Rincian (#detailModal) diisi dari tombol pemicu [data-jabatan] (JSON).
   2. Modal Hapus (#deleteModal): data-action + data-nama.
   ========================================================================== */
(function () {
  "use strict";

  const $  = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));

  document.addEventListener("DOMContentLoaded", () => {
    const detail = $("#detailModal");
    detail && detail.addEventListener("show.bs.modal", (ev) => {
      const t = ev.relatedTarget;
      if (!t || !t.dataset.jabatan) return;
      const d = JSON.parse(t.dataset.jabatan);
      $$("[data-detail]", detail).forEach((el) => {
        const f = el.dataset.detail;
        if (f === "bagan_warna") {
          el.replaceChildren(Object.assign(document.createElement("span"), {
            className: "color-swatch me-1", style: `background:${d.bagan_warna}`,
          }), document.createTextNode(d.bagan_warna));
        } else if (f === "status") {
          el.replaceChildren(Object.assign(document.createElement("span"), {
            className: `badge-soft ${d.status === "Aktif" ? "is-active" : "is-inactive"}`, textContent: d.status,
          }));
        } else if (f === "pegawai") {
          el.textContent = `${d.pegawai} orang`;
        } else {
          el.textContent = d[f] ?? "-";
        }
      });
      const edit = $("#detailEdit");
      if (edit) edit.href = d.edit;
    });

    const del = $("#deleteModal");
    del && del.addEventListener("show.bs.modal", (ev) => {
      const t = ev.relatedTarget;
      if (!t) return;
      const f = $("#deleteForm");
      if (f && t.dataset.action) f.action = t.dataset.action;
      const h = $("#deleteLabel");
      if (h && t.dataset.nama) h.textContent = `Hapus jabatan ${t.dataset.nama}?`;
    });
  });
})();

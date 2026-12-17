/* ==========================================================================
   Smart Desa — pemerintah-desa.js · List perangkat (aparatur) desa.
   Filter/urut/pagination = server. JS hanya UX:
   1. Modal Rincian (#detailModal) diisi dari tombol pemicu [data-perangkat] (JSON).
   2. Modal Hapus (#deleteModal): data-action + data-nama. Perangkat aktif
      (data-aktif="1") tidak bisa dihapus → tombol Hapus disembunyikan + penjelasan
      (server tetap menolak bila dipaksa).
   ========================================================================== */
(function () {
  "use strict";

  const $  = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));

  const badge = (el, aktif, teks) => {
    el.className = `badge-soft ${aktif ? "is-active" : "is-inactive"}`;
    el.textContent = teks;
  };

  document.addEventListener("DOMContentLoaded", () => {
    const detail = $("#detailModal");
    detail && detail.addEventListener("show.bs.modal", (ev) => {
      const t = ev.relatedTarget;
      if (!t || !t.dataset.perangkat) return;
      const d = JSON.parse(t.dataset.perangkat);
      $$("[data-detail]", detail).forEach((el) => { el.textContent = d[el.dataset.detail] || "-"; });
      // Tampilkan hanya identitas kepegawaian yang terisi: NIP (+ Pangkat/Golongan) untuk ASN, NIPD untuk perangkat
      const tampil = { nip: !!d.nip, pangkat_golongan: !!d.nip, nipd: !!d.nipd };
      $$("[data-detail-row]", detail).forEach((row) => {
        const f = row.dataset.detailRow;
        if (f in tampil) row.classList.toggle("d-none", !tampil[f]);
      });
      const foto = $("#detailFoto");
      if (foto) { foto.src = d.foto; foto.alt = `Foto ${d.nama}`; }
      const nama = $("#detailNama");
      if (nama) nama.textContent = d.nama;
      const jab = $("#detailJabatan");
      if (jab) badge(jab, d.aktif, d.jabatan);
      const st = $("#detailStatus");
      if (st) badge(st, d.aktif, d.status);
      const edit = $("#detailEdit");
      if (edit) edit.href = d.edit;
      const bio = $("#detailBiodata");
      if (bio) bio.href = d.biodata;
    });

    const del = $("#deleteModal");
    del && del.addEventListener("show.bs.modal", (ev) => {
      const t = ev.relatedTarget;
      if (!t) return;
      const f = $("#deleteForm");
      if (f && t.dataset.action) f.action = t.dataset.action;
      const aktif = t.dataset.aktif === "1";
      const h = $("#deleteLabel");
      if (h && t.dataset.nama) h.textContent = aktif ? `${t.dataset.nama} masih aktif` : `Hapus perangkat ${t.dataset.nama}?`;
      const info = $("#deleteInfo");
      if (info) info.textContent = aktif
        ? "Perangkat aktif tidak dihapus agar riwayat jabatan terjaga. Ubah data lalu isi Nomor & Tanggal Keputusan Pemberhentian — status otomatis menjadi Nonaktif."
        : "Data yang dihapus tidak dapat dikembalikan.";
      const btn = f && $("button[type=submit]", f);
      if (btn) btn.classList.toggle("d-none", aktif);
    });
  });
})();

/* ==========================================================================
   Smart Desa — surat-permohonan.js (BE) · Permohonan Surat
   Mengisi modal aksi per baris lewat data-* pada pemicu:
     data-action (URL PUT status / DELETE), data-nama, data-status (catatanModal).
   ========================================================================== */
(function () {
  "use strict";

  const isi = (modalId, fn) => {
    const m = document.getElementById(modalId);
    m && m.addEventListener("show.bs.modal", (ev) => { if (ev.relatedTarget) fn(m, ev.relatedTarget.dataset); });
  };

  document.addEventListener("DOMContentLoaded", () => {
    const pesan = (m, d) => {
      const p = m.querySelector("[data-pesan]");
      if (p && d.nama) p.textContent = p.dataset.pesan.replace("{nama}", d.nama);
    };
    // Sudah Diambil: action + pesan bernama
    isi("selesaikanModal", (m, d) => { m.querySelector("form").action = d.action || "#"; pesan(m, d); });
    // Ditandatangani: data-pdf (URL unggah, kosong bila tak ada arsip suratnya), data-action (tanpa unggah)
    isi("tandatanganModal", (m, d) => {
      const pdf = m.querySelector("#pdfForm"), ambil = m.querySelector("#ambilForm");
      pdf.hidden = !d.pdf;
      pdf.action = d.pdf || "#";
      pdf.reset();
      ambil.hidden = !d.action;
      ambil.action = d.action || "#";
      pesan(m, d);
    });

    // Belum Lengkap / Dibatalkan: wajib catatan
    isi("catatanModal", (m, d) => {
      const form = m.querySelector("form");
      form.action = d.action || "#";
      form.classList.remove("was-validated");
      form.querySelector('[name="status"]').value = d.status || "";
      form.querySelector('[name="catatan"]').value = "";
      m.querySelector("#catatanLabel").textContent =
        d.status === "Dibatalkan" ? "Batalkan Permohonan" : "Tandai Belum Lengkap";
      m.querySelector("#catatanInfo").textContent = d.status === "Dibatalkan"
        ? `Permohonan a.n. ${d.nama || ""} akan dibatalkan. Tuliskan alasannya.`
        : `Permohonan a.n. ${d.nama || ""} dikembalikan ke pemohon untuk dilengkapi.`;
    });
    const catatanForm = document.getElementById("catatanForm");
    catatanForm && catatanForm.addEventListener("submit", (e) => {
      if (!catatanForm.checkValidity()) { e.preventDefault(); catatanForm.classList.add("was-validated"); }
    });

    // Hapus
    isi("deleteModal", (m, d) => {
      document.getElementById("deleteForm").action = d.action || "#";
      document.getElementById("deleteNama").textContent =
        `Permohonan ${d.nama || ""} akan dihapus permanen. Surat yang sudah terbit tetap ada di arsip.`;
    });
  });
})();

/* ==========================================================================
   Smart Desa — pengaduan.js (Blade)
   - Index: modal Hapus diisi kode tiket + action dari tombol pemicu.
   - Detail: popup konfirmasi/error (SD.formGuard) untuk Tambah Tanggapan
     dan Ubah Status; status yang sama dengan status saat ini ditolak di klien.
   ========================================================================== */
(function () {
  "use strict";

  document.addEventListener("DOMContentLoaded", () => {
    const deleteModal = document.getElementById("deleteModal");
    if (deleteModal) {
      deleteModal.addEventListener("show.bs.modal", (event) => {
        const trigger = event.relatedTarget;
        const kode = trigger && trigger.dataset ? trigger.dataset.kode : null;
        const target = document.getElementById("deleteKode");
        if (target) target.textContent = kode || "-";
        const form = document.getElementById("deleteForm");
        if (form && trigger && trigger.dataset.action) form.action = trigger.dataset.action;
      });
    }

    if (!window.SD || !window.SD.formGuard) return;

    const tanggapan = document.getElementById("tanggapanForm");
    if (tanggapan) {
      const isi = tanggapan.querySelector("[name=isi]");
      window.SD.formGuard(tanggapan, {
        entity: "tanggapan",
        beforeValidate: () => isi.setCustomValidity(isi.value.trim() ? "" : "kosong"),
        detail: () => isi.value.trim().slice(0, 120) + (isi.value.trim().length > 120 ? "…" : ""),
      });
    }

    const status = document.getElementById("statusForm");
    if (status) {
      const sel = status.querySelector("[name=status]");
      const kini = status.dataset.status;
      window.SD.formGuard(status, {
        entity: "status pengaduan",
        isEdit: true,
        beforeValidate: () => sel.setCustomValidity(sel.value === kini ? "sama" : ""),
        detail: () => `${kini} → ${sel.value}`,
      });
      sel.addEventListener("change", () => sel.setCustomValidity(""));
    }
  });
})();

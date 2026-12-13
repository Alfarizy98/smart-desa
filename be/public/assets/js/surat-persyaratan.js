/* ==========================================================================
   Smart Desa — surat-persyaratan.js (BE) · Daftar Persyaratan
   Satu modal #persyaratanModal untuk Tambah & Ubah:
     pemicu data-mode="tambah" → form kosong (POST store)
     pemicu data-mode="ubah" + data-syarat='{…}' → isi form (PUT update)
   Validasi gagal di server → modal dibuka ulang otomatis (data-buka-ulang)
   dengan old input. Simpan lewat SD.formGuard (popup error/konfirmasi).
   ========================================================================== */
(function () {
  "use strict";

  document.addEventListener("DOMContentLoaded", () => {
    const modal = document.getElementById("persyaratanModal");
    if (!modal) return;
    const form = document.getElementById("persyaratanForm");
    const judul = modal.querySelector(".modal-title span");
    const set = (name, v) => { const el = form.querySelector(`[name="${name}"]`); if (el) el.value = v ?? ""; };
    const radio = (name, v) => form.querySelectorAll(`[name="${name}"]`).forEach((r) => { r.checked = r.value === String(v); });

    modal.addEventListener("show.bs.modal", (ev) => {
      const t = ev.relatedTarget;
      if (!t) return; // dibuka ulang setelah error validasi → pertahankan old input
      form.classList.remove("was-validated");
      form.querySelectorAll(".is-invalid").forEach((el) => el.classList.remove("is-invalid"));
      const ubah = t.dataset.mode === "ubah";
      const d = ubah ? JSON.parse(t.dataset.syarat || "{}") : {};

      form.action = ubah ? d.action : modal.dataset.store;
      set("_method", ubah ? "PUT" : "POST");
      set("form_mode", ubah ? "ubah" : "tambah");
      set("syarat_id", ubah ? d.id : "");
      set("nama", d.nama);
      set("kode", ubah ? d.kode : modal.dataset.kodeBaru);
      set("keterangan", d.keterangan);
      radio("wajib", ubah ? d.wajib : "1");
      radio("status", ubah ? d.status : "Aktif");
      const pilih = new Set((d.jenis_surat || []).map(String));
      form.querySelectorAll('[name="jenis_surat[]"]').forEach((c) => { c.checked = pilih.has(c.value); });
      judul.textContent = ubah ? "Ubah Persyaratan" : "Tambah Persyaratan";
    });

    if (modal.dataset.bukaUlang && window.bootstrap) {
      judul.textContent = modal.dataset.bukaUlang === "ubah" ? "Ubah Persyaratan" : "Tambah Persyaratan";
      window.bootstrap.Modal.getOrCreateInstance(modal).show();
    }

    window.SD && window.SD.formGuard(form, {
      entity: "persyaratan",
      // getter: formGuard membaca isEdit saat submit → judul konfirmasi ikut mode
      get isEdit() { return form.querySelector('[name="form_mode"]').value === "ubah"; },
      detail: () => `${form.querySelector('[name="kode"]').value} — ${form.querySelector('[name="nama"]').value}`,
    });

    const del = document.getElementById("deletePersyaratanModal");
    del && del.addEventListener("show.bs.modal", (ev) => {
      const t = ev.relatedTarget; if (!t) return;
      document.getElementById("deleteForm").action = t.dataset.action || "#";
      document.getElementById("deleteNama").textContent =
        `Persyaratan "${t.dataset.nama || ""}" akan dihapus dari semua jenis surat.`;
    });
  });
})();

/* ==========================================================================
   Smart Desa — Village Information System
   wilayah.js · Wilayah Administratif (Dusun / RW / RT) — satu file 3 level.

   1. Satu modal (form.js-wilayah-form) untuk Tambah & Ubah:
      - tombol "Tambah"  → mode tambah (POST wilayah.store, _method nonaktif)
      - tombol Edit baris → data-action (URL update) + data-wilayah (JSON
        {id, nama, nik_ketua, ketua_text}) → mode ubah (_method=PUT aktif).
   2. Modal Hapus (#deleteModal): data-action + data-nama.
   3. Simpan WAJIB lewat SD.formGuard (popup error / konfirmasi).
   4. Modal ber-[data-auto-open] dibuka ulang setelah error validasi server
      — SETELAH popup #sdServerErrors ditutup agar tidak bertumpuk.
   ========================================================================== */
(function () {
  "use strict";

  const $  = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));

  document.addEventListener("DOMContentLoaded", () => {
    const form = $("form.js-wilayah-form");
    if (!form) return;
    const modal = form.closest(".modal");
    const metode = $('[name="_method"]', form);
    const judul = $(".js-modal-judul", modal);
    const label = form.dataset.label || "wilayah";
    const namaField = $('[name="dusun"], [name="rw"], [name="rt"]', form);
    const ketua = $('[name="nik_ketua"]', form);

    function bersihkanValidasi() {
      form.classList.remove("was-validated");
      $$(".is-invalid", form).forEach((el) => el.classList.remove("is-invalid"));
    }

    function setKetua(nik, teks) {
      const ts = ketua && ketua.tomselect;
      if (!ts) { if (ketua) ketua.value = nik || ""; return; }
      ts.clear(true);
      if (nik) {
        ts.addOption({ nik: nik, text: teks || nik });
        ts.setValue(nik, true);
      }
    }

    /* ---- 1. Mode tambah / ubah ditentukan tombol pemicu ---- */
    modal.addEventListener("show.bs.modal", (ev) => {
      const t = ev.relatedTarget;
      if (!t) return; // dibuka ulang setelah error → isian dirender server
      bersihkanValidasi();
      const d = t.dataset.wilayah ? JSON.parse(t.dataset.wilayah) : null;
      $('[name="_modal"]', form).value = d ? "edit" : "add";
      $('[name="_id"]', form).value = d ? d.id : "";
      metode.disabled = !d;
      form.action = d ? t.dataset.action : form.dataset.store;
      if (judul) judul.textContent = d ? judul.dataset.ubah : judul.dataset.tambah;
      if (namaField) namaField.value = d ? d.nama : "";
      setKetua(d && d.nik_ketua, d && d.ketua_text);
    });

    /* ---- 2. Modal Hapus ---- */
    const del = $("#deleteModal");
    del && del.addEventListener("show.bs.modal", (ev) => {
      const t = ev.relatedTarget;
      if (!t) return;
      const f = $("#deleteForm");
      if (f && t.dataset.action) f.action = t.dataset.action;
      const judulHapus = $("#deleteLabel");
      if (judulHapus && t.dataset.nama) judulHapus.textContent = `Hapus ${t.dataset.nama}?`;
    });

    /* ---- 3. Simpan lewat formGuard ---- */
    window.SD.formGuard(form, {
      entity: label,
      get isEdit() { return !metode.disabled; },
      detail() {
        const n = namaField && namaField.value.trim();
        return n ? (label === "Dusun" ? n : `${label} ${n}`) : "";
      },
    });

    /* ---- 4. Buka ulang modal setelah error validasi server ---- */
    if (modal.hasAttribute("data-auto-open") && window.bootstrap) {
      const buka = () => window.bootstrap.Modal.getOrCreateInstance(modal).show();
      const dlg = $("#sdDialog");
      if ($("#sdServerErrors") && dlg) {
        dlg.addEventListener("hidden.bs.modal", buka, { once: true });
      } else {
        buka();
      }
    }
  });
})();

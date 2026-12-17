/* ==========================================================================
   Smart Desa — pemerintah-desa-form.js · Form perangkat desa.
   1. Pilih penduduk (#fmNik) → isi otomatis nama, tempat/tgl lahir, jenis
      kelamin, agama, pendidikan dari data penduduk (data-detail-url = cari?detail=1).
   2. Placeholder "Nama dengan Gelar" mengikuti gelar + nama (server menyusun
      otomatis bila dikosongkan).
   3. Tanggal SK pemberhentian ≤ hari ini → status Nonaktif (server juga memaksa).
   Validasi & popup simpan = form-ux.js (SD.formGuard).
   ========================================================================== */
(function () {
  "use strict";

  const $ = (s, c = document) => c.querySelector(s);

  const setVal = (sel, v) => {
    const el = $(sel);
    if (!el || v == null || v === "") return;
    if (el.tomselect) el.tomselect.setValue(v, true);
    else el.value = v;
    el.dispatchEvent(new Event("change", { bubbles: true }));
  };

  document.addEventListener("DOMContentLoaded", () => {
    const nik = $("#fmNik");
    nik && nik.addEventListener("change", () => {
      const v = nik.value;
      const url = nik.dataset.detailUrl;
      if (!v || !url) return;
      fetch(`${url}&q=${encodeURIComponent(v)}`, { headers: { Accept: "application/json" } })
        .then((r) => r.json())
        .then((items) => {
          const d = (items || []).find((it) => it.nik === v);
          if (!d) return;
          setVal("#fmNama", d.nama);
          setVal("#fmTempat", d.tempat_lahir);
          setVal("#fmTgl", d.tanggal_lahir);
          setVal("#fmAgama", d.agama);
          setVal("#fmPend", d.pendidikan);
          const jk = d.jenis_kelamin && $(`#fmSex${d.jenis_kelamin}`);
          if (jk) { jk.checked = true; jk.dispatchEvent(new Event("change", { bubbles: true })); }
          const err = $("#sexError");
          if (jk && err) err.classList.add("d-none");
          susunGelar();
        })
        .catch(() => {});
    });

    // 2. Pratinjau nama bergelar sebagai placeholder
    const namaGelar = $("#fmNamaGelar");
    function susunGelar() {
      if (!namaGelar) return;
      const depan = ($("#fmGelarDepan") || {}).value || "";
      const nama = ($("#fmNama") || {}).value || "";
      const belakang = ($("#fmGelarBelakang") || {}).value || "";
      const s = `${depan.trim()} ${nama.trim()}`.trim() + (belakang.trim() ? `, ${belakang.trim()}` : "");
      namaGelar.placeholder = s || "mis. H. Sudirman, S.Sos";
    }
    ["#fmGelarDepan", "#fmNama", "#fmGelarBelakang"].forEach((s) => {
      const el = $(s);
      el && el.addEventListener("input", susunGelar);
    });
    susunGelar();

    // 3. SK pemberhentian berlaku → Nonaktif
    const berhenti = $("#fmTglBerhenti");
    const status = $("#fmStatus");
    const cekBerhenti = () => {
      const v = berhenti.value;
      const hariIni = new Date().toISOString().slice(0, 10);
      if (/^\d{4}-\d{2}-\d{2}$/.test(v) && v <= hariIni && status) setVal("#fmStatus", "Nonaktif");
    };
    if (berhenti) {
      berhenti.addEventListener("change", cekBerhenti);
      const dp = $("#dp-fmTglBerhenti");
      dp && dp.addEventListener("change.td", () => setTimeout(cekBerhenti, 0));
    }
  });
})();

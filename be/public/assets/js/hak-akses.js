/* ==========================================================================
   Smart Desa — hak-akses.js · Peran + matriks izin (BE).
   1. Modal Ubah diisi dari tombol [data-hak] (JSON): nama, deskripsi, status,
      matriks perm[modul][]. Peran inti (Super Admin) → matriks terkunci penuh.
   2. "Pilih Semua" per tabel; centang Tambah/Ubah/Hapus otomatis centang Lihat,
      hapus centang Lihat melepas aksi lain di baris itu.
   3. Simpan lewat SD.formGuard; modal yang gagal divalidasi server dibuka lagi.
   ========================================================================== */
(function () {
  "use strict";

  const $  = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));

  function isiMatriks(table, izin, kunci) {
    $$('input[type="checkbox"]', table).forEach((cb) => {
      const modul = cb.name.slice(5, -3); // perm[xxx][]
      cb.checked = kunci || (izin[modul] || []).includes(cb.value);
      cb.disabled = kunci;
    });
  }

  function setSelectValue(el, val) {
    if (!el) return;
    if (el.tomselect) {
      el.tomselect.setValue(String(val ?? ""), true);
    } else {
      el.value = String(val ?? "");
    }
  }

  function isiEdit(d) {
    const form = $("#editHakForm");
    form.action = d.action;
    form.classList.remove("was-validated");
    $('[name="_modal"]', form).value = "edit:" + d.id;
    $("#editNama").value = d.nama ?? "";
    $("#editDeskripsi").value = d.deskripsi ?? "";
    const jab = $("#editJabatan");
    const inti = !!d.inti;
    setSelectValue(jab, inti ? "" : (d.jabatan_id ?? ""));
    if (jab) {
      jab.disabled = inti;
      if (jab.tomselect) inti ? jab.tomselect.disable() : jab.tomselect.enable();
    }
    $(d.status === "Nonaktif" ? "#editStNonaktif" : "#editStAktif").checked = true;
    $$('[name="status"]', form).forEach((r) => { r.disabled = inti && !r.checked; });
    $("#editInti").classList.toggle("d-none", !inti);
    const all = $('.js-check-all[data-target="#editPermTable"]');
    if (all) all.disabled = inti;
    isiMatriks($("#editPermTable"), d.izin || {}, inti);
  }

  document.addEventListener("DOMContentLoaded", () => {
    // Pilih Semua (toggle: bila semua sudah tercentang → kosongkan)
    $$(".js-check-all").forEach((btn) => btn.addEventListener("click", () => {
      const boxes = $$('input[type="checkbox"]:not(:disabled)', $(btn.dataset.target));
      const semua = boxes.every((b) => b.checked);
      boxes.forEach((b) => { b.checked = !semua; });
    }));

    // Ketergantungan Lihat ↔ aksi lain dalam satu baris
    $$(".perm-table").forEach((table) => table.addEventListener("change", (e) => {
      const cb = e.target;
      if (!cb.matches('input[type="checkbox"]')) return;
      const baris = $$('input[type="checkbox"]', cb.closest("tr"));
      if (cb.value !== "lihat" && cb.checked) {
        const lihat = baris.find((b) => b.value === "lihat");
        if (lihat) lihat.checked = true;
      } else if (cb.value === "lihat" && !cb.checked) {
        baris.forEach((b) => { b.checked = false; });
      }
    }));

    // Auto-isi nama & deskripsi saat memilih Jabatan di modal Tambah (tetap bisa dicustom)
    const addJab = $("#addJabatan");
    if (addJab) {
      let lastAutoNama = "";
      let lastAutoDesk = "";
      addJab.addEventListener("change", () => {
        const opt = addJab.selectedOptions[0];
        if (!opt || !opt.value) return;
        const namaEl = $("#addNama");
        const deskEl = $("#addDeskripsi");
        const jNama = opt.dataset.nama || "";
        const jTupoksi = opt.dataset.tupoksi || "";
        if (!namaEl.value.trim() || namaEl.value === lastAutoNama) {
          namaEl.value = jNama;
          lastAutoNama = jNama;
        }
        if ((!deskEl.value.trim() || deskEl.value === lastAutoDesk) && jTupoksi) {
          deskEl.value = jTupoksi.slice(0, 255);
          lastAutoDesk = deskEl.value;
        }
      });
    }

    const editModal = $("#editHakModal");
    editModal && editModal.addEventListener("show.bs.modal", (ev) => {
      const t = ev.relatedTarget;
      if (t && t.dataset.hak) isiEdit(JSON.parse(t.dataset.hak));
    });

    const del = $("#deleteHakModal");
    del && del.addEventListener("show.bs.modal", (ev) => {
      const t = ev.relatedTarget;
      if (!t) return;
      $("#deleteHakForm").action = t.dataset.action;
      $("#deleteNama").textContent = t.dataset.nama || "-";
    });

    const jumlah = (form) => $$('input[type="checkbox"]:checked', form).length;
    if (window.SD && window.SD.formGuard) {
      window.SD.formGuard($("#addHakForm"), {
        entity: "hak akses",
        detail: () => $("#addNama").value + " · " + jumlah($("#addHakForm")) + " izin",
      });
      window.SD.formGuard($("#editHakForm"), {
        entity: "hak akses", isEdit: true,
        detail: () => $("#editNama").value + " · " + jumlah($("#editHakForm")) + " izin",
      });
    }

    const lamaEl = $("#hakAksesLama");
    const lama = lamaEl ? JSON.parse(lamaEl.textContent || "null") : null;
    if (!lama || !window.bootstrap) return;
    if (lama.modal === "tambah") {
      bootstrap.Modal.getOrCreateInstance($("#addHakModal")).show();
    } else if (String(lama.modal).startsWith("edit:")) {
      const id = String(lama.modal).slice(5);
      const btn = $$("[data-hak]").find((b) => String(JSON.parse(b.dataset.hak).id) === id);
      if (!btn) return;
      const d = JSON.parse(btn.dataset.hak);
      const i = lama.input || {};
      isiEdit({
        ...d,
        nama: i.nama ?? d.nama, jabatan_id: i.jabatan_id ?? d.jabatan_id,
        deskripsi: i.deskripsi ?? d.deskripsi, status: i.status ?? d.status,
        izin: i.perm ?? {},
      });
      bootstrap.Modal.getOrCreateInstance(editModal).show();
    }
  });
})();

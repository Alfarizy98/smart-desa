/* ==========================================================================
   Smart Desa — Village Information System
   surat-pengaturan.js · Halaman Pengaturan Surat (daftar jenis surat).
   File SAMA untuk prototipe HTML & Laravel (be/public/assets/js).

   1. Pilih baris (checkbox) → bulk bar; form .js-bulk-form menerima id
      terpilih sbg <input name="ids[]"> + popup konfirmasi (SD.confirm).
   2. Modal Ubah (#editSuratModal) diisi dari tombol pemicu:
      data-action (URL update) + data-jenis (JSON nilai field).
   3. Modal Hapus (#deleteSuratModal): data-action + data-nama.
   4. Simpan modal Tambah/Ubah (form.js-jenis-form) WAJIB lewat SD.formGuard.
      <form data-demo> (HTML statis) → tidak dikirim.
   5. Modal ber-[data-auto-open] dibuka saat load (setelah error validasi
      server — Blade merender ulang isian lama).
   ========================================================================== */
(function () {
  "use strict";

  const $  = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));

  document.addEventListener("DOMContentLoaded", () => {
    /* ---- 1. Pilih baris & aksi massal ---- */
    const body = $("#suratJenisBody");
    const bulkBar = $("#bulkBar");
    const checkAll = $("#checkAll");
    const bulkCount = $("#bulkCount");
    const rowChecks = () => $$('#suratJenisBody input[type="checkbox"]');
    const terpilih = () => rowChecks().filter((c) => c.checked);

    function sync() {
      const checks = rowChecks();
      const selected = terpilih();
      if (bulkCount) bulkCount.textContent = selected.length;
      if (bulkBar) bulkBar.classList.toggle("show", selected.length > 0);
      checks.forEach((c) => c.closest("tr").classList.toggle("is-selected", c.checked));
      if (checkAll) {
        checkAll.checked = checks.length > 0 && selected.length === checks.length;
        checkAll.indeterminate = selected.length > 0 && selected.length < checks.length;
      }
    }
    checkAll && checkAll.addEventListener("change", () => {
      rowChecks().forEach((c) => { c.checked = checkAll.checked; });
      sync();
    });
    body && body.addEventListener("change", (e) => {
      if (e.target.matches('input[type="checkbox"]')) sync();
    });

    $$(".js-bulk-form").forEach((f) => f.addEventListener("submit", async (e) => {
      e.preventDefault();
      const ids = terpilih().map((c) => c.value);
      if (!ids.length) return;
      const ok = await window.SD.confirm({
        title: f.dataset.confirm || "Lanjutkan?",
        message: `${ids.length} jenis surat dipilih.`,
        confirmText: "Ya, lanjutkan",
        confirmClass: f.hasAttribute("data-danger") ? "btn-danger" : "btn-primary",
        icon: f.hasAttribute("data-danger") ? "bi-trash" : "bi-question-lg",
        tint: f.hasAttribute("data-danger") ? "tint-rose" : "tint-green",
      });
      if (!ok || f.hasAttribute("data-demo")) return;
      $$('input[name="ids[]"]', f).forEach((i) => i.remove());
      ids.forEach((id) => f.insertAdjacentHTML("beforeend", `<input type="hidden" name="ids[]" value="${id}">`));
      HTMLFormElement.prototype.submit.call(f);
    }));

    /* ---- 2. Modal Ubah: isi dari tombol pemicu ---- */
    const setVal = (el, v) => {
      if (!el) return;
      if (el.tomselect) el.tomselect.setValue(v, true); else el.value = v;
    };
    const editModal = $("#editSuratModal");
    editModal && editModal.addEventListener("show.bs.modal", (ev) => {
      const t = ev.relatedTarget;
      if (!t || !t.dataset.jenis) return; // dibuka ulang setelah error → isian dari server
      const d = JSON.parse(t.dataset.jenis);
      const f = $("form", editModal);
      f.classList.remove("was-validated");
      $$(".is-invalid", f).forEach((el) => el.classList.remove("is-invalid"));
      if (t.dataset.action) f.action = t.dataset.action;
      setVal($('[name="_id"]', f), d.id);
      setVal($('[name="nama"]', f), d.nama);
      setVal($('[name="kode_klasifikasi"]', f), d.kode_klasifikasi);
      setVal($('[name="kategori_surat_id"]', f), d.kategori_surat_id || "");
      setVal($('[name="masa_berlaku"]', f), d.masa_berlaku || "-");
      setVal($('[name="lampiran"]', f), d.lampiran || "");
      $$('[name="status"]', f).forEach((r) => { r.checked = r.value === d.status; });
      const nw = $('input[type="checkbox"][name="boleh_non_warga"]', f);
      if (nw) nw.checked = !!d.boleh_non_warga;
    });

    /* ---- 3. Modal Hapus ---- */
    const delModal = $("#deleteSuratModal");
    delModal && delModal.addEventListener("show.bs.modal", (ev) => {
      const t = ev.relatedTarget;
      if (!t) return;
      const f = $("form", delModal);
      if (f && t.dataset.action) f.action = t.dataset.action;
      const p = $("#deleteSuratNama");
      if (p && t.dataset.nama) {
        p.textContent = `"${t.dataset.nama}" dan templatenya akan dihapus. Arsip surat yang sudah diterbitkan tetap tersimpan.`;
      }
    });

    /* ---- 4. Simpan modal Tambah/Ubah ---- */
    $$("form.js-jenis-form").forEach((f) => {
      window.SD.formGuard(f, {
        entity: "jenis surat",
        isEdit: f.dataset.mode === "edit",
        detail() {
          const n = $('[name="nama"]', f);
          const k = $('[name="kode_klasifikasi"]', f);
          return [n && n.value.trim(), k && k.value.trim()].filter(Boolean).join(" — ");
        },
        demo: f.hasAttribute("data-demo") ? () => {
          const m = f.closest(".modal");
          if (m && window.bootstrap) window.bootstrap.Modal.getOrCreateInstance(m).hide();
        } : undefined,
      });
    });

    /* ---- 5. Buka ulang modal setelah error validasi server ---- */
    //      Bila ada popup error server (layout.js), modal dibuka SETELAH popup
    //      ditutup ("Periksa isian") agar tidak dua jendela bertumpuk.
    const auto = $(".modal[data-auto-open]");
    if (auto && window.bootstrap) {
      const buka = () => window.bootstrap.Modal.getOrCreateInstance(auto).show();
      const dlg = $("#sdDialog");
      if ($("#sdServerErrors") && dlg) { // popup sedang dibuka (animasi async)
        dlg.addEventListener("hidden.bs.modal", buka, { once: true });
      } else {
        buka();
      }
    }
  });
})();

/* ==========================================================================
   Smart Desa — Village Information System
   surat-kode-isian.js · Halaman Kode Isian (Pengaturan Surat).
   File SAMA untuk prototipe HTML & Laravel (be/public/assets/js).

   1. Tipe (radio .js-tipe) → tampilkan dropdown sumber yang cocok
      (.js-sumber[data-tipe]); yang aktif `required`, lainnya `disabled`
      (tidak divalidasi & tidak dikirim). Tipe manual = tanpa sumber.
   2. Modal Ubah (#editKodeModal) diisi dari tombol pemicu:
      data-action (URL update) + data-kode-isian (JSON nilai field).
   3. Modal Hapus (#deleteKodeModal): data-action + data-nama + data-dipakai.
   4. Simpan WAJIB lewat SD.formGuard. <form data-demo> (HTML statis) → tidak dikirim.
   5. Modal ber-[data-auto-open] dibuka setelah popup error server ditutup.
   ========================================================================== */
(function () {
  "use strict";

  const $  = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));

  const setVal = (el, v) => {
    if (!el) return;
    if (el.tomselect) el.tomselect.setValue(v || "", true); else el.value = v || "";
  };
  const setAktif = (el, aktif) => {
    el.required = aktif;
    el.disabled = !aktif;
    if (el.tomselect) aktif ? el.tomselect.enable() : el.tomselect.disable();
  };

  /* ---- 1. Tipe → dropdown sumber ---- */
  function syncTipe(form) {
    const r = $(".js-tipe:checked", form);
    const tipe = r ? r.value : "manual";
    $$(".js-sumber", form).forEach((box) => {
      const aktif = box.dataset.tipe === tipe;
      box.hidden = !aktif;
      const sel = $("select", box);
      if (sel) setAktif(sel, aktif);
    });
    $$(".js-tipe-hint", form).forEach((h) => { h.hidden = h.dataset.tipe !== tipe; });
    // Manual: bentuk isian + contoh; daftar pilihan hanya untuk bentuk "pilihan"
    const manual = $(".js-manual", form);
    if (!manual) return;
    manual.hidden = tipe !== "manual";
    $$("select, input", manual).forEach((el) => { el.disabled = tipe !== "manual"; });
    const bentuk = $(".js-bentuk", form);
    const pilihan = $(".js-pilihan", form);
    const pakai = tipe === "manual" && bentuk && bentuk.value === "pilihan";
    pilihan.hidden = !pakai;
    setAktif($("textarea", pilihan), pakai);
  }

  document.addEventListener("DOMContentLoaded", () => {
    $$("form.js-kode-form").forEach((f) => {
      $$(".js-tipe", f).forEach((r) => r.addEventListener("change", () => syncTipe(f)));
      const bentuk = $(".js-bentuk", f);
      bentuk && bentuk.addEventListener("change", () => syncTipe(f));
      // select.js (Tom Select) dimuat paling akhir → sinkron ulang setelahnya
      setTimeout(() => syncTipe(f), 0);
    });

    /* ---- 2. Modal Ubah ---- */
    const editModal = $("#editKodeModal");
    editModal && editModal.addEventListener("show.bs.modal", (ev) => {
      const t = ev.relatedTarget;
      if (!t || !t.dataset.kodeIsian) return; // dibuka ulang setelah error → isian dari server
      const d = JSON.parse(t.dataset.kodeIsian);
      const f = $("form", editModal);
      f.classList.remove("was-validated");
      $$(".is-invalid", f).forEach((el) => el.classList.remove("is-invalid"));
      if (t.dataset.action) f.action = t.dataset.action;
      setVal($('[name="_id"]', f), d.id);
      setVal($('[name="kode"]', f), d.kode);
      setVal($('[name="keterangan"]', f), d.keterangan);
      $$(".js-tipe", f).forEach((r) => { r.checked = r.value === d.tipe; });
      $$(".js-sumber select", f).forEach((s) => setVal(s, ""));
      setVal($('[name="jenis_input"]', f), d.jenis_input || "teks");
      setVal($('[name="pilihan"]', f), d.pilihan);
      setVal($('[name="petunjuk"]', f), d.petunjuk);
      syncTipe(f);
      setVal($(`[name="sumber_${d.tipe}"]`, f), d.sumber_field);
    });

    /* ---- 3. Modal Hapus ---- */
    const delModal = $("#deleteKodeModal");
    delModal && delModal.addEventListener("show.bs.modal", (ev) => {
      const t = ev.relatedTarget;
      if (!t) return;
      const f = $("form", delModal);
      if (f && t.dataset.action) f.action = t.dataset.action;
      const p = $("#deleteKodeNama");
      const n = parseInt(t.dataset.dipakai || "0", 10);
      if (p) {
        p.textContent = `${t.dataset.nama || "Kode ini"} akan dihapus.` + (n
          ? ` Kode ini dipakai di ${n} template — setelah dihapus, kode tampil apa adanya di surat.`
          : " Tidak ada template yang memakainya.");
      }
    });

    /* ---- 4. Simpan modal Tambah/Ubah ---- */
    $$("form.js-kode-form").forEach((f) => {
      window.SD.formGuard(f, {
        entity: "kode isian",
        isEdit: f.dataset.mode === "edit",
        detail() {
          const k = $('[name="kode"]', f);
          const ket = $('[name="keterangan"]', f);
          return [k && k.value.trim() && `[${k.value.trim().toLowerCase().replace(/\s+/g, "_")}]`, ket && ket.value.trim()]
            .filter(Boolean).join(" — ");
        },
        demo: f.hasAttribute("data-demo") ? () => {
          const m = f.closest(".modal");
          if (m && window.bootstrap) window.bootstrap.Modal.getOrCreateInstance(m).hide();
        } : undefined,
      });
    });

    /* ---- 5. Buka ulang modal setelah error validasi server ---- */
    const auto = $(".modal[data-auto-open]");
    if (auto && window.bootstrap) {
      const buka = () => window.bootstrap.Modal.getOrCreateInstance(auto).show();
      const dlg = $("#sdDialog");
      if ($("#sdServerErrors") && dlg) {
        dlg.addEventListener("hidden.bs.modal", buka, { once: true });
      } else {
        buka();
      }
    }
  });
})();

/* ==========================================================================
   Smart Desa — Village Information System
   penduduk-select.js · Dropdown penduduk searchable (Tom Select, vanilla).

   Menginisialisasi <select class="js-penduduk-select"> jadi dropdown searchable
   (cari nama / NIK). Placeholder diambil dari [data-placeholder].
   Reusable lintas modul (Kepala Dusun, Pemohon, NIK Ayah/Ibu, anggota KK, dsb).

   Ekspor `window.SDPendudukSelect`:
     .init(el)      → inisialisasi satu <select> (dipakai untuk baris dinamis)
     .initAll(ctx)  → inisialisasi semua di dalam ctx (default: document)

   Prototipe statis: opsi penduduk dirender sebagai <option> (spt Blade @foreach).
   Di Laravel, ganti opsi statis dgn remote load (autocomplete):
     load: (q, cb) => fetch(`/api/penduduk?q=${encodeURIComponent(q)}`)
                        .then(r => r.json()).then(cb).catch(() => cb()),
   ========================================================================== */
(function () {
  "use strict";

  function config(el) {
    return {
      placeholder: el.dataset.placeholder || "Cari & pilih penduduk…",
      searchField: ["text"],      // teks opsi = "NAMA - NIK" → cari nama & NIK
      maxOptions: 200,
      // Catatan: JANGAN pakai allowEmptyOption:true — itu membuat <option value="">
      // dianggap item terpilih (kosong) sehingga placeholder tak muncul.
      render: {
        no_results: () =>
          '<div class="option text-muted-2 px-3 py-2">Penduduk tidak ditemukan</div>',
      },
    };
  }

  /** Inisialisasi satu <select>. Aman dipanggil ulang (dilewati jika sudah aktif). */
  function init(el) {
    if (!el || el.tomselect || typeof window.TomSelect === "undefined") return null;
    return new window.TomSelect(el, config(el));
  }

  function initAll(ctx) {
    (ctx || document).querySelectorAll("select.js-penduduk-select").forEach(init);
  }

  window.SDPendudukSelect = { init: init, initAll: initAll };

  document.addEventListener("DOMContentLoaded", () => initAll());
})();

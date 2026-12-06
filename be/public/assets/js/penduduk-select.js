/* ==========================================================================
   Smart Desa — Village Information System
   penduduk-select.js · Dropdown penduduk searchable (Tom Select, vanilla).

   Menginisialisasi <select class="js-penduduk-select"> jadi dropdown searchable
   (cari nama / NIK). Placeholder diambil dari [data-placeholder].
   Reusable lintas modul (Kepala Dusun, Pemohon, NIK Ayah/Ibu, anggota KK, dsb).

   Ekspor `window.SDPendudukSelect`:
     .init(el)      → inisialisasi satu <select> (dipakai untuk baris dinamis)
     .initAll(ctx)  → inisialisasi semua di dalam ctx (default: document)

   Dua mode:
   1) Autocomplete remote (DISARANKAN) — set data-url pada <select>. Opsi diambil
      on-demand dari server saat mengetik (mis. data-url="/penduduk/cari").
      Server balikkan JSON [{nik, text}]. Opsi terpilih (mode ubah) tetap
      dirender sebagai <option> agar labelnya tampil tanpa fetch.
   2) Statis — tanpa data-url, memakai <option> yang sudah dirender (fallback).
   ========================================================================== */
(function () {
  "use strict";

  function config(el) {
    var url = el.dataset.url;

    var base = {
      placeholder: el.dataset.placeholder || "Cari & pilih penduduk…",
      valueField: el.dataset.valueField || "nik", // data-value-field="id" → kirim penduduk_id
      labelField: "text",
      searchField: ["text"],      // teks opsi = "NAMA - NIK" → cari nama & NIK
      maxOptions: 50,
      // Catatan: JANGAN pakai allowEmptyOption:true — itu membuat <option value="">
      // dianggap item terpilih (kosong) sehingga placeholder tak muncul.
      render: {
        no_results: () =>
          '<div class="option text-muted-2 px-3 py-2">Penduduk tidak ditemukan</div>',
      },
    };

    // Kumpulkan NIK yang sudah dipilih di <select.js-penduduk-select> LAIN dalam
    // form yang sama (mis. kepala + anggota lain) — untuk dropdown ber-atribut
    // data-exclude-form, agar orang yang sama tidak bisa dipilih dua kali.
    function nikTerpakai() {
      var form = el.closest("form");
      var dipakai = {};
      if (!form) return dipakai;
      form.querySelectorAll("select.js-penduduk-select").forEach(function (s) {
        if (s !== el && s.value) dipakai[s.value] = true;
      });
      return dipakai;
    }

    // Mode autocomplete remote: fetch ke server saat mengetik / fokus.
    if (url) {
      base.preload = "focus";           // tampilkan sebagian daftar saat fokus
      base.loadThrottle = 300;
      base.load = function (query, callback) {
        var sep = url.indexOf("?") >= 0 ? "&" : "?";
        fetch(url + sep + "q=" + encodeURIComponent(query), {
          headers: { Accept: "application/json" },
        })
          .then((r) => r.json())
          .then(function (items) {
            if (el.dataset.excludeForm !== undefined && Array.isArray(items)) {
              var dipakai = nikTerpakai();
              var vf = el.dataset.valueField || "nik";
              items = items.filter(function (it) { return !dipakai[it[vf]]; });
            }
            callback(items);
          })
          .catch(() => callback());
      };
    }

    return base;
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

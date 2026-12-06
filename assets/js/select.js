/* ==========================================================================
   Smart Desa — Village Information System
   select.js · Dropdown kustom untuk SEMUA <select class="form-select">.

   Mengganti dropdown native browser (abu-abu bawaan OS) dengan dropdown
   bergaya project memakai Tom Select. Nilai tetap tersimpan di <select> asli
   (name, required, event "change", submit form → tidak ada yang berubah).

   KONFIGURASI (atribut data-* pada <select>):
     data-search="true|false"  Kotak pencarian di dropdown.
                               Default: otomatis aktif bila opsi ≥ 8.
     data-placeholder="…"      Teks placeholder. Default: teks <option value="">
                               yang disabled (mis. "- Pilih Dusun -").
     data-clear="true"         Tombol × untuk mengosongkan pilihan.
     data-native               Lewati — biarkan <select> native.

   Contoh:
     <select class="form-select" name="dusun" data-search="true">…</select>
     <select class="form-select" name="per_page" data-search="false">…</select>

   Catatan opsi kosong:
     <option value="" disabled>- Pilih -</option> → jadi placeholder.
     <option value="">Semua</option>              → tetap pilihan nyata (filter).

   Ekspor `window.SDSelect`:
     .init(el)       → inisialisasi satu <select> (aman dipanggil ulang)
     .initAll(ctx)   → inisialisasi semua di dalam ctx (default: document)
     .defaults       → { searchMin: 8 } bisa diubah sebelum DOMContentLoaded

   <select class="js-penduduk-select"> ditangani penduduk-select.js (remote).
   Muat skrip ini SETELAH tom-select.complete.min.js & skrip halaman.
   ========================================================================== */
(function () {
  "use strict";

  const SELECTOR = "select.form-select:not(.js-penduduk-select):not([data-native])";
  const defaults = { searchMin: 8 };

  function boolAttr(val, fallback) {
    if (val === undefined) return fallback;
    return val === "" || val === "true" || val === "1";
  }

  /** true bila ada leluhur dengan overflow selain visible (akan memotong dropdown). */
  function insideOverflow(el) {
    for (let p = el.parentElement; p && p !== document.body; p = p.parentElement) {
      const cs = getComputedStyle(p);
      if (cs.overflowX !== "visible" || cs.overflowY !== "visible") return true;
    }
    return false;
  }

  function config(el) {
    const ds = el.dataset;
    const emptyOpt = el.querySelector('option[value=""]');
    const emptyIsPlaceholder = !!emptyOpt && emptyOpt.disabled;
    const optionCount = el.querySelectorAll("option:not([value=''])").length;
    const search = boolAttr(ds.search, optionCount >= defaults.searchMin);
    const clear = boolAttr(ds.clear, false);

    const plugins = [];
    if (search) plugins.push("dropdown_input");
    if (clear) plugins.push("clear_button");

    const cfg = {
      plugins: plugins,
      maxOptions: null,
      // Opsi value="" yang BUKAN disabled (mis. "Semua") tetap bisa dipilih.
      allowEmptyOption: !!emptyOpt && !emptyIsPlaceholder,
      placeholder:
        ds.placeholder || (emptyIsPlaceholder ? emptyOpt.textContent.trim() : undefined),
      hidePlaceholder: false,
      render: {
        no_results: () => '<div class="no-results">Tidak ditemukan</div>',
      },
      onInitialize: function () {
        const input = this.dropdown.querySelector(".dropdown-input");
        if (input) input.setAttribute("placeholder", "Cari…");
        // Tanpa pencarian tidak ada <input> → placeholder ditampilkan via CSS
        // (.ts-control[data-placeholder]::before saat belum ada pilihan).
        if (!search && this.settings.placeholder) {
          this.control.dataset.placeholder = this.settings.placeholder;
        }
      },
    };

    // Tanpa pencarian: kontrol tidak bisa diketik (klik → buka daftar).
    if (!search) cfg.controlInput = null;

    // Di dalam container ber-overflow (tabel scroll, dsb.) dropdown terpotong →
    // taruh di body. (JANGAN untuk modal: focus-trap Bootstrap merebut fokus
    // kotak cari.)
    if (!el.closest(".modal") && insideOverflow(el)) {
      cfg.dropdownParent = "body";
    }

    return cfg;
  }

  function init(el) {
    if (!el || el.tomselect || typeof window.TomSelect === "undefined") return null;
    const ts = new window.TomSelect(el, config(el));

    // Form reset tidak menyentuh Tom Select → kembalikan nilai awal secara manual.
    // Non-silent agar listener "change" halaman (field kondisional) ikut sinkron.
    const initial = ts.getValue();
    if (el.form && !el.form.dataset.sdSelectReset) {
      el.form.dataset.sdSelectReset = "1";
      el.form.addEventListener("reset", () => {
        setTimeout(() => {
          el.form.querySelectorAll("select").forEach((s) => {
            if (s.tomselect && s.tomselect._sdInitial !== undefined) {
              s.tomselect.setValue(s.tomselect._sdInitial);
            }
          });
        }, 0);
      });
    }
    ts._sdInitial = initial;
    return ts;
  }

  function initAll(ctx) {
    (ctx || document).querySelectorAll(SELECTOR).forEach(init);
  }

  window.SDSelect = { init: init, initAll: initAll, defaults: defaults };

  document.addEventListener("DOMContentLoaded", () => initAll());
})();

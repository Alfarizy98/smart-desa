/* ==========================================================================
   Smart Desa — Village Information System
   penduduk.js · UX-only enhancement for the (static) Data Penduduk page.

   NOTE: Halaman ini SENGAJA dibuat statis agar mudah dikonversi ke Blade
   (Laravel). Filter, pencarian, sorting, dan pagination ditangani server
   (query string → query builder). Data dummy ada di assets/data/penduduk.json
   sebagai referensi & bahan seeder.

   File ini HANYA menangani interaksi front-end murni yang tetap relevan di
   Laravel: memilih baris (checkbox) untuk menampilkan bulk action bar.
   ========================================================================== */
(function () {
  "use strict";

  const $  = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));

  document.addEventListener("DOMContentLoaded", () => {
    const checkAll = $("#checkAll");
    const bulkBar  = $("#bulkBar");
    const bulkCount = $("#bulkCount");
    const rowChecks = () => $$('#pendudukBody input[type="checkbox"]');

    if (!bulkBar) return;

    /* Update bulk bar visibility + count based on current selection. */
    function sync() {
      const checks = rowChecks();
      const selected = checks.filter((c) => c.checked);
      bulkCount.textContent = selected.length;
      bulkBar.classList.toggle("show", selected.length > 0);

      // Row highlight
      checks.forEach((c) => c.closest("tr").classList.toggle("is-selected", c.checked));

      // "Select all" state (checked / indeterminate)
      if (checkAll) {
        checkAll.checked = checks.length > 0 && selected.length === checks.length;
        checkAll.indeterminate = selected.length > 0 && selected.length < checks.length;
      }
    }

    // Toggle all rows from the header checkbox
    if (checkAll) {
      checkAll.addEventListener("change", () => {
        rowChecks().forEach((c) => { c.checked = checkAll.checked; });
        sync();
      });
    }

    // Delegate row checkbox changes
    $("#pendudukBody").addEventListener("change", (e) => {
      if (e.target.matches('input[type="checkbox"]')) sync();
    });
  });
})();

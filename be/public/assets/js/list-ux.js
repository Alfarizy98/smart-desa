/* ==========================================================================
   Smart Desa — Village Information System
   list-ux.js · UX generik untuk halaman daftar STATIS.

   Dipakai lintas modul yang tabelnya memakai konvensi id:
     #tableBody  → <tbody>          #checkAll → checkbox "pilih semua"
     #bulkBar    → bar aksi massal   #bulkCount → jumlah terpilih
   Hanya menangani pemilihan baris → menampilkan bulk action bar.
   Filter/sort/pagination ditangani server (Laravel) via query string.
   ========================================================================== */
(function () {
  "use strict";
  const $  = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));

  document.addEventListener("DOMContentLoaded", () => {
    const body = $("#tableBody");
    const bulkBar = $("#bulkBar");
    if (!body || !bulkBar) return;

    const checkAll = $("#checkAll");
    const bulkCount = $("#bulkCount");
    const rowChecks = () => $$('#tableBody input[type="checkbox"]');

    function sync() {
      const checks = rowChecks();
      const selected = checks.filter((c) => c.checked);
      if (bulkCount) bulkCount.textContent = selected.length;
      bulkBar.classList.toggle("show", selected.length > 0);
      checks.forEach((c) => c.closest("tr").classList.toggle("is-selected", c.checked));
      if (checkAll) {
        checkAll.checked = checks.length > 0 && selected.length === checks.length;
        checkAll.indeterminate = selected.length > 0 && selected.length < checks.length;
      }
    }

    if (checkAll) {
      checkAll.addEventListener("change", () => {
        rowChecks().forEach((c) => { c.checked = checkAll.checked; });
        sync();
      });
    }
    body.addEventListener("change", (e) => {
      if (e.target.matches('input[type="checkbox"]')) sync();
    });
  });
})();

/* ==========================================================================
   Smart Desa — Village Information System
   surat-pengaturan.js · UX-only untuk halaman (statis) Pengaturan Surat.

   Halaman statis (siap Blade). Filter/search/sort ditangani server via query
   string; aksi baris (duplikat/favorit/CRUD) = form POST di Laravel.
   File ini hanya menangani pemilihan baris (checkbox) → bulk action bar.
   ========================================================================== */
(function () {
  "use strict";

  const $  = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));

  document.addEventListener("DOMContentLoaded", () => {
    const body = $("#suratJenisBody");
    const bulkBar = $("#bulkBar");
    if (!body || !bulkBar) return;

    const checkAll = $("#checkAll");
    const bulkCount = $("#bulkCount");
    const rowChecks = () => $$('#suratJenisBody input[type="checkbox"]');

    function sync() {
      const checks = rowChecks();
      const selected = checks.filter((c) => c.checked);
      bulkCount.textContent = selected.length;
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

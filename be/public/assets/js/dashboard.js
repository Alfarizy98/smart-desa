/* ==========================================================================
   Smart Desa — dashboard.js (Beranda versi Laravel)
   Data sudah dirender server; file ini hanya animasi: penghitung angka,
   tinggi batang pendidikan (data-height) dan lebar meter pekerjaan (data-width).
   ========================================================================== */
(function () {
  "use strict";

  const reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  document.querySelectorAll("[data-count]").forEach((node) => {
    const target = parseInt(node.dataset.count, 10) || 0;
    if (reduce || target === 0) return; // angka final sudah dirender server
    const start = performance.now();
    const tick = (now) => {
      const p = Math.min((now - start) / 1200, 1);
      node.textContent = Math.round(target * (1 - Math.pow(1 - p, 3))).toLocaleString("id-ID");
      if (p < 1) requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);
  });

  requestAnimationFrame(() => {
    document.querySelectorAll("[data-height]").forEach((b) => { b.style.height = b.dataset.height + "%"; });
    document.querySelectorAll("[data-width]").forEach((m) => { m.style.width = m.dataset.width + "%"; });
  });
})();

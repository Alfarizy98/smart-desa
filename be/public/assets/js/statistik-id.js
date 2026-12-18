/* ==========================================================================
   Smart Desa — statistik-id.js (Statistik Indeks Desa, versi Laravel)
   Data dirender server. File ini: animasi batang tren (data-height) & meter
   dimensi (data-width), serta modal hapus (data-action + data-tahun).
   ========================================================================== */
(function () {
  "use strict";

  requestAnimationFrame(() => {
    document.querySelectorAll("[data-height]").forEach((b) => { b.style.height = b.dataset.height + "%"; });
    document.querySelectorAll("[data-width]").forEach((m) => { m.style.width = m.dataset.width + "%"; });
  });

  const del = document.getElementById("deleteModal");
  if (del) {
    del.addEventListener("show.bs.modal", (ev) => {
      const t = ev.relatedTarget;
      if (!t) return;
      document.getElementById("deleteForm").action = t.dataset.action;
      document.getElementById("deleteLabel").textContent = `Hapus data Indeks Desa tahun ${t.dataset.tahun}?`;
    });
  }
})();

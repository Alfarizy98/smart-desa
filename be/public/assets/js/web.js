/* Smart Desa — situs publik: tombol kembali ke atas, tab daftar bernomor, salin tautan. */
(function () {
  "use strict";

  const naik = document.getElementById("wsNaik");
  if (naik) {
    const cek = () => naik.classList.toggle("show", window.scrollY > 500);
    window.addEventListener("scroll", cek, { passive: true });
    cek();
    naik.addEventListener("click", () => window.scrollTo({ top: 0, behavior: "smooth" }));
  }

  /* Tab sederhana: <div class="ws-tabs" data-tabs> <button data-tab="#panelA"> … */
  document.querySelectorAll("[data-tabs]").forEach((wadah) => {
    const tombol = wadah.querySelectorAll("[data-tab]");
    tombol.forEach((b) => {
      b.addEventListener("click", () => {
        tombol.forEach((x) => {
          const aktif = x === b;
          x.classList.toggle("active", aktif);
          x.setAttribute("aria-selected", aktif ? "true" : "false");
          const panel = document.querySelector(x.dataset.tab);
          if (panel) panel.hidden = !aktif;
        });
      });
    });
  });

  /* Salin tautan artikel */
  document.querySelectorAll("[data-salin]").forEach((b) => {
    b.addEventListener("click", async () => {
      const teks = b.dataset.salin;
      try {
        await navigator.clipboard.writeText(teks);
      } catch (e) {
        const t = document.createElement("textarea");
        t.value = teks;
        document.body.appendChild(t);
        t.select();
        document.execCommand("copy");
        t.remove();
      }
      const asli = b.innerHTML;
      b.innerHTML = '<i class="bi bi-check2"></i> Tersalin';
      setTimeout(() => (b.innerHTML = asli), 1800);
    });
  });
})();

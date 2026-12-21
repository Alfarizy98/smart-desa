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

/* Judul hero: efek mengetik berulang (teks lengkap tetap di aria-label h1) */
(function () {
  "use strict";
  const el = document.querySelector("[data-ketik]");
  if (!el || window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
  const teks = el.textContent.trim();
  let i = 0, hapus = false;
  el.textContent = "";
  (function langkah() {
    i += hapus ? -1 : 1;
    el.textContent = teks.slice(0, i);
    let jeda = hapus ? 35 : 85;
    if (!hapus && i === teks.length) { hapus = true; jeda = 2600; }
    else if (hapus && i === 0) { hapus = false; jeda = 500; }
    setTimeout(langkah, jeda);
  })();
})();

/* Animasi scroll: [data-animasi] muncul saat masuk layar; [data-animasi-anak] memunculkan anak-anaknya bergiliran;
   [data-hitung] = angka menghitung naik. Dilewati bila prefers-reduced-motion. */
(function () {
  "use strict";
  if (window.matchMedia("(prefers-reduced-motion: reduce)").matches || !("IntersectionObserver" in window)) return;
  document.documentElement.classList.add("ws-anim");

  const fmt = new Intl.NumberFormat("id-ID");
  const hitung = (el) => {
    const target = parseInt(el.dataset.hitung, 10) || 0, mulai = performance.now(), lama = 1400;
    (function frame(t) {
      const p = Math.min(1, (t - mulai) / lama), e = 1 - Math.pow(1 - p, 3);
      el.textContent = fmt.format(Math.round(target * e));
      if (p < 1) requestAnimationFrame(frame);
    })(mulai);
  };

  const tampilkan = (el) => {
    if (el.hasAttribute("data-animasi-anak")) {
      [...el.children].forEach((anak, i) => {
        anak.style.setProperty("--jeda", (parseInt(el.dataset.jedaAwal, 10) || 0) + Math.min(i, 10) * 90 + "ms");
        anak.classList.add("tampil");
        anak.addEventListener("transitionend", () => anak.classList.add("selesai"), { once: true });
      });
    } else {
      if (el.dataset.jeda) el.style.setProperty("--jeda", el.dataset.jeda + "ms");
      el.classList.add("tampil");
    }
    el.querySelectorAll("[data-hitung]").forEach(hitung);
  };

  const io = new IntersectionObserver((entri) => {
    entri.forEach((x) => { if (x.isIntersecting) { tampilkan(x.target); io.unobserve(x.target); } });
  }, { threshold: 0.12, rootMargin: "0px 0px -40px 0px" });

  document.querySelectorAll("[data-animasi], [data-animasi-anak]").forEach((el) => io.observe(el));
})();
/* Navbar desktop: klik menu induk (punya halaman sendiri) → buka halamannya;
   dropdown sudah terbuka lewat hover. Di HP klik tetap membuka/menutup dropdown. */
(function () {
  "use strict";
  const desktop = window.matchMedia("(min-width: 992px)");
  document.querySelectorAll(".ws-menu [data-ke]").forEach((a) => {
    a.addEventListener("click", (e) => {
      if (!desktop.matches) return;
      e.preventDefault();
      e.stopImmediatePropagation();
      if (a.dataset.keTab) window.open(a.dataset.ke, "_blank", "noopener");
      else window.location.href = a.dataset.ke;
    }, true);
  });
})();
/* Lightbox galeri beranda: <div data-galeri> <button class="ws-galeri__item" data-src data-judul> */
(function () {
  "use strict";
  const galeri = document.querySelector("[data-galeri]");
  if (!galeri) return;
  const item = Array.from(galeri.querySelectorAll("[data-src]"));
  if (!item.length) return;

  const kotak = document.createElement("div");
  kotak.className = "ws-lightbox";
  kotak.hidden = true;
  kotak.setAttribute("role", "dialog");
  kotak.setAttribute("aria-modal", "true");
  kotak.setAttribute("aria-label", "Foto galeri");
  kotak.innerHTML =
    '<button type="button" class="ws-lightbox__tutup" aria-label="Tutup"><i class="bi bi-x-lg"></i></button>' +
    '<button type="button" class="ws-lightbox__prev" aria-label="Foto sebelumnya"><i class="bi bi-chevron-left"></i></button>' +
    '<figure><img alt="" /><figcaption><span></span><small></small></figcaption></figure>' +
    '<button type="button" class="ws-lightbox__next" aria-label="Foto berikutnya"><i class="bi bi-chevron-right"></i></button>';
  document.body.appendChild(kotak);
  const img = kotak.querySelector("img");
  const judul = kotak.querySelector("figcaption span");
  const urut = kotak.querySelector("figcaption small");
  let aktif = 0;
  let asal = null;

  const tampil = (i) => {
    aktif = (i + item.length) % item.length;
    const b = item[aktif];
    img.src = b.dataset.src;
    img.alt = b.dataset.judul || "";
    judul.textContent = b.dataset.judul || "";
    urut.textContent = `${aktif + 1} / ${item.length}`;
  };
  const buka = (i) => {
    asal = document.activeElement;
    tampil(i);
    kotak.hidden = false;
    document.body.style.overflow = "hidden";
    kotak.querySelector(".ws-lightbox__tutup").focus();
  };
  const tutup = () => {
    kotak.hidden = true;
    document.body.style.overflow = "";
    if (asal) asal.focus();
  };

  item.forEach((b, i) => b.addEventListener("click", () => buka(i)));
  kotak.addEventListener("click", (e) => {
    if (e.target.closest(".ws-lightbox__tutup") || e.target === kotak) tutup();
    else if (e.target.closest(".ws-lightbox__prev")) tampil(aktif - 1);
    else if (e.target.closest(".ws-lightbox__next")) tampil(aktif + 1);
  });
  document.addEventListener("keydown", (e) => {
    if (kotak.hidden) return;
    if (e.key === "Escape") tutup();
    else if (e.key === "ArrowLeft") tampil(aktif - 1);
    else if (e.key === "ArrowRight") tampil(aktif + 1);
  });
  // Geser di layar sentuh
  let x0 = null;
  kotak.addEventListener("touchstart", (e) => { x0 = e.touches[0].clientX; }, { passive: true });
  kotak.addEventListener("touchend", (e) => {
    if (x0 === null) return;
    const dx = e.changedTouches[0].clientX - x0;
    if (Math.abs(dx) > 50) tampil(aktif + (dx < 0 ? 1 : -1));
    x0 = null;
  });
})();

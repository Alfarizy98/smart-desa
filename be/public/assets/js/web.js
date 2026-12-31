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

/* Carousel beranda (aparatur & berita): bergeser otomatis */
(function () {
  "use strict";
  /* [data-slide]: geser otomatis satu kartu tiap data-jeda ms (bawaan 3 detik), kembali ke awal di ujung.
     Berhenti saat kursor/fokus ada di daftar atau tombol, saat disentuh, saat tab tidak terlihat,
     dan tidak berjalan bila pengguna memilih "kurangi animasi". */
  document.querySelectorAll("[data-slide]").forEach((jalur) => {
    const jeda = Number(jalur.dataset.jeda) || 3000;
    const tombol = document.querySelectorAll(`[aria-controls="${jalur.id}"][data-slide-geser]`);
    const hemat = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    /* Animasi sendiri (bukan scroll-behavior bawaan) supaya lajunya pelan-cepat-pelan dan sama di semua peramban */
    let bingkai = 0;
    let menuju = null; // tujuan animasi yang sedang berjalan
    const hentikan = () => { cancelAnimationFrame(bingkai); menuju = null; jalur.style.scrollSnapType = ""; };
    const gulirKe = (tujuan) => {
      hentikan();
      if (hemat) { jalur.scrollLeft = tujuan; return; }
      const awal = jalur.scrollLeft;
      const jarak = tujuan - awal;
      const lama = Math.min(1500, 750 + Math.abs(jarak) * 0.5);
      let t0 = null;
      menuju = tujuan;
      jalur.style.scrollSnapType = "none"; // snap menahan gerak per piksel
      const maju = (t) => {
        t0 ??= t;
        const x = Math.min(1, (t - t0) / lama);
        jalur.scrollLeft = awal + jarak * (x < 0.5 ? 4 * x ** 3 : 1 - (-2 * x + 2) ** 3 / 2);
        if (x < 1) bingkai = requestAnimationFrame(maju);
        else hentikan();
      };
      bingkai = requestAnimationFrame(maju);
    };
    const geser = (arah) => {
      const ujung = jalur.scrollWidth - jalur.clientWidth;
      if (ujung <= 2) return;
      const kini = menuju ?? jalur.scrollLeft;
      if (arah > 0 && kini >= ujung - 2) return gulirKe(0);       // di ujung kanan → kembali ke awal
      if (arah < 0 && kini <= 2) return gulirKe(ujung);           // di awal → ke ujung
      const kiri = jalur.getBoundingClientRect().left - jalur.scrollLeft;
      const titik = Array.from(jalur.children).filter((k) => !k.hidden).map((k) => Math.min(ujung, k.getBoundingClientRect().left - kiri));
      const tujuan = arah > 0 ? titik.find((x) => x > kini + 4) : titik.reverse().find((x) => x < kini - 4);
      gulirKe(tujuan ?? (arah > 0 ? ujung : 0));
    };
    ["wheel", "touchstart", "pointerdown"].forEach((ev) => jalur.addEventListener(ev, hentikan, { passive: true }));
    tombol.forEach((b) => b.addEventListener("click", () => geser(Number(b.dataset.slideGeser))));

    let berhenti = false;
    let pewaktu = null;
    const mulai = () => { clearInterval(pewaktu); pewaktu = setInterval(() => { if (!berhenti && !document.hidden) geser(1); }, jeda); };

    // Semua kartu sudah terlihat → tombol panah disembunyikan
    const nav = tombol[0] && tombol[0].closest("[data-slide-nav]");
    const cekNav = () => { if (nav) nav.hidden = jalur.scrollWidth - jalur.clientWidth <= 2; };
    window.addEventListener("resize", cekNav);
    jalur.addEventListener("slide:isi", () => { hentikan(); jalur.scrollLeft = 0; cekNav(); if (!hemat) mulai(); });
    cekNav();

    if (hemat) return;
    const jedaDulu = () => { berhenti = true; };
    const lanjut = () => { berhenti = false; mulai(); };
    [jalur, ...tombol].forEach((el) => {
      el.addEventListener("mouseenter", jedaDulu);
      el.addEventListener("mouseleave", lanjut);
      el.addEventListener("focusin", jedaDulu);
      el.addEventListener("focusout", lanjut);
    });
    jalur.addEventListener("touchstart", jedaDulu, { passive: true });
    jalur.addEventListener("touchend", () => setTimeout(lanjut, jeda), { passive: true });
    mulai();
  });
})();
/* Berita beranda: dropdown kategori menyaring kartu; tombol "Lihat Semua" ikut ke kategori terpilih */
(function () {
  "use strict";
  const pilih = document.querySelector("[data-berita-kategori]");
  const jalur = pilih && document.getElementById("wsBerita");
  if (!jalur) return;
  const semua = document.querySelector("[data-berita-semua]");
  const opsi = Array.from(pilih.querySelectorAll("[data-nilai]"));
  pilih.addEventListener("click", (e) => {
    const o = e.target.closest("[data-nilai]");
    if (!o) return;
    opsi.forEach((x) => x.setAttribute("aria-checked", String(x === o)));
    pilih.querySelector("[data-label]").textContent = o.textContent.trim();
    const nilai = o.dataset.nilai;
    Array.from(jalur.children).forEach((k) => {
      k.hidden = nilai ? k.dataset.kategori !== nilai : !("terbaru" in k.dataset);
    });
    if (semua) semua.href = o.dataset.url;
    jalur.dispatchEvent(new Event("slide:isi"));
  });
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

/* Animasi saat menggulir: blok isi muncul halus (memudar + naik) ketika masuk layar.
   Hanya yang masih di bawah layar yang disembunyikan, jadi isi yang langsung terlihat tidak berkedip dan
   tanpa JavaScript semuanya tetap tampil. Memakai Web Animations supaya efek hover kartu tidak terganggu.
   Tidak berjalan bila pengguna memilih "kurangi animasi". */
(function () {
  "use strict";
  if (!("IntersectionObserver" in window) || !Element.prototype.animate) return;
  if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;

  const PILIH = [
    ".ws-section > .container > *:not(.row):not(.ws-galeri)",        // kepala section, tombol, carousel, keterangan
    ".ws-section > .container > .row > *", ".ws-galeri__item",       // kartu & foto, satu per satu
    ".ws-tarik .ws-baris", ".ws-tarik .ws-card-polos", ".ws-populer", // daftar berita, JDIH, kolom samping
    ".ws-footer .row > *",
  ].join(",");
  const semua = Array.from(document.querySelectorAll(PILIH)).filter((el) => !el.parentElement.closest(PILIH));
  const batas = window.innerHeight;
  const tunggu = new Set(semua.filter((el) => el.getBoundingClientRect().top > batas));
  if (!tunggu.size) return;

  const muncul = (el, urutan) => {
    if (!tunggu.delete(el)) return;
    pengamat.unobserve(el);
    el.classList.remove("ws-tunggu");
    if (urutan === null) return;
    el.animate(
      [{ opacity: 0, transform: "translateY(28px)" }, { opacity: 1, transform: "none" }],
      { duration: 650, delay: Math.min(urutan, 5) * 90, easing: "cubic-bezier(.2,.7,.2,1)", fill: "backwards" }
    );
  };
  const pengamat = new IntersectionObserver((daftar) => {
    daftar.filter((d) => d.isIntersecting).forEach((d, i) => muncul(d.target, i));
  }, { rootMargin: "0px 0px -40px 0px" });

  tunggu.forEach((el) => { el.classList.add("ws-tunggu"); pengamat.observe(el); });
  // Fokus papan ketik dan cetak: langsung tampil, tanpa animasi
  document.addEventListener("focusin", (e) => { const el = e.target.closest(".ws-tunggu"); if (el) muncul(el, null); });
  window.addEventListener("beforeprint", () => [...tunggu].forEach((el) => muncul(el, null)));
})();

/* Tombol "Tutup Pratinjau" (pratinjau artikel dibuka di tab baru) */
document.querySelectorAll("[data-tutup-tab]").forEach((b) => b.addEventListener("click", () => window.close()));

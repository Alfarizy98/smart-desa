/* Garis penghubung bagan struktur lembaga. Klik kartu → detail ditangani sotk-bagan.js. */
(function () {
  "use strict";

  function gambar() {
    const wadah = document.getElementById("baganLembaga");
    const svg = document.getElementById("baganGaris");
    if (!wadah || !svg) return;

    const asal = wadah.getBoundingClientRect();
    const ox = asal.left + wadah.clientLeft, oy = asal.top + wadah.clientTop;
    const kotak = (el) => {
      if (!el) return null;
      const r = el.getBoundingClientRect();
      const left = r.left - ox, top = r.top - oy;
      return { left, top, right: left + r.width, bottom: top + r.height, cx: left + r.width / 2, cy: top + r.height / 2 };
    };
    const box = (id) => kotak(wadah.querySelector(`[data-node-id="${id}"]`));

    svg.setAttribute("width", wadah.clientWidth);
    svg.setAttribute("height", wadah.clientHeight);
    svg.querySelectorAll(":scope > path").forEach((p) => p.remove());

    const garis = (titik, { panah = false, putus = false } = {}) => {
      const p = document.createElementNS("http://www.w3.org/2000/svg", "path");
      p.setAttribute("d", titik.map((t, i) => `${i ? "L" : "M"} ${Math.round(t[0]) + 0.5} ${Math.round(t[1]) + 0.5}`).join(" "));
      p.setAttribute("fill", "none");
      p.setAttribute("stroke", "#1e3a5f");
      p.setAttribute("stroke-width", "2");
      if (putus) p.setAttribute("stroke-dasharray", "6,5");
      if (panah) p.setAttribute("marker-end", "url(#panahBagan)");
      svg.appendChild(p);
    };

    const ketua = box("ketua");
    if (!ketua) return;
    const poros = ketua.cx;

    // Kepala Desa ··· Ketua BPD
    const mitra = box("mitra");
    if (mitra) garis([[mitra.right, ketua.cy], [ketua.left, ketua.cy]], { putus: true });

    // Atasan → bawahan langsung (tegak lurus)
    wadah.querySelectorAll("[data-induk]").forEach((el) => {
      const anak = kotak(el), induk = box(el.dataset.induk);
      if (anak && induk) garis([[anak.cx, induk.bottom], [anak.cx, anak.top - 1]], { panah: true });
    });

    let ujung = ketua.bottom;

    // Sekretaris, Bendahara, dst.: cabang mendatar dari poros
    wadah.querySelectorAll('[data-node-id^="p-"]').forEach((el) => {
      const b = kotak(el);
      garis([[poros, b.cy], [b.left > poros ? b.left - 1 : b.right + 1, b.cy]], { panah: true });
      ujung = Math.max(ujung, b.cy);
    });

    // Satu bus di atas sekelompok kartu, tersambung ke poros
    const bus = (daftar) => {
      const ada = daftar.filter(Boolean);
      if (!ada.length) return;
      const y = Math.min(...ada.map((b) => b.top)) - 22;
      const xs = ada.map((b) => b.cx).concat(poros);
      garis([[Math.min(...xs), y], [Math.max(...xs), y]]);
      ada.forEach((b) => garis([[b.cx, y], [b.cx, b.top - 1]], { panah: true }));
      ujung = Math.max(ujung, y);
    };

    bus(Array.from(wadah.querySelectorAll("[data-bidang]")).map(kotak));

    const badge = box("badge-anggota");
    if (badge) {
      ujung = Math.max(ujung, badge.top - 1);
      wadah.querySelectorAll("[data-baris]").forEach((r) => bus(Array.from(r.querySelectorAll("[data-node-id]")).map(kotak)));
    }

    garis([[poros, ketua.bottom], [poros, ujung]]);
  }

  let antre = 0;
  const jadwalkan = () => { cancelAnimationFrame(antre); antre = requestAnimationFrame(gambar); };

  document.addEventListener("DOMContentLoaded", () => {
    jadwalkan();
    window.addEventListener("load", jadwalkan);
    window.addEventListener("resize", jadwalkan);
    window.addEventListener("beforeprint", gambar);
    window.addEventListener("afterprint", jadwalkan);
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(jadwalkan);
    const wadah = document.getElementById("baganLembaga");
    if (wadah && "ResizeObserver" in window) new ResizeObserver(jadwalkan).observe(wadah);
  });
})();

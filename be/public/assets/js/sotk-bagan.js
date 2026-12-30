/* ==========================================================================
   Smart Desa — Bagan SOTK: mesin garis penghubung (SVG overlay), mode
   bagan/daftar, dan modal detail profil (salin No. HP + WhatsApp).
   Markup: resources/views/sotk/_bagan.blade.php. Hanya UX — tidak memuat data.
   API: window.SotkBagan.gambar() → gambar ulang garis (mis. setelah data berubah).
   ========================================================================== */
(function () {
  "use strict";

  const NS = "http://www.w3.org/2000/svg";
  const WARNA = "#1e3a5f";

  function drawConnectorLines() {
    const wadah = document.getElementById("treeViewContainer");
    const svg = document.getElementById("connectorSvg");
    const grup = document.getElementById("connectorPaths");
    if (!wadah || !svg || !grup || !wadah.offsetParent) return; // tersembunyi → lewati

    const asal = wadah.getBoundingClientRect();
    const ox = asal.left + wadah.clientLeft;
    const oy = asal.top + wadah.clientTop;
    const kotak = (el) => {
      if (!el || el.hidden) return null; // staf lowong disembunyikan → tanpa garis
      const r = el.getBoundingClientRect();
      const left = r.left - ox, top = r.top - oy;
      return { left, top, right: left + r.width, bottom: top + r.height, cx: left + r.width / 2, cy: top + r.height / 2 };
    };
    const box = (id) => kotak(wadah.querySelector(`#treeContent [data-node-id="${id}"]`));

    svg.setAttribute("width", wadah.clientWidth);
    svg.setAttribute("height", wadah.clientHeight);
    svg.setAttribute("viewBox", `0 0 ${wadah.clientWidth} ${wadah.clientHeight}`);
    grup.replaceChildren();

    const garis = (titik, { panah = false, putus = false } = {}) => {
      const p = document.createElementNS(NS, "path");
      p.setAttribute("d", titik.map((t, i) => `${i ? "L" : "M"} ${Math.round(t[0]) + 0.5} ${Math.round(t[1]) + 0.5}`).join(" "));
      p.setAttribute("fill", "none");
      p.setAttribute("stroke", WARNA);
      p.setAttribute("stroke-width", "2");
      p.setAttribute("stroke-linecap", "square");
      if (putus) p.setAttribute("stroke-dasharray", "6,5");
      if (panah) p.setAttribute("marker-end", "url(#arrowNavy)");
      grup.appendChild(p);
    };
    const turunKe = (x, dariY, kartu) => kartu && garis([[x, dariY], [x, kartu.top - 1]], { panah: true });

    const kades = box("kades");
    if (!kades) return;
    const spineX = kades.cx;

    // 1. Kepala Desa ↔ Ketua BPD (putus-putus, siku 90°)
    const bpd = box("bpd");
    if (bpd) garis([[kades.left, kades.cy], [bpd.cx, kades.cy], [bpd.cx, bpd.top]], { putus: true });

    // Kadus: jumlah baris & kartu mengikuti data; tiap baris punya satu bus horizontal di atasnya
    const badge = box("badge_kadus");
    const baris = Array.from(wadah.querySelectorAll("#treeContent [data-kadus-baris]"))
      .map((el) => Array.from(el.querySelectorAll("[data-node-id]")).map(kotak)).filter((r) => r.length);
    const atas = (r) => Math.min(...r.map((b) => b.top));
    const bawah = (r) => Math.max(...r.map((b) => b.bottom));
    const bus = badge ? baris.map((r, i) => ((i ? bawah(baris[i - 1]) : badge.bottom) + atas(r)) / 2) : [];

    // 2. Poros vertikal utama: kades → badge (panah), badge → bus Kadus baris terakhir (berhenti tepat)
    if (badge) {
      garis([[spineX, kades.bottom], [spineX, badge.top - 1]], { panah: true });
      if (bus.length) garis([[spineX, badge.bottom], [spineX, bus[bus.length - 1]]]);
    } else {
      // Tanpa kepala dusun: poros berhenti di cabang terbawah
      const cabang = box("cleaning") || box("sekdes");
      if (cabang) garis([[spineX, kades.bottom], [spineX, cabang.cy]]);
    }

    // 3. Sekretaris Desa
    const sekdes = box("sekdes");
    if (sekdes) garis([[spineX, sekdes.cy], [sekdes.left - 1, sekdes.cy]], { panah: true });

    // 4. Bus Kasi (dari poros Kades) & bus Kaur (di bawah Sekdes) + 5. Kasi → Staf
    const kasi = [1, 2, 3].map((i) => box("kasi_left_" + i));
    const kaur = [1, 2, 3].map((i) => box("kaur_right_" + i));
    // Satu bus horizontal di atas sekelompok kartu, tersambung ke x induknya
    const cabangkan = (kartu, indukX, dariY) => {
      const ada = kartu.filter(Boolean);
      if (!ada.length) return;
      const y = Math.min(...ada.map((b) => b.top)) - 22;
      const xs = ada.map((b) => b.cx).concat(indukX);
      if (dariY !== undefined) garis([[indukX, dariY], [indukX, y]]);
      garis([[Math.min(...xs), y], [Math.max(...xs), y]]);
      ada.forEach((b) => turunKe(b.cx, y, b));
    };
    cabangkan(kasi, spineX);
    // Tanpa Sekdes, Kaur kembali bercabang dari poros
    if (sekdes) cabangkan(kaur, sekdes.cx, sekdes.bottom);
    else cabangkan(kaur, spineX);
    // Staf berantai di bawah Kasi-nya (bisa lebih dari satu)
    kasi.forEach((k, i) => {
      let atas = k;
      wadah.querySelectorAll(`#treeContent [data-node-id^="staff_left_${i + 1}"]`).forEach((el) => {
        const staf = kotak(el);
        if (!atas || !staf) return;
        garis([[atas.cx, atas.bottom], [staf.cx, staf.top - 1]], { panah: true });
        atas = staf;
      });
    });

    // 6. Cleaning Service
    const cleaning = box("cleaning");
    if (cleaning) garis([[spineX, cleaning.cy], [cleaning.left - 1, cleaning.cy]], { panah: true });
    // Petugas kedua dst. berantai di bawahnya
    let atasCs = cleaning;
    wadah.querySelectorAll('#treeContent [data-node-id^="cleaning_p"]').forEach((el) => {
      const cs = kotak(el);
      if (!atasCs || !cs) return;
      garis([[atasCs.cx, atasCs.bottom], [cs.cx, cs.top - 1]], { panah: true });
      atasCs = cs;
    });

    // 7. Pelaksana kewilayahan: tiap bus + panah ke tiap kartu barisnya
    baris.forEach((r, i) => {
      if (bus[i] === undefined || !r.length) return;
      const xs = r.map((b) => b.cx);
      garis([[Math.min(...xs, spineX), bus[i]], [Math.max(...xs, spineX), bus[i]]]);
      r.forEach((b) => turunKe(b.cx, bus[i], b));
    });
  }

  /* Gambar ulang di frame berikutnya (digabung bila dipanggil beruntun) */
  let antre = 0;
  const gambar = () => { cancelAnimationFrame(antre); antre = requestAnimationFrame(drawConnectorLines); };
  window.SotkBagan = { gambar, drawConnectorLines };

  /* Modal detail */
  function bukaDetail(d) {
    const modalEl = document.getElementById("sotkDetail");
    if (!modalEl || !window.bootstrap) return;
    const $ = (id) => document.getElementById(id);
    $("sotkDetailJabatan").textContent = d.jabatan || "";
    $("sotkDetailJudul").textContent = d.nama || "";
    $("sotkDetailKategori").textContent = d.kategori || "";
    $("sotkDetailFoto").src = d.foto || "data:,";
    $("sotkDetailFoto").alt = d.nama ? "Foto " + d.nama : "";
    $("sotkDetailNipd").textContent = d.nipd || "";
    $("sotkDetailNipdBaris").hidden = !d.nipd;
    $("sotkDetailHp").textContent = d.hp || "";
    $("sotkDetailHpBaris").hidden = !d.hp;
    $("sotkDetailAksi").hidden = !d.hp;
    const wa = $("sotkDetailWa");
    wa.hidden = !d.wa;
    wa.href = d.wa ? "https://wa.me/" + encodeURIComponent(d.wa) : "#";
    const salin = $("sotkDetailSalin");
    salin.dataset.hp = d.hp || "";
    salin.querySelector("span").textContent = "Salin No. HP";
    // Pembungkus kartu beranimasi (stacking context) membuat modal tertimpa backdrop → pindah ke body
    if (modalEl.parentElement !== document.body) document.body.appendChild(modalEl);
    window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
  }

  async function salinTeks(teks) {
    try {
      await navigator.clipboard.writeText(teks);
      return true;
    } catch (e) {
      const ta = Object.assign(document.createElement("textarea"), { value: teks });
      ta.setAttribute("readonly", "");
      ta.style.position = "fixed"; ta.style.opacity = "0";
      document.body.appendChild(ta); ta.select();
      const ok = document.execCommand && document.execCommand("copy");
      ta.remove();
      return !!ok;
    }
  }

  document.addEventListener("DOMContentLoaded", () => {
    const akar = document.getElementById("sotk");
    if (!akar) return;

    // Klik kartu → detail
    akar.addEventListener("click", (e) => {
      const kartu = e.target.closest(".org-card[data-detail]");
      if (!kartu) return;
      try { bukaDetail(JSON.parse(kartu.dataset.detail)); } catch (err) { /* data rusak → abaikan */ }
    });

    // Salin No. HP
    const salin = document.getElementById("sotkDetailSalin");
    if (salin) salin.addEventListener("click", async () => {
      const ok = await salinTeks(salin.dataset.hp || "");
      salin.querySelector("span").textContent = ok ? "Tersalin!" : "Gagal menyalin";
    });

    // Mode bagan / daftar
    akar.querySelectorAll("[data-sotk-mode]").forEach((btn) => btn.addEventListener("click", () => {
      const mode = btn.dataset.sotkMode;
      akar.querySelectorAll("[data-sotk-mode]").forEach((b) => {
        const aktif = b === btn;
        b.classList.toggle("is-aktif", aktif);
        b.setAttribute("aria-pressed", aktif ? "true" : "false");
      });
      akar.querySelectorAll("[data-sotk-view]").forEach((v) => { v.hidden = v.dataset.sotkView !== mode; });
      if (mode === "bagan") gambar();
    }));

    // Redraw: mount, resize (debounce), cetak, font siap, gambar foto termuat
    gambar();
    let tunda = 0;
    window.addEventListener("resize", () => { clearTimeout(tunda); tunda = setTimeout(gambar, 120); });
    window.addEventListener("beforeprint", drawConnectorLines);
    window.addEventListener("afterprint", gambar);
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(gambar);
    window.addEventListener("load", gambar);
    akar.querySelectorAll("img").forEach((img) => { if (!img.complete) img.addEventListener("load", gambar, { once: true }); });
    if ("ResizeObserver" in window) {
      const isi = document.getElementById("treeContent");
      if (isi) new ResizeObserver(gambar).observe(isi);
    }
  });
})();

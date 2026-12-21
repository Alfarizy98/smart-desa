/* ==========================================================================
   Smart Desa — media-editor.js · Editor gambar Media Library (canvas, tanpa library).
     SD.editorGambar.buka({ sumber: File|URL, judul, mode: "unggah"|"media", antrean: "1/3" })
       → Promise<{ file: File, judul, mode: "timpa"|"baru"|null, asli: bool } | null>
   Crop (bebas / rasio, geser & tarik sudut), putar 90°, filter, watermark teks desa,
   format WebP/JPEG/PNG, lebar maksimal, kualitas + estimasi ukuran hasil.
   ========================================================================== */
(function () {
  "use strict";
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));

  const FILTER = {
    normal: "none",
    bw: "grayscale(1) contrast(1.08)",
    vintage: "sepia(.55) contrast(1.05) brightness(1.05) saturate(.85)",
    kontras: "contrast(1.35) saturate(1.15)",
    hangat: "sepia(.22) saturate(1.3) brightness(1.03)",
  };
  const RASIO = { bebas: null, "16:9": 16 / 9, "4:3": 4 / 3, "1:1": 1, "3:4": 3 / 4 };
  const MIN = 24; // px gambar
  const dukungFilter = (() => { try { return "filter" in document.createElement("canvas").getContext("2d"); } catch (e) { return false; } })();

  let modal, bs, kerja, crop, skala = 1, opsi = {}, selesai = null, timer, ukuranAsli = 0, antri = false;

  const kb = (b) => (b >= 1048576 ? (b / 1048576).toFixed(1).replace(".", ",") + " MB" : Math.max(1, Math.round(b / 1024)) + " KB");
  const nilai = (name) => { const r = $(`input[name="${name}"]:checked`, modal); return r ? r.value : ""; };
  const rasio = () => RASIO[nilai("edRasio")] || null;

  /* ---------- Muat sumber ke kanvas kerja ---------- */
  function muatGambar(sumber) {
    return new Promise((res, rej) => {
      const img = new Image();
      img.onload = () => {
        const c = document.createElement("canvas");
        c.width = img.naturalWidth; c.height = img.naturalHeight;
        c.getContext("2d").drawImage(img, 0, 0);
        res(c);
      };
      img.onerror = () => rej(new Error("Gambar tidak bisa dibaca."));
      img.src = sumber instanceof Blob ? URL.createObjectURL(sumber) : sumber;
    });
  }

  /* ---------- Panggung ---------- */
  function gambarPanggung() {
    const stage = $("#edStage"), wadah = $(".ed-panggung", modal);
    const maksW = Math.max(240, wadah.clientWidth - 48), maksH = Math.max(240, Math.min(window.innerHeight * 0.62, 620));
    skala = Math.min(maksW / kerja.width, maksH / kerja.height, 1);
    stage.width = Math.round(kerja.width * skala);
    stage.height = Math.round(kerja.height * skala);
    stage.getContext("2d").drawImage(kerja, 0, 0, stage.width, stage.height);
    $("#edKanvas").style.width = stage.width + "px";
    $("#edKanvas").style.height = stage.height + "px";
    terapkanFilterPratinjau();
    tampilCrop();
  }

  function terapkanFilterPratinjau() { $("#edStage").style.filter = FILTER[nilai("edFilter")] || "none"; }

  function cropPenuh() {
    const r = rasio(), W = kerja.width, H = kerja.height;
    if (!r) { crop = { x: 0, y: 0, w: W, h: H }; return; }
    let w = W, h = w / r;
    if (h > H) { h = H; w = h * r; }
    crop = { x: (W - w) / 2, y: (H - h) / 2, w, h };
  }

  function tampilCrop() {
    const el = $("#edCrop");
    el.style.left = crop.x * skala + "px"; el.style.top = crop.y * skala + "px";
    el.style.width = crop.w * skala + "px"; el.style.height = crop.h * skala + "px";
    const wm = nilai("edWatermark");
    const lbl = $("#edWm");
    lbl.hidden = wm === "tanpa";
    lbl.className = "ed-wm is-" + wm;
    lbl.textContent = modal.dataset.watermark;
    hitungLagi();
  }

  /* ---------- Tarik / ubah ukuran crop ---------- */
  function pasangTarik() {
    const el = $("#edCrop");
    let awal = null;
    el.addEventListener("pointerdown", (e) => {
      e.preventDefault();
      el.setPointerCapture(e.pointerId);
      awal = { px: e.clientX, py: e.clientY, c: { ...crop }, h: e.target.dataset.h || null };
    });
    el.addEventListener("pointermove", (e) => {
      if (!awal) return;
      const dx = (e.clientX - awal.px) / skala, dy = (e.clientY - awal.py) / skala;
      const W = kerja.width, H = kerja.height, c = awal.c;
      if (!awal.h) {
        crop.x = Math.min(Math.max(0, c.x + dx), W - c.w);
        crop.y = Math.min(Math.max(0, c.y + dy), H - c.h);
      } else {
        // Sudut tetap (jangkar) = sudut seberang dari pegangan
        const kiri = awal.h.includes("w"), atas = awal.h.includes("n");
        const ax = kiri ? c.x + c.w : c.x, ay = atas ? c.y + c.h : c.y;
        let w = Math.max(MIN, c.w + (kiri ? -dx : dx));
        let h = Math.max(MIN, c.h + (atas ? -dy : dy));
        const batasW = kiri ? ax : W - ax, batasH = atas ? ay : H - ay;
        const r = rasio();
        if (r) {
          w = Math.min(w, batasW, batasH * r);
          h = w / r;
        } else {
          w = Math.min(w, batasW); h = Math.min(h, batasH);
        }
        crop = { x: kiri ? ax - w : ax, y: atas ? ay - h : ay, w, h };
      }
      tampilCrop();
    });
    const lepas = () => { awal = null; };
    el.addEventListener("pointerup", lepas);
    el.addEventListener("pointercancel", lepas);
    // Keyboard: panah geser 10px
    el.addEventListener("keydown", (e) => {
      const d = { ArrowLeft: [-10, 0], ArrowRight: [10, 0], ArrowUp: [0, -10], ArrowDown: [0, 10] }[e.key];
      if (!d) return;
      e.preventDefault();
      crop.x = Math.min(Math.max(0, crop.x + d[0] / skala), kerja.width - crop.w);
      crop.y = Math.min(Math.max(0, crop.y + d[1] / skala), kerja.height - crop.h);
      tampilCrop();
    });
  }

  function putar() {
    const c = document.createElement("canvas");
    c.width = kerja.height; c.height = kerja.width;
    const ctx = c.getContext("2d");
    ctx.translate(c.width, 0); ctx.rotate(Math.PI / 2);
    ctx.drawImage(kerja, 0, 0);
    kerja = c;
    cropPenuh();
    gambarPanggung();
  }

  /* ---------- Render hasil ---------- */
  function filterManual(ctx, w, h, jenis) {
    const d = ctx.getImageData(0, 0, w, h), p = d.data;
    for (let i = 0; i < p.length; i += 4) {
      let r = p[i], g = p[i + 1], b = p[i + 2];
      const abu = 0.299 * r + 0.587 * g + 0.114 * b;
      if (jenis === "bw") { r = g = b = abu; }
      else if (jenis === "vintage") { r = abu * 0.55 + r * 0.45 + 20; g = abu * 0.55 + g * 0.45 + 8; b = abu * 0.55 + b * 0.45 - 12; }
      else if (jenis === "kontras") { r = (r - 128) * 1.35 + 128; g = (g - 128) * 1.35 + 128; b = (b - 128) * 1.35 + 128; }
      else if (jenis === "hangat") { r += 18; g += 6; b -= 14; }
      p[i] = r; p[i + 1] = g; p[i + 2] = b;
    }
    ctx.putImageData(d, 0, 0);
  }

  function render() {
    const maks = parseInt($("#edLebar").value, 10) || 0;
    const tw = Math.max(1, Math.round(maks && crop.w > maks ? maks : crop.w));
    const th = Math.max(1, Math.round(crop.h * (tw / crop.w)));
    const out = document.createElement("canvas");
    out.width = tw; out.height = th;
    const ctx = out.getContext("2d");
    const jenis = nilai("edFilter");
    if ($("#edFormat").value === "image/jpeg") { ctx.fillStyle = "#fff"; ctx.fillRect(0, 0, tw, th); }
    if (dukungFilter) ctx.filter = FILTER[jenis] || "none";
    ctx.imageSmoothingQuality = "high";
    ctx.drawImage(kerja, crop.x, crop.y, crop.w, crop.h, 0, 0, tw, th);
    if (dukungFilter) ctx.filter = "none";
    else if (jenis !== "normal") filterManual(ctx, tw, th, jenis);

    const wm = nilai("edWatermark");
    if (wm !== "tanpa") {
      const fs = Math.max(12, Math.round(tw * 0.026)), pad = Math.round(tw * 0.022);
      ctx.font = `600 ${fs}px Inter, "Segoe UI", Arial, sans-serif`;
      ctx.textAlign = "right"; ctx.textBaseline = "bottom";
      ctx.shadowBlur = Math.round(fs * 0.4);
      ctx.shadowColor = wm === "putih" ? "rgba(0,0,0,.55)" : "rgba(255,255,255,.6)";
      ctx.fillStyle = wm === "putih" ? "rgba(255,255,255,.9)" : "rgba(0,0,0,.78)";
      ctx.fillText(modal.dataset.watermark, tw - pad, th - pad);
      ctx.shadowBlur = 0;
    }
    return out;
  }

  function keBlob(canvas) {
    const tipe = $("#edFormat").value, q = parseInt($("#edKualitas").value, 10) / 100;
    return new Promise((res) => canvas.toBlob((b) => res(b), tipe, tipe === "image/png" ? undefined : q));
  }

  function hitungLagi() {
    if (!kerja || !crop) return;
    const maks = parseInt($("#edLebar").value, 10) || 0;
    const tw = Math.round(maks && crop.w > maks ? maks : crop.w), th = Math.round(crop.h * (tw / crop.w));
    $("#edDimensi").textContent = `${tw} × ${th} px`;
    $("#edUkuran").textContent = "menghitung…";
    clearTimeout(timer);
    timer = setTimeout(async () => {
      const b = await keBlob(render());
      if (!b) return;
      const turun = ukuranAsli ? Math.round((1 - b.size / ukuranAsli) * 100) : 0;
      $("#edUkuran").textContent = kb(b.size) + (turun > 0 ? ` (−${turun}%)` : "");
      if ($("#edFormat").value === "image/webp" && b.type !== "image/webp") $("#edUkuran").textContent += " · browser tidak mendukung WebP, disimpan PNG";
    }, 300);
  }

  async function simpan() {
    const judul = $("#edNama").value.trim();
    if (!judul) { $("#edNama").classList.add("is-invalid"); $("#edNama").focus(); return; }
    const btn = $("#edSimpan");
    btn.disabled = true;
    const blob = await keBlob(render());
    btn.disabled = false;
    if (!blob) return;
    const ext = { "image/webp": "webp", "image/jpeg": "jpg", "image/png": "png" }[blob.type] || "png";
    const dasar = judul.toLowerCase().normalize("NFKD").replace(/[^\w\s-]/g, "").trim().replace(/[\s_-]+/g, "-").slice(0, 80) || "gambar";
    const file = new File([blob], `${dasar}.${ext}`, { type: blob.type, lastModified: Date.now() });
    akhiri({ file, judul, mode: opsi.mode === "media" ? nilai("edMode") : null, asli: false });
  }

  function akhiri(hasil) {
    const cb = selesai; selesai = null;
    bs.hide();
    cb && cb(hasil);
  }

  function siapkan() {
    if (modal) return true;
    modal = document.getElementById("editorGambar");
    if (!modal || !window.bootstrap) return false;
    bs = window.bootstrap.Modal.getOrCreateInstance(modal);
    pasangTarik();
    $$('input[name="edRasio"]', modal).forEach((r) => r.addEventListener("change", () => { cropPenuh(); tampilCrop(); }));
    $$('input[name="edFilter"]', modal).forEach((r) => r.addEventListener("change", () => { terapkanFilterPratinjau(); hitungLagi(); }));
    $$('input[name="edWatermark"]', modal).forEach((r) => r.addEventListener("change", tampilCrop));
    $("#edPutar").addEventListener("click", putar);
    $("#edReset").addEventListener("click", () => { cropPenuh(); tampilCrop(); });
    $("#edFormat").addEventListener("change", () => { $("#edKualitas").disabled = $("#edFormat").value === "image/png"; hitungLagi(); });
    $("#edLebar").addEventListener("change", hitungLagi);
    $("#edKualitas").addEventListener("input", () => { $("#edKualitasNilai").textContent = $("#edKualitas").value + "%"; hitungLagi(); });
    $("#edNama").addEventListener("input", () => $("#edNama").classList.remove("is-invalid"));
    $("#edSimpan").addEventListener("click", simpan);
    $("#edLewati").addEventListener("click", () => akhiri({ file: null, judul: $("#edNama").value.trim(), mode: null, asli: true }));
    modal.addEventListener("shown.bs.modal", () => { if (kerja) { cropPenuh(); gambarPanggung(); } });
    modal.addEventListener("hidden.bs.modal", () => { if (selesai && !antri) { const cb = selesai; selesai = null; cb(null); } });
    window.addEventListener("resize", () => { if (kerja && modal.classList.contains("show")) gambarPanggung(); });
    return true;
  }

  async function buka(o = {}) {
    if (!siapkan()) return null;
    opsi = o;
    try {
      kerja = await muatGambar(o.sumber);
    } catch (e) {
      window.SD && window.SD.alert ? window.SD.alert({ title: "Gambar tidak bisa dibuka", message: e.message }) : alert(e.message);
      return null;
    }
    ukuranAsli = o.sumber instanceof Blob ? o.sumber.size : (o.ukuranAsli || 0);
    $("#edAsli").textContent = ukuranAsli ? `${kb(ukuranAsli)} · ${kerja.width} × ${kerja.height} px` : `${kerja.width} × ${kerja.height} px`;
    $("#edNama").value = o.judul || "";
    $("#edNama").classList.remove("is-invalid");
    $("#edModeWrap").hidden = o.mode !== "media";
    $("#edModeTimpa").checked = true;
    $("#edLewati").hidden = o.mode === "media";
    $("#edAntrean").textContent = o.antrean ? `(${o.antrean})` : "";
    ["edRasio0", "edFilter0", "edWm0"].forEach((id) => (document.getElementById(id).checked = true));
    $("#edKualitas").disabled = $("#edFormat").value === "image/png";
    cropPenuh();
    return new Promise((res) => {
      selesai = res;
      // Modal masih menutup (gambar sebelumnya di antrean) → tunggu tertutup lalu buka lagi
      if (modal.classList.contains("show")) {
        antri = true;
        modal.addEventListener("hidden.bs.modal", () => { antri = false; bs.show(); }, { once: true });
      } else bs.show();
    });
  }

  window.SD = window.SD || {};
  window.SD.editorGambar = { buka };
})();

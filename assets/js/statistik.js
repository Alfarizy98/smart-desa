/* ==========================================================================
   Smart Desa — Village Information System
   statistik.js · Dasbor Statistik IDM (Indeks Desa Membangun).

   Berbeda dari halaman dasbor lain (Beranda) yang datanya dummy statis,
   halaman ini mengambil data LANGSUNG (live fetch) dari API Kemendesa PDTT:
     GET https://idm.kemendesa.go.id/open/api/desa/rumusan/{kode_desa}/{tahun}

   Skema respons (terverifikasi manual lewat fetch nyata, kode desa 7606012004
   / Desa Palongaan, Kec. Tobadak, Kab. Mamuju Tengah, Sulawesi Barat):
     {
       status: 200, error: false,
       mapData: {
         IDENTITAS: [{ nama_desa, nama_kecamatan, nama_kab_kota, nama_provinsi, id_desa, ... }],
         SUMMARIES: { SKOR_SAAT_INI, STATUS, TARGET_STATUS, SKOR_MINIMAL, PENAMBAHAN, TAHUN },
         ROW: [
           { NO, INDIKATOR: "Skor Akses Sarkes", SKOR: 5, KETERANGAN, KEGIATAN, ... },  // indikator IKS (skala 0-5)
           ...
           { NO: null, INDIKATOR: "IKS 2024", SKOR: 0.8457... },  // penanda skor sub-indeks IKS
           ... (indikator IKE) ...
           { NO: null, INDIKATOR: "IKE 2024", SKOR: 0.6 },
           ... (indikator IKL) ...
           { NO: null, INDIKATOR: "IKL 2024", SKOR: 0.9333... },
           { NO: null, INDIKATOR: "IDM 2024", SKOR: 0.793... },
           { NO: null, INDIKATOR: "STATUS IDM 2024", SKOR: "Maju" },
         ]
       }
     }
   Kegagalan (error:true) menyertakan `message` (mis. "ID Desa tidak ditemukan",
   "Data rumusan pokok tersedia mulai dari tahun 2020").

   Endpoint ini tidak berdokumentasi publik dan kemungkinan endpoint internal
   situs idm.kemendesa.go.id. Saat dipindah ke backend Laravel, panggilan ini
   sebaiknya diproksi lewat server (mis. route `GET /api/statistik/idm/{tahun}`)
   agar aman dari perubahan endpoint & tidak bergantung pada CORS mereka.
   --------------------------------------------------------------------------
   SECTIONS
   1.  Konfigurasi (kode desa, rentang tahun)
   2.  Helper format & klasifikasi
   3.  Pemilih tahun
   4.  Fetch + parsing respons API (ROW datar -> 3 sub-indeks)
   5.  Render kartu, donut, tren, indikator per sub-indeks
   6.  Status pemuatan / error
   7.  Boot
   ========================================================================== */
(function () {
  "use strict";

  const { $, $$, el, escapeHtml } = window.SD;

  /* ========================================================================
     1. KONFIGURASI
     ======================================================================== */
  const KODE_DESA = "7606012004"; // Desa Palongaan, Kec. Tobadak, Kab. Mamuju Tengah, Sulawesi Barat
  const API_BASE = "https://idm.kemendesa.go.id/open/api/desa/rumusan";
  const YEARS = [2019, 2020, 2021, 2022, 2023, 2024, 2025];
  const DEFAULT_YEAR = 2024;

  /* ========================================================================
     2. HELPER FORMAT & KLASIFIKASI
     ======================================================================== */
  const statusBadgeClass = {
    "Sangat Tertinggal": "is-dead",
    "Tertinggal": "is-pending",
    "Berkembang": "is-info",
    "Maju": "is-moved",
    "Mandiri": "is-active",
  };

  function titleCase(s) {
    if (!s) return s;
    return String(s).toLowerCase().replace(/(^|\s)\S/g, (c) => c.toUpperCase());
  }

  function fmtScore(v) {
    if (v == null || isNaN(v)) return "–";
    return Number(v).toLocaleString("id-ID", { minimumFractionDigits: 4, maximumFractionDigits: 4 });
  }

  function setBadge(node, status) {
    if (!node) return;
    node.textContent = status || "Tidak diketahui";
    node.className = "badge-soft " + (statusBadgeClass[status] || "is-inactive");
  }

  /* ========================================================================
     3. PEMILIH TAHUN
     ======================================================================== */
  function populateYearSelect() {
    const select = $("#idmYearSelect");
    if (!select) return;
    [...YEARS].reverse().forEach((tahun) => {
      const opt = el("option", { value: String(tahun) });
      opt.textContent = tahun;
      select.appendChild(opt);
    });
    select.value = String(DEFAULT_YEAR);
    select.addEventListener("change", () => loadYear(Number(select.value)));
  }

  /* ========================================================================
     4. FETCH + PARSING RESPONS API
     ======================================================================== */
  async function fetchIdm(tahun) {
    const url = `${API_BASE}/${KODE_DESA}/${tahun}`;
    const res = await fetch(url, { headers: { Accept: "application/json" } });
    const json = await res.json();
    if (json.error || json.status >= 400) {
      throw Object.assign(new Error(json.message || `HTTP ${json.status}`), { raw: json });
    }
    return json;
  }

  /** Pecah mapData.ROW datar (35+12+3 indikator + baris penanda) menjadi 3 sub-indeks. */
  function parseRumusan(mapData, tahun) {
    const identitas = (mapData.IDENTITAS && mapData.IDENTITAS[0]) || {};
    const rows = mapData.ROW || [];
    const markerRe = new RegExp(`^(IKS|IKE|IKL|IDM|STATUS IDM) ${tahun}$`);

    const dims = { iks: [], ike: [], ikl: [] };
    let bucket = "iks";
    let iksScore = null, ikeScore = null, iklScore = null, idmScore = null, statusIdm = null;

    rows.forEach((r) => {
      const label = (r.INDIKATOR || "").trim();
      const marker = label.match(markerRe);
      if (marker) {
        const kind = marker[1];
        if (kind === "IKS") { iksScore = Number(r.SKOR); bucket = "ike"; }
        else if (kind === "IKE") { ikeScore = Number(r.SKOR); bucket = "ikl"; }
        else if (kind === "IKL") { iklScore = Number(r.SKOR); bucket = null; }
        else if (kind === "IDM") { idmScore = Number(r.SKOR); }
        else if (kind === "STATUS IDM") { statusIdm = r.SKOR; }
        return;
      }
      if (bucket && dims[bucket]) {
        dims[bucket].push({
          label: label.replace(/^Skor\s+/i, ""),
          skor: Number(r.SKOR),
          keterangan: r.KETERANGAN || "",
          rekomendasi: r.KEGIATAN && r.KEGIATAN !== "-" ? r.KEGIATAN : "",
        });
      }
    });

    const summaries = mapData.SUMMARIES || {};

    return {
      nama_desa: identitas.nama_desa,
      nama_kecamatan: identitas.nama_kecamatan,
      nama_kabupaten: identitas.nama_kab_kota,
      nama_provinsi: identitas.nama_provinsi,
      kode_desa: identitas.id_desa,
      skor_idm: idmScore != null ? idmScore : Number(summaries.SKOR_SAAT_INI),
      status_idm: titleCase(statusIdm || summaries.STATUS),
      target_status: titleCase(summaries.TARGET_STATUS),
      skor_minimal_target: summaries.SKOR_MINIMAL != null ? Number(summaries.SKOR_MINIMAL) : null,
      kekurangan_skor: summaries.PENAMBAHAN != null ? Number(summaries.PENAMBAHAN) : null,
      sub_indeks: {
        iks: { skor: iksScore, status: titleCase(iksScore != null ? classify(iksScore) : null), indikator: dims.iks },
        ike: { skor: ikeScore, status: titleCase(ikeScore != null ? classify(ikeScore) : null), indikator: dims.ike },
        ikl: { skor: iklScore, status: titleCase(iklScore != null ? classify(iklScore) : null), indikator: dims.ikl },
      },
    };
  }

  function classify(score) {
    if (score <= 0.4907) return "sangat tertinggal";
    if (score <= 0.5989) return "tertinggal";
    if (score <= 0.7072) return "berkembang";
    if (score <= 0.8155) return "maju";
    return "mandiri";
  }

  /* ========================================================================
     5. RENDER KARTU, DONUT, TREN, INDIKATOR PER SUB-INDEKS
     ======================================================================== */
  const dimColor = { iks: "var(--sd-accent-blue)", ike: "var(--sd-accent-amber)", ikl: "var(--sd-accent-cyan)" };

  function renderCards(rec) {
    $("#idmScoreValue").textContent = fmtScore(rec.skor_idm);
    setBadge($("#idmStatusBadge"), rec.status_idm);

    $("#iksScoreValue").textContent = fmtScore(rec.sub_indeks.iks.skor);
    setBadge($("#iksStatusBadge"), rec.sub_indeks.iks.status);
    setBadge($("#iksDimBadge"), rec.sub_indeks.iks.status);

    $("#ikeScoreValue").textContent = fmtScore(rec.sub_indeks.ike.skor);
    setBadge($("#ikeStatusBadge"), rec.sub_indeks.ike.status);
    setBadge($("#ikeDimBadge"), rec.sub_indeks.ike.status);

    $("#iklScoreValue").textContent = fmtScore(rec.sub_indeks.ikl.skor);
    setBadge($("#iklStatusBadge"), rec.sub_indeks.ikl.status);
    setBadge($("#iklDimBadge"), rec.sub_indeks.ikl.status);

    const villageLabel = [rec.nama_desa, rec.nama_kecamatan].filter(Boolean).join(", ") || KODE_DESA;
    $("#idmVillageName").textContent = villageLabel;
    $("#idmInfoDesa").textContent = rec.nama_desa || "–";
    $("#idmInfoKecamatan").textContent = rec.nama_kecamatan || "–";
    $("#idmInfoKabupaten").textContent = [rec.nama_kabupaten, rec.nama_provinsi].filter(Boolean).join(", ") || "–";
  }

  function renderDonut(rec) {
    const donut = $("#idmDonut");
    if (donut && rec.skor_idm != null) {
      donut.style.setProperty("--p", (rec.skor_idm * 100).toFixed(2));
      donut.setAttribute("aria-label", `Skor IDM ${fmtScore(rec.skor_idm)} dari maksimal 1,0`);
    }
    $("#idmDonutValue").textContent = fmtScore(rec.skor_idm);
    setBadge($("#idmDonutBadge"), rec.status_idm);
    $("#idmTargetStatus").textContent = rec.target_status || "–";
    $("#idmSkorMinimal").textContent = fmtScore(rec.skor_minimal_target);
    $("#idmKekurangan").textContent = rec.kekurangan_skor != null ? fmtScore(rec.kekurangan_skor) : "–";
  }

  function renderIndikator(containerId, key, subIndeks) {
    const wrap = $(containerId);
    if (!wrap) return;
    wrap.innerHTML = "";
    if (!subIndeks.indikator.length) {
      wrap.innerHTML = '<p class="text-muted-2 small mb-0">Rincian indikator tidak tersedia pada respons API.</p>';
      return;
    }
    const color = dimColor[key] || "var(--sd-primary)";
    subIndeks.indikator.forEach((d) => {
      const pct = Math.round(((d.skor || 0) / 5) * 100);
      const meter = el("div", { class: "meter" });
      meter.innerHTML =
        `<div class="meter__head"><span>${escapeHtml(d.label)}</span><span>${d.skor}/5</span></div>` +
        `<div class="meter__track"><div class="meter__fill" style="width:0; background:${color}"></div></div>` +
        (d.rekomendasi ? `<div class="text-muted-2" style="font-size:.72rem; margin-top:.25rem;"><i class="bi bi-lightbulb"></i> ${escapeHtml(d.rekomendasi)}</div>` : "");
      wrap.appendChild(meter);
      requestAnimationFrame(() => {
        meter.querySelector(".meter__fill").style.width = pct + "%";
      });
    });
  }

  function clearTrendChart() {
    const wrap = $("#idmTrendChart");
    if (wrap) wrap.innerHTML = '<p class="text-muted-2 small mb-0">Tren tahunan memerlukan beberapa kali panggilan API — dimuat satu per satu saat tahun dipilih.</p>';
  }

  function upsertTrendBar(tahun, skor) {
    const wrap = $("#idmTrendChart");
    if (!wrap || skor == null) return;
    if (wrap.querySelector(".text-muted-2")) wrap.innerHTML = "";
    let col = wrap.querySelector(`[data-year="${tahun}"]`);
    if (!col) {
      col = el("div", { class: "bar-chart__col", "data-year": String(tahun) });
      col.innerHTML = `<div class="bar-chart__bar" style="height:0"></div><div class="bar-chart__label">${tahun}</div>`;
      wrap.appendChild(col);
      const cols = Array.from(wrap.children);
      cols.sort((a, b) => Number(a.dataset.year) - Number(b.dataset.year));
      cols.forEach((c) => wrap.appendChild(c));
    }
    const bar = col.querySelector(".bar-chart__bar");
    bar.title = `${tahun}: ${fmtScore(skor)}`;
    requestAnimationFrame(() => { bar.style.height = (skor * 100).toFixed(1) + "%"; });
    highlightTrendYear(tahun);
  }

  function highlightTrendYear(tahun) {
    $$("#idmTrendChart .bar-chart__col").forEach((col) => {
      const bar = col.querySelector(".bar-chart__bar");
      if (bar) bar.style.opacity = col.dataset.year === String(tahun) ? "1" : ".35";
    });
  }

  /* ========================================================================
     6. STATUS PEMUATAN / ERROR
     ======================================================================== */
  function showAlert(message) {
    const alertBox = $("#idmApiAlert");
    if (!alertBox) return;
    $("#idmApiAlertText").textContent = message;
    alertBox.classList.remove("d-none");
    alertBox.classList.add("d-flex");
  }

  function hideAlert() {
    const alertBox = $("#idmApiAlert");
    if (!alertBox) return;
    alertBox.classList.add("d-none");
    alertBox.classList.remove("d-flex");
  }

  function setLoadingState() {
    ["idmScoreValue", "iksScoreValue", "ikeScoreValue", "iklScoreValue", "idmDonutValue"].forEach((id) => {
      const node = $("#" + id);
      if (node) node.textContent = "…";
    });
    ["idmStatusBadge", "iksStatusBadge", "ikeStatusBadge", "iklStatusBadge", "idmDonutBadge", "iksDimBadge", "ikeDimBadge", "iklDimBadge"]
      .forEach((id) => {
        const node = $("#" + id);
        if (!node) return;
        node.textContent = "Memuat…";
        node.className = "badge-soft is-pending";
      });
    $("#idmRawStatus").textContent = "Memuat…";
    $("#idmRawStatus").className = "badge-soft is-pending";
  }

  function setErrorState() {
    ["idmScoreValue", "iksScoreValue", "ikeScoreValue", "iklScoreValue", "idmDonutValue", "idmVillageName", "idmInfoDesa", "idmInfoKecamatan", "idmInfoKabupaten"].forEach((id) => {
      const node = $("#" + id);
      if (node) node.textContent = "–";
    });
    ["idmStatusBadge", "iksStatusBadge", "ikeStatusBadge", "iklStatusBadge", "idmDonutBadge"].forEach((id) => setBadge($("#" + id), "Tidak diketahui"));
    ["iksDimBadge", "ikeDimBadge", "iklDimBadge"].forEach((id) => setBadge($("#" + id), "Tidak diketahui"));
    ["iksDimensiChart", "ikeDimensiChart", "iklDimensiChart"].forEach((id) => {
      $("#" + id).innerHTML = '<p class="text-muted-2 small mb-0">Data tidak tersedia.</p>';
    });
    $("#idmTargetStatus").textContent = "–";
    $("#idmSkorMinimal").textContent = "–";
    $("#idmKekurangan").textContent = "–";
    $("#idmRawStatus").textContent = "Gagal";
    $("#idmRawStatus").className = "badge-soft is-dead";
  }

  function renderRawJson(payload) {
    const pre = $("#idmRawJson");
    if (pre) pre.textContent = typeof payload === "string" ? payload : JSON.stringify(payload, null, 2);
  }

  /* ========================================================================
     7. BOOT
     ======================================================================== */
  async function loadYear(tahun) {
    setLoadingState();
    hideAlert();
    $("#idmKodeDesa").textContent = KODE_DESA;
    $("#idmInfoKode").textContent = KODE_DESA;
    $("#idmTrendKode").textContent = KODE_DESA;

    try {
      const raw = await fetchIdm(tahun);
      renderRawJson(raw);

      const rec = parseRumusan(raw.mapData, tahun);
      renderCards(rec);
      renderDonut(rec);
      renderIndikator("#iksDimensiChart", "iks", rec.sub_indeks.iks);
      renderIndikator("#ikeDimensiChart", "ike", rec.sub_indeks.ike);
      renderIndikator("#iklDimensiChart", "ikl", rec.sub_indeks.ikl);
      upsertTrendBar(tahun, rec.skor_idm);
      $("#idmRawStatus").textContent = "Berhasil";
      $("#idmRawStatus").className = "badge-soft is-active";
    } catch (err) {
      const reason = err && err.message ? err.message : "kesalahan tidak diketahui";
      const corsHint = err instanceof TypeError ? " (kemungkinan diblokir kebijakan CORS browser)" : "";
      showAlert(`Gagal memuat data dari API IDM untuk tahun ${tahun}: ${reason}${corsHint}. Panggilan ini perlu diproksi lewat backend saat produksi.`);
      setErrorState();
      renderRawJson(err && err.raw ? err.raw : `Fetch error: ${reason}${corsHint}`);
    }

    $("#idmUpdatedDate").textContent = new Date().toLocaleString("id-ID", {
      day: "numeric", month: "long", year: "numeric", hour: "2-digit", minute: "2-digit",
    });
  }

  document.addEventListener("DOMContentLoaded", () => {
    if (!$("#idmYearSelect")) return;
    populateYearSelect();
    clearTrendChart();
    const reloadBtn = $("#idmReloadBtn");
    if (reloadBtn) reloadBtn.addEventListener("click", () => loadYear(Number($("#idmYearSelect").value)));
    loadYear(DEFAULT_YEAR);
  });
})();

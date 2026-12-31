/* ==========================================================================
   Smart Desa — peta-editor.js · Penentu lokasi / penggambar bentuk di form admin.
   Markup (lihat peta/_editor.blade.php):
     <div data-peta-editor data-mode="titik|area|garis" data-warna="#hex" data-lat data-lng
          data-geo="#hiddenGeoJSON" data-in-lat="#lat" data-in-lng="#lng"
          [data-acuan="#jsonFitur"] [data-kecuali="id objek"]> <div class="pe__peta"></div> … </div>
   - titik: klik peta / geser penanda → isi latitude & longitude (dan sebaliknya).
   - area/garis: klik untuk menambah simpul, geser simpul untuk membetulkan, Urungkan/Hapus.
     Hasil GeoJSON ([lng, lat]) ditulis ke input tersembunyi; server memvalidasi ulang.
   - Ganti mode: el.dispatchEvent(new CustomEvent("peta:mode", { detail: { mode, warna } })).
   Hanya UX: tidak ada data yang disimpan dari sini.
   ========================================================================== */
import { muat, TEKS, tungguMuat, elPenanda, batas } from "./peta-dasar.js?v=2";

const SATELIT = "https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}";
const r7 = (n) => Math.round(n * 1e7) / 1e7;
const $ = (s) => (s ? document.querySelector(s) : null);

async function pasang(el) {
  const d = el.dataset;
  const inGeo = $(d.geo), inLat = $(d.inLat), inLng = $(d.inLng);
  const info = el.querySelector("[data-pe-info]");
  const btnUrung = el.querySelector("[data-pe-urung]");
  const btnHapus = el.querySelector("[data-pe-hapus]");
  const btnSatelit = el.querySelector("[data-pe-satelit]");
  let mode = d.mode, warna = d.warna || "#198754";
  let simpul = [];          // [[lng, lat], …] untuk area/garis
  let titik = null;         // maplibre.Marker untuk mode titik
  let penandaSimpul = [];

  // Nilai awal dari isian (mode ubah / setelah gagal validasi)
  try {
    const g = inGeo?.value ? JSON.parse(inGeo.value) : null;
    if (g?.type === "LineString") simpul = g.coordinates.map(([x, y]) => [x, y]);
    if (g?.type === "Polygon") simpul = g.coordinates[0].slice(0, -1).map(([x, y]) => [x, y]);
  } catch { /* isian rusak: mulai kosong */ }

  let maplibre, peta;
  try {
    let gaya;
    ({ maplibre, gaya } = await muat());
    const latAwal = Number(inLat?.value) || Number(d.lat), lngAwal = Number(inLng?.value) || Number(d.lng);
    peta = new maplibre.Map({
      container: el.querySelector(".pe__peta"),
      style: structuredClone(gaya),
      center: [lngAwal, latAwal],
      zoom: d.adaTengah === "1" || inLat?.value ? 16 : 12,
      attributionControl: false,
      locale: { ...TEKS, "Map.Title": "Peta penentu lokasi" },
    });
    peta.addControl(new maplibre.AttributionControl({ compact: true, customAttribution: "Citra satelit © Esri" }), "bottom-left");
    peta.addControl(new maplibre.NavigationControl({ showCompass: false }), "top-right");
    peta.addControl(new maplibre.GeolocateControl({ positionOptions: { enableHighAccuracy: true } }), "top-right");
    peta.addControl(new maplibre.FullscreenControl(), "top-right");
    await tungguMuat(peta);
  } catch (e) {
    console.warn("Peta penentu lokasi gagal dimuat:", e);
    el.classList.add("is-gagal");
    if (info) info.textContent = "Peta tidak dapat dimuat. Untuk titik, isi latitude & longitude secara manual.";
    return;
  }

  // Citra satelit (bantuan menelusuri batas lahan/jalan), di bawah label
  const labelPertama = peta.getStyle().layers.find((l) => l.type === "symbol")?.id;
  peta.addSource("pe-satelit", { type: "raster", tiles: [SATELIT], tileSize: 256, maxzoom: 19 });
  peta.addLayer({ id: "pe-satelit", type: "raster", source: "pe-satelit", layout: { visibility: "none" } }, labelPertama);
  btnSatelit?.addEventListener("click", () => {
    const nyala = btnSatelit.getAttribute("aria-pressed") !== "true";
    btnSatelit.setAttribute("aria-pressed", String(nyala));
    btnSatelit.classList.toggle("active", nyala);
    peta.setLayoutProperty("pe-satelit", "visibility", nyala ? "visible" : "none");
  });

  // Objek lain sebagai acuan (abu-abu, tidak bisa diklik)
  try {
    const acuan = d.acuan ? JSON.parse($(d.acuan).textContent) : null;
    if (acuan) {
      const lain = acuan.features.filter((f) => String(f.properties.oid ?? "") !== String(d.kecuali ?? "-"));
      peta.addSource("pe-acuan", { type: "geojson", data: { type: "FeatureCollection", features: lain } });
      peta.addLayer({ id: "pe-acuan-area", type: "fill", source: "pe-acuan", filter: ["==", ["geometry-type"], "Polygon"], paint: { "fill-color": "#64748b", "fill-opacity": 0.12 } });
      peta.addLayer({ id: "pe-acuan-garis", type: "line", source: "pe-acuan", filter: ["!=", ["geometry-type"], "Point"], paint: { "line-color": "#64748b", "line-width": 1.5, "line-dasharray": [2, 2] } });
      peta.addLayer({ id: "pe-acuan-titik", type: "circle", source: "pe-acuan", filter: ["==", ["geometry-type"], "Point"], paint: { "circle-radius": 5, "circle-color": "#64748b", "circle-opacity": 0.6, "circle-stroke-color": "#fff", "circle-stroke-width": 1.5 } });
    }
  } catch { /* acuan opsional */ }

  // Bentuk yang sedang digambar
  peta.addSource("pe-gambar", { type: "geojson", data: { type: "FeatureCollection", features: [] } });
  peta.addLayer({ id: "pe-gambar-isi", type: "fill", source: "pe-gambar", filter: ["==", ["geometry-type"], "Polygon"], paint: { "fill-color": warna, "fill-opacity": 0.25 } });
  peta.addLayer({ id: "pe-gambar-garis", type: "line", source: "pe-gambar", layout: { "line-cap": "round", "line-join": "round" }, paint: { "line-color": warna, "line-width": 3 } });

  function tulis() {
    if (mode === "titik") return;
    let g = null;
    if (mode === "garis" && simpul.length >= 2) g = { type: "LineString", coordinates: simpul };
    if (mode === "area" && simpul.length >= 3) g = { type: "Polygon", coordinates: [[...simpul, simpul[0]]] };
    if (inGeo) inGeo.value = g ? JSON.stringify(g) : "";
    const fitur = [];
    if (g) fitur.push({ type: "Feature", geometry: g, properties: {} });
    else if (simpul.length === 2) fitur.push({ type: "Feature", geometry: { type: "LineString", coordinates: simpul }, properties: {} });
    peta.getSource("pe-gambar").setData({ type: "FeatureCollection", features: fitur });
    const minimal = mode === "area" ? 3 : 2;
    if (info) {
      info.textContent = simpul.length === 0
        ? `Klik peta untuk menaruh titik pertama ${mode === "area" ? "sudut area" : "garis"}.`
        : simpul.length < minimal
          ? `${simpul.length} titik — perlu minimal ${minimal}. Lanjutkan klik di peta.`
          : `${simpul.length} titik. Klik untuk menambah, geser titik untuk membetulkan.`;
    }
    if (btnUrung) btnUrung.disabled = simpul.length === 0;
    if (btnHapus) btnHapus.disabled = simpul.length === 0;
  }

  function gambarUlangSimpul() {
    penandaSimpul.forEach((m) => m.remove());
    penandaSimpul = simpul.map((s, i) => {
      const e = document.createElement("div");
      e.className = "pe-simpul";
      e.title = `Titik ${i + 1} (geser untuk memindah)`;
      e.addEventListener("click", (ev) => ev.stopPropagation());
      const m = new maplibre.Marker({ element: e, draggable: true }).setLngLat(s).addTo(peta);
      m.on("drag", () => { const p = m.getLngLat(); simpul[i] = [r7(p.lng), r7(p.lat)]; tulis(); });
      return m;
    });
  }

  function setTitik(lng, lat, geser = false) {
    if (!titik) {
      titik = new maplibre.Marker({ element: elPenanda(warna, "geo-alt-fill", "Lokasi terpilih"), anchor: "bottom", draggable: true })
        .setLngLat([lng, lat]).addTo(peta);
      titik.on("dragend", () => { const p = titik.getLngLat(); isiLatLng(p.lng, p.lat); });
    }
    titik.setLngLat([lng, lat]);
    if (geser) peta.easeTo({ center: [lng, lat] });
    if (info) info.textContent = "Titik ditentukan. Klik tempat lain atau geser penanda untuk memindah.";
    if (btnHapus) btnHapus.disabled = false;
  }

  function isiLatLng(lng, lat) {
    if (inLat) inLat.value = r7(lat).toFixed(7);
    if (inLng) inLng.value = r7(lng).toFixed(7);
  }

  function hapusTitik() {
    titik?.remove(); titik = null;
    if (inLat) inLat.value = "";
    if (inLng) inLng.value = "";
    if (info) info.textContent = "Klik peta untuk menentukan titik lokasi.";
    if (btnHapus) btnHapus.disabled = true;
  }

  function terapkanMode() {
    el.dataset.mode = mode;
    if (btnUrung) btnUrung.hidden = mode === "titik";
    peta.setPaintProperty("pe-gambar-isi", "fill-color", warna);
    peta.setPaintProperty("pe-gambar-garis", "line-color", warna);
    if (mode === "titik") {
      penandaSimpul.forEach((m) => m.remove()); penandaSimpul = [];
      peta.getSource("pe-gambar").setData({ type: "FeatureCollection", features: [] });
      const lat = Number(inLat?.value), lng = Number(inLng?.value);
      if (inLat?.value && inLng?.value && Number.isFinite(lat) && Number.isFinite(lng)) setTitik(lng, lat);
      else hapusTitik();
    } else {
      titik?.remove(); titik = null;
      gambarUlangSimpul();
      tulis();
    }
    peta.getCanvas().style.cursor = "crosshair";
  }

  peta.on("click", (e) => {
    const { lng, lat } = e.lngLat;
    if (mode === "titik") { setTitik(lng, lat); isiLatLng(lng, lat); return; }
    simpul.push([r7(lng), r7(lat)]);
    gambarUlangSimpul();
    tulis();
  });

  btnUrung?.addEventListener("click", () => { simpul.pop(); gambarUlangSimpul(); tulis(); });
  btnHapus?.addEventListener("click", () => {
    if (mode === "titik") { hapusTitik(); return; }
    simpul = []; gambarUlangSimpul(); tulis();
  });

  // Isian lat/lng diketik manual → pindahkan penanda
  [inLat, inLng].forEach((inp) => inp?.addEventListener("change", () => {
    const lat = Number(inLat.value), lng = Number(inLng.value);
    if (mode === "titik" && inLat.value && inLng.value && Math.abs(lat) <= 90 && Math.abs(lng) <= 180) setTitik(lng, lat, true);
  }));

  el.addEventListener("peta:mode", (ev) => {
    const baru = ev.detail?.mode || mode;
    warna = ev.detail?.warna || warna;
    if ((baru === "titik") !== (mode === "titik")) simpul = [];
    mode = baru;
    terapkanMode();
  });

  terapkanMode();
  // Mode ubah: arahkan peta ke bentuk yang sudah ada
  if (mode !== "titik" && simpul.length) {
    const k = batas([{ geometry: { type: "LineString", coordinates: simpul } }]);
    if (k) peta.fitBounds(k, { padding: 60, maxZoom: 18, animate: false });
  }
  el.classList.add("is-siap");
}

document.querySelectorAll("[data-peta-editor]").forEach(pasang);

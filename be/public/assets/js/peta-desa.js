/* ==========================================================================
   Smart Desa — peta-desa.js · Peta desa berlapis (publik /peta & ringkasan admin).
   Markup:
     <div data-peta-desa data-sumber="#idJson" data-judul="…" data-cadangan="url iframe"></div>
     <script type="application/json" id="idJson">{ tengah, lapisan[], fitur(FeatureCollection) }</script>
     Legenda statis (server): <input type="checkbox" data-pd-lapisan="k3" checked> → tampil/sembunyi lapisan.
   Titik = penanda HTML berikon; area = isian + garis tepi; garis = jalur. Teks data hanya
   dipasang sebagai textContent. Gagal memuat → iframe OpenStreetMap (data-cadangan).
   ========================================================================== */
import { muat, TEKS, tungguMuat, elPenanda, batas } from "./peta-dasar.js?v=2";

function isiPopup(p) {
  const kotak = document.createElement("div");
  kotak.className = "pd-popup";
  if (p.foto && /^(https?:\/\/|\/(?!\/))/.test(p.foto)) {
    const img = document.createElement("img");
    img.src = p.foto; img.alt = ""; img.loading = "lazy";
    kotak.append(img);
  }
  const judul = document.createElement("strong");
  judul.textContent = p.judul || "";
  kotak.append(judul);
  if (p.sub) { const s = document.createElement("small"); s.textContent = p.sub; kotak.append(s); }
  if (p.teks) { const t = document.createElement("p"); t.textContent = p.teks; kotak.append(t); }
  if (p.tautan && /^(https?:\/\/|\/(?!\/))/.test(p.tautan)) {
    const a = document.createElement("a");
    a.href = p.tautan; a.textContent = "Lihat rincian →";
    kotak.append(a);
  }
  return kotak;
}

function cadangan(el) {
  if (!el.dataset.cadangan) return;
  const f = document.createElement("iframe");
  f.src = el.dataset.cadangan;
  f.title = `Peta ${el.dataset.judul || ""}`;
  f.referrerPolicy = "no-referrer";
  el.replaceChildren(f);
}

async function pasang(el) {
  let peta;
  try {
    const data = JSON.parse(document.querySelector(el.dataset.sumber).textContent);
    const meta = Object.fromEntries(data.lapisan.map((l) => [l.id, l]));
    const fitur = data.fitur.features;
    const { maplibre, gaya } = await muat();

    const kotak = batas(fitur);
    const satu = !kotak || (kotak[0][0] === kotak[1][0] && kotak[0][1] === kotak[1][1]);
    peta = new maplibre.Map({
      container: el,
      style: structuredClone(gaya),
      center: [data.tengah.lng, data.tengah.lat],
      zoom: 15,
      cooperativeGestures: "kooperatif" in el.dataset,
      attributionControl: false,
      locale: { ...TEKS, "Map.Title": `Peta ${el.dataset.judul || ""}` },
    });
    peta.addControl(new maplibre.AttributionControl({ compact: true }), "bottom-left");
    peta.addControl(new maplibre.NavigationControl({ showCompass: false }), "top-right");
    peta.addControl(new maplibre.FullscreenControl(), "top-right");
    if (!satu) peta.fitBounds(kotak, { padding: 60, maxZoom: 17, animate: false });

    await tungguMuat(peta);

    // Area & garis: satu sumber GeoJSON, warna dari properti fitur (atau lapisannya)
    const bentuk = fitur.filter((f) => f.geometry.type !== "Point").map((f) => ({
      ...f, properties: { ...f.properties, warna: f.properties.warna || meta[f.properties.lapisan]?.warna || "#198754" },
    }));
    peta.addSource("pd-bentuk", { type: "geojson", data: { type: "FeatureCollection", features: bentuk } });
    peta.addLayer({ id: "pd-area", type: "fill", source: "pd-bentuk", filter: ["==", ["geometry-type"], "Polygon"],
      paint: { "fill-color": ["get", "warna"], "fill-opacity": 0.22 } });
    peta.addLayer({ id: "pd-area-tepi", type: "line", source: "pd-bentuk", filter: ["==", ["geometry-type"], "Polygon"],
      paint: { "line-color": ["get", "warna"], "line-width": 2 } });
    peta.addLayer({ id: "pd-garis", type: "line", source: "pd-bentuk", filter: ["==", ["geometry-type"], "LineString"],
      layout: { "line-cap": "round", "line-join": "round" }, paint: { "line-color": ["get", "warna"], "line-width": 4 } });

    ["pd-area", "pd-garis"].forEach((id) => {
      peta.on("click", id, (e) => {
        new maplibre.Popup({ maxWidth: "260px" }).setLngLat(e.lngLat).setDOMContent(isiPopup(e.features[0].properties)).addTo(peta);
      });
      peta.on("mouseenter", id, () => { peta.getCanvas().style.cursor = "pointer"; });
      peta.on("mouseleave", id, () => { peta.getCanvas().style.cursor = ""; });
    });

    // Titik: penanda HTML berikon, dikelompokkan per lapisan untuk legenda
    const penanda = {};
    fitur.filter((f) => f.geometry.type === "Point").forEach((f) => {
      const p = f.properties, m = meta[p.lapisan] || {};
      const mk = new maplibre.Marker({ element: elPenanda(p.warna || m.warna, p.ikon || m.ikon, p.judul), anchor: "bottom" })
        .setLngLat(f.geometry.coordinates)
        .setPopup(new maplibre.Popup({ offset: 30, maxWidth: "260px" }).setDOMContent(isiPopup(p)))
        .addTo(peta);
      (penanda[p.lapisan] ??= []).push(mk);
    });

    // Legenda: centang = tampil
    const wadah = el.closest("[data-pd-wadah]") || document;
    const kotakCentang = [...wadah.querySelectorAll("[data-pd-lapisan]")];
    const terapkan = () => {
      const aktif = kotakCentang.filter((c) => c.checked).map((c) => c.dataset.pdLapisan);
      const saring = ["in", ["get", "lapisan"], ["literal", aktif]];
      peta.setFilter("pd-area", ["all", ["==", ["geometry-type"], "Polygon"], saring]);
      peta.setFilter("pd-area-tepi", ["all", ["==", ["geometry-type"], "Polygon"], saring]);
      peta.setFilter("pd-garis", ["all", ["==", ["geometry-type"], "LineString"], saring]);
      Object.entries(penanda).forEach(([id, daftar]) => daftar.forEach((mk) => {
        mk.getElement().style.display = aktif.includes(id) ? "" : "none";
        if (!aktif.includes(id)) mk.getPopup()?.remove();
      }));
    };
    kotakCentang.forEach((c) => c.addEventListener("change", terapkan));
    terapkan();
    el.classList.add("is-siap");
  } catch (e) {
    console.warn("Peta desa gagal dimuat, memakai peta cadangan:", e);
    try { peta?.remove(); } catch { /* sudah rusak */ }
    cadangan(el);
  }
}

document.querySelectorAll("[data-peta-desa]").forEach(pasang);

/* ==========================================================================
   Smart Desa — peta-dasar.js · Pemuat bersama MapLibre GL JS + gaya OpenFreeMap
   (data OpenStreetMap, tanpa API key). Dipakai peta.js, peta-desa.js, peta-editor.js.
   Pustaka diunduh sekali per halaman.
   ========================================================================== */
export const PUSTAKA = new URL("../vendor/maplibre-6.23.1/maplibre-gl", import.meta.url).href;
export const GAYA = "https://tiles.openfreemap.org/styles/liberty";

export const TEKS = {
  "AttributionControl.ToggleAttribution": "Sumber peta",
  "FullscreenControl.Enter": "Layar penuh",
  "FullscreenControl.Exit": "Keluar dari layar penuh",
  "GeolocateControl.FindMyLocation": "Lokasi saya",
  "GeolocateControl.LocationNotAvailable": "Lokasi tidak tersedia",
  "Map.Title": "Peta",
  "Marker.Title": "Penanda lokasi",
  "NavigationControl.ZoomIn": "Perbesar",
  "NavigationControl.ZoomOut": "Perkecil",
  "Popup.Close": "Tutup",
  "CooperativeGesturesHandler.WindowsHelpText": "Tekan Ctrl sambil menggulir untuk memperbesar peta",
  "CooperativeGesturesHandler.MacHelpText": "Tekan ⌘ sambil menggulir untuk memperbesar peta",
  "CooperativeGesturesHandler.MobileHelpText": "Gunakan dua jari untuk menggeser peta",
};

let siap;
/** Unduh pustaka, CSS, dan gaya peta sekali saja. → { maplibre, gaya } */
export function muat() {
  siap ??= Promise.all([
    import(`${PUSTAKA}.js`).then((m) => { m.setWorkerUrl(`${PUSTAKA}-worker.js`); return m; }),
    fetch(GAYA).then((r) => {
      if (!r.ok) throw new Error(`Gaya peta ${r.status}`);
      return r.json();
    }),
    new Promise((ok, gagal) => {
      const l = document.createElement("link");
      l.rel = "stylesheet";
      l.href = `${PUSTAKA}.css`;
      l.onload = ok;
      l.onerror = gagal;
      document.head.prepend(l); // CSS situs tetap menang
    }),
  ]).then(([maplibre, gaya]) => {
    // Nama tempat memakai nama setempat, bukan terjemahan Inggris
    gaya.layers.forEach((l) => {
      const t = l.layout?.["text-field"];
      if (t && JSON.stringify(t).includes("name_en")) {
        l.layout["text-field"] = ["coalesce", ["get", "name:id"], ["get", "name"]];
      }
    });
    return { maplibre, gaya };
  });
  return siap;
}

/** Tunggu peta selesai dimuat; gagal hanya bila data benar-benar berhenti masuk (tab terlihat). */
export function tungguMuat(peta, batasDiam = 30) {
  return new Promise((ok, gagal) => {
    let diam = 0;
    const jam = setInterval(() => {
      if (document.hidden) return;
      if (++diam >= batasDiam) { clearInterval(jam); gagal(new Error("Data peta tidak kunjung masuk")); }
    }, 1000);
    peta.on("data", () => { diam = 0; });
    peta.once("load", () => { clearInterval(jam); ok(); });
  });
}

/** Penanda bulat berwarna berikon Bootstrap Icons (tanpa HTML dari data). */
export function elPenanda(warna, ikon, judul) {
  const el = document.createElement("div");
  el.className = "pd-pin";
  el.style.setProperty("--pd-warna", /^#[0-9a-f]{6}$/i.test(warna || "") ? warna : "#198754");
  el.setAttribute("role", "img");
  if (judul) el.setAttribute("aria-label", judul);
  const i = document.createElement("i");
  i.className = `bi bi-${/^[a-z0-9-]+$/.test(ikon || "") ? ikon : "geo-alt-fill"}`;
  i.setAttribute("aria-hidden", "true");
  el.append(i);
  return el;
}

/** Batas [[minLng,minLat],[maxLng,maxLat]] dari FeatureCollection; null bila kosong. */
export function batas(fitur) {
  let a = [Infinity, Infinity], b = [-Infinity, -Infinity], ada = false;
  const tambah = ([x, y]) => { ada = true; a = [Math.min(a[0], x), Math.min(a[1], y)]; b = [Math.max(b[0], x), Math.max(b[1], y)]; };
  for (const f of fitur) {
    const g = f.geometry;
    if (g.type === "Point") tambah(g.coordinates);
    else if (g.type === "LineString") g.coordinates.forEach(tambah);
    else if (g.type === "Polygon") g.coordinates[0].forEach(tambah);
  }
  return ada ? [a, b] : null;
}

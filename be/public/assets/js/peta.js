/* ==========================================================================
   Smart Desa — peta.js · Peta lokasi web publik ([data-peta], lihat web/_peta).
   MapLibre GL JS + gambar peta OpenFreeMap (data OpenStreetMap), tanpa API key.
   Pustaka baru diunduh saat peta mendekati layar. Gagal → iframe OpenStreetMap.
   ========================================================================== */
const PUSTAKA = "https://cdn.jsdelivr.net/npm/maplibre-gl@6.23.1/dist/maplibre-gl";
const GAYA = "https://tiles.openfreemap.org/styles/liberty";
const BATAS_DIAM = 30; // detik tanpa data masuk sama sekali (tab sedang dilihat)

const TEKS = {
  "AttributionControl.ToggleAttribution": "Sumber peta",
  "FullscreenControl.Enter": "Layar penuh",
  "FullscreenControl.Exit": "Keluar dari layar penuh",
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
/** Unduh pustaka, CSS, dan gaya peta sekali saja untuk semua peta di halaman. */
function muat() {
  siap ??= Promise.all([
    import(`${PUSTAKA}.mjs`),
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
      document.head.prepend(l); // web.css tetap menang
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

function cadangan(el) {
  const f = document.createElement("iframe");
  f.src = el.dataset.cadangan;
  f.title = `Peta ${el.dataset.judul}`;
  f.referrerPolicy = "no-referrer";
  el.replaceWith(f);
}

function isiPopup(d) {
  const kotak = document.createElement("div");
  const judul = document.createElement("strong");
  judul.textContent = d.judul;
  kotak.append(judul);
  if (d.alamat) {
    const p = document.createElement("p");
    p.textContent = d.alamat;
    kotak.append(p);
  }
  return kotak;
}

async function pasang(el) {
  let peta;
  try {
    const { maplibre, gaya } = await muat();
    const d = el.dataset;
    const lat = Number(d.lat), lng = Number(d.lng), j = Number(d.jarak);
    peta = new maplibre.Map({
      container: el,
      style: structuredClone(gaya),
      bounds: [[lng - j * 1.6, lat - j], [lng + j * 1.6, lat + j]],
      cooperativeGestures: true, // gulir halaman tidak tersangkut di peta
      attributionControl: false,
      locale: { ...TEKS, "Map.Title": `Peta ${d.judul}`, "Marker.Title": d.judul },
    });
    peta.addControl(new maplibre.AttributionControl({ compact: true }), "bottom-left");
    peta.addControl(new maplibre.NavigationControl({ showCompass: false }), "top-right");
    if ("penuh" in d) peta.addControl(new maplibre.FullscreenControl(), "top-right");
    const warna = getComputedStyle(document.documentElement).getPropertyValue("--ws-green").trim() || "#198754";
    const penanda = new maplibre.Marker({ color: warna }).setLngLat([lng, lat]).addTo(peta);
    // Peta kecil (footer) tanpa popup: tidak muat, alamat sudah tertulis di sebelahnya
    if ("penuh" in d) penanda.setPopup(new maplibre.Popup({ offset: 38, maxWidth: "240px" }).setDOMContent(isiPopup(d)));
    // Koneksi lambat / tab ditinggal tidak dianggap gagal; hanya bila data benar-benar berhenti
    await new Promise((ok, gagal) => {
      let diam = 0;
      const jam = setInterval(() => {
        if (document.hidden) return;
        if (++diam >= BATAS_DIAM) { clearInterval(jam); gagal(new Error("Data peta tidak kunjung masuk")); }
      }, 1000);
      peta.on("data", () => { diam = 0; });
      peta.once("load", () => { clearInterval(jam); ok(); });
    });
    el.classList.add("is-siap");
  } catch (e) {
    console.warn("Peta interaktif gagal, memakai peta cadangan:", e);
    try { peta?.remove(); } catch { /* sudah rusak */ }
    cadangan(el);
  }
}

const pengamat = new IntersectionObserver((daftar) => {
  daftar.filter((x) => x.isIntersecting).forEach((x) => {
    pengamat.unobserve(x.target);
    pasang(x.target);
  });
}, { rootMargin: "300px" });
document.querySelectorAll("[data-peta]").forEach((el) => pengamat.observe(el));

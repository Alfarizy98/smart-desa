/* ==========================================================================
   Smart Desa — peta.js · Peta lokasi web publik ([data-peta], lihat web/_peta).
   MapLibre GL JS (pemuat bersama: peta-dasar.js). Pustaka baru diunduh saat peta
   mendekati layar. Gagal → iframe OpenStreetMap.
   ========================================================================== */
import { muat, TEKS, tungguMuat } from "./peta-dasar.js?v=2";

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
    await tungguMuat(peta);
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

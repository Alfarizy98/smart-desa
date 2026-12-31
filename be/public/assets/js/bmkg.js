/* ==========================================================================
   Smart Desa — bmkg.js · Peta peringatan, tab prakiraan, dan formulir siaran.
   Data dari <script id="bmData">. Peta: MapLibre (pemuat bersama peta-dasar.js);
   formulir tetap bekerja bila peta gagal dimuat.
   ========================================================================== */
import { muat, TEKS, tungguMuat } from "./peta-dasar.js?v=2";

const WARNA = { awas: "#dc2626", siaga: "#ea580c", waspada: "#b45309", info: "#2563eb" };
const data = JSON.parse(document.getElementById("bmData")?.textContent || "{}");
const kejadian = data.kejadian || [];
const $ = (id) => document.getElementById(id);
const semua = (s) => Array.from(document.querySelectorAll(s));

/* ------------------------------------------------------------ prakiraan */
semua("[data-hari]").forEach((t) => t.addEventListener("click", () => {
  semua("[data-hari]").forEach((b) => {
    b.classList.toggle("is-aktif", b === t);
    b.setAttribute("aria-selected", String(b === t));
  });
  semua("[data-hari-isi]").forEach((u) => { u.hidden = u.dataset.hariIsi !== t.dataset.hari; });
}));

/* ------------------------------------------------------- formulir siaran */
const modal = (id) => window.bootstrap.Modal.getOrCreateInstance($(id));

function bukaSiaran(isi, urlUbah) {
  const f = $("siarForm");
  if (!f) return;
  f.reset();
  const ubah = Boolean(urlUbah);
  f.action = urlUbah || f.dataset.urlBaru;
  $("siarMetode").disabled = !ubah;
  $("siarUbahId").value = isi.ubah_id || isi.id || "";
  $("siarKunci").value = isi.kunci_sumber || "";
  for (const [nama, id] of [["jenis", "siarJenis"], ["tingkat", "siarTingkat"], ["judul", "siarJudulIsi"], ["pesan", "siarPesan"],
    ["anjuran", "siarAnjuran"], ["mulai_pada", "siarMulai"], ["berakhir_pada", "siarAkhir"]]) {
    if (isi[nama] != null) $(id).value = isi[nama];
  }
  $("siarAktifBaris").hidden = !ubah;
  $("siarAktif").checked = ubah ? Boolean(Number(isi.aktif)) : true;
  $("siarJudul").textContent = ubah ? "Ubah Peringatan" : "Kirim Peringatan ke Warga";
  $("siarTombol").innerHTML = ubah ? '<i class="bi bi-save"></i> Simpan' : '<i class="bi bi-send"></i> Kirim ke Warga';
  modal("siarModal").show();
}

const dariKejadian = (kunci) => {
  const k = kejadian.find((x) => x.kunci === kunci);
  if (k) bukaSiaran(k.form);
};

document.addEventListener("click", (e) => {
  const kirim = e.target.closest("[data-kirim]");
  if (kirim) return dariKejadian(kirim.dataset.kirim);
  const manual = e.target.closest("[data-kirim-jenis]");
  if (manual) {
    const jenis = manual.dataset.kirimJenis;
    return bukaSiaran({ jenis, tingkat: jenis === "lainnya" ? "info" : "waspada", anjuran: data.jenis?.[jenis]?.anjuran || "", mulai_pada: data.sekarang, berakhir_pada: data.besok });
  }
  const ubah = e.target.closest("[data-ubah]");
  if (ubah) {
    const isi = JSON.parse(ubah.dataset.ubah);
    return bukaSiaran(isi, isi.url);
  }
});

// Ganti jenis → anjuran bawaan ikut berganti bila belum diubah sendiri
$("siarJenis")?.addEventListener("change", (e) => {
  const a = $("siarAnjuran");
  const bawaan = Object.values(data.jenis || {}).map((j) => j.anjuran);
  if (!a.value.trim() || bawaan.includes(a.value.replace(/\r/g, ""))) a.value = data.jenis?.[e.target.value]?.anjuran || "";
});

if (data.ulang) bukaSiaran(data.ulang.isi, data.ulang.url);

/* Buka tab dari alamat (#isi-siaran setelah ganti halaman tabel) */
if (location.hash.startsWith("#isi-")) {
  const t = document.querySelector(`[data-bs-target="${CSS.escape(location.hash.slice(1))}"], [data-bs-target="${location.hash}"]`);
  if (t) window.bootstrap?.Tab.getOrCreateInstance(t).show();
}

/* Cari perairan di Pengaturan */
$("aturCari")?.addEventListener("input", (e) => {
  const q = e.target.value.trim().toLowerCase();
  semua(".bm-perairan label[data-cari]").forEach((l) => { l.hidden = q !== "" && !l.dataset.cari.includes(q); });
});

/* ----------------------------------------------------------------- peta */
let peta;
let maplibre;
let popup;
const sembunyi = new Set();
const penandaGempa = [];

const titikKejadian = (k) => k.titik ? [k.titik] : (k.poligon || []).flat();

function batas(titik) {
  const b = new maplibre.LngLatBounds();
  titik.forEach((t) => b.extend(t));
  return b;
}

function isiPopup(k) {
  const kotak = document.createElement("div");
  kotak.className = "bm-popup";
  const judul = document.createElement("strong");
  judul.textContent = k.judul;
  kotak.append(judul);
  if (data.bisaKirim && !data.terkirim?.[k.kunci]) {
    const b = document.createElement("button");
    b.type = "button";
    b.dataset.kirim = k.kunci;
    b.textContent = "Kirim ke Warga";
    kotak.append(b);
  }
  return kotak;
}

function tampilkanPopup(k, posisi) {
  popup?.remove();
  popup = new maplibre.Popup({ maxWidth: "260px", offset: 12 }).setLngLat(posisi).setDOMContent(isiPopup(k)).addTo(peta);
}

function gambarPoligon() {
  const fitur = kejadian.filter((k) => !sembunyi.has(k.jenis)).flatMap((k) => (k.poligon || []).map((p) => ({
    type: "Feature",
    properties: { kunci: k.kunci, warna: WARNA[k.tingkat] },
    geometry: { type: "Polygon", coordinates: [p] },
  })));
  peta.getSource("bm").setData({ type: "FeatureCollection", features: fitur });
  penandaGempa.forEach(({ m, jenis }) => { m.getElement().style.display = sembunyi.has(jenis) ? "none" : ""; });
}

async function pasangPeta() {
  const el = $("bmPeta");
  if (!el) return;
  try {
    const pustaka = await muat();
    maplibre = pustaka.maplibre;
    const pusat = data.desa ? [data.desa.lng, data.desa.lat] : [117.5, -2.5];
    peta = new maplibre.Map({
      container: el,
      style: structuredClone(pustaka.gaya),
      center: pusat,
      zoom: data.desa ? 8 : 4,
      cooperativeGestures: true,
      attributionControl: false,
      locale: { ...TEKS, "Map.Title": "Peta peringatan BMKG" },
    });
    peta.addControl(new maplibre.AttributionControl({ compact: true, customAttribution: "Data: BMKG" }), "bottom-left");
    peta.addControl(new maplibre.NavigationControl({ showCompass: false }), "top-right");
    peta.addControl(new maplibre.FullscreenControl(), "top-right");
    await tungguMuat(peta);
    el.querySelector(".bm-peta__muat")?.remove();

    peta.addSource("bm", { type: "geojson", data: { type: "FeatureCollection", features: [] } });
    peta.addLayer({ id: "bm-isi", type: "fill", source: "bm", paint: { "fill-color": ["get", "warna"], "fill-opacity": 0.25 } });
    peta.addLayer({ id: "bm-garis", type: "line", source: "bm", paint: { "line-color": ["get", "warna"], "line-width": 1.5 } });
    peta.on("click", "bm-isi", (e) => {
      if (el.classList.contains("is-pilih")) return;
      const k = kejadian.find((x) => x.kunci === e.features[0].properties.kunci);
      if (k) tampilkanPopup(k, e.lngLat);
    });

    // Episentrum gempa: lingkaran sebesar magnitudo
    kejadian.filter((k) => k.titik).forEach((k) => {
      const d = document.createElement("button");
      const m = Number(k.rincian?.Magnitudo) || 4;
      const s = Math.round(8 + m * 3);
      d.type = "button";
      d.title = k.judul;
      d.setAttribute("aria-label", k.judul);
      d.style.cssText = `width:${s}px;height:${s}px;border-radius:50%;border:2px solid #fff;padding:0;cursor:pointer;opacity:.85;background:${WARNA[k.tingkat]}`;
      d.addEventListener("click", (e) => { e.stopPropagation(); tampilkanPopup(k, k.titik); });
      penandaGempa.push({ m: new maplibre.Marker({ element: d }).setLngLat(k.titik).addTo(peta), jenis: k.jenis });
    });

    if (data.desa) {
      const d = document.createElement("div");
      d.className = "bm-penanda";
      d.title = data.desa.nama;
      new maplibre.Marker({ element: d }).setLngLat(pusat).setPopup(new maplibre.Popup({ offset: 14 }).setText(data.desa.nama)).addTo(peta);
    }
    gambarPoligon();

    // Ada peringatan wilayah yang mengenai desa → perlihatkan desa beserta poligonnya
    const kena = kejadian.filter((k) => k.terdampak && k.poligon?.length).flatMap(titikKejadian);
    if (kena.length) peta.fitBounds(batas(data.desa ? [...kena, pusat] : kena), { padding: 30, duration: 0 });
  } catch (e) {
    console.warn("Peta BMKG gagal dimuat:", e);
    const s = el.querySelector(".bm-peta__muat");
    if (s) s.textContent = "Peta tidak bisa dimuat (periksa sambungan internet). Data peringatan di bawah tetap lengkap.";
  }
}

semua("[data-lapis]").forEach((b) => b.addEventListener("click", () => {
  const j = b.dataset.lapis;
  const nyala = sembunyi.delete(j) || !sembunyi.add(j);
  b.classList.toggle("is-aktif", nyala);
  b.setAttribute("aria-pressed", String(nyala));
  popup?.remove();
  if (peta?.getSource("bm")) gambarPoligon();
}));

document.addEventListener("click", (e) => {
  const t = e.target.closest("[data-fokus]");
  if (!t || !peta) return;
  const k = kejadian.find((x) => x.kunci === t.dataset.fokus);
  const titik = k && titikKejadian(k);
  if (!titik?.length) return;
  $("bmPeta").scrollIntoView({ behavior: "smooth", block: "center" });
  if (k.titik) {
    peta.flyTo({ center: k.titik, zoom: 7 });
    tampilkanPopup(k, k.titik);
  } else {
    peta.fitBounds(batas(titik), { padding: 40 });
  }
});

/* Pengaturan: ambil titik desa dengan mengklik peta */
$("aturPilih")?.addEventListener("click", () => {
  if (!peta) return;
  modal("aturModal").hide();
  const el = $("bmPeta");
  el.classList.add("is-pilih");
  el.scrollIntoView({ behavior: "smooth", block: "center" });
  peta.once("click", (e) => {
    el.classList.remove("is-pilih");
    $("aturLat").value = e.lngLat.lat.toFixed(6);
    $("aturLng").value = e.lngLat.lng.toFixed(6);
    modal("aturModal").show();
  });
});

pasangPeta();

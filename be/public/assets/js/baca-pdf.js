/* ==========================================================================
   Smart Desa — baca-pdf.js · Pembaca buku PDF (PDF.js). Satu halaman per layar,
   lebar mengikuti layar, bisa diperbesar; halaman terakhir diingat di perangkat.
   Bila pembaca gagal dimuat → tautan membuka PDF langsung.
   ========================================================================== */
// build "legacy" agar tetap jalan di HP lama
const PUSTAKA = "https://cdn.jsdelivr.net/npm/pdfjs-dist@4.10.38/legacy/build";

const akar = document.getElementById("ppBaca");
const panggung = document.getElementById("ppPanggung");
const kanvas = document.getElementById("ppKanvas");
const status = document.getElementById("ppStatus");
const isian = document.getElementById("ppHal");

let dok, halaman = 1, skala = 1, antre = 0, tugas;

const ingat = (n) => { try { localStorage.setItem(akar.dataset.kunci, n); } catch { /* mode privat */ } };
const teringat = () => { try { return Number(localStorage.getItem(akar.dataset.kunci)) || 1; } catch { return 1; } };

async function gambar() {
  if (!dok) return;
  const giliran = ++antre;
  const hal = await dok.getPage(halaman);
  if (giliran !== antre) return;
  const lebar = Math.min(panggung.clientWidth - 16, 900);
  const dasar = hal.getViewport({ scale: 1 });
  const pandang = hal.getViewport({ scale: (lebar / dasar.width) * skala });
  const tajam = Math.min(window.devicePixelRatio || 1, 2);
  tugas?.cancel();
  kanvas.width = Math.floor(pandang.width * tajam);
  kanvas.height = Math.floor(pandang.height * tajam);
  kanvas.style.width = `${Math.floor(pandang.width)}px`;
  kanvas.style.height = `${Math.floor(pandang.height)}px`;
  kanvas.setAttribute("aria-label", `Halaman ${halaman} dari ${dok.numPages}`);
  tugas = hal.render({ canvasContext: kanvas.getContext("2d"), viewport: pandang, transform: tajam === 1 ? null : [tajam, 0, 0, tajam, 0, 0] });
  try { await tugas.promise; } catch (e) { if (e?.name !== "RenderingCancelledException") throw e; }
}

function pindah(n) {
  if (!dok) return;
  halaman = Math.min(Math.max(1, Math.round(n) || 1), dok.numPages);
  isian.value = halaman;
  ingat(halaman);
  panggung.scrollTo(0, 0);
  gambar();
}

const aksi = {
  sebelum: () => pindah(halaman - 1),
  sesudah: () => pindah(halaman + 1),
  kecil: () => { skala = Math.max(0.6, skala - 0.2); gambar(); },
  besar: () => { skala = Math.min(3, skala + 0.2); gambar(); },
  penuh: () => (document.fullscreenElement ? document.exitFullscreen() : akar.requestFullscreen?.()),
};
akar.querySelectorAll("[data-aksi]").forEach((b) => b.addEventListener("click", () => aksi[b.dataset.aksi]()));
isian.addEventListener("change", () => pindah(Number(isian.value)));
document.addEventListener("keydown", (e) => {
  if (e.target === isian) return;
  if (e.key === "ArrowLeft") aksi.sebelum();
  if (e.key === "ArrowRight") aksi.sesudah();
});

// Usap kiri/kanan di layar sentuh (hanya saat tidak diperbesar, agar geser tetap bisa)
let mulaiX = null;
panggung.addEventListener("touchstart", (e) => { mulaiX = e.touches.length === 1 ? e.touches[0].clientX : null; }, { passive: true });
panggung.addEventListener("touchend", (e) => {
  if (mulaiX === null || skala > 1) return;
  const d = e.changedTouches[0].clientX - mulaiX;
  if (Math.abs(d) > 60) (d > 0 ? aksi.sebelum : aksi.sesudah)();
}, { passive: true });

let tunda = 0;
window.addEventListener("resize", () => { clearTimeout(tunda); tunda = setTimeout(gambar, 150); });

(async () => {
  try {
    const pdfjs = await import(`${PUSTAKA}/pdf.min.mjs`);
    pdfjs.GlobalWorkerOptions.workerSrc = `${PUSTAKA}/pdf.worker.min.mjs`;
    dok = await pdfjs.getDocument({ url: akar.dataset.berkas, isEvalSupported: false }).promise;
    document.getElementById("ppTotal").textContent = dok.numPages;
    isian.max = dok.numPages;
    status.hidden = true;
    pindah(teringat());
  } catch (e) {
    console.warn("Pembaca PDF gagal:", e);
    status.textContent = "Buku tidak bisa ditampilkan di sini. ";
    const a = document.createElement("a");
    a.href = akar.dataset.berkas;
    a.textContent = "Buka berkas PDF";
    status.append(a);
  }
})();

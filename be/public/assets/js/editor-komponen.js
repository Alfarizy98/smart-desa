/* ==========================================================================
   Smart Desa — editor-komponen.js
   Katalog komponen design system untuk isi artikel & halaman statis.
     SD.komponenEditor.daftar         → katalog (id, kategori, nama, ikon, html())
     SD.komponenEditor.pasang(editor) → tombol "Komponen" + toolbar konteks TinyMCE
   Gaya komponen ada di assets/css/konten.css (dipakai editor & web publik),
   sehingga yang terlihat di editor = yang tampil di web desa.
   ========================================================================== */
(function () {
  "use strict";
  window.SD = window.SD || {};

  const esc = (s) => String(s ?? "").replace(/[&<>"]/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]));
  const kotak = (varian, judul, isi) =>
    `<div class="sd-k sd-kotak sd-kotak--${varian}"><p class="sd-kotak__judul">${judul}</p><p>${isi}</p></div>`;

  const KATEGORI = [
    ["teks", "Teks & Sorotan", "bi-fonts"],
    ["data", "Data & Jadwal", "bi-calendar2-week"],
    ["aksi", "Tautan & Interaktif", "bi-hand-index"],
    ["media", "Media & Tata Letak", "bi-grid-1x2"],
  ];

  /** Katalog komponen. media: true → minta gambar dari Media Library saat disisipkan. */
  const DAFTAR = [
    { id: "kotak-info", kat: "teks", nama: "Kotak Info", ikon: "bi-info-circle", tint: "tint-blue", desk: "Informasi tambahan untuk pembaca.",
      html: () => kotak("info", "Informasi", "Tulis informasi tambahan di sini.") },
    { id: "kotak-sukses", kat: "teks", nama: "Kotak Sukses", ikon: "bi-check-circle", tint: "tint-green", desk: "Capaian, hasil, atau kabar baik.",
      html: () => kotak("sukses", "Berhasil", "Tulis capaian atau hasil kegiatan di sini.") },
    { id: "kotak-peringatan", kat: "teks", nama: "Kotak Peringatan", ikon: "bi-exclamation-triangle", tint: "tint-amber", desk: "Hal yang perlu diperhatikan warga.",
      html: () => kotak("peringatan", "Perhatian", "Tulis hal yang perlu diperhatikan warga di sini.") },
    { id: "kotak-penting", kat: "teks", nama: "Kotak Penting", ikon: "bi-exclamation-octagon", tint: "tint-rose", desk: "Pengumuman mendesak / batas waktu.",
      html: () => kotak("penting", "Penting", "Tulis pengumuman mendesak atau batas waktu di sini.") },
    { id: "poin", kat: "teks", nama: "Poin Penting", ikon: "bi-list-check", tint: "tint-green", desk: "Ringkasan poin utama berita.",
      html: () => `<div class="sd-k sd-poin"><p class="sd-poin__judul">Poin Penting</p><ul><li>Poin pertama</li><li>Poin kedua</li><li>Poin ketiga</li></ul></div>` },
    { id: "kutipan", kat: "teks", nama: "Kutipan Tokoh", ikon: "bi-quote", tint: "tint-purple", desk: "Pernyataan kepala desa / narasumber.",
      html: () => `<blockquote class="sd-k sd-kutipan"><p>“Tulis kutipan pernyataan narasumber di sini.”</p><p class="sd-kutipan__oleh">— Nama Narasumber, Jabatan</p></blockquote>` },
    { id: "pemisah", kat: "teks", nama: "Pemisah Bagian", ikon: "bi-three-dots", tint: "tint-green", desk: "Jeda dekoratif antarbagian.",
      html: () => `<hr class="sd-k sd-pemisah" />` },

    { id: "angka", kat: "data", nama: "Sorotan Angka", ikon: "bi-123", tint: "tint-green", desk: "3 angka kunci: anggaran, peserta, dll.",
      html: () => `<div class="sd-k sd-angka">${[["120", "Warga hadir"], ["Rp 1,2 M", "Total anggaran"], ["8", "Program prioritas"]]
        .map(([n, l]) => `<div class="sd-angka__item"><p class="sd-angka__nilai">${n}</p><p class="sd-angka__label">${l}</p></div>`).join("")}</div>` },
    { id: "acara", kat: "data", nama: "Info Acara", ikon: "bi-calendar-event", tint: "tint-blue", desk: "Hari, waktu, tempat, peserta kegiatan.",
      html: () => `<ul class="sd-k sd-acara">${[["Hari/Tanggal", "Senin, 12 Januari 2026"], ["Waktu", "08.00 – 12.00 WIB"], ["Tempat", "Balai Desa"], ["Peserta", "Seluruh warga"]]
        .map(([k, v]) => `<li><span class="sd-acara__label">${k}</span><span>${v}</span></li>`).join("")}</ul>` },
    { id: "langkah", kat: "data", nama: "Langkah / Jadwal", ikon: "bi-signpost-split", tint: "tint-amber", desk: "Urutan acara atau tata cara layanan.",
      html: () => `<ol class="sd-k sd-langkah">${[["Pendaftaran", "Warga membawa KTP dan KK ke kantor desa."], ["Verifikasi", "Petugas memeriksa kelengkapan berkas."], ["Selesai", "Dokumen diserahkan kepada pemohon."]]
        .map(([j, d]) => `<li><strong>${j}</strong> ${d}</li>`).join("")}</ol>` },
    { id: "tabel", kat: "data", nama: "Tabel Rapi", ikon: "bi-table", tint: "tint-purple", desk: "Tabel bergaris dengan kepala berwarna.",
      html: () => `<table class="sd-k sd-tabel"><thead><tr><th>Uraian</th><th>Volume</th><th>Anggaran</th></tr></thead><tbody>${[["Pembangunan jalan", "500 m", "Rp 250.000.000"], ["Posyandu", "4 dusun", "Rp 40.000.000"], ["Pelatihan UMKM", "30 orang", "Rp 15.000.000"]]
        .map((r) => `<tr>${r.map((c) => `<td>${c}</td>`).join("")}</tr>`).join("")}</tbody></table>` },

    { id: "tombol", kat: "aksi", nama: "Tombol Tautan", ikon: "bi-cursor", tint: "tint-green", desk: "Ajakan bertindak. Ubah tautan lewat tombol 🔗.",
      html: () => `<p class="sd-k sd-tombol-wrap"><a class="sd-tombol" href="#">Selengkapnya</a></p>` },
    { id: "tombol-garis", kat: "aksi", nama: "Tombol Garis", ikon: "bi-cursor-text", tint: "tint-green", desk: "Tombol sekunder bergaris.",
      html: () => `<p class="sd-k sd-tombol-wrap"><a class="sd-tombol sd-tombol--garis" href="#">Lihat detail</a></p>` },
    { id: "unduh", kat: "aksi", nama: "Unduhan Dokumen", ikon: "bi-file-earmark-arrow-down", tint: "tint-rose", desk: "Kartu dokumen PDF + tombol unduh.",
      html: () => `<div class="sd-k sd-unduh"><p class="sd-unduh__nama">Nama Dokumen.pdf</p><p class="sd-unduh__info">PDF · 1,2 MB</p><p class="sd-unduh__aksi"><a href="#">Unduh</a></p></div>` },
    { id: "faq", kat: "aksi", nama: "Tanya Jawab", ikon: "bi-patch-question", tint: "tint-blue", desk: "Pertanyaan yang bisa dibuka-tutup.",
      html: () => `<details class="sd-k sd-faq"><summary>Tulis pertanyaan di sini?</summary><p>Tulis jawabannya di sini.</p></details>` },

    { id: "foto", kat: "media", nama: "Foto + Keterangan", ikon: "bi-image", tint: "tint-blue", desk: "Pilih foto dari Media Library.", media: 1,
      html: ([g]) => `<figure class="sd-k sd-foto"><img src="${esc(g.url_relatif)}" alt="${esc(g.alt || g.judul)}" /><figcaption>${esc(g.alt || g.judul)}</figcaption></figure>` },
    { id: "galeri", kat: "media", nama: "Galeri Foto", ikon: "bi-images", tint: "tint-green", desk: "2–9 foto dalam grid rapi.", media: 9,
      html: (gs) => `<div class="sd-k sd-galeri${gs.length === 2 || gs.length === 4 ? " sd-galeri--2" : ""}">${gs
        .map((g) => `<figure><img src="${esc(g.url_relatif)}" alt="${esc(g.alt || g.judul)}" /><figcaption>${esc(g.alt || g.judul)}</figcaption></figure>`).join("")}</div>` },
    { id: "kolom", kat: "media", nama: "Dua Kolom", ikon: "bi-layout-split", tint: "tint-purple", desk: "Teks berdampingan (bertumpuk di HP).",
      html: () => `<div class="sd-k sd-kolom"><div><h3>Judul kiri</h3><p>Isi kolom kiri.</p></div><div><h3>Judul kanan</h3><p>Isi kolom kanan.</p></div></div>` },
  ];

  /* ---------- Contoh gambar untuk pratinjau katalog ---------- */
  const CONTOH = { url_relatif: "data:image/svg+xml;utf8," + encodeURIComponent("<svg xmlns='http://www.w3.org/2000/svg' width='400' height='300'><rect width='400' height='300' fill='#cfe8da'/><circle cx='300' cy='80' r='34' fill='#fff' fill-opacity='.8'/><path d='M0 300 120 150l90 90 60-50 130 110Z' fill='#198754' fill-opacity='.55'/></svg>"), alt: "Contoh foto", judul: "Contoh foto" };

  /* ---------- Modal katalog (design system) ---------- */
  let modal = null, bs = null, selesai = null;
  function bangunModal() {
    if (modal) return;
    modal = document.createElement("div");
    modal.className = "modal fade";
    modal.id = "komponenModal";
    modal.tabIndex = -1;
    modal.setAttribute("aria-labelledby", "komponenJudul");
    modal.innerHTML = `
      <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title d-flex align-items-center gap-2" id="komponenJudul"><i class="bi bi-grid-1x2 text-success"></i> Sisipkan Komponen</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <p class="ek-pengantar"><i class="bi bi-lightbulb"></i> Blok siap pakai dengan gaya web desa. Klik untuk menyisipkan di posisi kursor, lalu ubah teksnya langsung di editor. Tampilan di sini sama dengan yang tampil di web.</p>
            <div class="ek-alat">
              <div class="search-inline position-relative"><i class="bi bi-search"></i><input type="search" class="form-control" id="ekCari" placeholder="Cari komponen…" aria-label="Cari komponen" /></div>
              <div class="segmented" role="radiogroup" aria-label="Kategori komponen">
                <input type="radio" name="ek_kat" id="ekKatSemua" value="" checked /><label for="ekKatSemua">Semua</label>
                ${KATEGORI.map(([k, n, i]) => `<input type="radio" name="ek_kat" id="ekKat-${k}" value="${k}" /><label for="ekKat-${k}"><i class="bi ${i}"></i> ${n}</label>`).join("")}
              </div>
            </div>
            <div class="ek-grid" id="ekGrid">
              ${DAFTAR.map((k) => `
                <button type="button" class="ek-item" data-id="${k.id}" data-kat="${k.kat}" data-cari="${esc((k.nama + " " + k.desk).toLowerCase())}">
                  <div class="ek-item__pratinjau"><div class="ws-isi ek-item__skala">${k.html(k.media ? Array(k.id === "galeri" ? 3 : 1).fill(CONTOH) : undefined)}</div></div>
                  <div class="ek-item__info">
                    <span class="ek-item__ikon ${k.tint}"><i class="bi ${k.ikon}"></i></span>
                    <span><strong>${k.nama}</strong><small>${k.desk}</small></span>
                    ${k.media ? '<span class="badge-soft is-info ms-auto">Media</span>' : ""}
                  </div>
                </button>`).join("")}
            </div>
            <div class="empty-state d-none" id="ekKosong"><i class="bi bi-search"></i><p class="mb-0">Komponen tidak ditemukan.</p></div>
          </div>
        </div>
      </div>`;
    document.body.appendChild(modal);
    bs = window.bootstrap.Modal.getOrCreateInstance(modal);

    const saring = () => {
      const q = modal.querySelector("#ekCari").value.trim().toLowerCase();
      const kat = modal.querySelector('input[name="ek_kat"]:checked').value;
      let ada = 0;
      modal.querySelectorAll(".ek-item").forEach((b) => {
        const tampil = (!kat || b.dataset.kat === kat) && (!q || b.dataset.cari.includes(q));
        b.hidden = !tampil;
        if (tampil) ada++;
      });
      modal.querySelector("#ekKosong").classList.toggle("d-none", ada > 0);
    };
    modal.querySelector("#ekCari").addEventListener("input", saring);
    modal.querySelectorAll('input[name="ek_kat"]').forEach((r) => r.addEventListener("change", saring));
    modal.querySelector("#ekGrid").addEventListener("click", (e) => {
      const b = e.target.closest(".ek-item");
      if (!b) return;
      const k = DAFTAR.find((x) => x.id === b.dataset.id);
      const cb = selesai; selesai = null;
      bs.hide();
      if (cb) modal.addEventListener("hidden.bs.modal", () => cb(k), { once: true });
    });
    modal.addEventListener("hidden.bs.modal", () => { if (selesai) { const cb = selesai; selesai = null; cb(null); } });
    modal.addEventListener("shown.bs.modal", () => modal.querySelector("#ekCari").focus());
  }

  /** Buka katalog → Promise<komponen|null> */
  function pilih() {
    bangunModal();
    return new Promise((res) => { selesai = res; bs.show(); });
  }

  /** Ambil gambar dari Media Library (galeri: berulang sampai pengguna berhenti). */
  async function ambilGambar(maks) {
    const hasil = [];
    while (hasil.length < maks) {
      const g = await window.SD.pilihMedia({ folder: "Artikel" });
      if (!g) break;
      hasil.push(g);
      if (hasil.length >= maks || maks === 1) break;
      const lagi = await window.SD.confirm({
        title: `${hasil.length} foto dipilih`, message: hasil.length < 2 ? "Galeri butuh minimal 2 foto. Tambah foto lagi?" : "Tambah foto lain ke galeri?",
        icon: "bi-images", tint: "tint-green", confirmText: "Tambah Foto", cancelText: hasil.length < 2 ? "Batal" : "Selesai",
      });
      if (!lagi) break;
    }
    return maks > 1 && hasil.length < 2 ? [] : hasil;
  }

  async function sisipkan(ed) {
    const k = await pilih();
    if (!k) { ed.focus(); return; }
    let html;
    if (k.media) {
      if (!window.SD.pilihMedia) return;
      const gambar = await ambilGambar(k.media);
      if (!gambar.length) { ed.focus(); return; }
      html = k.html(gambar);
    } else {
      html = k.html();
    }
    ed.focus();
    ed.undoManager.transact(() => ed.insertContent(html + "<p>&nbsp;</p>"));
  }

  /* ---------- Integrasi TinyMCE ---------- */
  function pasang(ed) {
    const reg = ed.ui.registry;
    const target = () => {
      const n = ed.selection.getNode();
      return n && n.closest ? n.closest(".sd-k") : null;
    };
    const ubah = (fn) => {
      const el = target();
      if (!el) return;
      ed.undoManager.transact(() => fn(el));
      ed.nodeChanged();
      ed.dispatch("change");
    };

    reg.addButton("komponen", { icon: "template", text: "Komponen", tooltip: "Sisipkan komponen desain (kotak info, kutipan, jadwal, galeri, …)", onAction: () => sisipkan(ed) });
    reg.addMenuItem("komponen", { icon: "template", text: "Komponen…", onAction: () => sisipkan(ed) });

    [["info", "Info"], ["sukses", "Sukses"], ["peringatan", "Peringatan"], ["penting", "Penting"]].forEach(([v, t]) => {
      reg.addToggleButton("sdkotak-" + v, {
        text: t, tooltip: "Ubah jenis kotak: " + t,
        onAction: () => ubah((el) => { el.className = el.className.replace(/sd-kotak--\w+/, "sd-kotak--" + v); }),
        onSetup: (api) => {
          const cek = () => { const el = target(); api.setActive(!!el && el.classList.contains("sd-kotak--" + v)); };
          cek(); ed.on("NodeChange", cek);
          return () => ed.off("NodeChange", cek);
        },
      });
    });
    reg.addButton("sdnaik", { icon: "chevron-up", tooltip: "Pindah ke atas", onAction: () => ubah((el) => { const p = el.previousElementSibling; if (p) p.before(el); }) });
    reg.addButton("sdturun", { icon: "chevron-down", tooltip: "Pindah ke bawah", onAction: () => ubah((el) => { const n = el.nextElementSibling; if (n) n.after(el); }) });
    reg.addButton("sdhapus", { icon: "remove", tooltip: "Hapus komponen", onAction: () => ubah((el) => el.remove()) });

    const adalah = (n, kotakSaja) => n.nodeType === 1 && n.classList.contains("sd-k") && n.classList.contains("sd-kotak") === kotakSaja;
    reg.addContextToolbar("sdkotak", { predicate: (n) => adalah(n, true), items: "sdkotak-info sdkotak-sukses sdkotak-peringatan sdkotak-penting | sdnaik sdturun sdhapus", position: "node", scope: "node" });
    reg.addContextToolbar("sdkomponen", { predicate: (n) => adalah(n, false), items: "sdnaik sdturun sdhapus", position: "node", scope: "node" });
  }

  window.SD.komponenEditor = { daftar: DAFTAR, pilih, pasang };
})();

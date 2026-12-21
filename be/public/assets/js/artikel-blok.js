/* ==========================================================================
   Smart Desa — artikel-blok.js
   Builder blok untuk isi artikel (artikel/form.blade.php):
     1. Katalog jenis blok (paragraf, subjudul, gambar, kotak info, …)
        → setiap blok menghasilkan HTML komponen design system (konten.css),
          jadi tampilan di web publik sama dengan sebelumnya.
     2. HTML lama → blok (artikel lama otomatis terpecah saat dibuka;
        bagian yang tidak dikenali menjadi blok "Kode HTML" agar tidak hilang)
     3. Susun blok: seret & lepas (palet → isi, antarblok), ↑ ↓, duplikat, hapus
     4. Teks kaya ringan (tebal, miring, garis bawah, tautan) + Enter = paragraf baru
     5. Pratinjau live di dalam editor
     6. Panel kanan bertab (Komponen · Publikasi & SEO · Analisis)
   Hasil HTML ditulis ke <textarea name="isi" id="fmIsi" hidden> lalu memicu
   event "isi:berubah" (dipakai artikel-editor.js: statistik, analisis, draf).
   ========================================================================== */
(function () {
  "use strict";
  window.SD = window.SD || {};

  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));
  const esc = (s) => String(s ?? "").replace(/[&<>"]/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]));
  const teksDari = (el) => (el ? el.textContent.replace(/\s+/g, " ").trim() : "");
  const urlAman = (u) => /^(https?:|mailto:|tel:|\/|#|\.{0,2}\/)/i.test(String(u || "").trim()) || !/^[a-z][a-z0-9+.-]*:/i.test(String(u || "").trim());
  const urlGambarAman = (u) => /^(https?:\/\/|\/)/i.test(String(u || "").trim());
  const pisahDom = (html) => new DOMParser().parseFromString(`<body>${html || ""}</body>`, "text/html").body;
  const tunda = (fn, ms) => { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; };
  const salin = (o) => JSON.parse(JSON.stringify(o));
  const h = (tag, kelas, teks) => {
    const e = document.createElement(tag);
    if (kelas) e.className = kelas;
    if (teks !== undefined) e.textContent = teks;
    return e;
  };
  const tombol = (kelas, ikon, teks, judul) => {
    const b = h("button", kelas);
    b.type = "button";
    b.innerHTML = (ikon ? `<i class="bi ${ikon}"></i>` : "") + (teks ? `<span>${esc(teks)}</span>` : "");
    if (judul) { b.title = judul; b.setAttribute("aria-label", judul); }
    return b;
  };

  /* ======================================================================
     Teks kaya: hanya tag sebaris yang aman
     ====================================================================== */
  const SEBARIS = { B: "strong", STRONG: "strong", I: "em", EM: "em", U: "u", S: "s", A: "a", BR: "br", SUB: "sub", SUP: "sup", MARK: "mark", SPAN: "" };

  function bersihSebaris(html) {
    const tulis = (node) => Array.from(node.childNodes).map((n) => {
      if (n.nodeType === 3) return esc(n.nodeValue);
      if (n.nodeType !== 1) return "";
      const isi = tulis(n);
      if (n.tagName === "DIV" || n.tagName === "P") return "<br>" + isi;
      const t = SEBARIS[n.tagName];
      if (t === undefined || t === "") return isi;
      if (t === "br") return "<br>";
      if (t === "a") {
        const href = (n.getAttribute("href") || "").trim();
        if (!href || !urlAman(href)) return isi;
        const baru = n.getAttribute("target") === "_blank" ? ' target="_blank" rel="noopener noreferrer"' : "";
        return isi ? `<a href="${esc(href)}"${baru}>${isi}</a>` : "";
      }
      return isi ? `<${t}>${isi}</${t}>` : "";
    }).join("");
    return tulis(pisahDom(html)).replace(/^(\s*<br>)+|(<br>\s*)+$/g, "").trim();
  }

  /** Elemen hanya berisi teks + tag sebaris tanpa gaya → aman diubah jadi teks kaya. */
  function cumaSebaris(el) {
    return Array.from(el.querySelectorAll("*")).every((n) => n.tagName in SEBARIS && !n.hasAttribute("style")
      && (n.tagName !== "SPAN" || !n.attributes.length));
  }
  const kosongHtml = (html) => !pisahDom(html).textContent.trim();

  /* ======================================================================
     1. Katalog jenis blok
        medan.j: teks | rich | pilih | cek | area | kode | gambar | daftar | galeri | tabel | catatan
     ====================================================================== */
  const KATEGORI = [
    ["teks", "Teks & Tipografi"],
    ["media", "Media & Tata Letak"],
    ["sorot", "Sorotan & Data"],
    ["aksi", "Tautan & Interaktif"],
    ["lain", "Lainnya"],
  ];
  const KOTAK = [["info", "Info"], ["sukses", "Sukses"], ["peringatan", "Peringatan"], ["penting", "Penting"]];
  const JUDUL_KOTAK = { info: "Informasi", sukses: "Berhasil", peringatan: "Perhatian", penting: "Penting" };

  const T = {};
  const jenis = (id, o) => { T[id] = { id, ...o }; };
  const gambarHtml = (src, alt) => `<img src="${esc(src)}" alt="${esc(alt)}" />`;

  jenis("paragraf", {
    kat: "teks", nama: "Paragraf", ikon: "bi-text-paragraph", tint: "tint-green", desk: "Teks isi berita. Enter = paragraf baru.",
    buat: () => ({ html: "", dropcap: false }),
    medan: [
      { k: "html", j: "rich", ph: "Tulis paragraf… (Enter = paragraf baru, Shift+Enter = baris baru)", paragraf: true },
      { k: "dropcap", j: "cek", label: "Dropcap: huruf pertama besar ala majalah" },
    ],
    html: (d) => { const isi = bersihSebaris(d.html); return isi ? `<p${d.dropcap ? ' class="sd-dropcap"' : ""}>${isi}</p>` : ""; },
  });
  jenis("subjudul", {
    kat: "teks", nama: "Subjudul", ikon: "bi-type-h2", tint: "tint-blue", desk: "Judul bagian (H2 / H3) untuk memecah isi.",
    buat: () => ({ level: "h2", teks: "", aksen: false }),
    medan: [
      { k: "level", j: "pilih", opsi: [["h2", "H2 · Bagian"], ["h3", "H3 · Sub-bagian"]] },
      { k: "teks", j: "teks", ph: "Tulis subjudul…", besar: true, maks: 150 },
      { k: "aksen", j: "cek", label: "Bar aksen di kiri" },
    ],
    html: (d) => d.teks.trim() ? `<${d.level}${d.aksen ? ' class="sd-aksen"' : ""}>${esc(d.teks.trim())}</${d.level}>` : "",
  });
  jenis("daftar", {
    kat: "teks", nama: "Daftar", ikon: "bi-list-ul", tint: "tint-purple", desk: "Daftar berbutir atau bernomor.",
    buat: () => ({ tag: "ul", items: [{ t: "" }, { t: "" }] }),
    medan: [
      { k: "tag", j: "pilih", opsi: [["ul", "• Berbutir"], ["ol", "1. Bernomor"]] },
      { k: "items", j: "daftar", kolom: [{ k: "t", j: "rich", ph: "Isi poin…" }], min: 1, maks: 30, tambah: "Tambah poin" },
    ],
    html: (d) => {
      const li = d.items.map((i) => bersihSebaris(i.t)).filter(Boolean);
      return li.length ? `<${d.tag}>${li.map((x) => `<li>${x}</li>`).join("")}</${d.tag}>` : "";
    },
  });
  jenis("kutipan", {
    kat: "teks", nama: "Kutipan / Pull Quote", ikon: "bi-quote", tint: "tint-purple", desk: "Pernyataan narasumber atau kutipan besar.",
    buat: () => ({ teks: "", oleh: "", besar: false }),
    medan: [
      { k: "besar", j: "pilih", opsi: [[false, "Kutipan Tokoh"], [true, "Pull Quote Besar"]] },
      { k: "teks", j: "area", ph: "Isi kutipan (tanpa tanda petik)…", baris: 2 },
      { k: "oleh", j: "teks", ph: "Nama narasumber, jabatan (opsional)" },
    ],
    html: (d) => d.teks.trim() ? `<blockquote class="sd-k sd-kutipan${d.besar ? " sd-kutipan--besar" : ""}"><p>“${esc(d.teks.trim())}”</p>`
      + (d.oleh.trim() ? `<p class="sd-kutipan__oleh">— ${esc(d.oleh.trim())}</p>` : "") + "</blockquote>" : "",
  });
  jenis("poin", {
    kat: "teks", nama: "Poin Penting", ikon: "bi-list-check", tint: "tint-green", desk: "Ringkasan poin utama berita.",
    buat: () => ({ judul: "Poin Penting", items: [{ t: "" }, { t: "" }, { t: "" }] }),
    medan: [
      { k: "judul", j: "teks", label: "Judul kotak", ph: "Poin Penting", maks: 80 },
      { k: "items", j: "daftar", kolom: [{ k: "t", j: "rich", ph: "Poin…" }], min: 1, maks: 12, tambah: "Tambah poin" },
    ],
    html: (d) => {
      const li = d.items.map((i) => bersihSebaris(i.t)).filter(Boolean);
      return li.length ? `<div class="sd-k sd-poin"><p class="sd-poin__judul">${esc(d.judul.trim() || "Poin Penting")}</p><ul>${li.map((x) => `<li>${x}</li>`).join("")}</ul></div>` : "";
    },
  });
  jenis("pemisah", {
    kat: "teks", nama: "Pemisah Bagian", ikon: "bi-three-dots", tint: "tint-green", desk: "Jeda dekoratif antarbagian.",
    buat: () => ({}),
    medan: [{ j: "catatan", teks: "Tampil sebagai tiga titik di tengah halaman. Tidak ada pengaturan." }],
    html: () => '<hr class="sd-k sd-pemisah" />',
  });

  jenis("gambar", {
    kat: "media", nama: "Gambar & Kredit Foto", ikon: "bi-image", tint: "tint-blue", desk: "Foto dengan keterangan & kredit fotografer.",
    buat: () => ({ src: "", alt: "", ket: "", kredit: "" }),
    medan: [
      { k: "src", j: "gambar" },
      { k: "ket", j: "teks", label: "Keterangan", ph: "mis. Warga mengikuti musyawarah", setengah: true, maks: 200 },
      { k: "kredit", j: "teks", label: "Kredit foto", ph: "mis. Humas Desa", setengah: true, maks: 80 },
      { k: "alt", j: "teks", label: "Teks alternatif", ph: "Kosongkan = memakai keterangan", maks: 200 },
    ],
    html: (d) => {
      if (!d.src) return "";
      const ket = d.ket.trim(), kredit = d.kredit.trim();
      const cap = ket || kredit ? `<figcaption>${esc(ket)}${kredit ? `<span class="sd-kredit">Foto: ${esc(kredit)}</span>` : ""}</figcaption>` : "";
      return `<figure class="sd-k sd-foto">${gambarHtml(d.src, d.alt.trim() || ket)}${cap}</figure>`;
    },
  });
  jenis("galeri", {
    kat: "media", nama: "Galeri Foto", ikon: "bi-images", tint: "tint-green", desk: "2–9 foto dalam grid rapi.",
    buat: () => ({ foto: [] }),
    medan: [{ k: "foto", j: "galeri", maks: 9 }],
    html: (d) => {
      const f = d.foto.filter((g) => g.src);
      if (!f.length) return "";
      return `<div class="sd-k sd-galeri${f.length === 2 || f.length === 4 ? " sd-galeri--2" : ""}">`
        + f.map((g) => `<figure>${gambarHtml(g.src, g.alt)}${g.alt.trim() ? `<figcaption>${esc(g.alt.trim())}</figcaption>` : ""}</figure>`).join("") + "</div>";
    },
  });
  jenis("split", {
    kat: "media", nama: "Teks & Foto", ikon: "bi-layout-sidebar-inset", tint: "tint-amber", desk: "Foto berdampingan dengan teks.",
    buat: () => ({ src: "", alt: "", judul: "", isi: "", balik: false }),
    medan: [
      { k: "balik", j: "pilih", opsi: [[false, "Foto di kiri"], [true, "Foto di kanan"]] },
      { k: "src", j: "gambar" },
      { k: "judul", j: "teks", label: "Judul", ph: "Judul singkat (opsional)", maks: 120 },
      { k: "isi", j: "rich", label: "Teks", ph: "Tulis teks pendamping foto…" },
    ],
    html: (d) => {
      const isi = bersihSebaris(d.isi);
      if (!d.src && !isi) return "";
      return `<div class="sd-k sd-split${d.balik ? " sd-split--balik" : ""}">`
        + (d.src ? `<figure>${gambarHtml(d.src, d.alt || d.judul)}</figure>` : "")
        + `<div>${d.judul.trim() ? `<h3>${esc(d.judul.trim())}</h3>` : ""}${isi ? `<p>${isi}</p>` : ""}</div></div>`;
    },
  });
  jenis("kolom", {
    kat: "media", nama: "Dua Kolom", ikon: "bi-layout-split", tint: "tint-purple", desk: "Teks berdampingan (bertumpuk di HP).",
    buat: () => ({ j1: "", i1: "", j2: "", i2: "" }),
    medan: [
      { k: "j1", j: "teks", label: "Kolom kiri", ph: "Judul kiri", setengah: true },
      { k: "j2", j: "teks", label: "Kolom kanan", ph: "Judul kanan", setengah: true },
      { k: "i1", j: "rich", ph: "Isi kolom kiri…", setengah: true },
      { k: "i2", j: "rich", ph: "Isi kolom kanan…", setengah: true },
    ],
    html: (d) => {
      const sisi = (j, i) => `<div>${j.trim() ? `<h3>${esc(j.trim())}</h3>` : ""}${bersihSebaris(i) ? `<p>${bersihSebaris(i)}</p>` : ""}</div>`;
      return [d.j1, d.i1, d.j2, d.i2].some((x) => x && x.trim()) ? `<div class="sd-k sd-kolom">${sisi(d.j1, d.i1)}${sisi(d.j2, d.i2)}</div>` : "";
    },
  });

  jenis("kotak", {
    kat: "sorot", nama: "Kotak Info / Callout", ikon: "bi-info-circle", tint: "tint-blue", desk: "Info, sukses, peringatan, atau pengumuman penting.",
    buat: () => ({ varian: "info", judul: "", isi: "" }),
    medan: [
      { k: "varian", j: "pilih", opsi: KOTAK },
      { k: "judul", j: "teks", label: "Judul", ph: "Kosongkan = judul bawaan varian", maks: 100 },
      { k: "isi", j: "rich", label: "Isi", ph: "Tulis informasi untuk warga…" },
    ],
    html: (d) => {
      const isi = bersihSebaris(d.isi);
      if (!isi && !d.judul.trim()) return "";
      return `<div class="sd-k sd-kotak sd-kotak--${d.varian}"><p class="sd-kotak__judul">${esc(d.judul.trim() || JUDUL_KOTAK[d.varian])}</p>${isi ? `<p>${isi}</p>` : ""}</div>`;
    },
  });
  jenis("angka", {
    kat: "sorot", nama: "Fakta & Angka Kunci", ikon: "bi-123", tint: "tint-green", desk: "2–4 angka sorotan: anggaran, peserta, dll.",
    buat: () => ({ items: [{ nilai: "", label: "" }, { nilai: "", label: "" }, { nilai: "", label: "" }] }),
    medan: [{ k: "items", j: "daftar", kolom: [{ k: "nilai", j: "teks", ph: "mis. Rp 1,2 M", lebar: "9rem" }, { k: "label", j: "teks", ph: "mis. Total anggaran" }], min: 1, maks: 4, tambah: "Tambah angka" }],
    html: (d) => {
      const it = d.items.filter((i) => i.nilai.trim());
      return it.length ? `<div class="sd-k sd-angka">${it.map((i) => `<div class="sd-angka__item"><p class="sd-angka__nilai">${esc(i.nilai.trim())}</p><p class="sd-angka__label">${esc(i.label.trim())}</p></div>`).join("")}</div>` : "";
    },
  });
  jenis("acara", {
    kat: "sorot", nama: "Info Acara", ikon: "bi-calendar-event", tint: "tint-blue", desk: "Hari, waktu, tempat, peserta kegiatan.",
    buat: () => ({ items: [["Hari/Tanggal", ""], ["Waktu", ""], ["Tempat", ""], ["Peserta", ""]].map(([label, nilai]) => ({ label, nilai })) }),
    medan: [{ k: "items", j: "daftar", kolom: [{ k: "label", j: "teks", ph: "Label", lebar: "9rem" }, { k: "nilai", j: "teks", ph: "Isi" }], min: 1, maks: 10, tambah: "Tambah baris" }],
    html: (d) => {
      const it = d.items.filter((i) => i.label.trim() || i.nilai.trim());
      return it.length ? `<ul class="sd-k sd-acara">${it.map((i) => `<li><span class="sd-acara__label">${esc(i.label.trim())}</span><span>${esc(i.nilai.trim())}</span></li>`).join("")}</ul>` : "";
    },
  });
  jenis("langkah", {
    kat: "sorot", nama: "Langkah / Linimasa", ikon: "bi-signpost-split", tint: "tint-amber", desk: "Urutan acara, kronologi, atau tata cara layanan.",
    buat: () => ({ items: [{ judul: "", desk: "" }, { judul: "", desk: "" }, { judul: "", desk: "" }] }),
    medan: [{ k: "items", j: "daftar", kolom: [{ k: "judul", j: "teks", ph: "Tahap / waktu", lebar: "11rem" }, { k: "desk", j: "teks", ph: "Keterangan" }], min: 1, maks: 15, tambah: "Tambah langkah" }],
    html: (d) => {
      const it = d.items.filter((i) => i.judul.trim() || i.desk.trim());
      return it.length ? `<ol class="sd-k sd-langkah">${it.map((i) => `<li><strong>${esc(i.judul.trim())}</strong> ${esc(i.desk.trim())}</li>`).join("")}</ol>` : "";
    },
  });
  jenis("tabel", {
    kat: "sorot", nama: "Tabel Rapi", ikon: "bi-table", tint: "tint-purple", desk: "Tabel bergaris dengan kepala berwarna.",
    buat: () => ({ kepala: ["Uraian", "Volume", "Anggaran"], baris: [["", "", ""], ["", "", ""]] }),
    medan: [{ k: "tabel", j: "tabel" }],
    html: (d) => {
      const baris = d.baris.filter((r) => r.some((c) => c.trim()));
      if (!baris.length) return "";
      return `<table class="sd-k sd-tabel"><thead><tr>${d.kepala.map((c) => `<th>${esc(c.trim())}</th>`).join("")}</tr></thead><tbody>`
        + baris.map((r) => `<tr>${r.map((c) => `<td>${esc(c.trim())}</td>`).join("")}</tr>`).join("") + "</tbody></table>";
    },
  });

  jenis("tombol", {
    kat: "aksi", nama: "Tombol Tautan", ikon: "bi-cursor", tint: "tint-green", desk: "Ajakan bertindak ke halaman/formulir lain.",
    buat: () => ({ teks: "Selengkapnya", url: "", garis: false }),
    medan: [
      { k: "garis", j: "pilih", opsi: [[false, "Tombol Utama"], [true, "Tombol Garis"]] },
      { k: "teks", j: "teks", label: "Teks tombol", ph: "Selengkapnya", setengah: true, maks: 60 },
      { k: "url", j: "teks", label: "Tautan", ph: "https://… atau /halaman", setengah: true },
    ],
    html: (d) => d.teks.trim() ? `<p class="sd-k sd-tombol-wrap"><a class="sd-tombol${d.garis ? " sd-tombol--garis" : ""}" href="${esc(urlAman(d.url) && d.url.trim() ? d.url.trim() : "#")}">${esc(d.teks.trim())}</a></p>` : "",
  });
  jenis("unduh", {
    kat: "aksi", nama: "Unduhan Dokumen", ikon: "bi-file-earmark-arrow-down", tint: "tint-rose", desk: "Kartu dokumen + tombol unduh.",
    buat: () => ({ nama: "", info: "PDF", url: "" }),
    medan: [
      { k: "nama", j: "teks", label: "Nama dokumen", ph: "mis. Perdes APBDes 2026.pdf", maks: 150 },
      { k: "info", j: "teks", label: "Info", ph: "mis. PDF · 1,2 MB", setengah: true, maks: 60 },
      { k: "url", j: "teks", label: "Tautan unduh", ph: "https://…", setengah: true },
    ],
    html: (d) => d.nama.trim() ? `<div class="sd-k sd-unduh"><p class="sd-unduh__nama">${esc(d.nama.trim())}</p><p class="sd-unduh__info">${esc(d.info.trim())}</p>`
      + `<p class="sd-unduh__aksi"><a href="${esc(urlAman(d.url) && d.url.trim() ? d.url.trim() : "#")}">Unduh</a></p></div>` : "",
  });
  jenis("faq", {
    kat: "aksi", nama: "Tanya Jawab (FAQ)", ikon: "bi-patch-question", tint: "tint-blue", desk: "Pertanyaan yang bisa dibuka-tutup.",
    buat: () => ({ tanya: "", jawab: "" }),
    medan: [
      { k: "tanya", j: "teks", label: "Pertanyaan", ph: "Tulis pertanyaan…", maks: 200 },
      { k: "jawab", j: "rich", label: "Jawaban", ph: "Tulis jawabannya…" },
    ],
    html: (d) => d.tanya.trim() ? `<details class="sd-k sd-faq"><summary>${esc(d.tanya.trim())}</summary><p>${bersihSebaris(d.jawab)}</p></details>` : "",
  });

  jenis("html", {
    kat: "lain", nama: "Kode HTML", ikon: "bi-code-slash", tint: "tint-rose", desk: "HTML bebas (otomatis disaring saat disimpan).",
    buat: () => ({ html: "" }),
    medan: [
      { k: "html", j: "kode", ph: "<p>…</p>", baris: 5 },
      { j: "catatan", teks: "Dipakai juga untuk isi lama yang belum dikenali builder. Skrip, formulir, dan sematan (iframe) dibuang saat disimpan." },
    ],
    html: (d) => d.html.trim(),
  });

  /* ======================================================================
     2. HTML lama → blok
     ====================================================================== */
  let urutId = 0;
  const baru = (tipe, data) => ({ id: "b" + (++urutId), tipe, d: Object.assign(T[tipe].buat(), data || {}) });

  function kenali(n) {
    const tag = n.tagName, ada = (k) => n.classList.contains(k);
    const tanpaGaya = !n.hasAttribute("style");
    const img = (el) => el && el.getAttribute("src") ? { src: el.getAttribute("src"), alt: el.getAttribute("alt") || "" } : null;

    if (tag === "P") {
      if (ada("sd-tombol-wrap")) {
        const a = n.querySelector("a");
        if (a) return baru("tombol", { teks: teksDari(a), url: a.getAttribute("href") === "#" ? "" : a.getAttribute("href") || "", garis: a.classList.contains("sd-tombol--garis") });
      }
      if (n.children.length === 1 && n.firstElementChild.tagName === "IMG" && !n.textContent.trim()) {
        const g = img(n.firstElementChild);
        if (g) return baru("gambar", { ...g, ket: "" });
      }
      if (!n.textContent.trim() && !n.querySelector("img")) return null; // paragraf kosong
      if (tanpaGaya && cumaSebaris(n) && (!n.className || ada("sd-dropcap"))) return baru("paragraf", { html: bersihSebaris(n.innerHTML), dropcap: ada("sd-dropcap") });
    }
    if (/^H[2-4]$/.test(tag) && tanpaGaya && !n.children.length) {
      return baru("subjudul", { level: tag === "H2" ? "h2" : "h3", teks: teksDari(n), aksen: ada("sd-aksen") });
    }
    if (tag === "UL" || tag === "OL") {
      const li = Array.from(n.children).filter((x) => x.tagName === "LI");
      if (ada("sd-acara")) return baru("acara", { items: li.map((x) => ({ label: teksDari(x.querySelector(".sd-acara__label")), nilai: teksDari(x.querySelector("span:last-child")) })) });
      if (ada("sd-langkah")) {
        return baru("langkah", { items: li.map((x) => { const s = x.querySelector("strong"); return { judul: teksDari(s), desk: teksDari(x).replace(teksDari(s), "").trim() }; }) });
      }
      if (!n.className && tanpaGaya && li.length && li.every((x) => cumaSebaris(x))) {
        return baru("daftar", { tag: tag.toLowerCase(), items: li.map((x) => ({ t: bersihSebaris(x.innerHTML) })) });
      }
    }
    if (tag === "BLOCKQUOTE") {
      const oleh = n.querySelector(".sd-kutipan__oleh");
      const ps = Array.from(n.querySelectorAll("p")).filter((p) => p !== oleh);
      const teks = (ps.length ? ps.map(teksDari).join(" ") : teksDari(n)).replace(/^["“”]+|["“”]+$/g, "").trim();
      return baru("kutipan", { teks, oleh: teksDari(oleh).replace(/^[—–-]\s*/, ""), besar: ada("sd-kutipan--besar") });
    }
    if (tag === "HR") return baru("pemisah");
    if (tag === "IMG" && img(n)) return baru("gambar", img(n));
    if (tag === "FIGURE" && n.querySelectorAll("img").length === 1) {
      const cap = n.querySelector("figcaption"), kr = cap && cap.querySelector(".sd-kredit");
      const kredit = teksDari(kr).replace(/^foto\s*:\s*/i, "");
      if (kr) kr.remove();
      return baru("gambar", { ...img(n.querySelector("img")), ket: teksDari(cap), kredit });
    }
    if (tag === "DETAILS" && ada("sd-faq")) {
      const p = Array.from(n.children).filter((x) => x.tagName !== "SUMMARY");
      if (p.every((x) => x.tagName === "P" && cumaSebaris(x))) {
        return baru("faq", { tanya: teksDari(n.querySelector("summary")), jawab: p.map((x) => bersihSebaris(x.innerHTML)).join("<br><br>") });
      }
    }
    if (tag === "TABLE" && !n.querySelector("[colspan],[rowspan]")) {
      const tr = Array.from(n.querySelectorAll("tr"));
      const sel = (r) => Array.from(r.children).map(teksDari);
      if (tr.length >= 2 && tr[0].querySelector("th")) {
        const kepala = sel(tr[0]), baris = tr.slice(1).map(sel);
        if (baris.every((r) => r.length === kepala.length)) return baru("tabel", { kepala, baris });
      }
    }
    if (tag === "DIV") {
      if (ada("sd-kotak")) {
        const varian = (KOTAK.find(([v]) => ada("sd-kotak--" + v)) || ["info"])[0];
        const judul = n.querySelector(".sd-kotak__judul");
        const isi = Array.from(n.querySelectorAll("p")).filter((p) => p !== judul);
        if (isi.every(cumaSebaris)) {
          const j = teksDari(judul);
          return baru("kotak", { varian, judul: j === JUDUL_KOTAK[varian] ? "" : j, isi: isi.map((p) => bersihSebaris(p.innerHTML)).join("<br><br>") });
        }
      }
      if (ada("sd-poin")) {
        return baru("poin", { judul: teksDari(n.querySelector(".sd-poin__judul")) || "Poin Penting", items: Array.from(n.querySelectorAll("li")).map((x) => ({ t: bersihSebaris(x.innerHTML) })) });
      }
      if (ada("sd-angka")) {
        return baru("angka", { items: Array.from(n.querySelectorAll(".sd-angka__item")).map((x) => ({ nilai: teksDari(x.querySelector(".sd-angka__nilai")), label: teksDari(x.querySelector(".sd-angka__label")) })) });
      }
      if (ada("sd-galeri")) {
        return baru("galeri", { foto: Array.from(n.querySelectorAll("img")).map((x) => ({ src: x.getAttribute("src") || "", alt: x.getAttribute("alt") || "" })) });
      }
      if (ada("sd-unduh")) {
        const a = n.querySelector("a");
        return baru("unduh", { nama: teksDari(n.querySelector(".sd-unduh__nama")), info: teksDari(n.querySelector(".sd-unduh__info")), url: a && a.getAttribute("href") !== "#" ? a.getAttribute("href") || "" : "" });
      }
      const sisi = Array.from(n.children).filter((x) => x.tagName === "DIV");
      const bacaSisi = (x) => ({ j: teksDari(x && x.querySelector("h3")), i: x ? Array.from(x.querySelectorAll("p")).map((p) => bersihSebaris(p.innerHTML)).join("<br><br>") : "" });
      if (ada("sd-kolom") && sisi.length === 2) {
        const [a, b] = sisi.map(bacaSisi);
        return baru("kolom", { j1: a.j, i1: a.i, j2: b.j, i2: b.i });
      }
      if (ada("sd-split")) {
        const s = bacaSisi(sisi[0]), g = img(n.querySelector("img")) || { src: "", alt: "" };
        return baru("split", { ...g, judul: s.j, isi: s.i, balik: ada("sd-split--balik") });
      }
    }
    return baru("html", { html: n.outerHTML });
  }

  function dariHtml(html) {
    const hasil = [];
    let lepas = "";
    const simpanLepas = () => {
      if (lepas.trim() && !kosongHtml(lepas)) hasil.push(baru("paragraf", { html: bersihSebaris(lepas) }));
      lepas = "";
    };
    Array.from(pisahDom(html).childNodes).forEach((n) => {
      if (n.nodeType === 3) { lepas += esc(n.nodeValue); return; }
      if (n.nodeType !== 1) return;
      if (n.tagName in SEBARIS && cumaSebaris(n) && !n.hasAttribute("style")) { lepas += n.outerHTML; return; }
      simpanLepas();
      let b = null;
      try { b = kenali(n); } catch (_) { b = baru("html", { html: n.outerHTML }); }
      if (b) hasil.push(b);
    });
    simpanLepas();
    return hasil;
  }

  /* ======================================================================
     Aplikasi
     ====================================================================== */
  document.addEventListener("DOMContentLoaded", () => {
    const wadah = $("#abBuilder");
    const isi = $("#fmIsi");
    if (!wadah || !isi) return;

    const daftar = $("#abDaftar", wadah);
    const kosong = $("#abKosong", wadah);
    let blok = dariHtml(isi.value);
    let aktifId = null;
    let seret = null;

    const indeks = (b) => blok.indexOf(b);
    const cari = (id) => blok.find((b) => b.id === id);
    const keluaran = () => blok.map((b) => T[b.tipe].html(b.d)).filter(Boolean).join("\n");

    /* ---------- Tulis hasil ke textarea ---------- */
    /** Blok yang belum lengkap tidak menghasilkan HTML → beri tanda "Belum tampil di web". */
    function tandaiKosong() {
      blok.forEach((b) => {
        const el = daftar.querySelector(`[data-id="${b.id}"]`);
        if (el) el.classList.toggle("is-belum-tampil", !T[b.tipe].html(b.d));
      });
    }
    function tulis() {
      isi.value = keluaran();
      tandaiKosong();
      $$("[data-ab-jumlah]").forEach((e) => (e.textContent = blok.length));
      if (modePratinjau) renderPratinjau();
      document.dispatchEvent(new CustomEvent("isi:berubah"));
    }
    const tulisTunda = tunda(tulis, 160);
    const berubah = () => tulisTunda();

    /* ======================================================================
       4. Teks kaya: toolbar melayang
       ====================================================================== */
    const alat = h("div", "ab-alat");
    alat.innerHTML = `
      <button type="button" data-cmd="bold" title="Tebal (Ctrl+B)"><i class="bi bi-type-bold"></i></button>
      <button type="button" data-cmd="italic" title="Miring (Ctrl+I)"><i class="bi bi-type-italic"></i></button>
      <button type="button" data-cmd="underline" title="Garis bawah (Ctrl+U)"><i class="bi bi-type-underline"></i></button>
      <span class="ab-alat__garis"></span>
      <button type="button" data-cmd="tautan" title="Tautan (Ctrl+K)"><i class="bi bi-link-45deg"></i></button>
      <button type="button" data-cmd="unlink" title="Hapus tautan"><i class="bi bi-link-45deg"></i><i class="bi bi-slash-lg ab-alat__coret"></i></button>
      <span class="ab-alat__url d-none"><input type="text" placeholder="https://… atau /halaman" aria-label="Alamat tautan" /><button type="button" data-cmd="pasang">OK</button></span>`;
    let richAktif = null, rentang = null;
    const inputUrl = $("input", alat), kotakUrl = $(".ab-alat__url", alat);

    const segarkanAlat = () => {
      ["bold", "italic", "underline"].forEach((c) => {
        let on = false;
        try { on = document.queryCommandState(c); } catch (_) { /* abaikan */ }
        $(`[data-cmd="${c}"]`, alat).classList.toggle("is-on", on);
      });
    };
    document.addEventListener("selectionchange", () => { if (richAktif && document.activeElement === richAktif) segarkanAlat(); });

    function bukaTautan() {
      const sel = getSelection();
      rentang = sel.rangeCount && richAktif && richAktif.contains(sel.anchorNode) ? sel.getRangeAt(0).cloneRange() : null;
      if (!rentang) return;
      const a = sel.anchorNode && (sel.anchorNode.nodeType === 1 ? sel.anchorNode : sel.anchorNode.parentElement).closest("a");
      inputUrl.value = a ? a.getAttribute("href") : "";
      kotakUrl.classList.remove("d-none");
      inputUrl.focus();
    }
    function pasangTautan() {
      const url = inputUrl.value.trim();
      kotakUrl.classList.add("d-none");
      if (!richAktif || !rentang) return;
      richAktif.focus();
      const sel = getSelection();
      sel.removeAllRanges();
      sel.addRange(rentang);
      if (url && urlAman(url)) {
        if (rentang.collapsed) document.execCommand("insertHTML", false, `<a href="${esc(url)}">${esc(url)}</a>`);
        else document.execCommand("createLink", false, url);
      }
      rentang = null;
    }
    alat.addEventListener("mousedown", (e) => { if (!e.target.closest(".ab-alat__url")) e.preventDefault(); });
    alat.addEventListener("click", (e) => {
      const b = e.target.closest("[data-cmd]");
      if (!b || !richAktif) return;
      const c = b.dataset.cmd;
      if (c === "tautan") return bukaTautan();
      if (c === "pasang") return pasangTautan();
      document.execCommand(c);
      segarkanAlat();
    });
    inputUrl.addEventListener("keydown", (e) => {
      if (e.key === "Enter") { e.preventDefault(); pasangTautan(); }
      if (e.key === "Escape") { kotakUrl.classList.add("d-none"); richAktif && richAktif.focus(); }
    });

    function letakkanKursor(el, diAwal) {
      el.focus();
      if (!el.isContentEditable) {
        if (!diAwal && el.setSelectionRange && el.type !== "checkbox") el.setSelectionRange(el.value.length, el.value.length);
        return;
      }
      const r = document.createRange();
      r.selectNodeContents(el);
      r.collapse(diAwal);
      const sel = getSelection();
      sel.removeAllRanges();
      sel.addRange(r);
    }
    function kursorDiAwal(el) {
      const sel = getSelection();
      if (!sel.rangeCount || !sel.isCollapsed) return false;
      const r = document.createRange();
      r.selectNodeContents(el);
      r.setEnd(sel.anchorNode, sel.anchorOffset);
      return r.toString() === "";
    }

    function pecahParagraf(b, el) {
      const sel = getSelection();
      if (!sel.rangeCount) return;
      const r = sel.getRangeAt(0);
      r.deleteContents();
      const ekor = document.createRange();
      ekor.selectNodeContents(el);
      ekor.setStart(r.startContainer, r.startOffset);
      const sisa = h("div");
      sisa.appendChild(ekor.extractContents());
      b.d.html = bersihSebaris(el.innerHTML);
      tambah("paragraf", indeks(b) + 1, { html: bersihSebaris(sisa.innerHTML) }, true);
    }

    function tempel(e, el, b, paragraf) {
      e.preventDefault();
      const teks = (e.clipboardData || window.clipboardData).getData("text/plain").replace(/\r/g, "");
      const bagian = paragraf ? teks.split(/\n\s*\n/).map((s) => s.trim()).filter(Boolean) : [teks];
      (bagian.shift() || "").split("\n").forEach((baris, i) => {
        if (i) document.execCommand("insertLineBreak");
        if (baris) document.execCommand("insertText", false, baris);
      });
      if (!bagian.length) return;
      let pos = indeks(b) + 1;
      bagian.forEach((p) => blok.splice(pos++, 0, baru("paragraf", { html: esc(p).replace(/\n/g, "<br>") })));
      renderSemua();
      berubah();
      const akhir = daftar.querySelector(`[data-id="${blok[pos - 1].id}"] .ab-rich`);
      akhir && letakkanKursor(akhir, false);
    }

    function buatRich(obj, k, ph, b, paragraf) {
      const bungkus = h("div", "ab-rich-wadah");
      const el = h("div", "ab-rich form-control");
      el.contentEditable = "true";
      el.dataset.ph = ph || "";
      el.setAttribute("role", "textbox");
      el.setAttribute("aria-multiline", "true");
      el.innerHTML = bersihSebaris(obj[k]);
      el.addEventListener("input", () => {
        if (el.innerHTML === "<br>") el.innerHTML = "";
        obj[k] = el.innerHTML;
        berubah();
      });
      el.addEventListener("focus", () => { richAktif = el; bungkus.appendChild(alat); kotakUrl.classList.add("d-none"); segarkanAlat(); });
      el.addEventListener("blur", (e) => {
        if (alat.contains(e.relatedTarget)) return;
        setTimeout(() => { if (!alat.contains(document.activeElement) && document.activeElement !== el && alat.parentNode === bungkus) alat.remove(); }, 120);
      });
      el.addEventListener("keydown", (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === "k") { e.preventDefault(); bukaTautan(); return; }
        if (e.key !== "Enter" && e.key !== "Backspace") return;
        if (e.key === "Enter" && paragraf && !e.shiftKey) { e.preventDefault(); pecahParagraf(b, el); return; }
        if (e.key === "Enter") { e.preventDefault(); document.execCommand("insertLineBreak"); return; }
        // Backspace di awal paragraf kosong → hapus blok, kembali ke blok sebelumnya
        if (paragraf && blok.length > 1 && !el.textContent && kursorDiAwal(el)) {
          e.preventDefault();
          const i = indeks(b);
          blok.splice(i, 1);
          renderSemua();
          berubah();
          const sebelum = blok[Math.max(0, i - 1)];
          const target = sebelum && $$(".ab-rich, .form-control", daftar.querySelector(`[data-id="${sebelum.id}"]`)).pop();
          target && letakkanKursor(target, false);
        }
      });
      el.addEventListener("paste", (e) => tempel(e, el, b, paragraf));
      bungkus.appendChild(el);
      return bungkus;
    }

    /* ======================================================================
       Medan isian per jenis
       ====================================================================== */
    function pilihGambar() {
      return window.SD.pilihMedia ? window.SD.pilihMedia({ folder: "Artikel" }) : Promise.resolve(null);
    }

    function medanGambar(w, d, m, b) {
      const kotakG = h("div", "ab-gbr");
      const pratinjau = h("div", "ab-gbr__pratinjau");
      const segarkanG = () => {
        pratinjau.innerHTML = d[m.k] && urlGambarAman(d[m.k]) ? `<img src="${esc(d[m.k])}" alt="" />` : '<i class="bi bi-image"></i><span>Belum ada gambar</span>';
      };
      segarkanG();
      const aksi = h("div", "ab-gbr__aksi");
      const pilih = tombol("btn btn-soft btn-sm", "bi-images", "Pilih dari Media Library");
      const hapus = tombol("btn btn-ghost btn-sm", "bi-trash", "Hapus");
      const url = h("input", "form-control form-control-sm");
      url.type = "text";
      url.placeholder = "atau tempel URL gambar (https://…)";
      url.value = d[m.k] || "";
      pilih.addEventListener("click", async () => {
        const it = await pilihGambar();
        if (!it) return;
        d[m.k] = it.url_relatif || it.url;
        if ("alt" in d && !d.alt) d.alt = it.alt || "";
        if ("ket" in d && !d.ket) d.ket = it.alt || it.judul || "";
        renderBlok(b);
        berubah();
      });
      hapus.addEventListener("click", () => { d[m.k] = ""; url.value = ""; segarkanG(); berubah(); });
      url.addEventListener("input", () => { d[m.k] = url.value.trim(); segarkanG(); berubah(); });
      aksi.append(pilih, hapus, url);
      kotakG.append(pratinjau, aksi);
      w.appendChild(kotakG);
    }

    function medanDaftar(w, d, m, b) {
      const rep = h("div", "ab-rep");
      const gambar = () => {
        rep.innerHTML = "";
        const items = d[m.k];
        items.forEach((it, i) => {
          const baris = h("div", "ab-rep__baris");
          baris.appendChild(h("span", "ab-rep__no", (i + 1) + "."));
          m.kolom.forEach((kol) => {
            let el;
            if (kol.j === "rich") el = buatRich(it, kol.k, kol.ph, b, false);
            else {
              el = h("input", "form-control form-control-sm");
              el.type = "text";
              el.value = it[kol.k] || "";
              el.placeholder = kol.ph || "";
              el.addEventListener("input", () => { it[kol.k] = el.value; berubah(); });
            }
            if (kol.lebar) el.style.flex = `0 0 ${kol.lebar}`;
            else el.classList.add("flex-grow-1");
            baris.appendChild(el);
          });
          const naik = tombol("ab-ikon-btn", "bi-arrow-up", "", "Naikkan");
          naik.disabled = i === 0;
          naik.addEventListener("click", () => { items.splice(i - 1, 0, items.splice(i, 1)[0]); gambar(); berubah(); });
          const del = tombol("ab-ikon-btn is-hapus", "bi-x-lg", "", "Hapus baris");
          del.disabled = items.length <= (m.min || 0);
          del.addEventListener("click", () => { items.splice(i, 1); gambar(); berubah(); });
          baris.append(naik, del);
          rep.appendChild(baris);
        });
        if (!m.maks || items.length < m.maks) {
          const t = tombol("btn btn-soft btn-sm ab-rep__tambah", "bi-plus-lg", m.tambah || "Tambah");
          t.addEventListener("click", () => {
            const kosongan = {};
            m.kolom.forEach((kol) => (kosongan[kol.k] = ""));
            items.push(kosongan);
            gambar();
            const baris = rep.querySelectorAll(".ab-rep__baris");
            const f = baris[baris.length - 1] && baris[baris.length - 1].querySelector(".ab-rich, input");
            f && letakkanKursor(f, false);
          });
          rep.appendChild(t);
        }
      };
      gambar();
      w.appendChild(rep);
    }

    function medanGaleri(w, d, m) {
      const grid = h("div", "ab-galeri");
      const gambar = () => {
        grid.innerHTML = "";
        d[m.k].forEach((g, i) => {
          const sel = h("div", "ab-galeri__item");
          sel.innerHTML = urlGambarAman(g.src) ? `<img src="${esc(g.src)}" alt="" />` : '<span class="ab-galeri__kosong"><i class="bi bi-image"></i></span>';
          const ket = h("input", "form-control form-control-sm");
          ket.type = "text";
          ket.placeholder = "Keterangan";
          ket.value = g.alt || "";
          ket.addEventListener("input", () => { g.alt = ket.value; berubah(); });
          const del = tombol("ab-galeri__hapus", "bi-x-lg", "", "Hapus foto");
          del.addEventListener("click", () => { d[m.k].splice(i, 1); gambar(); berubah(); });
          sel.append(ket, del);
          grid.appendChild(sel);
        });
        if (d[m.k].length < m.maks) {
          const t = tombol("ab-galeri__tambah", "bi-plus-lg", d[m.k].length ? "Tambah foto" : "Pilih foto pertama");
          t.addEventListener("click", async () => {
            const it = await pilihGambar();
            if (!it) return;
            d[m.k].push({ src: it.url_relatif || it.url, alt: it.alt || it.judul || "" });
            gambar();
            berubah();
          });
          grid.appendChild(t);
        }
      };
      gambar();
      w.appendChild(grid);
      w.appendChild(h("p", "ab-catatan", `Maksimal ${m.maks} foto. 2 atau 4 foto tampil dua kolom, selebihnya tiga kolom.`));
    }

    function medanTabel(w, d) {
      const bungkus = h("div", "ab-tabel");
      const gambar = () => {
        bungkus.innerHTML = "";
        const tbl = h("table");
        const sel = (nilai, simpan, kepala) => {
          const td = h(kepala ? "th" : "td");
          const i = h("input", "form-control form-control-sm");
          i.type = "text";
          i.value = nilai;
          i.placeholder = kepala ? "Judul kolom" : "";
          i.addEventListener("input", () => { simpan(i.value); berubah(); });
          td.appendChild(i);
          return td;
        };
        const kepala = h("tr");
        d.kepala.forEach((c, ci) => {
          const th = sel(c, (v) => (d.kepala[ci] = v), true);
          if (d.kepala.length > 1) {
            const x = tombol("ab-tabel__x", "bi-x", "", "Hapus kolom");
            x.addEventListener("click", () => { d.kepala.splice(ci, 1); d.baris.forEach((r) => r.splice(ci, 1)); gambar(); berubah(); });
            th.appendChild(x);
          }
          kepala.appendChild(th);
        });
        kepala.appendChild(h("th"));
        tbl.appendChild(h("thead")).appendChild(kepala);
        const tb = h("tbody");
        d.baris.forEach((r, ri) => {
          const tr = h("tr");
          r.forEach((c, ci) => tr.appendChild(sel(c, (v) => (r[ci] = v))));
          const td = h("td", "ab-tabel__aksi");
          const x = tombol("ab-ikon-btn is-hapus", "bi-x-lg", "", "Hapus baris");
          x.disabled = d.baris.length <= 1;
          x.addEventListener("click", () => { d.baris.splice(ri, 1); gambar(); berubah(); });
          td.appendChild(x);
          tr.appendChild(td);
          tb.appendChild(tr);
        });
        tbl.appendChild(tb);
        const gulir = h("div", "ab-tabel__gulir");
        gulir.appendChild(tbl);
        const aksi = h("div", "ab-tabel__tombol");
        const tb1 = tombol("btn btn-soft btn-sm", "bi-plus-lg", "Baris");
        tb1.addEventListener("click", () => { d.baris.push(d.kepala.map(() => "")); gambar(); berubah(); });
        const tb2 = tombol("btn btn-ghost btn-sm", "bi-plus-lg", "Kolom");
        tb2.disabled = d.kepala.length >= 6;
        tb2.addEventListener("click", () => { d.kepala.push(""); d.baris.forEach((r) => r.push("")); gambar(); berubah(); });
        aksi.append(tb1, tb2);
        bungkus.append(gulir, aksi);
      };
      gambar();
      w.appendChild(bungkus);
    }

    function buatMedan(m, b) {
      const d = b.d;
      const w = h("div", "ab-m" + (m.setengah ? " ab-m--setengah" : ""));
      if (m.label && m.j !== "cek") w.appendChild(h("label", "ab-label", m.label));
      switch (m.j) {
        case "teks": {
          const i = h("input", "form-control form-control-sm" + (m.besar ? " ab-besar" : ""));
          i.type = "text";
          i.value = d[m.k] ?? "";
          i.placeholder = m.ph || "";
          if (m.maks) i.maxLength = m.maks;
          i.addEventListener("input", () => { d[m.k] = i.value; berubah(); });
          w.appendChild(i);
          break;
        }
        case "area": case "kode": {
          const t = h("textarea", "form-control form-control-sm" + (m.j === "kode" ? " mono ab-kode" : ""));
          t.rows = m.baris || 3;
          t.value = d[m.k] ?? "";
          t.placeholder = m.ph || "";
          t.spellcheck = m.j !== "kode";
          t.addEventListener("input", () => { d[m.k] = t.value; berubah(); });
          w.appendChild(t);
          break;
        }
        case "rich": w.appendChild(buatRich(d, m.k, m.ph, b, !!m.paragraf)); break;
        case "pilih": {
          const s = h("div", "ab-seg");
          s.setAttribute("role", "group");
          m.opsi.forEach(([v, t]) => {
            const btn = tombol("ab-seg__btn" + (d[m.k] === v ? " is-on" : ""), "", t);
            btn.setAttribute("aria-pressed", d[m.k] === v ? "true" : "false");
            btn.addEventListener("click", () => {
              d[m.k] = v;
              $$(".ab-seg__btn", s).forEach((x) => { x.classList.toggle("is-on", x === btn); x.setAttribute("aria-pressed", x === btn ? "true" : "false"); });
              berubah();
            });
            s.appendChild(btn);
          });
          w.appendChild(s);
          break;
        }
        case "cek": {
          const l = h("label", "form-check form-switch ab-cek");
          const c = h("input", "form-check-input");
          c.type = "checkbox";
          c.setAttribute("role", "switch");
          c.checked = !!d[m.k];
          c.addEventListener("change", () => { d[m.k] = c.checked; berubah(); });
          l.append(c, h("span", "form-check-label", m.label));
          w.appendChild(l);
          break;
        }
        case "gambar": medanGambar(w, d, m, b); break;
        case "daftar": medanDaftar(w, d, m, b); break;
        case "galeri": medanGaleri(w, d, m); break;
        case "tabel": medanTabel(w, d); break;
        case "catatan": w.appendChild(h("p", "ab-catatan", m.teks)); break;
      }
      return w;
    }

    /* ======================================================================
       3. Render & susun blok
       ====================================================================== */
    function elBlok(b) {
      const t = T[b.tipe], i = indeks(b);
      const el = h("article", "ab-blok" + (b.id === aktifId ? " is-aktif" : ""));
      el.dataset.id = b.id;
      el.dataset.tipe = b.tipe;
      el.setAttribute("aria-label", `${t.nama} #${i + 1}`);
      const kepala = h("header", "ab-blok__kepala");
      const pegang = h("span", "ab-blok__pegang");
      pegang.innerHTML = '<i class="bi bi-grip-vertical"></i>';
      pegang.title = "Seret untuk memindahkan";
      const ikon = h("span", "ab-blok__ikon " + t.tint);
      ikon.innerHTML = `<i class="bi ${t.ikon}"></i>`;
      const nama = h("strong", "ab-blok__nama", t.nama);
      const no = h("small", "ab-blok__no mono", "#" + (i + 1));
      const lencana = h("span", "ab-blok__lencana", "Belum tampil di web");
      lencana.title = "Blok ini masih kosong/belum lengkap sehingga tidak ikut tersimpan ke artikel.";
      const aksi = h("div", "ab-blok__aksi");
      const naik = tombol("ab-ikon-btn", "bi-arrow-up", "", "Naikkan blok");
      naik.dataset.aksi = "naik";
      naik.disabled = i === 0;
      const turun = tombol("ab-ikon-btn", "bi-arrow-down", "", "Turunkan blok");
      turun.dataset.aksi = "turun";
      turun.disabled = i === blok.length - 1;
      const dup = tombol("ab-teks-btn", "bi-copy", "Duplikat", "Duplikat blok");
      dup.dataset.aksi = "duplikat";
      const del = tombol("ab-ikon-btn is-hapus", "bi-x-lg", "", "Hapus blok");
      del.dataset.aksi = "hapus";
      aksi.append(naik, turun, dup, del);
      kepala.append(pegang, ikon, nama, no, lencana, aksi);
      if (!t.html(b.d)) el.classList.add("is-belum-tampil");
      const badan = h("div", "ab-blok__badan");
      t.medan.forEach((m) => badan.appendChild(buatMedan(m, b)));
      el.append(kepala, badan);
      return el;
    }
    const zona = (pos, teks) => {
      const z = h("div", "ab-zona");
      z.dataset.pos = pos;
      z.appendChild(h("span", "", teks));
      return z;
    };

    function renderSemua() {
      alat.remove();
      richAktif = null;
      daftar.innerHTML = "";
      daftar.appendChild(zona(0, "Lepas di sini (posisi awal)"));
      blok.forEach((b, i) => {
        daftar.appendChild(elBlok(b));
        daftar.appendChild(zona(i + 1, "Lepas komponen di sini"));
      });
      kosong.classList.toggle("is-kosong", !blok.length);
      $$("[data-ab-jumlah]").forEach((e) => (e.textContent = blok.length));
    }
    function renderBlok(b) {
      const lama = daftar.querySelector(`[data-id="${b.id}"]`);
      if (lama) lama.replaceWith(elBlok(b));
    }

    function fokusBlok(b, diAwal) {
      const el = daftar.querySelector(`[data-id="${b.id}"]`);
      if (!el) return;
      el.scrollIntoView({ behavior: "smooth", block: "nearest" });
      const f = el.querySelector(".ab-rich, .ab-blok__badan input[type=text], .ab-blok__badan textarea");
      if (f) letakkanKursor(f, !!diAwal);
      else el.querySelector(".ab-blok__aksi button:not([disabled])")?.focus();
    }

    function tambah(tipe, pos, data, diAwal) {
      const b = baru(tipe, data);
      pos = pos === undefined || pos === null ? blok.length : Math.max(0, Math.min(pos, blok.length));
      blok.splice(pos, 0, b);
      aktifId = b.id;
      renderSemua();
      berubah();
      fokusBlok(b, diAwal);
      return b;
    }
    /** Posisi sisip dari palet: setelah blok yang sedang aktif, atau di akhir. */
    const posSisip = () => { const a = cari(aktifId); return a ? indeks(a) + 1 : blok.length; };

    function pindah(b, pos) {
      const i = indeks(b);
      if (pos === i || pos === i + 1) return;
      blok.splice(i, 1);
      blok.splice(pos > i ? pos - 1 : pos, 0, b);
      renderSemua();
      berubah();
    }

    daftar.addEventListener("click", async (e) => {
      const btn = e.target.closest("[data-aksi]");
      if (!btn) return;
      const b = cari(btn.closest(".ab-blok").dataset.id);
      const i = indeks(b);
      if (btn.dataset.aksi === "naik" && i > 0) { pindah(b, i - 1); daftar.querySelector(`[data-id="${b.id}"] [data-aksi="naik"]`)?.focus(); }
      if (btn.dataset.aksi === "turun" && i < blok.length - 1) { pindah(b, i + 2); daftar.querySelector(`[data-id="${b.id}"] [data-aksi="turun"]`)?.focus(); }
      if (btn.dataset.aksi === "duplikat") {
        const c = baru(b.tipe, salin(b.d));
        blok.splice(i + 1, 0, c);
        aktifId = c.id;
        renderSemua();
        berubah();
        fokusBlok(c);
      }
      if (btn.dataset.aksi === "hapus") {
        const t = T[b.tipe];
        const berisi = t.html(b.d) && b.tipe !== "pemisah";
        if (berisi && !(await window.SD.confirm({
          title: "Hapus blok?", message: `Blok “${t.nama} #${i + 1}” beserta isinya akan dihapus dari artikel.`,
          icon: "bi-trash", tint: "tint-rose", confirmText: "Ya, hapus", confirmClass: "btn-danger", cancelText: "Batal",
        }))) return;
        blok.splice(indeks(b), 1);
        if (aktifId === b.id) aktifId = null;
        renderSemua();
        berubah();
      }
    });
    daftar.addEventListener("focusin", (e) => {
      const el = e.target.closest(".ab-blok");
      if (!el || el.dataset.id === aktifId) return;
      aktifId = el.dataset.id;
      $$(".ab-blok.is-aktif", daftar).forEach((x) => x.classList.remove("is-aktif"));
      el.classList.add("is-aktif");
    });

    /* ---------- Seret & lepas ---------- */
    daftar.addEventListener("mousedown", (e) => {
      const p = e.target.closest(".ab-blok__pegang");
      if (p) p.closest(".ab-blok").draggable = true;
    });
    document.addEventListener("mouseup", () => $$(".ab-blok[draggable=true]", daftar).forEach((x) => { if (!seret) x.draggable = false; }));
    daftar.addEventListener("dragstart", (e) => {
      const el = e.target.closest && e.target.closest(".ab-blok");
      if (!el || !el.draggable) return;
      seret = { id: el.dataset.id };
      e.dataTransfer.effectAllowed = "move";
      e.dataTransfer.setData("text/plain", "ab-blok");
      wadah.classList.add("is-menyeret");
      setTimeout(() => el.classList.add("is-diseret"), 0);
    });

    const zonaSasaran = (y) => {
      const el = $$(":scope > .ab-blok", daftar);
      for (let i = 0; i < el.length; i++) {
        const r = el[i].getBoundingClientRect();
        if (y < r.top + r.height / 2) return i;
      }
      return el.length;
    };
    const tandai = (pos) => $$(":scope > .ab-zona", daftar).forEach((z) => z.classList.toggle("is-sasaran", Number(z.dataset.pos) === pos));
    const selesaiSeret = () => {
      seret = null;
      wadah.classList.remove("is-menyeret");
      tandai(-1);
      $$(".ab-blok", daftar).forEach((x) => { x.draggable = false; x.classList.remove("is-diseret"); });
    };
    [daftar, kosong].forEach((area) => {
      area.addEventListener("dragover", (e) => {
        if (!seret) return;
        e.preventDefault();
        e.dataTransfer.dropEffect = seret.tipe ? "copy" : "move";
        tandai(area === kosong ? blok.length : zonaSasaran(e.clientY));
      });
      area.addEventListener("drop", (e) => {
        if (!seret) return;
        e.preventDefault();
        const pos = area === kosong ? blok.length : zonaSasaran(e.clientY);
        const s = seret;
        selesaiSeret();
        if (s.tipe) tambah(s.tipe, pos);
        else { const b = cari(s.id); if (b) pindah(b, pos); }
      });
    });
    wadah.addEventListener("dragleave", (e) => { if (seret && !wadah.contains(e.relatedTarget)) tandai(-1); });
    document.addEventListener("dragend", () => { if (seret) selesaiSeret(); });

    kosong.addEventListener("click", (e) => {
      const b = e.target.closest("[data-ab-tambah]");
      if (b) tambah(b.dataset.abTambah, blok.length);
    });

    /* ======================================================================
       Palet komponen (tab Komponen)
       ====================================================================== */
    const palet = $("#abPalet");
    if (palet) {
      KATEGORI.forEach(([k, label]) => {
        const grup = h("div", "ab-palet__grup");
        grup.dataset.kat = k;
        grup.appendChild(h("p", "ab-palet__judul", label));
        Object.values(T).filter((t) => t.kat === k).forEach((t) => {
          const kartu = h("div", "ab-kartu");
          kartu.draggable = true;
          kartu.dataset.tipe = t.id;
          kartu.dataset.cari = (t.nama + " " + t.desk).toLowerCase();
          kartu.innerHTML = `<span class="ab-kartu__ikon ${t.tint}"><i class="bi ${t.ikon}"></i></span>
            <span class="ab-kartu__teks"><strong>${esc(t.nama)}</strong><small>${esc(t.desk)}</small></span>`;
          const plus = tombol("ab-kartu__tambah", "bi-plus-lg", "", "Tambah " + t.nama);
          plus.addEventListener("click", () => tambah(t.id, posSisip()));
          kartu.appendChild(plus);
          kartu.addEventListener("dragstart", (e) => {
            seret = { tipe: t.id };
            e.dataTransfer.effectAllowed = "copy";
            e.dataTransfer.setData("text/plain", "ab-baru");
            wadah.classList.add("is-menyeret");
          });
          grup.appendChild(kartu);
        });
        palet.appendChild(grup);
      });
      const saring = $("#abCariKomponen");
      saring && saring.addEventListener("input", () => {
        const q = saring.value.trim().toLowerCase();
        $$(".ab-kartu", palet).forEach((k) => k.classList.toggle("d-none", !!q && !k.dataset.cari.includes(q)));
        $$(".ab-palet__grup", palet).forEach((g) => g.classList.toggle("d-none", !$$(".ab-kartu:not(.d-none)", g).length));
      });
    }

    /* ======================================================================
       5. Pratinjau live
       ====================================================================== */
    let modePratinjau = false;
    const panelSusun = $("#abSusun"), panelPv = $("#abPratinjau");
    const BUANG = "script,style,iframe,frame,object,embed,form,input,button,textarea,select,svg,math,template,link,meta,base";
    function bersihPratinjau(html) {
      const body = pisahDom(html);
      body.querySelectorAll(BUANG).forEach((x) => x.parentNode.removeChild(x));
      body.querySelectorAll("*").forEach((x) => Array.from(x.attributes).forEach((a) => {
        const n = a.name.toLowerCase();
        if (n.startsWith("on") || ((n === "href" || n === "src") && !urlAman(a.value))) x.removeAttribute(a.name);
      }));
      return body;
    }
    function renderPratinjau() {
      const nilai = (s) => { const e = $(s); return e ? e.value.trim() : ""; };
      const kat = $("#fmKategori");
      const opsi = kat && kat.selectedIndex > 0 ? kat.options[kat.selectedIndex].text.replace(/\s*\(nonaktif\)$/, "") : "Kategori";
      const sampul = $("#coverPreview"), hapus = $("#fmHapusGambar");
      const adaSampul = sampul && !sampul.src.startsWith("data:image/svg") && !(hapus && hapus.checked);
      const kata = (pisahDom(isi.value).textContent.trim().match(/\S+/g) || []).length;
      $("#abPvKat").textContent = opsi;
      $("#abPvJudul").textContent = nilai("#fmJudul") || "Judul artikel";
      $("#abPvLead").textContent = nilai("#fmRingkasan");
      $("#abPvLead").classList.toggle("d-none", !nilai("#fmRingkasan"));
      $("#abPvByline").textContent = `Oleh ${nilai("#fmPenulis") || "Admin Desa"} · ${Math.max(1, Math.ceil(kata / 200))} menit baca`;
      const fig = $("#abPvSampul");
      fig.classList.toggle("d-none", !adaSampul);
      if (adaSampul) { $("img", fig).src = sampul.src; $("figcaption", fig).textContent = nilai("#fmKetGambar"); }
      const target = $("#abPvIsi");
      target.innerHTML = "";
      const body = bersihPratinjau(isi.value);
      if (!body.childNodes.length) target.innerHTML = '<p class="ab-pv__kosong">Isi artikel masih kosong. Kembali ke <b>Susun Blok</b> untuk menambah konten.</p>';
      Array.from(body.childNodes).forEach((n) => target.appendChild(document.importNode(n, true)));
    }
    $$("[data-ab-mode]").forEach((btn) => btn.addEventListener("click", () => {
      modePratinjau = btn.dataset.abMode === "pratinjau";
      $$("[data-ab-mode]").forEach((x) => { x.classList.toggle("is-on", x === btn); x.setAttribute("aria-pressed", x === btn ? "true" : "false"); });
      panelSusun.classList.toggle("d-none", modePratinjau);
      panelPv.classList.toggle("d-none", !modePratinjau);
      if (modePratinjau) { isi.value = keluaran(); renderPratinjau(); }
      wadah.scrollIntoView({ behavior: "smooth", block: "start" });
    }));

    /* ======================================================================
       6. Panel kanan bertab
       ====================================================================== */
    const tab = $$("[data-ae-tab]");
    const bukaTab = (nama) => {
      tab.forEach((t) => { const on = t.dataset.aeTab === nama; t.classList.toggle("is-on", on); t.setAttribute("aria-selected", on ? "true" : "false"); });
      $$("[data-ae-panel]").forEach((p) => p.classList.toggle("d-none", p.dataset.aePanel !== nama));
      try { sessionStorage.setItem("sd-ae-tab", nama); } catch (_) { /* abaikan */ }
    };
    tab.forEach((t) => t.addEventListener("click", () => bukaTab(t.dataset.aeTab)));
    const panelGalat = $$("[data-ae-panel]").find((p) => p.querySelector(".is-invalid, .text-danger"));
    let tabAwal = null;
    try { tabAwal = sessionStorage.getItem("sd-ae-tab"); } catch (_) { /* abaikan */ }
    bukaTab(panelGalat ? panelGalat.dataset.aePanel : (tabAwal && tab.some((t) => t.dataset.aeTab === tabAwal) ? tabAwal : "komponen"));

    const form = isi.form;
    // Sebelum validasi/simpan: tulis isi terbaru & buka tab yang memuat isian bermasalah
    form.addEventListener("submit", () => {
      isi.value = keluaran();
      // Isian di kolom kiri selalu terlihat; buka tab yang memuat isian bermasalah
      const salah = $$("[data-ae-panel] :invalid", form).find((f) => f.name && !f.disabled);
      const p = salah && salah.closest("[data-ae-panel]");
      if (p) bukaTab(p.dataset.aePanel);
    }, true);
    $("#aePratinjau")?.addEventListener("click", () => { isi.value = keluaran(); });

    // Lebar penuh untuk menulis: sidebar mode ikon (tidak disimpan)
    if (window.matchMedia("(min-width: 1200px)").matches) $("#app")?.classList.add("is-collapsed");

    /* ---------- API untuk artikel-editor.js (pulihkan draf) ---------- */
    window.SD.blokArtikel = {
      muat(html) { blok = dariHtml(html); aktifId = null; renderSemua(); isi.value = keluaran(); tulis(); },
      html: keluaran,
      jumlah: () => blok.length,
    };

    renderSemua();
    isi.value = keluaran(); // normalisasi awal (agar draf otomatis tidak menganggapnya perubahan)
  });
})();

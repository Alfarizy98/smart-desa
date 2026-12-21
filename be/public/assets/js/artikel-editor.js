/* ==========================================================================
   Smart Desa — artikel-editor.js
   Komponen editor artikel profesional (melengkapi artikel-form.js):
     1. Penghitung karakter + rentang ideal (judul, ringkasan, judul SEO, deskripsi)
     2. Tautan permanen (tampil/ubah/salin slug)
     3. Statistik tulisan (kata, menit baca, paragraf, subjudul, gambar, tautan)
     4. Analisis konten: skor SEO & keterbacaan + daftar periksa
     5. Pratinjau Google & media sosial
     6. Status terbit langsung (Draf / Terjadwal / Tayang)
     7. Tag (Tom Select, boleh membuat tag baru)
     8. Simpan otomatis ke peramban + tawaran pulihkan
     9. Pratinjau di web tanpa menyimpan · Simpan (tetap di editor) · Simpan & tutup
   ========================================================================== */
(function () {
  "use strict";

  const $ = (s, c = document) => c.querySelector(s);
  const esc = (s) => String(s ?? "").replace(/[&<>"]/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]));
  const potong = (s, n) => (s.length > n ? s.slice(0, n - 1).trimEnd() + "…" : s);
  const normal = (s) => String(s || "").toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "").replace(/\s+/g, " ").trim();
  const slugify = (s) => normal(s).replace(/[^a-z0-9\s-]/g, "").trim().replace(/[\s-]+/g, "-").replace(/^-|-$/g, "");
  const tunda = (fn, ms) => { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; };

  document.addEventListener("DOMContentLoaded", () => {
    const form = $("#artikelForm");
    if (!form || !$("#aeStatistik")) return;

    const el = {
      judul: $("#fmJudul"), slug: $("#fmSlug"), ringkasan: $("#fmRingkasan"), isi: $("#fmIsi"),
      kunci: $("#fmKataKunci"), metaJudul: $("#fmMetaJudul"), metaDesk: $("#fmMetaDeskripsi"),
      kategori: $("#fmKategori"), tag: $("#fmTag"), penulis: $("#fmPenulis"), ket: $("#fmKetGambar"),
      tgl: $("#fmTglTerbit"), sampul: $("#coverPreview"),
    };
    const editor = () => window.tinymce && window.tinymce.get("fmIsi");
    const isiHtml = () => (editor() ? editor().getContent() : el.isi.value);

    /* ---------- 7. Tag (Tom Select) ---------- */
    let tagTs = null;
    if (el.tag && window.TomSelect) {
      let saran = [];
      try { saran = JSON.parse(el.tag.dataset.saran || "[]"); } catch (_) { /* abaikan */ }
      tagTs = new window.TomSelect(el.tag, {
        create: true, persist: false, maxItems: 10, delimiter: ",",
        createFilter: (v) => v.trim().length > 0 && v.trim().length <= 40,
        options: saran.map((t) => ({ value: t, text: t })),
        plugins: ["remove_button"],
        render: { option_create: (d, e) => `<div class="create">Tambah tag <strong>${e(d.input)}</strong>…</div>`, no_results: () => '<div class="no-results">Ketik lalu Enter untuk membuat tag</div>' },
        onChange: () => segarkan(),
      });
    }

    /* ---------- 1. Penghitung karakter ---------- */
    const penghitung = [...document.querySelectorAll(".ae-hitung[data-hitung-untuk]")].map((s) => {
      const input = $(s.dataset.hitungUntuk), cad = s.dataset.cadangan ? $(s.dataset.cadangan) : null;
      const [min, maks] = (s.dataset.ideal || "0-0").split("-").map(Number);
      return () => {
        const n = input.value.trim().length;
        const batas = input.maxLength > 0 ? input.maxLength : "∞";
        if (!n && cad) {
          s.className = "ae-hitung is-kosong";
          s.textContent = cad.value.trim() ? `memakai ${cad.id === "fmJudul" ? "judul" : "ringkasan"}` : "kosong";
          return;
        }
        s.className = "ae-hitung " + (!n ? "is-kosong" : n >= min && n <= maks ? "is-ok" : "is-warn");
        s.innerHTML = `${n} / ${batas} <span>· ideal ${min}–${maks}</span>`;
      };
    });

    /* ---------- 2. Tautan permanen ---------- */
    const baca = $("#aeTautanBaca"), ubah = $("#aeTautanEdit"), tampil = $("#aeSlugTampil");
    const bukaSlug = (buka) => {
      baca.classList.toggle("d-none", buka);
      ubah.classList.toggle("d-none", !buka);
      if (buka) el.slug.focus();
    };
    $("#aeSlugUbah").addEventListener("click", () => bukaSlug(true));
    $("#aeSlugOk").addEventListener("click", () => {
      el.slug.value = slugify(el.slug.value || el.judul.value);
      el.slug.dispatchEvent(new Event("input"));
      if (el.slug.value) bukaSlug(false);
      segarkan();
    });
    el.slug.addEventListener("keydown", (e) => { if (e.key === "Enter") { e.preventDefault(); $("#aeSlugOk").click(); } });
    $("#aeSlugSalin").addEventListener("click", async (e) => {
      const b = e.currentTarget, url = b.dataset.basis + (el.slug.value || slugify(el.judul.value));
      try { await navigator.clipboard.writeText(url); } catch (_) { /* abaikan */ }
      b.innerHTML = '<i class="bi bi-check2"></i>';
      setTimeout(() => (b.innerHTML = '<i class="bi bi-copy"></i>'), 1500);
    });
    // Slug tidak valid saat menyimpan → buka isian slug (capture: sebelum formGuard)
    form.addEventListener("submit", () => {
      const s = slugify(el.slug.value || el.judul.value);
      if (!/^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(s)) bukaSlug(true);
    }, true);

    /* ---------- 3 & 4. Statistik + analisis ---------- */
    const statEl = (k) => $(`[data-stat="${k}"]`);
    const fmt = new Intl.NumberFormat("id-ID");

    function hitungIsi() {
      const doc = new DOMParser().parseFromString(`<div>${isiHtml()}</div>`, "text/html").body.firstChild;
      const teks = (doc.textContent || "").replace(/\s+/g, " ").trim();
      const kata = teks ? teks.split(" ").length : 0;
      const paragraf = [...doc.querySelectorAll("p, li")].filter((p) => p.textContent.trim());
      const pertama = paragraf.find((p) => p.tagName === "P") || paragraf[0];
      const gambar = [...doc.querySelectorAll("img")];
      const kalimat = teks.split(/[.!?]+(?:\s|$)/).filter((k) => k.trim().split(" ").length > 2);
      return {
        teks, kata,
        menit: Math.max(1, Math.ceil(kata / 200)),
        paragraf: paragraf.length,
        subjudul: doc.querySelectorAll("h2, h3, h4").length,
        gambar: gambar.length,
        tanpaAlt: gambar.filter((g) => !(g.getAttribute("alt") || "").trim()).length,
        tautan: doc.querySelectorAll("a[href]").length,
        paragrafPertama: pertama ? pertama.textContent : "",
        paragrafPanjang: paragraf.filter((p) => p.textContent.trim().split(/\s+/).length > 150).length,
        rataKalimat: kalimat.length ? Math.round(kata / kalimat.length) : 0,
      };
    }

    const adaSampul = () => {
      const hapus = $("#fmHapusGambar");
      return !!el.sampul && !el.sampul.src.startsWith("data:image/svg") && !(hapus && hapus.checked);
    };

    function analisis(s) {
      const kunci = normal(el.kunci.value);
      const judul = el.judul.value.trim(), jl = judul.length;
      const desk = (el.metaDesk.value.trim() || el.ringkasan.value.trim());
      const tags = tagTs ? tagTs.items.length : (el.tag.value ? el.tag.value.split(",").length : 0);
      const ada = (teks) => kunci && normal(teks).includes(kunci);
      const c = [];
      const tambah = (nilai, teks) => c.push([nilai, teks]); // nilai: 1 ok, .5 kurang, 0 buruk

      tambah(jl >= 40 && jl <= 70 ? 1 : jl >= 20 && jl <= 90 ? .5 : 0,
        jl ? `Panjang judul ${jl} karakter (ideal 40–70).` : "Judul belum diisi.");
      tambah(desk.length >= 120 && desk.length <= 160 ? 1 : desk.length >= 60 ? .5 : 0,
        desk ? `Deskripsi/ringkasan ${desk.length} karakter (ideal 120–160).` : "Isi ringkasan atau deskripsi meta agar tampil rapi di Google.");
      if (!kunci) {
        tambah(0, "Tentukan kata kunci utama di bagian SEO.");
      } else {
        const cek = (ok, ya, tidak, nilaiTidak = 0) => tambah(ok ? 1 : nilaiTidak, ok ? ya : tidak);
        cek(ada(judul) || ada(el.metaJudul.value), "Kata kunci muncul di judul.", "Masukkan kata kunci ke dalam judul.");
        cek(ada(s.paragrafPertama), "Kata kunci muncul di paragraf pertama.", "Sebutkan kata kunci di paragraf pertama.");
        cek(slugify(el.slug.value || judul).includes(slugify(kunci)), "Kata kunci ada di slug (URL).", "Kata kunci belum ada di slug (URL).", .5);
        cek(ada(desk), "Kata kunci ada di ringkasan/deskripsi.", "Sebutkan kata kunci di ringkasan/deskripsi.", .5);
      }
      tambah(s.kata >= 300 ? 1 : s.kata >= 150 ? .5 : 0, `Isi ${fmt.format(s.kata)} kata (disarankan ≥ 300).`);
      tambah(s.subjudul > 0 ? 1 : s.kata < 300 ? .5 : 0, s.subjudul ? `${s.subjudul} subjudul memudahkan pembaca memindai isi.` : "Tambahkan subjudul (Judul 2/3) untuk memecah isi.");
      tambah(s.paragrafPanjang === 0 ? 1 : .5, s.paragrafPanjang ? `${s.paragrafPanjang} paragraf terlalu panjang (> 150 kata).` : "Panjang paragraf nyaman dibaca.");
      tambah(!s.rataKalimat || s.rataKalimat <= 20 ? 1 : s.rataKalimat <= 25 ? .5 : 0, s.rataKalimat ? `Rata-rata ${s.rataKalimat} kata per kalimat (ideal ≤ 20).` : "Kalimat belum cukup untuk dinilai.");
      tambah(adaSampul() ? 1 : 0, adaSampul() ? "Gambar sampul sudah dipasang." : "Pasang gambar sampul agar menarik saat dibagikan.");
      if (adaSampul()) tambah(el.ket.value.trim() ? 1 : .5, el.ket.value.trim() ? "Keterangan foto sampul sudah diisi." : "Isi keterangan foto sampul (juga jadi teks alternatif).");
      if (s.gambar) tambah(s.tanpaAlt ? .5 : 1, s.tanpaAlt ? `${s.tanpaAlt} gambar di isi belum punya teks alternatif.` : "Semua gambar di isi punya teks alternatif.");
      tambah(s.tautan ? 1 : .5, s.tautan ? `${s.tautan} tautan di isi.` : "Pertimbangkan menautkan berita/halaman terkait.");
      tambah(tags ? 1 : .5, tags ? `${tags} tag dipasang.` : "Tambahkan minimal 1 tag.");
      return c;
    }

    function tulisAnalisis(c) {
      const skor = c.length ? Math.round(c.reduce((a, [n]) => a + n, 0) / c.length * 100) : 0;
      const [label, kelas] = skor >= 80 ? ["Bagus", "is-bagus"] : skor >= 50 ? ["Cukup, bisa ditingkatkan", "is-cukup"] : ["Perlu perbaikan", "is-kurang"];
      const cincin = $("#aeSkorCincin");
      cincin.style.setProperty("--nilai", skor);
      cincin.className = "ae-skor__cincin " + kelas;
      $("#aeSkorAngka").textContent = skor;
      const mini = $("#aeSkorMini");
      if (mini) { mini.textContent = skor; mini.className = "ae-tabbar__skor " + kelas; }
      $("#aeSkorLabel").textContent = el.judul.value.trim() || hitungIsi().kata ? label : "Mulai menulis";
      const urut = [...c].sort((a, b) => a[0] - b[0]);
      $("#aeCek").innerHTML = urut.map(([n, t]) => {
        const [ik, k] = n === 1 ? ["bi-check-circle-fill", "is-ok"] : n > 0 ? ["bi-exclamation-circle-fill", "is-warn"] : ["bi-x-circle-fill", "is-bad"];
        return `<li class="${k}"><i class="bi ${ik}"></i><span>${esc(t)}</span></li>`;
      }).join("");
    }

    /* ---------- 5. Pratinjau Google & sosial ---------- */
    function tulisPratinjau(s) {
      const judul = el.metaJudul.value.trim() || el.judul.value.trim() || "Judul artikel";
      const desk = el.metaDesk.value.trim() || el.ringkasan.value.trim() || s.teks.slice(0, 160) || "Deskripsi artikel akan diambil dari ringkasan atau awal isi.";
      const slug = el.slug.value || slugify(el.judul.value) || "slug-artikel";
      const basis = $("#aeSlugSalin").dataset.basis;
      $("#aeSerpUrl").textContent = basis.replace(/^https?:\/\//, "").replace(/\/$/, "").replace(/\//g, " › ") + " › " + slug;
      $("#aeSerpJudul").textContent = potong(judul, 60);
      $("#aeSerpDesk").textContent = potong(desk, 160);
      $("#aeSosialJudul").textContent = potong(judul, 90);
      $("#aeSosialDesk").textContent = potong(desk, 120);
      tampil.textContent = slug;
    }
    document.querySelectorAll('input[name="ae_pratinjau"]').forEach((r) => r.addEventListener("change", () => {
      const g = $("#aePvGoogle").checked;
      $("#aePanelGoogle").classList.toggle("d-none", !g);
      $("#aePanelSosial").classList.toggle("d-none", g);
    }));
    if (el.sampul) {
      const salinSampul = () => {
        $("#aeSosialGambar").src = adaSampul() ? el.sampul.src : el.sampul.dataset.kosong;
        segarkan();
      };
      new MutationObserver(salinSampul).observe(el.sampul, { attributes: true, attributeFilter: ["src"] });
      const hapus = $("#fmHapusGambar");
      hapus && hapus.addEventListener("change", salinSampul);
    }

    /* ---------- 6. Status terbit langsung ---------- */
    const badge = $("#aeStatusBadge");
    function tulisStatus() {
      const terbit = $("#fmStTerbit").checked;
      const tgl = el.tgl.value ? new Date(el.tgl.value + "T00:00:00") : null;
      const besok = tgl && tgl > new Date();
      const opsi = el.kategori.selectedOptions[0];
      const katNonaktif = opsi && opsi.dataset.aktif === "0";
      const [t, k] = !terbit ? ["Draf", "is-inactive"] : besok ? ["Terjadwal", "is-pending"] : katNonaktif ? ["Tersembunyi", "is-dead"] : ["Tayang", "is-active"];
      badge.className = "badge-soft " + k;
      badge.textContent = t;
      $("#aeTglInfo").textContent = !terbit ? "Draf tidak tampil di web. Tanggal boleh diisi sebagai rencana terbit."
        : besok ? `Terjadwal: otomatis tampil mulai ${tgl.toLocaleDateString("id-ID", { day: "numeric", month: "long", year: "numeric" })}.`
        : katNonaktif ? "Kategori nonaktif: artikel tidak tampil di web sampai kategori diaktifkan."
        : "Tampil di web setelah disimpan." + (el.tgl.value ? "" : " Tanggal = hari ini.");
      $("#submitText").textContent = form.querySelector('input[name="_method"]') ? (terbit ? "Perbarui" : "Perbarui Draf") : (terbit ? "Terbitkan" : "Simpan Draf");
      if (el.tgl.value) $("#aeSerpTgl").textContent = new Date(el.tgl.value + "T00:00:00").toLocaleDateString("id-ID", { day: "numeric", month: "short", year: "numeric" });
    }

    /* ---------- Penyegaran ---------- */
    function segarkan() {
      const s = hitungIsi();
      ["kata", "menit", "paragraf", "subjudul", "gambar", "tautan"].forEach((k) => { const e = statEl(k); if (e) e.textContent = fmt.format(s[k]); });
      penghitung.forEach((f) => f());
      tulisAnalisis(analisis(s));
      tulisPratinjau(s);
      tulisStatus();
    }
    const segarkanTunda = tunda(segarkan, 250);
    [el.judul, el.slug, el.ringkasan, el.kunci, el.metaJudul, el.metaDesk, el.ket, el.tgl].forEach((i) => i && ["input", "change"].forEach((ev) => i.addEventListener(ev, segarkanTunda)));
    el.tgl && el.tgl.addEventListener("change.td", segarkanTunda);
    el.kategori.addEventListener("change", segarkan);
    form.querySelectorAll('input[name="status"]').forEach((r) => r.addEventListener("change", segarkan));
    document.addEventListener("isi:berubah", () => { segarkanTunda(); simpanTunda(); });

    /* ---------- 8. Simpan otomatis (localStorage) ---------- */
    const kunciDraf = form.dataset.drafKunci;
    const FIELD = ["judul", "slug", "ringkasan", "kata_kunci", "meta_judul", "meta_deskripsi", "keterangan_gambar", "penulis"];
    const ambilData = () => {
      const d = { isi: isiHtml(), tag: tagTs ? tagTs.getValue() : el.tag.value };
      FIELD.forEach((n) => { const i = form.elements[n]; if (i) d[n] = i.value; });
      return d;
    };
    let awal = null; // snapshot setelah TinyMCE siap
    const indikator = $("#aeSimpanOtomatis");
    const jam = (t) => new Date(t).toLocaleTimeString("id-ID", { hour: "2-digit", minute: "2-digit" });
    const simpanLokal = () => {
      if (!awal || form.dataset.sdSubmitting) return;
      const d = ambilData();
      if (JSON.stringify(d) === awal) { localStorage.removeItem(kunciDraf); return; }
      try {
        localStorage.setItem(kunciDraf, JSON.stringify({ t: Date.now(), d }));
        indikator.innerHTML = `<i class="bi bi-cloud-check"></i> Draf otomatis ${jam(Date.now())}`;
        indikator.classList.add("is-tersimpan");
      } catch (_) { /* kuota penuh → abaikan */ }
    };
    const simpanTunda = tunda(simpanLokal, 1200);
    form.addEventListener("input", simpanTunda);
    form.addEventListener("change", simpanTunda);

    function pulihkan(d) {
      FIELD.forEach((n) => { const i = form.elements[n]; if (i && d[n] !== undefined) i.value = d[n]; });
      if (tagTs) { (d.tag || "").split(",").filter(Boolean).forEach((t) => tagTs.addOption({ value: t, text: t })); tagTs.setValue((d.tag || "").split(",").filter(Boolean)); }
      if (window.SD.blokArtikel) window.SD.blokArtikel.muat(d.isi || "");
      else if (editor()) editor().setContent(d.isi || "");
      else el.isi.value = d.isi || "";
      if (el.slug.value) el.slug.dataset.manual = "1";
      segarkan();
    }
    function tawarkanPulih() {
      awal = JSON.stringify(ambilData());
      let simpanan = null;
      try { simpanan = JSON.parse(localStorage.getItem(kunciDraf) || "null"); } catch (_) { /* abaikan */ }
      if (!simpanan || !simpanan.d) return;
      const kadaluarsa = simpanan.t < Number(form.dataset.diperbarui || 0);
      if (kadaluarsa || JSON.stringify(simpanan.d) === awal) { localStorage.removeItem(kunciDraf); return; }
      const kotak = $("#aePulih");
      const tgl = new Date(simpanan.t);
      $("#aePulihInfo").textContent = `Perubahan yang belum disimpan dari ${tgl.toLocaleDateString("id-ID", { day: "numeric", month: "long" })} pukul ${jam(simpanan.t)}${simpanan.d.judul ? ` — “${potong(simpanan.d.judul, 60)}”` : ""}.`;
      kotak.classList.remove("d-none");
      $("#aePulihYa").onclick = () => { pulihkan(simpanan.d); kotak.classList.add("d-none"); };
      $("#aePulihTidak").onclick = () => { localStorage.removeItem(kunciDraf); kotak.classList.add("d-none"); };
    }
    document.addEventListener("artikel:kirim", () => localStorage.removeItem(kunciDraf));

    /* ---------- 9. Tombol simpan & pratinjau ---------- */
    $("#aeSimpanLanjut").addEventListener("click", () => { $("#fmTetap").value = "1"; });
    $("#aeSimpanUtama").addEventListener("click", () => { $("#fmTetap").value = "0"; });
    $("#aePratinjau").addEventListener("click", () => {
      if (window.tinymce) window.tinymce.triggerSave();
      const asli = { action: form.action, target: form.target };
      form.action = form.dataset.pratinjau;
      form.target = "_blank";
      HTMLFormElement.prototype.submit.call(form); // lewati formGuard: tidak menyimpan
      form.action = asli.action;
      form.target = asli.target;
    });

    /* ---------- Mulai ---------- */
    segarkan();
    // TinyMCE memuat isi secara asinkron → ambil snapshot & cek draf setelah siap
    let tunggu = 0;
    (function cekEditor() {
      const ed = editor();
      if (ed && ed.initialized) { segarkan(); tawarkanPulih(); return; }
      if (!window.tinymce || ++tunggu > 60) { tawarkanPulih(); return; }
      setTimeout(cekEditor, 150);
    })();
  });
})();

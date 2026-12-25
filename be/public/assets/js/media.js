/* ==========================================================================
   Smart Desa — media.js · Halaman Media Library.
     1. Unggah: tarik-lepas / pilih banyak gambar & PDF → antrean. Setiap gambar baru langsung
        dibuka di editor (crop, filter, watermark, kompresi — media-editor.js); bisa
        "Pakai Gambar Asli". Gambar di antrean bisa diedit ulang / dibuang. Berkas hasil
        dimasukkan kembali ke <input type=file> (DataTransfer) + judul[] → kirim natif.
     2. Rincian: modal diisi dari data-media kartu + salin URL + "Edit Gambar"
        (timpa file / simpan sebagai media baru → fetch ke media.ganti-gambar).
     3. Hapus satuan & massal: popup SD.confirm.
   ========================================================================== */
(function () {
  "use strict";
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));
  const MB = 1024 * 1024;
  const MAKS_GAMBAR = 4 * MB, MAKS_PDF = 2 * MB; // = Media::MAKS_KB / MAKS_PDF_KB
  const isPdf = (f) => f.type === "application/pdf" || /\.pdf$/i.test(f.name);
  const isGambar = (f) => /^image\/(jpeg|png|webp|gif)$/.test(f.type);
  const tidakSah = (f) => (isPdf(f) ? f.size > MAKS_PDF : !isGambar(f) || f.size > MAKS_GAMBAR);
  const konfirmasi = (opt) => (window.SD && window.SD.confirm ? window.SD.confirm(opt) : Promise.resolve(window.confirm(opt.message || opt.title)));
  const peringatan = (title, message) => (window.SD && window.SD.alert ? window.SD.alert({ title, message }) : alert(message));
  const judulDariNama = (n) => n.replace(/\.[^.]+$/, "").replace(/[-_]+/g, " ").replace(/\s+/g, " ").trim().replace(/\b\w/g, (c) => c.toUpperCase());
  const bisaEdit = (f) => /^image\/(jpeg|png|webp)$/.test(f.type) && window.SD && window.SD.editorGambar;

  document.addEventListener("DOMContentLoaded", () => {
    /* 1. Unggah ------------------------------------------------------------ */
    const drop = $("#mediaDrop"), input = $("#mdBerkas"), wadah = $("#mediaAntre"), kirim = $("#mdKirim"), jumlah = $("#mdJumlah");
    const antrean = []; // { file, judul, diedit }

    function sinkron() {
      const dt = new DataTransfer();
      antrean.forEach((a) => dt.items.add(a.file));
      input.files = dt.files;
      $("#mdJudul").innerHTML = "";
      antrean.forEach((a) => {
        const h = document.createElement("input");
        h.type = "hidden"; h.name = "judul[]"; h.value = a.judul;
        $("#mdJudul").append(h);
      });
      gambar();
    }

    function gambar() {
      wadah.innerHTML = "";
      wadah.hidden = antrean.length === 0;
      $("#mdHint").hidden = antrean.length === 0 || !window.SD.editorGambar;
      // Batas satu kiriman di server (post_max_size); sisakan ruang untuk isian form
      const maksTotal = Number($("#unggahForm").dataset.maksTotal) || 0;
      const total = antrean.reduce((n, a) => n + a.file.size, 0);
      const lebih = maksTotal > 0 && total > maksTotal - 64 * 1024;
      $("#mdTotal").hidden = !lebih;
      if (lebih) $("#mdTotal").textContent = `Total ${(total / MB).toFixed(1).replace(".", ",")} MB melebihi batas server ${Math.floor(maksTotal / MB)} MB sekali unggah. Buang sebagian berkas lalu unggah bertahap.`;
      let salah = 0;
      antrean.forEach((a, i) => {
        const fig = document.createElement("figure");
        const buruk = tidakSah(a.file);
        if (buruk) { fig.classList.add("is-error"); salah++; }
        let img, cap;
        if (isGambar(a.file)) {
          img = document.createElement("img");
          img.src = URL.createObjectURL(a.file); img.alt = "";
        } else {
          img = document.createElement("div");
          img.className = "media-antre__berkas" + (isPdf(a.file) ? " is-pdf" : "");
          img.innerHTML = `<i class="bi ${isPdf(a.file) ? "bi-file-earmark-pdf-fill" : "bi-file-earmark-x"}" aria-hidden="true"></i>`;
        }
        if (isPdf(a.file)) {
          // PDF tidak lewat editor, jadi judulnya diketik di sini (kosong = pakai nama file)
          cap = document.createElement("input");
          cap.type = "text"; cap.className = "form-control form-control-sm media-antre__judul"; cap.maxLength = 150;
          cap.value = a.judul; cap.placeholder = "Judul PDF"; cap.setAttribute("aria-label", "Judul " + a.file.name);
          cap.addEventListener("input", () => { a.judul = cap.value; $("#mdJudul").children[i].value = cap.value; });
          cap.addEventListener("keydown", (e) => { if (e.key === "Enter") e.preventDefault(); });
        } else {
          cap = document.createElement("figcaption");
          cap.textContent = (buruk ? "⚠ " : "") + a.judul;
        }
        cap.title = `${a.judul} · ${Math.max(1, Math.round(a.file.size / 1024))} KB`;
        const aksi = document.createElement("div");
        aksi.className = "media-antre__aksi";
        if (bisaEdit(a.file)) {
          const e = document.createElement("button");
          e.type = "button"; e.className = "media-antre__edit"; e.title = "Edit gambar"; e.setAttribute("aria-label", "Edit " + a.judul);
          e.innerHTML = '<i class="bi bi-crop"></i>';
          e.addEventListener("click", () => edit([i]));
          aksi.append(e);
        }
        const b = document.createElement("button");
        b.type = "button"; b.className = "media-antre__buang"; b.title = "Buang dari antrean"; b.setAttribute("aria-label", "Buang " + a.judul);
        b.innerHTML = '<i class="bi bi-x-lg"></i>';
        b.addEventListener("click", () => { antrean.splice(i, 1); sinkron(); });
        aksi.append(b);
        fig.append(img, cap, aksi);
        if (a.diedit) {
          const t = document.createElement("span");
          t.className = "badge-soft is-active"; t.textContent = "Diedit";
          fig.append(t);
        }
        wadah.append(fig);
      });
      kirim.disabled = antrean.length === 0 || antrean.length > 20 || salah > 0 || lebih;
      jumlah.textContent = antrean.length ? `(${antrean.length})` : "";
      return salah;
    }

    /* Buka editor berurutan untuk indeks yang diberikan */
    async function edit(indeks) {
      const bisa = indeks.filter((i) => antrean[i] && bisaEdit(antrean[i].file));
      for (let n = 0; n < bisa.length; n++) {
        const a = antrean[bisa[n]];
        const hasil = await window.SD.editorGambar.buka({
          sumber: a.file, judul: a.judul, mode: "unggah", antrean: bisa.length > 1 ? `${n + 1}/${bisa.length}` : "",
        });
        if (!hasil) break; // Batal → hentikan antrean edit, sisanya tetap asli
        if (hasil.judul) a.judul = hasil.judul;
        if (hasil.file) { a.file = hasil.file; a.diedit = true; }
        sinkron();
      }
    }

    function tambah(files) {
      const awal = antrean.length;
      Array.from(files).forEach((f) => antrean.push({ file: f, judul: judulDariNama(f.name), diedit: false }));
      if (antrean.length > 20) {
        antrean.splice(20);
        peringatan("Terlalu banyak berkas", "Maksimal 20 berkas sekali unggah; sisanya tidak dimasukkan.");
      }
      sinkron();
      const salah = antrean.slice(awal).filter((a) => tidakSah(a.file)).length;
      if (salah) { peringatan("Ada berkas yang tidak valid", `${salah} berkas bukan gambar/PDF atau terlalu besar (gambar maks. 4 MB, PDF maks. 2 MB), ditandai merah. Edit gambar untuk mengecilkan, atau buang dari antrean.`); }
      // Langsung buka editor untuk gambar yang baru ditambahkan
      edit(antrean.map((_, i) => i).filter((i) => i >= awal));
    }

    if (drop && input) {
      const pilih = document.createElement("input");
      pilih.type = "file"; pilih.multiple = true; pilih.accept = input.accept; pilih.className = "visually-hidden";
      drop.append(pilih);
      drop.htmlFor = "";
      drop.addEventListener("click", (e) => { if (e.target !== pilih) { e.preventDefault(); pilih.click(); } });
      pilih.addEventListener("change", () => { tambah(pilih.files); pilih.value = ""; });
      ["dragenter", "dragover"].forEach((ev) => drop.addEventListener(ev, (e) => { e.preventDefault(); drop.classList.add("is-over"); }));
      ["dragleave", "drop"].forEach((ev) => drop.addEventListener(ev, (e) => { e.preventDefault(); drop.classList.remove("is-over"); }));
      drop.addEventListener("drop", (e) => { if (e.dataTransfer && e.dataTransfer.files.length) tambah(e.dataTransfer.files); });
      $("#unggahForm").addEventListener("submit", (e) => {
        if (!antrean.length) { e.preventDefault(); return; }
        kirim.disabled = true;
        kirim.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Mengunggah…';
      });
    }

    /* 2. Rincian ----------------------------------------------------------- */
    const modal = $("#detailModal");
    let aktif = null;
    modal && modal.addEventListener("show.bs.modal", (ev) => {
      const t = ev.relatedTarget;
      if (!t || !t.dataset.media) return;
      const d = JSON.parse(t.dataset.media);
      aktif = d;
      const isPdf = !!d.is_pdf || d.mime === "application/pdf";
      const imgEl = $("#dtGambar");
      const pdfBox = $("#dtPdfBox");
      if (isPdf) {
        imgEl.classList.add("d-none");
        imgEl.src = "";
        if (pdfBox) {
          pdfBox.classList.remove("d-none");
          $("#dtPdfNama").textContent = d.nama_file || d.judul || "Dokumen PDF";
          $("#dtPdfLihat").href = d.url;
        }
      } else {
        imgEl.classList.remove("d-none");
        imgEl.src = d.url; imgEl.alt = d.alt || d.judul;
        if (pdfBox) pdfBox.classList.add("d-none");
      }
      $("#detailForm").action = d.action;
      $("#dtJudul").value = d.judul || "";
      $("#dtAlt").value = d.alt_asli || "";
      $("#dtFolder").value = d.folder;
      $("#dtUrl").value = d.url;
      $("#dtNama").textContent = d.nama_file || "-";
      $("#dtMime").textContent = d.mime || "-";
      $("#dtUkuran").textContent = d.ukuran || "-";
      $("#dtDimensi").textContent = d.dimensi ? d.dimensi + " px" : "-";
      $("#dtTanggal").textContent = (d.tanggal || "-") + " · " + (d.oleh || "-");
      $("#dtBuka").href = d.url;
      const hapus = $("#dtHapusForm");
      if (hapus) { hapus.action = d.hapus; hapus.dataset.nama = d.judul; }
      const ed = $("#dtEdit");
      if (ed) ed.hidden = isPdf || /gif/.test(d.mime || "");
    });

    const tombolEdit = $("#dtEdit");
    tombolEdit && tombolEdit.addEventListener("click", async () => {
      if (!aktif || !window.SD.editorGambar) return;
      const d = aktif;
      window.bootstrap.Modal.getOrCreateInstance(modal).hide();
      await new Promise((r) => modal.addEventListener("hidden.bs.modal", r, { once: true }));
      const hasil = await window.SD.editorGambar.buka({ sumber: d.url + (d.url.includes("?") ? "&" : "?") + "v=" + Date.now(), judul: d.judul, mode: "media" });
      if (!hasil || !hasil.file) return;
      const hdr = $("#dtHeader");
      const fd = new FormData();
      fd.append("berkas", hasil.file);
      fd.append("judul", hasil.judul);
      fd.append("mode", hasil.mode || "timpa");
      try {
        const r = await fetch(hdr.dataset.ganti.replace("__ID__", d.id), {
          method: "POST", body: fd, credentials: "same-origin",
          headers: { Accept: "application/json", "X-CSRF-TOKEN": hdr.dataset.csrf },
        });
        const j = await r.json().catch(() => ({}));
        if (!r.ok || !j.data) {
          const items = j.errors ? Object.values(j.errors).flat() : [j.message || "Gagal menyimpan hasil edit."];
          window.SD.alert ? window.SD.alert({ title: "Gagal menyimpan", items }) : alert(items.join("\n"));
          return;
        }
        window.location.reload();
      } catch (e) {
        peringatan("Gagal menyimpan", "Periksa koneksi lalu coba lagi.");
      }
    });

    const salin = $("#dtSalin");
    salin && salin.addEventListener("click", async () => {
      const v = $("#dtUrl").value;
      try { await navigator.clipboard.writeText(v); } catch (e) { $("#dtUrl").select(); document.execCommand("copy"); }
      salin.innerHTML = '<i class="bi bi-check2"></i> Tersalin';
      setTimeout(() => (salin.innerHTML = '<i class="bi bi-clipboard"></i> Salin'), 1600);
    });
    const form = $("#detailForm");
    if (form && window.SD && window.SD.formGuard) window.SD.formGuard(form, { entity: "media", isEdit: true, detail: () => $("#dtJudul").value });

    /* 3. Hapus ------------------------------------------------------------- */
    const hapusForm = $("#dtHapusForm");
    hapusForm && hapusForm.addEventListener("submit", async (e) => {
      if (hapusForm.dataset.ok) return;
      e.preventDefault();
      const ok = await konfirmasi({
        title: "Hapus gambar ini?", message: `"${hapusForm.dataset.nama}" dihapus permanen dari Media Library. Gambar yang masih dipakai artikel/halaman tidak bisa dihapus.`,
        icon: "bi-trash", tint: "tint-rose", confirmText: "Hapus", confirmClass: "btn-danger", cancelText: "Batal",
      });
      if (ok) { hapusForm.dataset.ok = "1"; hapusForm.submit(); }
    });

    const cek = $$(".media-item__cek"), bar = $("#bulkBar"), count = $("#bulkCount");
    const sinkronPilih = () => {
      const n = cek.filter((c) => c.checked).length;
      cek.forEach((c) => c.closest(".media-item").classList.toggle("is-selected", c.checked));
      if (bar) bar.classList.toggle("show", n > 0);
      if (count) count.textContent = n;
    };
    cek.forEach((c) => c.addEventListener("change", sinkronPilih));
    const batal = $("#bulkBatal");
    batal && batal.addEventListener("click", () => { cek.forEach((c) => (c.checked = false)); sinkronPilih(); });
    const bulk = $("#bulkHapus");
    bulk && bulk.addEventListener("click", async () => {
      const n = cek.filter((c) => c.checked).length;
      const ok = await konfirmasi({
        title: `Hapus ${n} gambar?`, message: "Gambar yang masih dipakai artikel/halaman akan dilewati.",
        icon: "bi-trash", tint: "tint-rose", confirmText: "Hapus", confirmClass: "btn-danger", cancelText: "Batal",
      });
      if (ok) $("#bulkHapusForm").submit();
    });
  });
})();

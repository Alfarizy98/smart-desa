/* ==========================================================================
   Smart Desa — media-pemilih.js · Modal "Pilih dari Media Library".
     SD.pilihMedia({ folder }) → Promise<{id, url, url_relatif, alt, judul, …} | null>
     Tombol [data-pilih-media] data-input="#hidden" data-preview="#img" [data-folder]
       → isi input hidden dengan id media + ganti pratinjau, lalu event "media:dipilih".
   Unggah langsung dari modal (fetch + CSRF) → gambar baru langsung terpilih.
   ========================================================================== */
(function () {
  "use strict";
  const $ = (s, c = document) => c.querySelector(s);

  let modal, bs, selesai = null, terpilih = null, halaman = 1, timer, jenisAktif = "gambar";

  function kartu(item) {
    const b = document.createElement("button");
    b.type = "button"; b.className = "mp-item"; b.setAttribute("role", "option");
    b.title = `${item.judul} · ${item.ukuran}${item.dimensi ? " · " + item.dimensi : ""}`;
    if (item.is_pdf) {
      const box = document.createElement("div");
      box.className = "d-flex flex-column align-items-center justify-content-center bg-light text-danger w-100";
      box.style.height = "110px";
      box.innerHTML = '<i class="bi bi-file-earmark-pdf-fill" style="font-size:2.4rem;"></i><small class="fw-semibold mt-1">PDF · ' + (item.ukuran || "") + '</small>';
      b.append(box);
    } else {
      const img = document.createElement("img"); img.src = item.url; img.alt = item.alt || ""; img.loading = "lazy";
      b.append(img);
    }
    const s = document.createElement("span"); s.textContent = item.judul;
    b.append(s);
    b.addEventListener("click", () => pilih(item, b));
    b.addEventListener("dblclick", () => { pilih(item, b); pakai(); });
    return b;
  }

  function pilih(item, el) {
    terpilih = item;
    modal.querySelectorAll(".mp-item.is-active").forEach((x) => { x.classList.remove("is-active"); x.setAttribute("aria-selected", "false"); });
    el.classList.add("is-active"); el.setAttribute("aria-selected", "true");
    $("#mpPakai").disabled = false;
    $("#mpTerpilih").textContent = `Dipilih: ${item.judul} (${item.ukuran}${item.dimensi ? ", " + item.dimensi : ""})`;
  }

  async function muat(ulang) {
    if (ulang) { halaman = 1; $("#mpGrid").innerHTML = ""; }
    const st = $("#mpStatus"); st.hidden = false; st.textContent = "Memuat…";
    const q = new URLSearchParams({ q: $("#mpCari").value.trim(), folder: $("#mpFolder").value, jenis: jenisAktif, page: halaman });
    try {
      const r = await fetch(`${modal.dataset.url}?${q}`, { headers: { Accept: "application/json" }, credentials: "same-origin" });
      if (!r.ok) throw new Error(r.status);
      const j = await r.json();
      j.data.forEach((it) => $("#mpGrid").append(kartu(it)));
      st.textContent = j.total === 0 ? (jenisAktif === "pdf" ? "Belum ada berkas PDF. Unggah PDF baru atau ubah pencarian." : "Belum ada gambar. Unggah gambar baru atau ubah pencarian.") : "";
      st.hidden = j.total !== 0;
      // Belum ada di library → tawarkan unggah dari komputer di tempat yang sama
      if (j.total === 0 && $("#mpBerkas")) tombolUnggah(st);
      $("#mpLagi").hidden = !j.berikutnya;
    } catch (e) {
      st.textContent = "Gagal memuat media. Coba lagi.";
    }
  }

  function tombolUnggah(wadah) {
    const b = document.createElement("button");
    b.type = "button"; b.className = "btn btn-primary btn-sm d-block mx-auto mt-2";
    b.innerHTML = '<i class="bi bi-cloud-arrow-up"></i> Unggah dari Komputer';
    b.addEventListener("click", () => $("#mpBerkas").click());
    const k = document.createElement("small");
    k.className = "d-block text-muted-2 mt-1"; k.textContent = "Berkas yang diunggah tersimpan di Media & Library.";
    wadah.append(b, k);
  }

  async function unggah(files) {
    if (!files.length) return;
    const maksKb = Number(jenisAktif === "pdf" ? modal.dataset.maksPdfKb : modal.dataset.maksGambarKb);
    if (maksKb && Array.from(files).some((f) => f.size > maksKb * 1024)) {
      const pesan = `Ukuran berkas melebihi ${Math.floor(maksKb / 1024)} MB.`;
      window.SD?.alert ? window.SD.alert({ title: "Berkas terlalu besar", message: pesan }) : alert(pesan);
      $("#mpBerkas").value = "";
      return;
    }
    const fd = new FormData();
    Array.from(files).forEach((f) => fd.append("berkas[]", f));
    fd.append("folder", $("#mpFolder").value || modal.dataset.folderAwal || (jenisAktif === "pdf" ? "PDF" : "Gambar"));
    if (jenisAktif === "pdf") fd.append("jenis_unggah", "pdf");
    const st = $("#mpStatus"); st.hidden = false; st.textContent = `Mengunggah ${files.length} berkas…`;
    try {
      const r = await fetch(modal.dataset.unggah, {
        method: "POST", body: fd, credentials: "same-origin",
        headers: { Accept: "application/json", "X-CSRF-TOKEN": modal.dataset.csrf },
      });
      const j = await r.json().catch(() => ({}));
      if (!r.ok || !Array.isArray(j.data)) {
        const pesan = j.errors ? Object.values(j.errors).flat() : [j.message || "Unggah gagal."];
        st.textContent = "";
        window.SD ? window.SD.alert({ title: "Unggah gagal", items: pesan }) : alert(pesan.join("\n"));
        return;
      }
      st.hidden = true;
      const grid = $("#mpGrid");
      let pertama = null;
      j.data.slice().reverse().forEach((it) => { const k = kartu(it); grid.prepend(k); pertama = pertama || [it, k]; });
      if (j.data.length) { const k = grid.firstElementChild; pilih(j.data[0], k); }
    } catch (e) {
      st.textContent = "Unggah gagal. Periksa koneksi lalu coba lagi.";
    } finally {
      $("#mpBerkas").value = "";
    }
  }

  function pakai() {
    if (!terpilih) return;
    const hasil = terpilih;
    const cb = selesai; selesai = null;
    bs.hide();
    cb && cb(hasil);
  }

  function siapkan() {
    if (modal) return true;
    modal = document.getElementById("mediaPemilih");
    if (!modal || !window.bootstrap) return false;
    bs = window.bootstrap.Modal.getOrCreateInstance(modal);
    $("#mpCari").addEventListener("input", () => { clearTimeout(timer); timer = setTimeout(() => muat(true), 350); });
    $("#mpFolder").addEventListener("change", () => muat(true));
    $("#mpLagi").addEventListener("click", () => { halaman++; muat(false); });
    $("#mpPakai").addEventListener("click", pakai);
    const inp = $("#mpBerkas");
    inp && inp.addEventListener("change", () => unggah(inp.files));
    modal.addEventListener("hidden.bs.modal", () => { if (selesai) { const cb = selesai; selesai = null; cb(null); } });
    return true;
  }

  function pilihMedia(opt = {}) {
    if (!siapkan()) return Promise.resolve(null);
    terpilih = null;
    jenisAktif = opt.jenis === "pdf" ? "pdf" : "gambar";
    const isPdf = jenisAktif === "pdf";
    $("#mediaPemilihLabel").innerHTML = isPdf
      ? '<i class="bi bi-file-earmark-pdf text-danger"></i> Pilih PDF dari Media &amp; Library'
      : '<i class="bi bi-images text-success"></i> Pilih dari Media &amp; Library';
    $("#mpCari").placeholder = isPdf ? "Cari dokumen PDF…" : "Cari gambar…";
    $("#mpPakai").disabled = true;
    $("#mpPakai").innerHTML = isPdf ? '<i class="bi bi-check2-circle"></i> Gunakan PDF' : '<i class="bi bi-check2-circle"></i> Gunakan Gambar';
    $("#mpTerpilih").textContent = isPdf ? "Belum ada berkas PDF dipilih." : "Belum ada gambar dipilih.";
    const inp = $("#mpBerkas");
    const lbl = $("#mpBerkasLabel");
    if (inp) inp.multiple = !opt.satu;
    if (inp) inp.accept = isPdf ? "application/pdf,.pdf" : "image/jpeg,image/png,image/webp,image/gif";
    if (lbl) lbl.innerHTML = isPdf ? '<i class="bi bi-cloud-arrow-up"></i> Unggah PDF dari Komputer' : '<i class="bi bi-cloud-arrow-up"></i> Unggah Gambar dari Komputer';
    $("#mpFolder").value = opt.folder || "";
    modal.dataset.folderAwal = opt.folder || (isPdf ? "PDF" : "Gambar");
    muat(true);
    return new Promise((res) => { selesai = res; bs.show(); });
  }

  window.SD = window.SD || {};
  window.SD.pilihMedia = pilihMedia;

  document.addEventListener("click", async (e) => {
    const t = e.target.closest("[data-pilih-media]");
    if (!t) return;
    e.preventDefault();
    const item = await pilihMedia({ folder: t.dataset.folder, jenis: t.dataset.jenis, satu: "satu" in t.dataset });
    if (!item) return;
    const inp = t.dataset.input && document.querySelector(t.dataset.input);
    if (inp) inp.value = item.id;
    const prev = t.dataset.preview && document.querySelector(t.dataset.preview);
    if (prev && !item.is_pdf) prev.src = item.url;
    t.dispatchEvent(new CustomEvent("media:dipilih", { bubbles: true, detail: item }));
  });
})();

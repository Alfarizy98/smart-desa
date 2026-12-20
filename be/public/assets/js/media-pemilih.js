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

  let modal, bs, selesai = null, terpilih = null, halaman = 1, timer;

  function kartu(item) {
    const b = document.createElement("button");
    b.type = "button"; b.className = "mp-item"; b.setAttribute("role", "option");
    b.title = `${item.judul} · ${item.ukuran}${item.dimensi ? " · " + item.dimensi : ""}`;
    const img = document.createElement("img"); img.src = item.url; img.alt = item.alt || ""; img.loading = "lazy";
    const s = document.createElement("span"); s.textContent = item.judul;
    b.append(img, s);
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
    const q = new URLSearchParams({ q: $("#mpCari").value.trim(), folder: $("#mpFolder").value, page: halaman });
    try {
      const r = await fetch(`${modal.dataset.url}?${q}`, { headers: { Accept: "application/json" }, credentials: "same-origin" });
      if (!r.ok) throw new Error(r.status);
      const j = await r.json();
      j.data.forEach((it) => $("#mpGrid").append(kartu(it)));
      st.textContent = j.total === 0 ? "Belum ada gambar. Unggah gambar baru atau ubah pencarian." : "";
      st.hidden = j.total !== 0;
      $("#mpLagi").hidden = !j.berikutnya;
    } catch (e) {
      st.textContent = "Gagal memuat media. Coba lagi.";
    }
  }

  async function unggah(files) {
    if (!files.length) return;
    const fd = new FormData();
    Array.from(files).forEach((f) => fd.append("berkas[]", f));
    fd.append("folder", $("#mpFolder").value || modal.dataset.folderAwal || "Umum");
    const st = $("#mpStatus"); st.hidden = false; st.textContent = `Mengunggah ${files.length} gambar…`;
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
    $("#mpPakai").disabled = true;
    $("#mpTerpilih").textContent = "Belum ada gambar dipilih.";
    $("#mpFolder").value = opt.folder || "";
    modal.dataset.folderAwal = opt.folder || "Umum";
    muat(true);
    return new Promise((res) => { selesai = res; bs.show(); });
  }

  window.SD = window.SD || {};
  window.SD.pilihMedia = pilihMedia;

  document.addEventListener("click", async (e) => {
    const t = e.target.closest("[data-pilih-media]");
    if (!t) return;
    e.preventDefault();
    const item = await pilihMedia({ folder: t.dataset.folder });
    if (!item) return;
    const inp = t.dataset.input && document.querySelector(t.dataset.input);
    if (inp) inp.value = item.id;
    const prev = t.dataset.preview && document.querySelector(t.dataset.preview);
    if (prev) prev.src = item.url;
    t.dispatchEvent(new CustomEvent("media:dipilih", { bubbles: true, detail: item }));
  });
})();

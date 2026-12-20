/* ==========================================================================
   Smart Desa — media.js · Halaman Media Library.
     1. Unggah: tarik-lepas / pilih banyak berkas → pratinjau antrean + cek ukuran → kirim natif.
     2. Rincian: modal diisi dari data-media kartu (judul, alt, folder, URL, info) + salin URL.
     3. Hapus satuan & massal: popup SD.confirm.
   ========================================================================== */
(function () {
  "use strict";
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));
  const MAKS = 4 * 1024 * 1024;
  const konfirmasi = (opt) => (window.SD && window.SD.confirm ? window.SD.confirm(opt) : Promise.resolve(window.confirm(opt.message || opt.title)));

  document.addEventListener("DOMContentLoaded", () => {
    /* 1. Unggah */
    const drop = $("#mediaDrop"), input = $("#mdBerkas"), antre = $("#mediaAntre"), kirim = $("#mdKirim"), jumlah = $("#mdJumlah");
    if (drop && input) {
      const tampil = () => {
        const files = Array.from(input.files || []);
        antre.innerHTML = "";
        antre.hidden = files.length === 0;
        let salah = 0;
        files.forEach((f) => {
          const fig = document.createElement("figure");
          const besar = f.size > MAKS || !/^image\//.test(f.type);
          if (besar) { fig.classList.add("is-error"); salah++; }
          const img = document.createElement("img");
          img.src = URL.createObjectURL(f); img.alt = "";
          const cap = document.createElement("figcaption");
          cap.textContent = (besar ? "⚠ " : "") + f.name;
          fig.append(img, cap);
          antre.append(fig);
        });
        kirim.disabled = files.length === 0 || files.length > 20 || salah > 0;
        jumlah.textContent = files.length ? `(${files.length})` : "";
        if (salah && window.SD) window.SD.alert({ title: "Ada berkas yang tidak valid", message: `${salah} berkas bukan gambar atau melebihi 4 MB (ditandai merah). Pilih ulang berkas.` });
        else if (files.length > 20 && window.SD) window.SD.alert({ title: "Terlalu banyak berkas", message: "Maksimal 20 gambar sekali unggah." });
      };
      input.addEventListener("change", tampil);
      ["dragenter", "dragover"].forEach((ev) => drop.addEventListener(ev, (e) => { e.preventDefault(); drop.classList.add("is-over"); }));
      ["dragleave", "drop"].forEach((ev) => drop.addEventListener(ev, (e) => { e.preventDefault(); drop.classList.remove("is-over"); }));
      drop.addEventListener("drop", (e) => {
        if (!e.dataTransfer || !e.dataTransfer.files.length) return;
        input.files = e.dataTransfer.files;
        tampil();
      });
      $("#unggahForm").addEventListener("submit", () => {
        kirim.disabled = true;
        kirim.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Mengunggah…';
      });
    }

    /* 2. Rincian */
    const modal = $("#detailModal");
    modal && modal.addEventListener("show.bs.modal", (ev) => {
      const t = ev.relatedTarget;
      if (!t || !t.dataset.media) return;
      const d = JSON.parse(t.dataset.media);
      $("#dtGambar").src = d.url; $("#dtGambar").alt = d.alt || d.judul;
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

    /* 3. Hapus */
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
    const sinkron = () => {
      const n = cek.filter((c) => c.checked).length;
      cek.forEach((c) => c.closest(".media-item").classList.toggle("is-selected", c.checked));
      if (bar) bar.classList.toggle("show", n > 0);
      if (count) count.textContent = n;
    };
    cek.forEach((c) => c.addEventListener("change", sinkron));
    const batal = $("#bulkBatal");
    batal && batal.addEventListener("click", () => { cek.forEach((c) => (c.checked = false)); sinkron(); });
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

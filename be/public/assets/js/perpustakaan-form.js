/* Formulir buku: tampilkan berkas & sampul yang dipilih dari Media & Library. */
(function () {
  "use strict";
  const $ = (id) => document.getElementById(id);

  $("ppPilihPdf")?.addEventListener("media:dipilih", (e) => {
    $("ppNama").textContent = e.detail.nama_file || e.detail.judul;
    $("ppUkuran").textContent = e.detail.ukuran;
    $("ppIkon").classList.remove("is-kosong");
  });

  // memilih sampul baru membatalkan centang "Hapus sampul"
  $("ppPilihSampul")?.addEventListener("media:dipilih", () => { const c = $("ppHapusSampul"); if (c) c.checked = false; });
})();

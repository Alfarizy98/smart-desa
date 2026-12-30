/* Formulir buku: pilih PDF dari Media & Library vs unggah, dan cegah berkas melebihi batas server. */
(function () {
  "use strict";
  const $ = (id) => document.getElementById(id);
  const berkas = $("ppPdf"), media = $("ppFileMedia"), kotak = $("ppTerpilih"), besar = $("ppBesar");
  if (!berkas) return;

  const batalPilihan = () => { media.value = ""; kotak.hidden = true; };

  $("ppPilihPdf")?.addEventListener("media:dipilih", (e) => {
    berkas.value = "";
    besar.hidden = true;
    $("ppTerpilihNama").textContent = `${e.detail.judul} (${e.detail.ukuran})`;
    kotak.hidden = false;
  });
  $("ppBatal")?.addEventListener("click", batalPilihan);

  berkas.addEventListener("change", () => {
    const f = berkas.files[0];
    besar.hidden = true;
    if (!f) return;
    batalPilihan();
    const maks = Number(berkas.dataset.maksKb);
    if (f.size > maks * 1024) {
      besar.textContent = `Berkas ${(f.size / 1048576).toFixed(1)} MB melebihi batas ${Math.floor(maks / 1024)} MB.`;
      besar.hidden = false;
      berkas.value = "";
    }
  });
})();

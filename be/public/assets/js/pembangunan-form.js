/* ==========================================================================
   Smart Desa — pembangunan-form.js · UX form Pembangunan, Peta, & Dokumentasi.
   - [data-rupiah]: tampil berpemisah ribuan (125.000.000); server membuang non-digit.
   - [data-foto-input]: pratinjau foto unggahan; memilih unggahan mengosongkan pilihan Media.
   Hanya UX; validasi tetap di server.
   ========================================================================== */
(function () {
  "use strict";
  const rupiah = (v) => v.replace(/\D/g, "").replace(/^0+(?=\d)/, "").replace(/\B(?=(\d{3})+(?!\d))/g, ".");

  document.querySelectorAll("[data-rupiah]").forEach((inp) => {
    inp.addEventListener("input", () => {
      const posDariAkhir = inp.value.length - inp.selectionStart;
      inp.value = rupiah(inp.value);
      const pos = Math.max(0, inp.value.length - posDariAkhir);
      inp.setSelectionRange(pos, pos);
    });
  });

  document.querySelectorAll("[data-foto-input]").forEach((inp) => {
    const prev = document.querySelector(inp.dataset.preview);
    const media = document.querySelector(inp.dataset.media);
    inp.addEventListener("change", () => {
      const f = inp.files && inp.files[0];
      if (!f) return;
      if (media) media.value = "";
      if (prev) prev.src = URL.createObjectURL(f);
    });
  });
  // Pilih dari Media Library → batalkan unggahan yang belum terkirim
  document.addEventListener("media:dipilih", (ev) => {
    const btn = ev.target.closest?.("[data-pilih-media]");
    const inpMedia = btn && document.querySelector(btn.dataset.input);
    document.querySelectorAll("[data-foto-input]").forEach((inp) => {
      if (inpMedia && inp.dataset.media === "#" + inpMedia.id) inp.value = "";
    });
  });
})();

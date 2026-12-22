/* Smart Desa — form layanan warga di situs publik (/pengaduan, /layanan-mandiri). */
(function () {
  "use strict";

  /* Cegah kirim ganda; aktif lagi bila halaman dibuka dari cache "kembali" */
  document.querySelectorAll("[data-layanan-form]").forEach((form) => {
    const tombol = form.querySelector('[type="submit"]');
    const teks = tombol.textContent;
    form.addEventListener("submit", () => {
      tombol.disabled = true;
      tombol.textContent = "Memproses…";
    });
    window.addEventListener("pageshow", () => {
      tombol.disabled = false;
      tombol.textContent = teks;
    });
    const salah = form.querySelector(".is-invalid");
    if (salah) salah.focus();
  });

  /* Anonim: sembunyikan & nonaktifkan identitas (field disabled tidak ikut terkirim) */
  document.querySelectorAll("[data-anonim]").forEach((cek) => {
    const kotak = document.querySelector(cek.dataset.anonim);
    const sync = () => {
      kotak.hidden = cek.checked;
      kotak.querySelectorAll("input").forEach((i) => (i.disabled = cek.checked));
    };
    cek.addEventListener("change", sync);
    window.addEventListener("pageshow", sync);
    sync();
  });

  /* Foto digambar ulang di peramban: maks. 1600px, dan data EXIF (mis. lokasi GPS) ikut terbuang */
  const SISI = 1600;
  const BATAS = 2 * 1024 * 1024;
  document.querySelectorAll("[data-perkecil]").forEach((input) => {
    const ket = document.getElementById(input.getAttribute("aria-describedby"));
    const asli = ket.textContent;
    const tombol = input.form.querySelector('[type="submit"]');
    input.addEventListener("change", async () => {
      const berkas = input.files[0];
      ket.textContent = asli;
      input.setCustomValidity("");
      if (!berkas) return;
      tombol.disabled = true;
      try {
        const gambar = await createImageBitmap(berkas);
        const skala = Math.min(1, SISI / Math.max(gambar.width, gambar.height));
        const kanvas = document.createElement("canvas");
        kanvas.width = Math.round(gambar.width * skala);
        kanvas.height = Math.round(gambar.height * skala);
        const ctx = kanvas.getContext("2d");
        ctx.fillStyle = "#fff"; // PNG transparan → putih, bukan hitam
        ctx.fillRect(0, 0, kanvas.width, kanvas.height);
        ctx.drawImage(gambar, 0, 0, kanvas.width, kanvas.height);
        const blob = await new Promise((ok) => kanvas.toBlob(ok, "image/jpeg", 0.85));
        const isi = new DataTransfer();
        isi.items.add(new File([blob], "foto.jpg", { type: "image/jpeg" }));
        input.files = isi.files;
        ket.textContent = `Foto siap dikirim (${Math.max(1, Math.round(blob.size / 1024))} KB).`;
      } catch (e) {
        // Peramban lama / berkas bukan gambar: kirim apa adanya, server yang memeriksa
        if (berkas.size > BATAS) {
          input.setCustomValidity("Foto melebihi 2 MB. Pilih foto yang lebih kecil.");
          input.reportValidity();
        }
      } finally {
        tombol.disabled = false;
      }
    });
  });
})();

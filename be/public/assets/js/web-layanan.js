/* Smart Desa — form layanan warga di situs publik (/pengaduan, /layanan-mandiri). */
(function () {
  "use strict";

  /* Cegah kirim ganda; aktif lagi bila halaman dibuka dari cache "kembali" */
  document.querySelectorAll("[data-layanan-form]").forEach((form) => {
    const tombol = form.querySelector('[type="submit"]');
    const teks = tombol.textContent;
    form.addEventListener("submit", (e) => {
      if (form.dataset.konfirmasi && !confirm(form.dataset.konfirmasi)) {
        e.preventDefault();
        return;
      }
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

  /* Tanggal lahir dd/mm/yyyy: garis miring terisi sendiri; kalender dibuka dari pilihan tahun */
  document.querySelectorAll("[data-tanggal-lahir]").forEach((grup) => {
    const input = grup.querySelector("input");
    // Tanggal harus benar-benar ada: kalender diam-diam mengubah 31/02 menjadi 03/03
    const sah = () => {
      const [h, b, t] = input.value.split("/").map(Number);
      const tgl = new Date(t, b - 1, h);
      return /^\d{2}\/\d{2}\/\d{4}$/.test(input.value) && tgl.getDate() === h && tgl.getMonth() === b - 1 && tgl <= new Date();
    };
    input.addEventListener("change", (e) => {
      if (!input.value || sah()) return;
      input.setCustomValidity("Tanggal lahir tidak benar. Tulis seperti 17/08/1990.");
      e.stopImmediatePropagation(); // jangan diteruskan ke kalender
    });
    grup.addEventListener("change.td", () => input.setCustomValidity(""));
    input.addEventListener("input", (e) => {
      input.setCustomValidity("");
      if (e.inputType?.startsWith("delete") || input.selectionStart !== input.value.length) return;
      // "5/" → "05/", lalu sisipkan garis miring setelah tanggal dan bulan
      const angka = input.value.replace(/(^|\/)(\d)\//g, "$10$2/").replace(/\D/g, "").slice(0, 8);
      input.value = angka.replace(/^(\d{2})(\d{0,2})(\d*)$/, (_, h, b, t) => h + "/" + b + (b.length === 2 ? "/" + t : ""));
    });
    if (typeof window.tempusDominus === "undefined") return; // CDN gagal: tetap bisa diketik
    const kini = new Date();
    const semula = input.value;
    if (!sah()) input.value = "";
    new window.tempusDominus.TempusDominus(grup, {
      useCurrent: false,
      viewDate: new Date(kini.getFullYear() - 30, 0, 1),
      restrictions: { maxDate: kini },
      localization: { locale: "id", format: "dd/MM/yyyy", dayViewHeaderFormat: { month: "long", year: "numeric" } },
      display: {
        theme: "light",
        viewMode: sah() ? "calendar" : "decades",
        components: { clock: false },
        buttons: { today: false, clear: false, close: false },
        icons: { type: "icons", up: "bi bi-chevron-up", down: "bi bi-chevron-down", previous: "bi bi-chevron-left", next: "bi bi-chevron-right" },
      },
    });
    input.value = semula;
  });

  /* Ajukan surat: tampilkan persyaratan jenis yang dipilih saja */
  document.querySelectorAll("[data-syarat-pilih]").forEach((pilih) => {
    const sync = () => document.querySelectorAll("[data-syarat]").forEach((d) => (d.hidden = d.dataset.syarat !== pilih.value));
    pilih.addEventListener("change", sync);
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

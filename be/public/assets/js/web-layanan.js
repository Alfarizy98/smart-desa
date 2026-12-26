/* Smart Desa — form layanan warga di situs publik (/pengaduan, /layanan-mandiri). */
(function () {
  "use strict";

  /* Cegah kirim ganda; aktif lagi bila halaman dibuka dari cache "kembali" */
  document.querySelectorAll("[data-layanan-form]").forEach((form) => {
    // Tombol kirim bisa berada di luar <form> (atribut form="id")
    const tombol = form.querySelector('[type="submit"]') || (form.id && document.querySelector(`[type="submit"][form="${form.id}"]`));
    if (!tombol) return;
    const teks = tombol.innerHTML;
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
      tombol.innerHTML = teks;
    });
    const salah = form.querySelector(".is-invalid:not(.ws-dropdown)");
    if (salah) salah.focus();
  });

  /* Sesudah mengunduh surat, muat ulang supaya surat pindah ke Riwayat */
  document.querySelectorAll("[data-unduh]:not([data-unduh=diam])").forEach((a) => a.addEventListener("click", () => setTimeout(() => location.reload(), 2500)));

  // Tautan ke #permohonan-… membuka kartu permohonan itu
  const tujuan = location.hash && document.getElementById(location.hash.slice(1));
  if (tujuan && tujuan.tagName === "DETAILS") tujuan.open = true;

  // Jendela (modal) di panel dipindah ke <body> agar tidak tertutup backdrop oleh stacking context panel
  document.querySelectorAll(".ws-panel__isi .modal").forEach((m) => document.body.appendChild(m));

  // Cetak Kartu Keluarga: hanya lembar KK yang tercetak, kertas A4 mendatar
  document.querySelectorAll("[data-cetak-kk]").forEach((b) => b.addEventListener("click", () => {
    const halaman = document.createElement("style");
    halaman.textContent = "@page { size: A4 landscape; margin: 10mm; }";
    document.head.appendChild(halaman);
    document.body.classList.add("ws-cetak-kk");
    window.addEventListener("afterprint", () => { document.body.classList.remove("ws-cetak-kk"); halaman.remove(); }, { once: true });
    window.print();
  }));

  // Pratinjau surat arsip di jendela (modal) pada halaman yang sama
  const pratinjau = document.getElementById("wmPratinjau");
  if (pratinjau && window.bootstrap) {
    const modal = bootstrap.Modal.getOrCreateInstance(pratinjau);
    const bingkai = pratinjau.querySelector("iframe");
    document.querySelectorAll("[data-pratinjau]").forEach((a) => a.addEventListener("click", (e) => {
      e.preventDefault();
      pratinjau.querySelector(".modal-title").textContent = a.dataset.pratinjau;
      pratinjau.querySelector("[data-unduh]").href = a.dataset.unduhUrl;
      bingkai.src = a.href;
      modal.show();
    }));
    pratinjau.addEventListener("hidden.bs.modal", () => { bingkai.removeAttribute("src"); });
  }

  /* Dokumen: tombol Pilih file / Kamera mengisi satu input berkas; nama file tampil, ukuran dicek di sini juga */
  document.querySelectorAll("[data-berkas]").forEach((kotak) => {
    const utama = kotak.querySelector("[data-berkas-utama]");
    const kamera = kotak.querySelector("[data-berkas-kamera]");
    const nama = kotak.querySelector(".ws-berkas__nama");
    const galat = kotak.querySelector(".invalid-feedback");
    const maks = Number(kotak.dataset.maks);
    const tampil = () => {
      const f = utama.files[0];
      const besar = f && f.size > maks;
      const ukuran = f && (f.size >= 1048576 ? `${(f.size / 1048576).toFixed(1).replace(".", ",")} MB` : `${Math.max(1, Math.round(f.size / 1024))} KB`);
      nama.value = f ? `${f.name} (${ukuran})` : "";
      nama.classList.toggle("is-invalid", !!besar);
      if (galat && besar) galat.textContent = "Ukuran file maksimal 5 MB.";
      utama.setCustomValidity(besar ? "Ukuran file maksimal 5 MB." : "");
    };
    utama.addEventListener("change", tampil);
    kamera?.addEventListener("change", () => {
      if (!kamera.files.length) return;
      utama.files = kamera.files;
      kamera.value = "";
      tampil();
    });
    kotak.closest("form").addEventListener("submit", (e) => {
      if (utama.files[0] && utama.files[0].size > maks) { e.preventDefault(); e.stopImmediatePropagation(); nama.focus(); }
    }, true);
  });

  /* Tampilkan/sembunyikan isian PIN di form yang sama */
  document.querySelectorAll("[data-tampil-pin]").forEach((cek) => cek.addEventListener("change", () => {
    cek.closest("form").querySelectorAll('input[type="password"], input[data-pin]').forEach((i) => {
      i.dataset.pin = "1";
      i.type = cek.checked ? "text" : "password";
    });
  }));

  /* Tombol mata: tampilkan/sembunyikan satu isian PIN */
  document.querySelectorAll("[data-intip]").forEach((b) => b.addEventListener("click", () => {
    const i = document.querySelector(b.dataset.intip);
    const tampil = i.type === "password";
    i.type = tampil ? "text" : "password";
    b.setAttribute("aria-pressed", String(tampil));
    b.setAttribute("aria-label", tampil ? "Sembunyikan PIN" : "Tampilkan PIN");
    b.querySelector("i").className = tampil ? "bi bi-eye-slash" : "bi bi-eye";
  }));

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

  /* Simpan draf otomatis: 0,8 detik setelah berhenti mengetik, dan saat halaman ditinggalkan */
  document.querySelectorAll("[data-draf]").forEach((form) => {
    const ket = document.querySelector("[data-draf-status]");
    let tunda = null;
    const simpan = async () => {
      clearTimeout(tunda);
      tunda = null;
      const isi = new FormData(form);
      isi.set("_method", "PUT");
      try {
        const r = await fetch(form.dataset.draf, { method: "POST", body: isi, headers: { Accept: "application/json" }, keepalive: true });
        if (r.redirected || !r.ok) throw new Error();
        ket.textContent = `Draf tersimpan ${(await r.json()).jam}`;
      } catch (e) {
        ket.textContent = "Draf belum tersimpan. Periksa sambungan, atau masuk lagi.";
      }
    };
    form.addEventListener("input", () => {
      clearTimeout(tunda);
      tunda = setTimeout(simpan, 800);
    });
    // Kirim atau Batal: draf tidak disimpan lagi saat halaman ditinggalkan
    document.addEventListener("submit", () => {
      clearTimeout(tunda);
      tunda = null;
    });
    window.addEventListener("pagehide", () => tunda && simpan());
  });

  /* Pemohon dipilih → data pemohon (hanya dibaca) ikut berganti */
  document.querySelectorAll("[data-pemohon]").forEach((pilih) => {
    const data = JSON.parse(pilih.dataset.pemohon);
    pilih.addEventListener("change", () => {
      const d = data[pilih.value] || {};
      pilih.form.querySelectorAll("[data-info]").forEach((el) => (el.value = d[el.dataset.info] ?? "-"));
    });
  });

  /* Tombol "Minta kode baru": hitung mundur jeda */
  document.querySelectorAll("[data-jeda]").forEach((tombol) => {
    const teks = tombol.textContent;
    let sisa = Number(tombol.dataset.jeda);
    const hitung = () => {
      tombol.disabled = sisa > 0;
      tombol.textContent = sisa > 0 ? `${teks} (${sisa} dtk)` : teks;
      if (sisa-- > 0) setTimeout(hitung, 1000);
    };
    window.addEventListener("pageshow", hitung, { once: true });
  });

  /* Email wajib hanya bila OTP dikirim lewat email */
  document.querySelectorAll("[data-perlu]").forEach((radio) => {
    const target = document.querySelector(radio.dataset.perlu);
    const sync = () => (target.required = radio.checked);
    radio.form.addEventListener("change", sync);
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

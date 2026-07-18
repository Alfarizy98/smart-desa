/* ==========================================================================
   Smart Desa — Village Information System
   penduduk-form.js · UX untuk halaman form Tambah / Ubah Penduduk.

   Halaman form-nya STATIS & siap dikonversi ke Blade. Nilai untuk mode "Ubah"
   nanti diisi server (mis. value="{{ old('nik', $penduduk->nik) }}").
   File ini hanya menangani interaksi front-end yang tetap dipakai di Laravel:
     1. Scrollspy navigasi bagian
     2. Field kondisional (Perkawinan, Kewarganegaraan)
     3. Pratinjau foto
     4. Validasi sisi klien
     5. Label mode (Tambah/Ubah) dari query ?id
   ========================================================================== */
(function () {
  "use strict";

  const $  = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));

  document.addEventListener("DOMContentLoaded", () => {

    /* ====================================================================
       1. MODE TAMBAH / UBAH (berdasarkan ?id=)
       Di Laravel, label & action form ditentukan server. Di sini hanya
       menyesuaikan teks agar preview terasa benar.
       ==================================================================== */
    const id = new URLSearchParams(location.search).get("id");
    if (id) {
      const title = $("#pageTitle");
      if (title) title.innerHTML = 'Ubah <span>Penduduk</span>';
      const sub = $("#pageSubtitle");
      if (sub) sub.textContent = `Memperbarui data penduduk #${id}. Ubah field yang diperlukan lalu simpan.`;
      const crumb = $("#crumbMode");
      if (crumb) crumb.textContent = "Ubah";
      const submit = $("#submitText");
      if (submit) submit.textContent = "Perbarui Data";
      document.title = "Smart Desa — Ubah Penduduk";
    }

    /* ====================================================================
       2. SCROLLSPY NAVIGASI BAGIAN
       ==================================================================== */
    const navLinks = $$(".form-nav a[data-nav]");
    const sections = navLinks
      .map((a) => document.querySelector(a.getAttribute("href")))
      .filter(Boolean);

    if ("IntersectionObserver" in window && sections.length) {
      const spy = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            const id = "#" + entry.target.id;
            navLinks.forEach((a) => a.classList.toggle("active", a.getAttribute("href") === id));
          }
        });
      }, { rootMargin: "-45% 0px -50% 0px", threshold: 0 });
      sections.forEach((s) => spy.observe(s));
    }

    /* ====================================================================
       3. FIELD KONDISIONAL
       ==================================================================== */
    const kawin = $("#fmKawin");
    const grpKawin = $("#grpKawin");
    const grpCerai = $("#grpCerai");
    function syncKawin() {
      if (!kawin) return;
      const v = kawin.value;
      grpKawin.classList.toggle("show", v === "Kawin");
      grpCerai.classList.toggle("show", v === "Cerai Hidup" || v === "Cerai Mati");
    }
    kawin && kawin.addEventListener("change", syncKawin);

    const warga = $("#fmWarga");
    const grpWna = $("#grpWna");
    function syncWarga() {
      if (!warga) return;
      grpWna.classList.toggle("show", warga.value === "WNA" || warga.value === "Dua Kewarganegaraan");
    }
    warga && warga.addEventListener("change", syncWarga);

    // Status hamil hanya relevan untuk perempuan
    const grpHamil = $("#grpHamil");
    const sexRadios = document.querySelectorAll('input[name="jenis_kelamin"]');
    function syncHamil() {
      if (!grpHamil) return;
      const v = document.querySelector('input[name="jenis_kelamin"]:checked');
      grpHamil.classList.toggle("show", !!v && v.value === "P");
    }
    sexRadios.forEach((r) => r.addEventListener("change", syncHamil));

    // Sinkronkan sekali saat load (penting untuk mode Ubah yang sudah terisi)
    syncKawin();
    syncWarga();
    syncHamil();

    /* ====================================================================
       4. PRATINJAU FOTO
       ==================================================================== */
    const photoInput = $("#fmPhoto");
    const photoPreview = $("#photoPreview");
    photoInput && photoInput.addEventListener("change", (e) => {
      const file = e.target.files && e.target.files[0];
      if (!file) return;
      if (file.size > 2 * 1024 * 1024) {
        alert("Ukuran foto melebihi 2 MB.");
        photoInput.value = "";
        return;
      }
      photoPreview.src = URL.createObjectURL(file);
    });

    /* ====================================================================
       5. VALIDASI SISI KLIEN
       Catatan: di Laravel, form submit natif ke controller (validasi server
       via FormRequest). Di preview statis kita cegah submit & tampilkan pesan.
       ==================================================================== */
    const form = $("#pendudukForm");
    const nik = $("#fmNik");
    const sexError = $("#sexError");
    const statusMsg = $("#statusMsg");

    function validSex() {
      return $$('input[name="jenis_kelamin"]').some((r) => r.checked);
    }

    nik && nik.addEventListener("input", () => nik.setCustomValidity(""));

    form && form.addEventListener("submit", (e) => {
      // Validasi NIK 16 digit (jika diisi wajib benar)
      if (nik) nik.setCustomValidity(/^\d{16}$/.test(nik.value.trim()) ? "" : "invalid");

      // Validasi jenis kelamin (radio)
      const sexOk = validSex();
      if (sexError) sexError.classList.toggle("d-none", sexOk);

      if (!form.checkValidity() || !sexOk) {
        e.preventDefault();
        form.classList.add("was-validated");
        // Fokus & scroll ke field pertama yang invalid
        const firstInvalid = form.querySelector(":invalid") || (!sexOk ? $("#fmSexL") : null);
        if (firstInvalid) firstInvalid.scrollIntoView({ behavior: "smooth", block: "center" });
        return;
      }

      /* -- DEMO STATIS: cegah navigasi & tampilkan sukses --
         HAPUS blok ini di Laravel agar form POST natif ke controller. */
      e.preventDefault();
      if (statusMsg) {
        statusMsg.innerHTML = '<i class="bi bi-check-circle-fill text-success"></i> Data valid — siap dikirim ke server (demo, tidak tersimpan).';
      }
      form.classList.add("was-validated");
    });

    // Reset: bersihkan validasi & kondisional
    form && form.addEventListener("reset", () => {
      setTimeout(() => {
        form.classList.remove("was-validated");
        if (sexError) sexError.classList.add("d-none");
        syncKawin();
        syncWarga();
        if (statusMsg) statusMsg.innerHTML = '<i class="bi bi-info-circle"></i> Tanda <span class="text-danger fw-bold">*</span> wajib diisi.';
      }, 0);
    });
  });
})();

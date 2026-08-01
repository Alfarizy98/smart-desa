/* ==========================================================================
   Smart Desa — Village Information System
   artikel-form.js · UX untuk halaman form Tulis / Ubah Artikel (Aplikasi Web).

   Halaman form-nya STATIS & siap dikonversi ke Blade. Nilai mode "Ubah"
   nanti diisi server (mis. value="{{ old('judul', $artikel->judul) }}").
   File ini hanya menangani interaksi front-end yang tetap dipakai di Laravel:
     1. Label mode (Tulis/Ubah) dari query ?id
     2. Scrollspy navigasi bagian
     3. Slug otomatis dari judul (berhenti jika slug diubah manual)
     4. Pratinjau gambar sampul
     5. Editor TinyMCE Community untuk isi artikel (self-hosted CDN, MIT)
     6. Validasi sisi klien
   ========================================================================== */
(function () {
  "use strict";

  const $  = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));

  document.addEventListener("DOMContentLoaded", () => {

    /* ====================================================================
       1. MODE TULIS / UBAH (berdasarkan ?id=)
       ==================================================================== */
    const id = new URLSearchParams(location.search).get("id");
    if (id) {
      const title = $("#pageTitle");
      if (title) title.innerHTML = 'Ubah <span>Artikel</span>';
      const sub = $("#pageSubtitle");
      if (sub) sub.textContent = `Memperbarui artikel #${id}. Ubah bagian yang diperlukan lalu simpan.`;
      const crumb = $("#crumbMode");
      if (crumb) crumb.textContent = "Ubah";
      const submit = $("#submitText");
      if (submit) submit.textContent = "Perbarui Artikel";
      document.title = "Smart Desa — Ubah Artikel";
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
            const target = "#" + entry.target.id;
            navLinks.forEach((a) => a.classList.toggle("active", a.getAttribute("href") === target));
          }
        });
      }, { rootMargin: "-45% 0px -50% 0px", threshold: 0 });
      sections.forEach((s) => spy.observe(s));
    }

    /* ====================================================================
       3. SLUG OTOMATIS DARI JUDUL
       Berhenti mengisi otomatis jika pengguna mengubah slug secara manual.
       ==================================================================== */
    const judul = $("#fmJudul");
    const slug = $("#fmSlug");
    let slugManual = false;

    const slugify = (s) => s.toLowerCase()
      .replace(/[^a-z0-9\s-]/g, "")
      .trim()
      .replace(/\s+/g, "-")
      .replace(/-+/g, "-");

    slug && slug.addEventListener("input", () => { slugManual = slug.value !== ""; });
    judul && judul.addEventListener("input", () => {
      if (!slugManual && slug) slug.value = slugify(judul.value);
    });

    /* ====================================================================
       4. PRATINJAU GAMBAR SAMPUL
       ==================================================================== */
    const coverInput = $("#fmGambar");
    const coverPreview = $("#coverPreview");
    coverInput && coverInput.addEventListener("change", (e) => {
      const file = e.target.files && e.target.files[0];
      if (!file) return;
      if (file.size > 2 * 1024 * 1024) {
        alert("Ukuran gambar melebihi 2 MB.");
        coverInput.value = "";
        return;
      }
      coverPreview.src = URL.createObjectURL(file);
    });

    /* ====================================================================
       5. EDITOR TinyMCE Community (self-hosted via CDN, lisensi MIT) untuk
          isi artikel. Nilai dikirim sebagai isi <textarea name="isi"> biasa
          (tinymce.triggerSave() menyalin konten editor ke textarea saat
          submit) — di Laravel form POST natif ke controller tanpa perubahan.
       ==================================================================== */
    if (typeof window.tinymce !== "undefined") {
      window.tinymce.init({
        selector: "#fmIsi",
        height: 420,
        menubar: false,
        plugins: "advlist lists link image table code",
        toolbar:
          "undo redo | blocks | bold italic underline | " +
          "alignleft aligncenter alignright alignjustify | bullist numlist | " +
          "link image table | code",
        branding: true,
        promotion: false,
        toolbar_mode: "wrap",
        license_key: "gpl",
        content_style: "body { font-family: Inter, Arial, sans-serif; font-size: 15px; }",
      });
    }

    /* ====================================================================
       6. VALIDASI SISI KLIEN
       Catatan: di Laravel, form submit natif ke controller (validasi server
       via FormRequest). Di preview statis kita cegah submit & tampilkan pesan.
       Textarea #fmIsi disembunyikan TinyMCE sehingga `required` HTML5 tidak
       bisa diandalkan — isi editor dicek manual lewat API TinyMCE.
       ==================================================================== */
    const form = $("#artikelForm");
    const statusMsg = $("#statusMsg");
    const isiError = $("#isiError");

    slug && slug.addEventListener("input", () => slug.setCustomValidity(""));

    form && form.addEventListener("submit", (e) => {
      // Slug: huruf kecil, angka, tanda hubung
      if (slug) slug.setCustomValidity(/^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(slug.value.trim()) ? "" : "invalid");

      // Sinkronkan konten TinyMCE ke textarea, lalu cek kosong/tidaknya
      const isiEditor = window.tinymce && window.tinymce.get("fmIsi");
      if (isiEditor) window.tinymce.triggerSave();
      const isiKosong = isiEditor ? isiEditor.getContent({ format: "text" }).trim() === "" : false;
      isiError && isiError.classList.toggle("d-block", isiKosong);
      isiError && isiError.classList.toggle("d-none", !isiKosong);

      if (!form.checkValidity() || isiKosong) {
        e.preventDefault();
        form.classList.add("was-validated");
        const firstInvalid = form.querySelector(":invalid");
        if (isiKosong && isiEditor) {
          document.getElementById("fmIsi-tinymce") &&
            document.getElementById("fmIsi-tinymce").scrollIntoView({ behavior: "smooth", block: "center" });
        } else if (firstInvalid) {
          firstInvalid.scrollIntoView({ behavior: "smooth", block: "center" });
        }
        return;
      }

      /* -- DEMO STATIS: cegah navigasi & tampilkan sukses --
         HAPUS blok ini di Laravel agar form POST natif ke controller. */
      e.preventDefault();
      if (statusMsg) {
        statusMsg.innerHTML = '<i class="bi bi-check-circle-fill text-success"></i> Artikel valid — siap dikirim ke server (demo, tidak tersimpan).';
      }
      form.classList.add("was-validated");
    });

    // Reset: bersihkan validasi, slug otomatis, dan isi editor
    form && form.addEventListener("reset", () => {
      setTimeout(() => {
        form.classList.remove("was-validated");
        slugManual = false;
        isiError && isiError.classList.add("d-none");
        const isiEditor = window.tinymce && window.tinymce.get("fmIsi");
        if (isiEditor) isiEditor.setContent("");
        if (statusMsg) statusMsg.innerHTML = '<i class="bi bi-info-circle"></i> Tanda <span class="text-danger fw-bold">*</span> wajib diisi.';
      }, 0);
    });
  });
})();

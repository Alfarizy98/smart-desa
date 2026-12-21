/* ==========================================================================
   Smart Desa — Village Information System
   artikel-form.js · Form Tulis/Ubah Artikel & Halaman Statis — versi Laravel.

   Dipakai oleh form ber-id #artikelForm (artikel) dan #halamanForm (halaman statis):
     1. Scrollspy navigasi bagian
     2. Slug otomatis dari judul (berhenti bila slug diubah manual;
        mode ubah: data-manual="1" → slug lama tidak tertimpa)
     3. Pratinjau gambar sampul + opsi hapus
     4. Editor TinyMCE Community (CDN, lisensi GPL) untuk isi
     5. Simpan lewat SD.formGuard (popup error / konfirmasi → POST natif)
   ========================================================================== */
(function () {
  "use strict";

  const $  = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));

  const slugify = (s) => s.toLowerCase()
    .normalize("NFD").replace(/[\u0300-\u036f]/g, "")
    .replace(/[^a-z0-9\s-]/g, "")
    .trim()
    .replace(/[\s-]+/g, "-")
    .replace(/^-|-$/g, "");

  document.addEventListener("DOMContentLoaded", () => {
    const form = $("#artikelForm") || $("#halamanForm");
    if (!form) return;
    const entity = form.id === "halamanForm" ? "halaman" : "artikel";

    /* 1. Scrollspy */
    const navLinks = $$(".form-nav a[data-nav]");
    const sections = navLinks.map((a) => document.querySelector(a.getAttribute("href"))).filter(Boolean);
    if ("IntersectionObserver" in window && sections.length) {
      const spy = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          if (!entry.isIntersecting) return;
          const target = "#" + entry.target.id;
          navLinks.forEach((a) => a.classList.toggle("active", a.getAttribute("href") === target));
        });
      }, { rootMargin: "-45% 0px -50% 0px", threshold: 0 });
      sections.forEach((s) => spy.observe(s));
    }

    /* 2. Slug otomatis */
    const judul = $("#fmJudul");
    const slug = $("#fmSlug");
    let slugManual = !!(slug && (slug.dataset.manual || slug.value));
    slug && slug.addEventListener("input", () => { slugManual = slug.value !== ""; });
    judul && judul.addEventListener("input", () => {
      if (!slugManual && slug) slug.value = slugify(judul.value);
    });
    slug && slug.addEventListener("blur", () => { if (slug.value) slug.value = slugify(slug.value); });

    /* 3. Pratinjau gambar sampul */
    const coverInput = $("#fmGambar");
    const coverPreview = $("#coverPreview");
    const hapus = $("#fmHapusGambar");
    const srcAwal = coverPreview && coverPreview.src;
    coverInput && coverInput.addEventListener("change", (e) => {
      const file = e.target.files && e.target.files[0];
      if (!file) return;
      if (file.size > 2 * 1024 * 1024) {
        window.SD.alert({ title: "Gambar terlalu besar", message: "Ukuran gambar sampul maksimal 2 MB." });
        coverInput.value = "";
        return;
      }
      coverPreview.src = URL.createObjectURL(file);
      if (hapus) hapus.checked = false;
      const dariMedia = $("#fmGambarMedia");
      if (dariMedia) dariMedia.value = "";
    });
    /* Sampul dari Media Library (media-pemilih.js) → batalkan file unggahan */
    document.addEventListener("media:dipilih", (e) => {
      if (!e.target.matches('[data-input="#fmGambarMedia"]')) return;
      if (coverInput) coverInput.value = "";
      if (hapus) hapus.checked = false;
    });
    hapus && hapus.addEventListener("change", () => {
      if (coverPreview) coverPreview.src = hapus.checked ? coverPreview.dataset.kosong : srcAwal;
    });

    /* 4. TinyMCE */
    if (typeof window.tinymce !== "undefined") {
      window.tinymce.init({
        selector: "#fmIsi",
        height: 460,
        menubar: false,
        plugins: "advlist lists link image table code autolink",
        // Tombol "Media": sisipkan gambar dari Media Library (media-pemilih.js)
        setup: (ed) => {
          // Beri tahu artikel-editor.js (statistik, analisis, simpan otomatis)
          ed.on("init input change keyup SetContent Undo Redo", () => document.dispatchEvent(new CustomEvent("isi:berubah")));
          // Komponen design system (editor-komponen.js): tombol "Komponen" + toolbar konteks
          if (window.SD && window.SD.komponenEditor) window.SD.komponenEditor.pasang(ed);
          if (!window.SD || !window.SD.pilihMedia) return;
          ed.ui.registry.addButton("medialib", {
            icon: "gallery", text: "Media", tooltip: "Sisipkan gambar dari Media Library",
            onAction: async () => {
              const it = await window.SD.pilihMedia({ folder: "Artikel" });
              if (!it) return;
              const esc = (s) => String(s || "").replace(/[&<>"]/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]));
              ed.insertContent(`<img src="${esc(it.url_relatif)}" alt="${esc(it.alt)}" />`);
            },
          });
        },
        toolbar:
          "undo redo | blocks | bold italic underline | " +
          "alignleft aligncenter alignright alignjustify | bullist numlist | " +
          "komponen | link medialib image table | code",
        block_formats: "Paragraf=p; Judul 2=h2; Judul 3=h3; Judul 4=h4; Kutipan=blockquote",
        branding: false,
        promotion: false,
        toolbar_mode: "wrap",
        license_key: "gpl",
        relative_urls: false,
        convert_urls: false,
        // Gaya komponen sama dengan web publik (konten.css di dalam .ws-isi)
        content_css: ["https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css", document.querySelector('meta[name="sd-konten-css"]')?.content].filter(Boolean),
        body_class: "ws-isi",
        extended_valid_elements: "details[class|open],summary[class]",
        content_style: "body { font-family: Inter, Arial, sans-serif; font-size: 15px; line-height: 1.7; color: #26343d; } img { max-width: 100%; height: auto; } blockquote:not(.sd-kutipan) { border-left: 4px solid #198754; background: #e8f5ee; padding: .8rem 1rem; margin: 1rem 0; } table:not(.sd-tabel) td, table:not(.sd-tabel) th { border: 1px solid #e3e8ec; padding: .4rem .6rem; }",
      });
    }

    /* 5. Simpan */
    const isiError = $("#isiError");
    const isiKosong = () => {
      const ed = window.tinymce && window.tinymce.get("fmIsi");
      if (ed) {
        window.tinymce.triggerSave();
        return ed.getContent({ format: "text" }).trim() === "" && !/<img/i.test(ed.getContent());
      }
      const ta = $("#fmIsi");
      return !ta || ta.value.trim() === "";
    };

    window.SD.formGuard(form, {
      entity,
      isEdit: !!form.querySelector('input[name="_method"]'),
      beforeValidate() {
        if (slug) {
          slug.value = slugify(slug.value || (judul ? judul.value : ""));
          slug.setCustomValidity(/^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(slug.value) ? "" : "invalid");
        }
      },
      extraCheck() {
        const tipeHalaman = $('input[name="tipe_tautan"]:checked', form)?.value || "Konten";
        if (entity === "halaman" && tipeHalaman !== "Konten") {
          if (isiError) isiError.classList.remove("d-block");
          return [];
        }
        const kosong = isiKosong();
        if (isiError) {
          isiError.classList.toggle("d-block", kosong);
          if (kosong) isiError.textContent = entity === "halaman" ? "Isi halaman wajib diisi." : "Isi artikel wajib diisi.";
        }
        return kosong ? [entity === "halaman" ? "Isi Halaman" : "Isi Artikel"] : [];
      },
      onSubmit() { document.dispatchEvent(new CustomEvent(entity + ":kirim")); },
      detail() {
        const status = $('input[name="status"]:checked', form);
        return [judul && judul.value.trim(), status && status.value].filter(Boolean).join(" — ");
      },
    });
  });
})();

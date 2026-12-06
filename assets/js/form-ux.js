/* ==========================================================================
   Smart Desa — Village Information System
   form-ux.js · UX generik untuk halaman form STATIS (tambah/ubah sederhana).

   Konvensi:
     <form id="dataForm" data-entity="Kelahiran" data-title-html="Kelahiran">
     - Mode ubah dipicu ?id= → judul/breadcrumb/submit menyesuaikan.
     - Halaman pengaturan (selalu ubah): data-mode="edit" pada <form>.
     - Simpan memakai SD.formGuard (layout.js): popup error / konfirmasi.
     - Input NIK: beri class "js-nik" → divalidasi 16 digit saat submit.
     - Radio jenis kelamin wajib: name="jenis_kelamin" + elemen #sexError.
     - Scrollspy: .form-nav a[data-nav] ↔ section[id].
   Nilai untuk mode ubah diisi server (Laravel). File ini tidak mengambil data.
   ========================================================================== */
(function () {
  "use strict";
  const $  = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));

  document.addEventListener("DOMContentLoaded", () => {
    const form = $("#dataForm");
    if (!form) return;
    const entity = form.dataset.entity || "Data";
    const titleHtml = form.dataset.titleHtml || entity;

    /* 1. Mode Tambah / Ubah */
    const id = new URLSearchParams(location.search).get("id");
    if (id) {
      const t = $("#pageTitle"); if (t) t.innerHTML = `Ubah <span>${titleHtml}</span>`;
      const s = $("#pageSubtitle"); if (s) s.textContent = `Memperbarui data ${entity.toLowerCase()} #${id}.`;
      const c = $("#crumbMode"); if (c) c.textContent = "Ubah";
      const b = $("#submitText"); if (b) b.textContent = "Perbarui";
      document.title = `Smart Desa — Ubah ${entity}`;
    }

    /* 2. Scrollspy navigasi bagian */
    const navLinks = $$(".form-nav a[data-nav]");
    const sections = navLinks.map((a) => document.querySelector(a.getAttribute("href"))).filter(Boolean);
    if ("IntersectionObserver" in window && sections.length) {
      const spy = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            const href = "#" + entry.target.id;
            navLinks.forEach((a) => a.classList.toggle("active", a.getAttribute("href") === href));
          }
        });
      }, { rootMargin: "-45% 0px -50% 0px", threshold: 0 });
      sections.forEach((sec) => spy.observe(sec));
    }

    /* 3. Validasi sisi klien */
    const niks = $$(".js-nik", form);
    const sexError = $("#sexError");
    const statusMsg = $("#statusMsg");
    const hasSexRadio = $$('input[name="jenis_kelamin"]', form).length > 0;
    const validSex = () => $$('input[name="jenis_kelamin"]', form).some((r) => r.checked);

    niks.forEach((el) => el.addEventListener("input", () => el.setCustomValidity("")));

    /* Pratinjau file/logo generik: input[type=file].js-photo dengan data-preview="#targetImg" */
    $$('input[type="file"].js-photo', form).forEach((inp) => {
      inp.addEventListener("change", (e) => {
        const file = e.target.files && e.target.files[0];
        if (!file) return;
        if (file.size > 2 * 1024 * 1024) { window.SD.alert({ title: "File terlalu besar", message: "Ukuran file melebihi 2 MB." }); inp.value = ""; return; }
        const target = inp.dataset.preview && document.querySelector(inp.dataset.preview);
        if (target) target.src = URL.createObjectURL(file);
      });
    });

    // Popup simpan WAJIB (SD.formGuard): validasi → popup error / konfirmasi → kirim.
    window.SD.formGuard(form, {
      entity: "data " + entity.toLowerCase(),
      // Ubah bila ?id=, ada @method(PUT) (Laravel), atau form pengaturan data-mode="edit"
      isEdit: !!id || form.dataset.mode === "edit" || !!form.querySelector('input[name="_method"]'),
      beforeValidate() {
        niks.forEach((el) => el.setCustomValidity(/^\d{16}$/.test(el.value.trim()) ? "" : "NIK harus 16 digit angka"));
        if (sexError) sexError.classList.toggle("d-none", !hasSexRadio || validSex());
      },
      // Radio tanpa atribut required tidak tertangkap :invalid → laporkan manual
      extraCheck() {
        const tertangkap = $('input[name="jenis_kelamin"][required]', form);
        return hasSexRadio && !validSex() && !tertangkap ? ["Jenis Kelamin"] : [];
      },
      // Ringkasan di popup konfirmasi: nama (input name^="nama" wajib) — NIK pertama
      detail() {
        const nama = $('input[name^="nama"][required]', form);
        const nik = niks[0] || $("select.js-penduduk-select", form);
        const nikVal = nik && nik.value && nik.value.trim();
        return [nama && nama.value.trim(), nikVal].filter(Boolean).join(" — ");
      },
      // DEMO STATIS: form tidak dikirim. Di Laravel (be/public) opsi demo dihapus.
      demo() {
        if (statusMsg) statusMsg.innerHTML = '<i class="bi bi-check-circle-fill text-success"></i> Data tersimpan (demo, tidak dikirim ke server).';
      },
    });

    form.addEventListener("reset", () => {
      setTimeout(() => {
        form.classList.remove("was-validated");
        if (sexError) sexError.classList.add("d-none");
        if (statusMsg) statusMsg.innerHTML = '<i class="bi bi-info-circle"></i> Tanda <span class="text-danger fw-bold">*</span> wajib diisi.';
      }, 0);
    });
  });
})();

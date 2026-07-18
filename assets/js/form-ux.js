/* ==========================================================================
   Smart Desa — Village Information System
   form-ux.js · UX generik untuk halaman form STATIS (tambah/ubah sederhana).

   Konvensi:
     <form id="dataForm" data-entity="Kelahiran" data-title-html="Kelahiran">
     - Mode ubah dipicu ?id= → judul/breadcrumb/submit menyesuaikan.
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
        if (file.size > 2 * 1024 * 1024) { alert("Ukuran file melebihi 2 MB."); inp.value = ""; return; }
        const target = inp.dataset.preview && document.querySelector(inp.dataset.preview);
        if (target) target.src = URL.createObjectURL(file);
      });
    });

    form.addEventListener("submit", (e) => {
      niks.forEach((el) => el.setCustomValidity(/^\d{16}$/.test(el.value.trim()) ? "" : "invalid"));
      const sexOk = !hasSexRadio || validSex();
      if (sexError) sexError.classList.toggle("d-none", sexOk);

      if (!form.checkValidity() || !sexOk) {
        e.preventDefault();
        form.classList.add("was-validated");
        const firstInvalid = form.querySelector(":invalid") || (!sexOk ? $('input[name="jenis_kelamin"]', form) : null);
        if (firstInvalid) firstInvalid.scrollIntoView({ behavior: "smooth", block: "center" });
        return;
      }

      /* DEMO STATIS: cegah navigasi & tampilkan sukses.
         HAPUS blok ini di Laravel agar form POST natif ke controller. */
      e.preventDefault();
      if (statusMsg) statusMsg.innerHTML = '<i class="bi bi-check-circle-fill text-success"></i> Data valid — siap dikirim ke server (demo, tidak tersimpan).';
      form.classList.add("was-validated");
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

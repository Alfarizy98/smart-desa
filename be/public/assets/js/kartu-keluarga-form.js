/* ==========================================================================
   Smart Desa — Village Information System
   kartu-keluarga-form.js · UX untuk form Tambah / Ubah Kartu Keluarga.

   Form statis & siap Blade (nilai mode "Ubah" diisi server). File ini hanya
   menangani interaksi front-end: label mode, scrollspy, tabel anggota dinamis,
   dan validasi sisi klien.
   ========================================================================== */
(function () {
  "use strict";

  const $  = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));

  document.addEventListener("DOMContentLoaded", () => {

    /* ---- 1. Mode Tambah / Ubah dari ?id= ---- */
    const id = new URLSearchParams(location.search).get("id");
    if (id) {
      const t = $("#pageTitle"); if (t) t.innerHTML = 'Ubah <span>Kartu Keluarga</span>';
      const s = $("#pageSubtitle"); if (s) s.textContent = `Memperbarui data KK #${id}.`;
      const c = $("#crumbMode"); if (c) c.textContent = "Ubah";
      const b = $("#submitText"); if (b) b.textContent = "Perbarui KK";
      document.title = "Smart Desa — Ubah Kartu Keluarga";
    }

    /* ---- 2. Scrollspy navigasi bagian ---- */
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
      sections.forEach((s) => spy.observe(s));
    }

    /* ---- 3. Tabel anggota dinamis (tambah / hapus baris) ----
       Baris berasal dari <template>; kolom NIK memakai dropdown penduduk
       (Tom Select) yang di-init per baris lewat window.SDPendudukSelect. */
    const anggotaBody = $("#anggotaBody");
    const tpl = $("#anggotaRowTpl");
    const btnAdd = $("#btnAddAnggota");

    // Indeks eksplisit per baris: `anggota[][nik]` → `anggota[N][nik]` agar
    // nik & shdk PASANGAN di array PHP (tanpa ini keduanya masuk indeks berbeda).
    let anggotaIdx = 0;

    function addAnggotaRow() {
      if (!tpl || !anggotaBody) return null;
      const row = tpl.content.firstElementChild.cloneNode(true);
      const i = anggotaIdx++;
      row.querySelectorAll('[name^="anggota[]"]').forEach((el) => {
        el.name = el.name.replace("anggota[]", "anggota[" + i + "]");
      });
      anggotaBody.appendChild(row);
      const sel = row.querySelector("select.js-penduduk-select");
      if (sel && window.SDPendudukSelect) window.SDPendudukSelect.init(sel);
      // SHDK & JK → dropdown kustom (select.js). Baris awal di-init otomatis
      // oleh select.js saat load; baris tambahan perlu di-init manual.
      if (window.SDSelect) window.SDSelect.initAll(row);
      return row;
    }

    // Baris awal (di Laravel mode ubah: baris anggota existing dirender server-side)
    addAnggotaRow();

    btnAdd && btnAdd.addEventListener("click", () => {
      const row = addAnggotaRow();
      const nama = row && row.querySelector('input[name="anggota[][nama]"]');
      if (nama) nama.focus();
    });

    // Hapus baris (delegasi). Sisakan minimal satu baris.
    anggotaBody && anggotaBody.addEventListener("click", (e) => {
      const btn = e.target.closest("[data-remove-row]");
      if (!btn) return;
      const tr = btn.closest("tr");
      const rows = $$("#anggotaBody tr");
      if (rows.length <= 1) {
        // Kosongkan baris terakhir alih-alih menghapusnya (termasuk dropdown)
        tr.querySelectorAll("input").forEach((i) => (i.value = ""));
        const sel = tr.querySelector("select.js-penduduk-select");
        if (sel && sel.tomselect) sel.tomselect.clear();
        return;
      }
      tr.remove();
    });

    /* ---- 4. Validasi sisi klien ---- */
    const form = $("#kkForm");
    const noKK = $("#fmNoKK");
    const sexError = $("#sexError");
    const statusMsg = $("#statusMsg");

    const digits16 = (v) => /^\d{16}$/.test(v.trim());
    // BE: kepala dipilih dari data penduduk (jenis kelamin diturunkan server).
    // Bila radio jenis_kelamin_kepala tidak ada di form, anggap valid.
    const sexRadios = $$('input[name="jenis_kelamin_kepala"]');
    const validSex = () => sexRadios.length === 0 || sexRadios.some((r) => r.checked);

    // fmNikKepala kini <select> penduduk (required) → cukup checkValidity, tanpa cek digit.
    noKK && noKK.addEventListener("input", () => noKK.setCustomValidity(""));

    // Popup simpan WAJIB (SD.formGuard): validasi → popup error / konfirmasi → kirim.
    window.SD.formGuard(form, {
      entity: "kartu keluarga",
      isEdit: !!id || !!(form && form.querySelector('input[name="_method"]')),
      beforeValidate() {
        if (noKK) noKK.setCustomValidity(digits16(noKK.value) ? "" : "No. KK harus 16 digit angka");
        if (sexError) sexError.classList.toggle("d-none", validSex());
      },
      extraCheck() {
        const tertangkap = $('input[name="jenis_kelamin_kepala"][required]');
        return !validSex() && !tertangkap ? ["Jenis Kelamin Kepala Keluarga"] : [];
      },
      detail() {
        const kepala = $("#fmNikKepala");
        const ts = kepala && kepala.tomselect;
        const opt = ts && ts.getValue() ? ts.getItem(ts.getValue()) : null;
        const nama = opt ? opt.textContent.trim() : "";
        return [noKK && noKK.value.trim() ? "No. KK " + noKK.value.trim() : "", nama].filter(Boolean).join(" — ");
      },
    });

    form && form.addEventListener("reset", () => {
      setTimeout(() => {
        form.classList.remove("was-validated");
        if (sexError) sexError.classList.add("d-none");
        if (statusMsg) statusMsg.innerHTML = '<i class="bi bi-info-circle"></i> Tanda <span class="text-danger fw-bold">*</span> wajib diisi.';
      }, 0);
    });
  });
})();

/* ==========================================================================
   Smart Desa — Village Information System
   artikel-kategori.js · Halaman Kategori Artikel — versi Laravel.

     1. Slug otomatis dari nama (modal Tambah & Ubah; berhenti bila slug diubah manual)
     2. Modal Ubah diisi dari data-kategori tombol baris
     3. Modal Hapus: data-action + data-nama
     4. Simpan lewat SD.formGuard (popup error / konfirmasi)
     5. Validasi server gagal → modal asal dibuka lagi dengan isian terakhir (#modalLama)
   ========================================================================== */
(function () {
  "use strict";

  const $  = (s, c = document) => c.querySelector(s);

  const slugify = (s) => s.toLowerCase()
    .normalize("NFD").replace(/[\u0300-\u036f]/g, "")
    .replace(/[^a-z0-9\s-]/g, "").trim()
    .replace(/[\s-]+/g, "-").replace(/^-|-$/g, "");

  function wireSlug(p) {
    const nama = $(`#${p}Nama`);
    const slug = $(`#${p}Slug`);
    if (!nama || !slug) return { reset() {} };
    let manual = false;
    slug.addEventListener("input", () => { manual = slug.value !== ""; });
    nama.addEventListener("input", () => { if (!manual) slug.value = slugify(nama.value); });
    return { reset(m) { manual = !!m; } };
  }

  function isi(p, d) {
    $(`#${p}Nama`).value = d.nama || "";
    $(`#${p}Slug`).value = d.slug || "";
    $(`#${p}Warna`).value = /^#[0-9a-f]{6}$/i.test(d.warna || "") ? d.warna : "#198754";
    $(`#${p}Deskripsi`).value = d.deskripsi || "";
    const st = $(`#${p}St${d.status === "Nonaktif" ? "Nonaktif" : "Aktif"}`);
    if (st) st.checked = true;
  }

  document.addEventListener("DOMContentLoaded", () => {
    const slugAm = wireSlug("am");
    const slugEm = wireSlug("em");

    const editModal = $("#editKategoriModal");
    const bukaEdit = (d) => {
      isi("em", d);
      $("#editKategoriForm").action = d.action;
      $("#emModal").value = "edit:" + d.id;
      slugEm.reset(true);
    };
    editModal && editModal.addEventListener("show.bs.modal", (ev) => {
      const t = ev.relatedTarget;
      if (t && t.dataset.kategori) bukaEdit(JSON.parse(t.dataset.kategori));
    });

    const addModal = $("#addKategoriModal");
    addModal && addModal.addEventListener("hidden.bs.modal", () => {
      const f = $("#addKategoriForm");
      f.reset(); f.classList.remove("was-validated");
      slugAm.reset(false);
    });

    const del = $("#deleteKategoriModal");
    del && del.addEventListener("show.bs.modal", (ev) => {
      const t = ev.relatedTarget;
      if (!t) return;
      $("#deleteForm").action = t.dataset.action;
      $("#deleteNama").textContent = t.dataset.nama || "-";
    });

    const sebelumValidasi = (p) => () => {
      const s = $(`#${p}Slug`);
      s.value = slugify(s.value || $(`#${p}Nama`).value);
    };
    if (window.SD && window.SD.formGuard) {
      window.SD.formGuard($("#addKategoriForm"), {
        entity: "kategori", beforeValidate: sebelumValidasi("am"), detail: () => $("#amNama").value,
      });
      window.SD.formGuard($("#editKategoriForm"), {
        entity: "kategori", isEdit: true, beforeValidate: sebelumValidasi("em"), detail: () => $("#emNama").value,
      });
    }

    const lamaEl = $("#modalLama");
    const lama = lamaEl ? JSON.parse(lamaEl.textContent || "null") : null;
    if (!lama || !window.bootstrap) return;
    const input = lama.input || {};
    if (lama.modal === "tambah") {
      isi("am", input);
      slugAm.reset(true);
      bootstrap.Modal.getOrCreateInstance(addModal).show();
    } else if (String(lama.modal).startsWith("edit:")) {
      const id = String(lama.modal).slice(5);
      const btn = Array.from(document.querySelectorAll("[data-kategori]"))
        .find((b) => String(JSON.parse(b.dataset.kategori).id) === id);
      if (!btn) return;
      bukaEdit({ ...JSON.parse(btn.dataset.kategori), ...input });
      bootstrap.Modal.getOrCreateInstance(editModal).show();
    }
  });
})();

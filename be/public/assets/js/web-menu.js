/* ==========================================================================
   Smart Desa — Village Information System
   web-menu.js · Halaman Menu Navbar — versi Laravel.

     1. Field kondisional target (Halaman/Kategori/Tautan Luar) mengikuti Tipe Tautan
        (.cond-group.show) + `required` & `disabled` disinkronkan juga dengan Tom Select.
     2. Modal Ubah diisi dari data-menu tombol baris. Menu tetap (Beranda) → tipe dikunci.
        Induk ditentukan halaman (Menu Navbar = utama, Sub Menu X = submenu X) lewat input hidden.
     3. Modal Hapus: data-action + data-nama.
     4. Simpan lewat SD.formGuard; validasi server gagal → modal dibuka lagi (#modalLama).
   ========================================================================== */
(function () {
  "use strict";

  const $  = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));

  function setDisabled(field, disabled) {
    if (!field) return;
    field.disabled = disabled;
    if (field.tomselect) {
      if (disabled) field.tomselect.disable();
      else field.tomselect.enable();
    }
  }

  function setSelectValue(field, value) {
    if (!field) return;
    const str = value !== null && value !== undefined ? String(value) : "";
    field.value = str;
    if (field.tomselect) {
      field.tomselect.setValue(str, true);
    }
  }

  function wire(p) {
    const tipe = $(`#${p}Tipe`);
    const groups = {
      "Halaman Statis": [$(`#${p}GrpHalaman`), $(`#${p}Halaman`)],
      "Kategori Artikel": [$(`#${p}GrpKategori`), $(`#${p}Kategori`)],
      "Tautan Luar": [$(`#${p}GrpLuar`), $(`#${p}Url`)],
    };
    function sync() {
      const v = tipe ? tipe.value : "";
      $(`#${p}HintUmkm`)?.classList.toggle("d-none", v !== "UMKM");
      $(`#${p}HintPerpustakaan`)?.classList.toggle("d-none", v !== "Perpustakaan");
      $(`#${p}HintTanpa`)?.classList.toggle("d-none", v !== "Tanpa Tautan");
      Object.entries(groups).forEach(([key, [grp, field]]) => {
        const aktif = key === v;
        if (grp) grp.classList.toggle("show", aktif);
        if (field) {
          field.required = aktif;
          setDisabled(field, !aktif);
        }
      });
    }
    tipe && tipe.addEventListener("change", sync);
    sync();
    return sync;
  }

  function isi(p, d, sync) {
    $(`#${p}Judul`).value = d.judul || "";
    if (d.tipe_tautan) setSelectValue($(`#${p}Tipe`), d.tipe_tautan);
    if (d.halaman_id) setSelectValue($(`#${p}Halaman`), d.halaman_id);
    if (d.kategori_id) setSelectValue($(`#${p}Kategori`), d.kategori_id);
    $(`#${p}Url`).value = d.url_luar || "";
    $(`#${p}TabBaru`).checked = d.buka_tab_baru === undefined ? true : !!(d.buka_tab_baru && d.buka_tab_baru !== "0");
    $(`#${p}St${d.status === "Nonaktif" ? "Nonaktif" : "Aktif"}`).checked = true;
    sync();
  }

  document.addEventListener("DOMContentLoaded", () => {
    const syncAm = wire("am");
    const syncEm = wire("em");

    // Sinkronkan ulang setelah select.js (Tom Select) selesai inisialisasi
    setTimeout(() => { syncAm(); syncEm(); }, 0);

    const editModal = $("#editMenuModal");
    const bukaEdit = (d) => {
      isi("em", d, syncEm);
      $("#editMenuForm").action = d.action;
      $("#emModal").value = "edit:" + d.id;
      // Beranda (tetap): tipe dikunci
      const tetap = !!d.tetap;
      $("#emTipeWrap").classList.toggle("d-none", tetap);
      $("#emTetapInfo").classList.toggle("d-none", !tetap);
      if (tetap) {
        ["#emGrpHalaman", "#emGrpKategori", "#emGrpLuar"].forEach((s) => $(s)?.classList.remove("show"));
        ["#emHalaman", "#emKategori", "#emUrl"].forEach((s) => {
          const el = $(s);
          if (el) { el.required = false; setDisabled(el, true); }
        });
      }
    };
    editModal && editModal.addEventListener("show.bs.modal", (ev) => {
      const t = ev.relatedTarget;
      if (t && t.dataset.menu) bukaEdit(JSON.parse(t.dataset.menu));
    });

    const addModal = $("#addMenuModal");
    addModal && addModal.addEventListener("show.bs.modal", () => syncAm());
    addModal && addModal.addEventListener("hidden.bs.modal", () => {
      const f = $("#addMenuForm");
      f.reset();
      f.classList.remove("was-validated");
      setTimeout(() => syncAm(), 0);
    });

    const del = $("#deleteMenuModal");
    del && del.addEventListener("show.bs.modal", (ev) => {
      const t = ev.relatedTarget;
      if (!t) return;
      $("#deleteForm").action = t.dataset.action;
      $("#deleteNama").textContent = t.dataset.nama || "-";
    });

    if (window.SD && window.SD.formGuard) {
      window.SD.formGuard($("#addMenuForm"), { entity: "menu", detail: () => $("#amJudul").value });
      window.SD.formGuard($("#editMenuForm"), { entity: "menu", isEdit: true, detail: () => $("#emJudul").value });
    }

    const lamaEl = $("#modalLama");
    const lama = lamaEl ? JSON.parse(lamaEl.textContent || "null") : null;
    if (!lama || !window.bootstrap) return;
    const input = lama.input || {};
    if (lama.modal === "tambah") {
      isi("am", input, syncAm);
      bootstrap.Modal.getOrCreateInstance(addModal).show();
    } else if (String(lama.modal).startsWith("edit:")) {
      const id = String(lama.modal).slice(5);
      const btn = $$("[data-menu]").find((b) => String(JSON.parse(b.dataset.menu).id) === id);
      if (!btn) return;
      bukaEdit({ ...JSON.parse(btn.dataset.menu), ...input });
      bootstrap.Modal.getOrCreateInstance(editModal).show();
    }
  });
})();

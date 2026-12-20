/* ==========================================================================
   Smart Desa — Village Information System
   web-menu.js · Halaman Menu Navbar — versi Laravel.

     1. Field kondisional target (Halaman/Kategori/Tautan Luar) mengikuti Tipe Tautan
        (.cond-group.show) + `required` hanya pada field yang tampil.
     2. Modal Ubah diisi dari data-menu tombol baris. Menu tetap (Beranda) →
        tipe & induk dikunci. Menu yang punya submenu → tidak bisa dijadikan submenu.
     3. Modal Hapus: data-action + data-nama.
     4. Simpan lewat SD.formGuard; validasi server gagal → modal dibuka lagi (#modalLama).
   ========================================================================== */
(function () {
  "use strict";

  const $  = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));

  function wire(p) {
    const radios = $$('input[name="tipe_tautan"]', $(`#${p}TipeGroup`));
    const groups = {
      "Halaman Statis": [$(`#${p}GrpHalaman`), $(`#${p}Halaman`)],
      "Kategori Artikel": [$(`#${p}GrpKategori`), $(`#${p}Kategori`)],
      "Tautan Luar": [$(`#${p}GrpLuar`), $(`#${p}Url`)],
    };
    function sync() {
      const c = radios.find((r) => r.checked);
      const v = c ? c.value : "";
      Object.entries(groups).forEach(([key, [grp, field]]) => {
        const aktif = key === v;
        grp && grp.classList.toggle("show", aktif);
        if (field) { field.required = aktif; field.disabled = !aktif; }
      });
    }
    radios.forEach((r) => r.addEventListener("change", sync));
    sync();
    return sync;
  }

  function isi(p, d, sync) {
    $(`#${p}Judul`).value = d.judul || "";
    const tipe = $$(`#${p}TipeGroup input`).find((r) => r.value === d.tipe_tautan);
    if (tipe) tipe.checked = true;
    if (d.halaman_id) $(`#${p}Halaman`).value = String(d.halaman_id);
    if (d.kategori_id) $(`#${p}Kategori`).value = String(d.kategori_id);
    $(`#${p}Url`).value = d.url_luar || "";
    $(`#${p}TabBaru`).checked = d.buka_tab_baru === undefined ? true : !!(d.buka_tab_baru && d.buka_tab_baru !== "0");
    const induk = $(`#${p}Induk`);
    induk.value = d.induk_id ? String(d.induk_id) : "";
    // Menu tidak boleh jadi induk dirinya sendiri
    $$("option", induk).forEach((o) => { o.disabled = d.id && o.value === String(d.id); });
    $(`#${p}St${d.status === "Nonaktif" ? "Nonaktif" : "Aktif"}`).checked = true;
    sync();
  }

  document.addEventListener("DOMContentLoaded", () => {
    const syncAm = wire("am");
    const syncEm = wire("em");

    const editModal = $("#editMenuModal");
    const bukaEdit = (d) => {
      isi("em", d, syncEm);
      $("#editMenuForm").action = d.action;
      $("#emModal").value = "edit:" + d.id;
      // Beranda (tetap): tipe & induk dikunci
      const tetap = !!d.tetap;
      $("#emTipeWrap").classList.toggle("d-none", tetap);
      $("#emIndukWrap").classList.toggle("d-none", tetap || !!d.punya_anak);
      $("#emTetapInfo").classList.toggle("d-none", !tetap);
      if (tetap) ["#emGrpHalaman", "#emGrpKategori", "#emGrpLuar"].forEach((s) => $(s).classList.remove("show"));
    };
    editModal && editModal.addEventListener("show.bs.modal", (ev) => {
      const t = ev.relatedTarget;
      if (t && t.dataset.menu) bukaEdit(JSON.parse(t.dataset.menu));
    });

    const addModal = $("#addMenuModal");
    addModal && addModal.addEventListener("hidden.bs.modal", () => {
      const f = $("#addMenuForm");
      f.reset(); f.classList.remove("was-validated");
      syncAm();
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

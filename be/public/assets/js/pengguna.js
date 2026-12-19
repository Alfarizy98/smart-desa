/* ==========================================================================
   Smart Desa — pengguna.js · Daftar Pengguna (BE).
   Filter/urut/pagination = server. JS hanya UX:
   1. Modal Ubah diisi dari tombol [data-user] (JSON) + action form per baris.
   2. Modal Reset Kata Sandi & Hapus: data-action + data-nama.
   3. Semua simpan lewat SD.formGuard (popup error / konfirmasi) + cek
      konfirmasi kata sandi di klien.
   4. Bila validasi server gagal, modal terakhir dibuka lagi berisi input lama
      (#penggunaLama); pesan error tampil lewat popup #sdServerErrors layout.
   ========================================================================== */
(function () {
  "use strict";

  const $  = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));

  function cekKonfirmasi(pass, konf) {
    if (!pass || !konf) return;
    konf.setCustomValidity(pass.value === konf.value ? "" : "Konfirmasi tidak cocok.");
  }

  function setSelectValue(el, val) {
    if (!el) return;
    if (el.tomselect) {
      el.tomselect.setValue(String(val ?? ""), true);
    } else {
      el.value = String(val ?? "");
    }
  }

  function isiEdit(d) {
    const form = $("#editUserForm");
    if (!form) return;
    form.action = d.action;
    form.classList.remove("was-validated");
    $('[name="_modal"]', form).value = "edit:" + d.id;
    $("#emNama").value = d.nama ?? "";
    $("#emUsername").value = d.username ?? "";
    $("#emEmail").value = d.email ?? "";
    const hak = $("#emHak");
    setSelectValue(hak, d.hak_akses_id ?? "");
    // Peran nonaktif hanya tampil bila sedang dipakai pengguna ini.
    $$("option", hak).forEach((o) => { o.hidden = o.dataset.aktif === "0" && o.value !== String(d.hak_akses_id ?? ""); });
    $(d.status === "Nonaktif" ? "#emStNonaktif" : "#emStAktif").checked = true;
    // Akun sendiri: hak akses & status dikunci (server juga menolak).
    const kunci = !!d.sendiri;
    hak.classList.toggle("pe-none", kunci);
    hak.tabIndex = kunci ? -1 : 0;
    $$('[name="status"]', form).forEach((r) => { r.disabled = kunci && !r.checked; });
    $("#emSendiri").classList.toggle("d-none", !kunci);
  }

  function isiMatriksUser(table, izin, kunci) {
    $$('input[type="checkbox"]', table).forEach((cb) => {
      const modul = cb.name.slice(5, -3); // perm[xxx][]
      cb.checked = !!(izin[modul] || []).includes(cb.value);
      cb.disabled = kunci;
    });
  }

  function getHakMap() {
    const el = $("#hakAksesMap");
    return el ? JSON.parse(el.textContent || "{}") : {};
  }

  function sinkronModeAturHak(izinCustomAwal) {
    const form = $("#aturHakForm");
    if (!form) return;
    const map = getHakMap();
    const hakId = $("#ahHak").value;
    const grup = map[hakId] || { inti: false, izin: {} };
    const inti = !!grup.inti;
    const modeCustom = !inti && $("#ahModeCustom").checked;

    $("#ahIntiInfo").classList.toggle("d-none", !inti);
    $("#ahIntiInfo").classList.toggle("d-flex", inti);
    $("#ahModeCustom").disabled = inti;
    if (inti) {
      $("#ahModeGrup").checked = true;
    }

    const table = $("#aturHakPermTable");
    const btnAll = $(".js-check-all-user", form);
    if (btnAll) btnAll.disabled = !modeCustom;

    if (modeCustom) {
      isiMatriksUser(table, izinCustomAwal ?? grup.izin, false);
    } else {
      isiMatriksUser(table, grup.izin, true);
    }
  }

  function isiAturHak(d) {
    const form = $("#aturHakForm");
    if (!form) return;
    form.action = d.action;
    form.classList.remove("was-validated");
    $('[name="_modal"]', form).value = "akses:" + d.id;
    $("#ahNama").textContent = d.nama ?? "-";
    $("#ahUsername").textContent = d.username ? "@" + d.username : "";

    const hak = $("#ahHak");
    $$("option", hak).forEach((o) => { o.hidden = o.dataset.aktif === "0" && o.value !== String(d.hak_akses_id ?? ""); });
    setSelectValue(hak, d.hak_akses_id ?? "");

    $(d.mode_izin === "custom" ? "#ahModeCustom" : "#ahModeGrup").checked = true;
    sinkronModeAturHak(d.mode_izin === "custom" ? (d.izin || {}) : null);
  }

  document.addEventListener("DOMContentLoaded", () => {
    const editModal = $("#editUserModal");
    editModal && editModal.addEventListener("show.bs.modal", (ev) => {
      const t = ev.relatedTarget;
      if (t && t.dataset.user) isiEdit(JSON.parse(t.dataset.user));
    });

    const reset = $("#resetPassModal");
    reset && reset.addEventListener("show.bs.modal", (ev) => {
      const t = ev.relatedTarget;
      if (!t) return;
      const f = $("#resetPassForm");
      f.action = t.dataset.action;
      f.reset();
      f.classList.remove("was-validated");
      $("#rpNama").textContent = t.dataset.nama || "pengguna ini";
    });

    const del = $("#deleteUserModal");
    del && del.addEventListener("show.bs.modal", (ev) => {
      const t = ev.relatedTarget;
      if (!t) return;
      $("#deleteUserForm").action = t.dataset.action;
      $("#deleteNama").textContent = t.dataset.nama || "-";
    });

    const aturHakModal = $("#aturHakModal");
    if (aturHakModal) {
      aturHakModal.addEventListener("show.bs.modal", (ev) => {
        const t = ev.relatedTarget;
        if (t && t.dataset.akses) isiAturHak(JSON.parse(t.dataset.akses));
      });

      const ahHak = $("#ahHak");
      ahHak && ahHak.addEventListener("change", () => sinkronModeAturHak(null));
      $$('input[name="mode_izin"]', aturHakModal).forEach((r) => {
        r.addEventListener("change", () => sinkronModeAturHak(null));
      });

      const btnAll = $(".js-check-all-user", aturHakModal);
      btnAll && btnAll.addEventListener("click", () => {
        const boxes = $$('input[type="checkbox"]:not(:disabled)', $("#aturHakPermTable"));
        const semua = boxes.every((b) => b.checked);
        boxes.forEach((b) => { b.checked = !semua; });
      });

      const permTable = $("#aturHakPermTable");
      permTable && permTable.addEventListener("change", (e) => {
        const cb = e.target;
        if (!cb.matches('input[type="checkbox"]')) return;
        const baris = $$('input[type="checkbox"]', cb.closest("tr"));
        if (cb.value !== "lihat" && cb.checked) {
          const lihat = baris.find((b) => b.value === "lihat");
          if (lihat) lihat.checked = true;
        } else if (cb.value === "lihat" && !cb.checked) {
          baris.forEach((b) => { b.checked = false; });
        }
      });
    }

    if (window.SD && window.SD.formGuard) {
      window.SD.formGuard($("#addUserForm"), {
        entity: "pengguna",
        beforeValidate: () => cekKonfirmasi($("#amPass"), $("#amPassConfirm")),
        detail: () => $("#amNama").value + " (@" + $("#amUsername").value + ")",
      });
      window.SD.formGuard($("#editUserForm"), {
        entity: "pengguna", isEdit: true,
        detail: () => $("#emNama").value + " (@" + $("#emUsername").value + ")",
      });
      window.SD.formGuard($("#resetPassForm"), {
        entity: "kata sandi", isEdit: true,
        beforeValidate: () => cekKonfirmasi($("#rpPass"), $("#rpPassConfirm")),
        detail: () => $("#rpNama").textContent,
      });
      if ($("#aturHakForm")) {
        window.SD.formGuard($("#aturHakForm"), {
          entity: "hak akses pengguna", isEdit: true,
          detail: () => $("#ahNama").textContent + " (" + ($("#ahModeCustom").checked ? "Custom" : "Ikuti Grup") + ")",
        });
      }
    }

    // Buka lagi modal yang gagal divalidasi server.
    const lamaEl = $("#penggunaLama");
    const lama = lamaEl ? JSON.parse(lamaEl.textContent || "null") : null;
    if (!lama || !window.bootstrap) return;
    if (lama.modal === "tambah") {
      bootstrap.Modal.getOrCreateInstance($("#addUserModal")).show();
    } else if (String(lama.modal).startsWith("edit:")) {
      const id = String(lama.modal).slice(5);
      const btn = $$("[data-user]").find((b) => String(JSON.parse(b.dataset.user).id) === id);
      if (!btn) return;
      const d = JSON.parse(btn.dataset.user);
      const i = lama.input || {};
      isiEdit({
        ...d,
        nama: i.nama ?? d.nama, username: i.username ?? d.username, email: i.email ?? d.email,
        hak_akses_id: i.hak_akses_id ?? d.hak_akses_id, status: i.status ?? d.status,
      });
      bootstrap.Modal.getOrCreateInstance(editModal).show();
    } else if (String(lama.modal).startsWith("akses:") && aturHakModal) {
      const id = String(lama.modal).slice(6);
      const btn = $$("[data-akses]").find((b) => String(JSON.parse(b.dataset.akses).id) === id);
      if (!btn) return;
      const d = JSON.parse(btn.dataset.akses);
      const i = lama.input || {};
      isiAturHak({
        ...d,
        hak_akses_id: i.hak_akses_id ?? d.hak_akses_id,
        mode_izin: i.mode_izin ?? d.mode_izin,
        izin: i.perm ?? d.izin,
      });
      bootstrap.Modal.getOrCreateInstance(aturHakModal).show();
    }
  });
})();

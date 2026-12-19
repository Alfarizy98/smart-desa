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
    }
  });
})();

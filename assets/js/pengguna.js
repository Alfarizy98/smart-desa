/* ==========================================================================
   Smart Desa — Village Information System
   pengguna.js · UX-only untuk halaman Daftar Pengguna.

   Halaman statis (siap Blade). CRUD ditangani server (route pengguna.*).
   File ini hanya menangani validasi klien "konfirmasi kata sandi harus
   sama" pada modal Tambah Pengguna & Reset Kata Sandi, serta reset modal
   Tambah saat ditutup.
   ========================================================================== */
(function () {
  "use strict";

  const $ = (s, c = document) => c.querySelector(s);

  /** Pasangkan field password + konfirmasi agar saling memvalidasi. */
  function wirePasswordConfirm(passId, confirmId) {
    const pass = $(passId);
    const confirm = $(confirmId);
    if (!pass || !confirm) return;

    function sync() {
      confirm.setCustomValidity(confirm.value !== pass.value ? "invalid" : "");
    }
    pass.addEventListener("input", sync);
    confirm.addEventListener("input", sync);
  }

  document.addEventListener("DOMContentLoaded", () => {
    wirePasswordConfirm("#amPass", "#amPassConfirm");
    wirePasswordConfirm("#rpPass", "#rpPassConfirm");

    // Reset isian modal Tambah Pengguna saat ditutup
    const addModal = $("#addUserModal");
    addModal && addModal.addEventListener("hidden.bs.modal", () => {
      const form = addModal.querySelector("form");
      if (form) {
        form.reset();
        form.classList.remove("was-validated");
      }
    });

    // Reset isian modal Reset Kata Sandi saat ditutup
    const resetModal = $("#resetPassModal");
    resetModal && resetModal.addEventListener("hidden.bs.modal", () => {
      const form = resetModal.querySelector("form");
      if (form) {
        form.reset();
        form.classList.remove("was-validated");
      }
    });

    // Validasi standar Bootstrap sebelum submit (mencegah navigasi di demo statis)
    document.querySelectorAll("form").forEach((form) => {
      if (!form.closest("#addUserModal, #resetPassModal")) return;
      form.addEventListener("submit", (e) => {
        if (!form.checkValidity()) {
          e.preventDefault();
          e.stopPropagation();
          form.classList.add("was-validated");
          const firstInvalid = form.querySelector(":invalid");
          if (firstInvalid) firstInvalid.focus();
        }
      });
    });
  });
})();

/* ==========================================================================
   Smart Desa — Village Information System
   layout.js · Shared layout & utilities used by EVERY page
   --------------------------------------------------------------------------
   Exposes a small global namespace `window.SD` with reusable helpers so
   page-specific scripts (app.js, penduduk.js, …) stay DRY.

   SECTIONS
   1. Utilities (query, element builder, avatar, escape)
   2. Sidebar toggle (collapse desktop / drawer mobile)
   3. Current date
   4. Shared notifications data + renderer
   5. Dialog (SD.confirm / SD.alert — popup konfirmasi & error)
   6. Boot
   ========================================================================== */
(function () {
  "use strict";

  /* ========================================================================
     1. UTILITIES
     ======================================================================== */
  const $  = (sel, ctx = document) => ctx.querySelector(sel);
  const $$ = (sel, ctx = document) => Array.from(ctx.querySelectorAll(sel));

  /** Create an element with attributes + inner HTML. */
  function el(tag, attrs = {}, html = "") {
    const node = document.createElement(tag);
    Object.entries(attrs).forEach(([k, v]) => {
      if (k === "class") node.className = v;
      else if (k === "dataset") Object.assign(node.dataset, v);
      else node.setAttribute(k, v);
    });
    if (html) node.innerHTML = html;
    return node;
  }

  /** Inline SVG data-URI avatar — no external images needed. */
  function avatar(initials, from = "#198754", to = "#34b877") {
    const svg =
      `<svg xmlns='http://www.w3.org/2000/svg' width='80' height='80'>` +
      `<defs><linearGradient id='g' x1='0' y1='0' x2='1' y2='1'>` +
      `<stop offset='0' stop-color='${from}'/><stop offset='1' stop-color='${to}'/>` +
      `</linearGradient></defs>` +
      `<rect width='80' height='80' rx='18' fill='url(%23g)'/>` +
      `<text x='50%' y='54%' font-family='Arial' font-size='30' fill='white' ` +
      `text-anchor='middle' dominant-baseline='middle'>${initials}</text></svg>`;
    return "data:image/svg+xml;utf8," + svg.replace(/#/g, "%23");
  }

  const escapeHtml = (s) =>
    String(s).replace(/[&<>"']/g, (c) =>
      ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));

  /* ========================================================================
     2. SIDEBAR TOGGLE
     Desktop -> collapse/expand · Mobile -> slide-in drawer with backdrop
     ======================================================================== */
  function initSidebar() {
    const app       = $("#app");
    const toggleBtn = $("#sidebarToggle");
    const backdrop  = $("#sidebarBackdrop");
    if (!app || !toggleBtn) return;

    const isMobile = () => window.matchMedia("(max-width: 991.98px)").matches;
    const openMobile  = () => { app.classList.add("is-mobile-open"); backdrop && backdrop.classList.add("show"); };
    const closeMobile = () => { app.classList.remove("is-mobile-open"); backdrop && backdrop.classList.remove("show"); };

    toggleBtn.addEventListener("click", () => {
      if (isMobile()) {
        app.classList.contains("is-mobile-open") ? closeMobile() : openMobile();
      } else {
        app.classList.toggle("is-collapsed");
      }
    });

    backdrop && backdrop.addEventListener("click", closeMobile);

    document.addEventListener("keydown", (e) => {
      if (e.key === "Escape" && app.classList.contains("is-mobile-open")) closeMobile();
    });

    window.addEventListener("resize", () => { if (!isMobile()) closeMobile(); });

    // Auto-close drawer after tapping a real navigation link on mobile
    $$(".sidebar__link").forEach((link) => {
      if (link.hasAttribute("data-bs-toggle")) return; // skip collapse group toggles
      link.addEventListener("click", () => { if (isMobile()) closeMobile(); });
    });
  }

  /* ========================================================================
     3. CURRENT DATE (Indonesian locale)
     ======================================================================== */
  function renderDate() {
    const node = $("#currentDate");
    if (!node) return;
    node.textContent = new Date().toLocaleDateString("id-ID", {
      weekday: "long", day: "numeric", month: "long", year: "numeric",
    });
  }

  /* ========================================================================
     4. NOTIFICATIONS (shared across pages)
     ======================================================================== */
  const notifications = [
    { icon: "bi-person-plus-fill", tint: "tint-green", text: "Penduduk baru <b>Rina Wulandari</b> terdaftar", time: "5 menit lalu" },
    { icon: "bi-envelope-paper-fill", tint: "tint-amber", text: "Permohonan surat <b>#SK-1043</b> menunggu persetujuan", time: "40 menit lalu" },
    { icon: "bi-house-heart-fill", tint: "tint-blue", text: "Kartu Keluarga <b>3201••4521</b> diperbarui", time: "2 jam lalu" },
    { icon: "bi-exclamation-triangle-fill", tint: "tint-rose", text: "3 data kematian perlu verifikasi", time: "Kemarin" },
  ];

  function renderNotifications() {
    const list = $("#notifList");
    if (!list) return;
    notifications.forEach((n) => {
      const item = el("div", { class: "notif" });
      item.innerHTML =
        `<span class="notif__icon ${n.tint}"><i class="bi ${n.icon}"></i></span>` +
        `<div class="notif__body"><p>${n.text}</p><small>${escapeHtml(n.time)}</small></div>`;
      list.appendChild(item);
    });
  }

  /* ========================================================================
     5. DIALOG (popup konfirmasi & pesan) — gaya sama dgn modal hapus
     ------------------------------------------------------------------------
     SD.confirm({ title, message, detail, icon, tint, confirmText,
                  confirmClass, cancelText })          → Promise<boolean>
     SD.alert({ title, message, items, icon, tint, okText }) → Promise<void>
     `message`/`detail`/`items` = teks biasa (di-escape). Satu elemen modal
     dipakai ulang; dibuat saat pertama dipanggil. Butuh bootstrap.bundle.
     ======================================================================== */
  let dialogEl = null;
  let dialogModal = null;

  function ensureDialog() {
    if (dialogEl) return;
    dialogEl = el("div", {
      class: "modal fade sd-dialog", id: "sdDialog", tabindex: "-1",
      "aria-hidden": "true", "aria-labelledby": "sdDialogTitle",
    });
    dialogEl.innerHTML =
      `<div class="modal-dialog modal-dialog-centered"><div class="modal-content">` +
      `<div class="modal-body text-center p-4">` +
      `<div class="sd-dialog__icon stat-card__icon mx-auto mb-3"><i class="bi"></i></div>` +
      `<h5 class="mb-1" id="sdDialogTitle"></h5>` +
      `<p class="sd-dialog__msg text-muted-2 mb-0"></p>` +
      `<div class="sd-dialog__detail"></div>` +
      `<ul class="sd-dialog__list"></ul>` +
      `<div class="d-flex gap-2 justify-content-center mt-4">` +
      `<button type="button" class="btn btn-ghost px-4" data-sd-cancel>Batal</button>` +
      `<button type="button" class="btn px-4" data-sd-ok>OK</button>` +
      `</div></div></div></div>`;
    document.body.appendChild(dialogEl);
    dialogModal = new window.bootstrap.Modal(dialogEl);
  }

  function openDialog(opt, withCancel) {
    ensureDialog();
    const icon = $(".sd-dialog__icon", dialogEl);
    icon.className = `sd-dialog__icon stat-card__icon mx-auto mb-3 ${opt.tint}`;
    $("i", icon).className = `bi ${opt.icon}`;
    $("#sdDialogTitle", dialogEl).textContent = opt.title || "";
    const msg = $(".sd-dialog__msg", dialogEl);
    msg.textContent = opt.message || "";
    msg.hidden = !opt.message;
    const detail = $(".sd-dialog__detail", dialogEl);
    detail.textContent = opt.detail || "";
    detail.hidden = !opt.detail;
    const list = $(".sd-dialog__list", dialogEl);
    list.innerHTML = (opt.items || []).map((t) => `<li>${escapeHtml(t)}</li>`).join("");
    list.hidden = !(opt.items && opt.items.length);

    const ok = $("[data-sd-ok]", dialogEl);
    const cancel = $("[data-sd-cancel]", dialogEl);
    ok.className = `btn px-4 ${opt.confirmClass || "btn-primary"}`;
    ok.innerHTML = (opt.confirmIcon ? `<i class="bi ${opt.confirmIcon}"></i> ` : "") +
      escapeHtml(opt.confirmText || "OK");
    cancel.textContent = opt.cancelText || "Batal";
    cancel.hidden = !withCancel;

    return new Promise((resolve) => {
      let result = false;
      const onOk = () => { result = true; dialogModal.hide(); };
      const onHidden = () => {
        ok.removeEventListener("click", onOk);
        dialogEl.removeEventListener("hidden.bs.modal", onHidden);
        resolve(result);
      };
      ok.addEventListener("click", onOk);
      cancel.onclick = () => dialogModal.hide();
      dialogEl.addEventListener("hidden.bs.modal", onHidden);
      dialogModal.show();
      dialogEl.addEventListener("shown.bs.modal", () => ok.focus(), { once: true });
    });
  }

  function confirmDialog(opt = {}) {
    return openDialog({
      title: "Lanjutkan?", icon: "bi-question-lg", tint: "tint-green",
      confirmText: "Ya, lanjutkan", ...opt,
    }, true);
  }

  function alertDialog(opt = {}) {
    return openDialog({
      title: "Terjadi kesalahan", icon: "bi-exclamation-triangle", tint: "tint-rose",
      confirmText: "Mengerti", confirmClass: "btn-danger", ...opt,
    }, false).then(() => undefined);
  }

  /* ------------------------------------------------------------------------
     SD.formGuard(form, opt) — alur WAJIB setiap form simpan/ubah:
       submit → validasi klien → (gagal) popup error berisi daftar field
                               → (lolos) popup konfirmasi → kirim form.
     opt:
       entity        "penduduk" — dipakai di judul popup
       isEdit        true = mode ubah (judul "Simpan perubahan …")
       beforeValidate()  hook sebelum checkValidity (mis. setCustomValidity)
       extraCheck()  → array label field tidak valid di luar HTML5 (mis. radio)
       detail()      → teks ringkas data (mis. "Nama — NIK") di popup konfirmasi
       onSubmit(form) hook tepat sebelum form dikirim (mis. hapus draf lokal)
       confirm       false = lewati popup konfirmasi (form langkah antara yang
                     TIDAK menyimpan, mis. cetak surat langkah 2 → editor).
                     Popup error validasi tetap tampil.
       demo(form)    HANYA prototipe HTML statis: dipanggil setelah konfirmasi,
                     form TIDAK dikirim. Di Laravel jangan diisi → submit natif.
     ------------------------------------------------------------------------ */
  function fieldLabel(field, form) {
    // Radio/checkbox: label[for] = nama opsi ("Laki-laki") → pakai label grupnya
    const isChoice = field.type === "radio" || field.type === "checkbox";
    let label = !isChoice && field.id && form.querySelector(`label[for="${field.id}"]`);
    if (!label) {
      const box = field.closest(".col, [class*='col-'], .mb-3, .form-group");
      label = box && (box.querySelector(".form-label") || box.querySelector("label"));
      if (!label && isChoice) {
        const group = field.closest("[aria-label]");
        if (group) return group.getAttribute("aria-label");
      }
    }
    const text = label ? label.textContent : field.getAttribute("aria-label") || field.name || "Isian";
    return text.replace(/\*/g, "").replace(/\s+/g, " ").trim();
  }

  function formGuard(form, opt = {}) {
    if (!form) return;
    const entity = opt.entity || "data";
    form.addEventListener("submit", async (e) => {
      e.preventDefault();
      if (form.dataset.sdSubmitting) return;
      if (opt.beforeValidate) opt.beforeValidate();

      const extra = opt.extraCheck ? opt.extraCheck() || [] : [];
      const invalid = $$(":invalid", form).filter((f) => f.name && !f.disabled);
      if (invalid.length || extra.length) {
        form.classList.add("was-validated");
        const labels = [...new Set([...invalid.map((f) => fieldLabel(f, form)), ...extra])];
        await alertDialog({
          title: "Data belum lengkap",
          message: `Periksa kembali ${labels.length} isian berikut sebelum menyimpan:`,
          items: labels,
          confirmText: "Periksa isian",
        });
        const first = invalid[0];
        if (first) {
          const target = first.tomselect ? first.tomselect.wrapper : first;
          target.scrollIntoView({ behavior: "smooth", block: "center" });
          (first.tomselect ? first.tomselect : first).focus();
        }
        return;
      }

      // confirm:false → langkah antara yang belum menyimpan (mis. "Lanjut" ke editor)
      const yes = opt.confirm === false || await confirmDialog({
        title: opt.isEdit ? `Simpan perubahan ${entity}?` : `Simpan ${entity} baru?`,
        message: opt.isEdit
          ? "Perubahan akan menggantikan data sebelumnya."
          : "Pastikan data sudah sesuai dokumen sebelum disimpan.",
        detail: opt.detail ? opt.detail() : "",
        icon: "bi-floppy", tint: "tint-green",
        confirmText: "Ya, simpan", confirmIcon: "bi-check-lg", cancelText: "Periksa lagi",
      });
      if (!yes) return;

      if (opt.demo) { opt.demo(form); return; }

      // Kirim natif (lewati handler ini) + cegah dobel klik
      form.dataset.sdSubmitting = "1";
      $$('[type="submit"]', form).forEach((b) => {
        b.disabled = true;
        b.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Menyimpan…';
      });
      if (opt.onSubmit) opt.onSubmit(form);
      HTMLFormElement.prototype.submit.call(form);
    });
  }

  /** Error dari server (Laravel) → popup otomatis. Layout Blade merender
   *  <script type="application/json" id="sdServerErrors">{title, message, items}</script>. */
  function showServerErrors() {
    const node = $("#sdServerErrors");
    if (!node) return;
    try { alertDialog(JSON.parse(node.textContent)); } catch (_) { /* abaikan */ }
  }

  /* ========================================================================
     6. BOOT + expose namespace
     ======================================================================== */
  window.SD = {
    $, $$, el, avatar, escapeHtml,
    confirm: confirmDialog, alert: alertDialog, formGuard,
  };

  /** Tombol cetak generik: elemen dengan [data-print] → window.print(). */
  function initPrint() {
    $$("[data-print]").forEach((btn) =>
      btn.addEventListener("click", (e) => { e.preventDefault(); window.print(); }));
  }

  /** Pengganti atribut onchange/onsubmit (kebijakan CSP melarang skrip di atribut HTML):
   *  select[data-kirim-otomatis] → kirim form saat pilihan berubah;
   *  form[data-konfirmasi="Judul?"] → minta persetujuan dulu sebelum dikirim. */
  document.addEventListener("change", (e) => {
    if (e.target.matches?.("[data-kirim-otomatis]")) e.target.form?.submit();
  });
  document.addEventListener("submit", async (e) => {
    const f = e.target;
    if (!f.dataset?.konfirmasi) return;
    e.preventDefault();
    const ok = await confirmDialog({
      title: f.dataset.konfirmasi, detail: f.dataset.konfirmasiDetail || "",
      icon: "bi-trash", tint: "tint-rose", confirmText: "Ya, hapus", confirmClass: "btn-danger",
    });
    if (ok) f.submit();
  });

  document.addEventListener("DOMContentLoaded", () => {
    initSidebar();
    renderDate();
    renderNotifications();
    initPrint();
    showServerErrors();
  });
})();

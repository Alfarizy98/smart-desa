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
   5. Boot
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
     5. BOOT + expose namespace
     ======================================================================== */
  window.SD = { $, $$, el, avatar, escapeHtml };

  /** Tombol cetak generik: elemen dengan [data-print] → window.print(). */
  function initPrint() {
    $$("[data-print]").forEach((btn) =>
      btn.addEventListener("click", (e) => { e.preventDefault(); window.print(); }));
  }

  document.addEventListener("DOMContentLoaded", () => {
    initSidebar();
    renderDate();
    renderNotifications();
    initPrint();
  });
})();

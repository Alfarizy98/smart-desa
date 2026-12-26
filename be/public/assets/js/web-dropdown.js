/* ==========================================================================
   Smart Desa — web-dropdown.js · Dropdown isian form di web publik.
   Mengganti tampilan <select class="form-select"> dengan .ws-dropdown (web.css).
   <select> aslinya tetap ada: nilai terkirim, validasi, dan event "input"/"change"
   berjalan seperti biasa. Tanpa JavaScript, <select> bawaan yang tampil.
   Lewati satu <select> dengan atribut data-native.
   ========================================================================== */
(function () {
  "use strict";
  if (!window.bootstrap) return;

  document.querySelectorAll("select.form-select:not([multiple]):not([data-native])").forEach((select, nomor) => {
    const id = select.id || `wsDropdown${nomor}`;
    const kotak = document.createElement("div");
    kotak.className = "dropdown ws-dropdown ws-dropdown--isian";
    if (select.classList.contains("is-invalid")) kotak.classList.add("is-invalid"); // agar pesan .invalid-feedback tetap tampil
    kotak.style.maxWidth = select.style.maxWidth;
    select.style.maxWidth = "";

    const tombol = document.createElement("button");
    tombol.type = "button";
    tombol.className = "ws-dropdown__tombol";
    tombol.id = `${id}Tombol`;
    tombol.setAttribute("aria-haspopup", "menu");
    tombol.setAttribute("aria-expanded", "false");
    tombol.dataset.bsToggle = "dropdown";
    const label = document.createElement("span");
    label.className = "ws-dropdown__label";
    label.id = `${id}Nilai`;
    const panah = document.createElement("i");
    panah.className = "bi bi-chevron-down";
    panah.setAttribute("aria-hidden", "true");
    tombol.append(label, panah);

    const menu = document.createElement("div");
    menu.className = "dropdown-menu ws-dropdown__menu";
    menu.setAttribute("role", "menu");

    // Nama isian dibacakan bersama nilainya: "Kategori, Infrastruktur"
    const judul = select.labels[0];
    if (judul) {
      judul.id ||= `${id}Judul`;
      tombol.setAttribute("aria-labelledby", `${judul.id} ${label.id}`);
      menu.setAttribute("aria-labelledby", judul.id);
      judul.addEventListener("click", (e) => { e.preventDefault(); tombol.focus(); });
    } else {
      const nama = select.getAttribute("aria-label") || "";
      const sembunyi = document.createElement("span");
      sembunyi.className = "visually-hidden";
      sembunyi.textContent = `${nama}: `;
      tombol.prepend(sembunyi);
      menu.setAttribute("aria-label", nama);
    }

    Array.from(select.options).forEach((o) => {
      if (o.value === "" && select.required) return; // "Pilih …" hanya petunjuk, bukan pilihan
      const b = document.createElement("button");
      b.type = "button";
      b.className = "dropdown-item";
      b.setAttribute("role", "menuitemradio");
      b.disabled = o.disabled;
      b.dataset.nilai = o.value;
      const teks = document.createElement("span");
      teks.textContent = o.textContent.trim();
      const centang = document.createElement("i");
      centang.className = "bi bi-check2";
      centang.setAttribute("aria-hidden", "true");
      b.append(teks, centang);
      menu.append(b);
    });
    const butir = Array.from(menu.children);

    const sinkron = () => {
      const o = select.selectedOptions[0];
      label.textContent = o ? o.textContent.trim() : "";
      label.classList.toggle("is-petunjuk", !!o && o.value === "" && /^(Pilih|[—-])/.test(label.textContent));
      butir.forEach((b) => b.setAttribute("aria-checked", String(b.dataset.nilai === select.value)));
      tombol.disabled = select.disabled;
    };

    select.before(kotak);
    kotak.append(select, tombol, menu);
    select.classList.add("ws-dropdown__asli");
    select.tabIndex = -1;
    select.setAttribute("aria-hidden", "true");
    // position: fixed → menu tidak terpotong kartu ber-overflow
    const dropdown = new bootstrap.Dropdown(tombol, { popperConfig: (c) => ({ ...c, strategy: "fixed" }) });

    menu.addEventListener("click", (e) => {
      const b = e.target.closest("[data-nilai]");
      if (!b) return;
      tombol.focus();
      if (b.dataset.nilai === select.value) return;
      select.value = b.dataset.nilai;
      select.dispatchEvent(new Event("input", { bubbles: true }));
      select.dispatchEvent(new Event("change", { bubbles: true }));
    });
    select.addEventListener("change", sinkron);
    window.addEventListener("pageshow", sinkron); // nilai dipulihkan peramban
    select.form?.addEventListener("reset", () => setTimeout(sinkron, 0));

    tombol.addEventListener("show.bs.dropdown", () => { menu.style.minWidth = `${tombol.offsetWidth}px`; });
    tombol.addEventListener("shown.bs.dropdown", () => setTimeout(() => {
      (menu.querySelector('[aria-checked="true"]') || butir.find((b) => !b.disabled))?.focus();
    }, 0));

    // Ketik huruf → lompat ke pilihan yang diawali ketikan itu
    let ketikan = "", jeda;
    menu.addEventListener("keydown", (e) => {
      if (e.key.length !== 1 || e.ctrlKey || e.altKey || e.metaKey || (e.key === " " && !ketikan)) return;
      if (e.key === " ") e.preventDefault();
      clearTimeout(jeda);
      jeda = setTimeout(() => { ketikan = ""; }, 700);
      ketikan += e.key.toLowerCase();
      butir.find((b) => !b.disabled && b.textContent.toLowerCase().startsWith(ketikan))?.focus();
    });

    // Validasi peramban memfokuskan <select> asli; tombol keyboard di sana diteruskan ke dropdown
    select.addEventListener("keydown", (e) => {
      if (e.key === "Tab" || e.key === "Shift") return;
      e.preventDefault();
      tombol.focus();
      if (["ArrowDown", "ArrowUp", "Enter", " "].includes(e.key)) dropdown.show();
    });
    sinkron();
  });
})();

/* ==========================================================================
   Smart Desa — Village Information System
   app.js · Dashboard (Beranda) page logic only.
   Shared helpers (sidebar, date, notifications, utils) live in layout.js
   and are consumed here via the global `SD` namespace.
   --------------------------------------------------------------------------
   SECTIONS
   1.  Dummy data
   2.  Animated stat counters
   3.  Recent Citizens table renderer
   4.  Education bar chart renderer
   5.  Occupation meters renderer
   6.  Activity timeline renderer
   7.  Upcoming tasks renderer
   8.  Add Citizen form validation
   9.  Boot
   ========================================================================== */
(function () {
  "use strict";

  const { $, $$, el, avatar, escapeHtml } = window.SD;

  /* ========================================================================
     1. DUMMY DATA
     ======================================================================== */
  const citizens = [
    { name: "Siti Aminah",   initials: "SA", nik: "3201014503920001", kk: "3201010045210001", hamlet: "Dusun Melati",  status: "active",   role: "Perempuan · 33 thn" },
    { name: "Budi Santoso",  initials: "BS", nik: "3201012208880002", kk: "3201010045210002", hamlet: "Dusun Kenanga", status: "active",   role: "Laki-laki · 37 thn" },
    { name: "Dewi Lestari",  initials: "DL", nik: "3201015512950003", kk: "3201010045210003", hamlet: "Dusun Mawar",   status: "pending",  role: "Perempuan · 30 thn" },
    { name: "Agus Pratama",  initials: "AP", nik: "3201010101800004", kk: "3201010045210004", hamlet: "Dusun Cempaka", status: "moved",    role: "Laki-laki · 45 thn" },
    { name: "Nur Halimah",   initials: "NH", nik: "3201016003010005", kk: "3201010045210005", hamlet: "Dusun Melati",  status: "active",   role: "Perempuan · 24 thn" },
    { name: "Rahmat Hidayat",initials: "RH", nik: "3201011712760006", kk: "3201010045210006", hamlet: "Dusun Mawar",   status: "inactive", role: "Laki-laki · 49 thn" },
  ];

  const statusLabel = { active: "Aktif", inactive: "Nonaktif", pending: "Menunggu", moved: "Pindah" };

  const education = [
    { label: "SD",       value: 3200 },
    { label: "SMP",      value: 2650 },
    { label: "SMA",      value: 3900 },
    { label: "Diploma",  value: 1100 },
    { label: "Sarjana",  value: 1350 },
    { label: "Magister", value: 280  },
  ];

  const occupation = [
    { label: "Petani",         value: 34, color: "var(--sd-primary)" },
    { label: "Wiraswasta",     value: 22, color: "var(--sd-accent-blue)" },
    { label: "PNS",            value: 16, color: "var(--sd-accent-amber)" },
    { label: "Karyawan Swasta",value: 18, color: "var(--sd-accent-purple)" },
    { label: "Pelajar",        value: 10, color: "var(--sd-accent-cyan)" },
  ];

  const activities = [
    { icon: "bi-person-plus", bg: "var(--sd-primary)",       title: "Penduduk baru terdaftar", desc: "Rina Wulandari ditambahkan ke Dusun Melati", meta: "Hari ini · 09:24" },
    { icon: "bi-envelope-paper", bg: "var(--sd-accent-amber)", title: "Surat dibuat",           desc: "Surat Keterangan Domisili #SK-1043", meta: "Hari ini · 08:10" },
    { icon: "bi-house-heart", bg: "var(--sd-accent-blue)",    title: "Kartu Keluarga diperbarui", desc: "KK 3201••4521 — anggota ditambahkan", meta: "Kemarin · 16:45" },
    { icon: "bi-pencil-square", bg: "var(--sd-accent-purple)",title: "Data diperbaiki",         desc: "Budi Santoso — alamat diperbarui", meta: "Kemarin · 11:02" },
    { icon: "bi-check2-circle", bg: "var(--sd-primary)",      title: "Laporan disetujui",       desc: "Laporan penduduk bulanan — Juni", meta: "12 Jul · 14:30" },
  ];

  const tasks = [
    { title: "Verifikasi 3 data kematian", meta: "Tenggat hari ini", done: false },
    { title: "Setujui surat #SK-1043", meta: "Tenggat hari ini", done: false },
    { title: "Siapkan agenda Musyawarah Desa", meta: "Tenggat 18 Jul", done: false },
    { title: "Backup basis data penduduk", meta: "Selesai", done: true },
  ];

  /* ========================================================================
     2. ANIMATED STAT COUNTERS
     ======================================================================== */
  function animateCounters() {
    const reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    $$("[data-count]").forEach((node) => {
      const target = parseInt(node.dataset.count, 10) || 0;
      if (reduce) { node.textContent = target.toLocaleString("id-ID"); return; }

      const duration = 1200;
      const start = performance.now();
      function tick(now) {
        const p = Math.min((now - start) / duration, 1);
        const eased = 1 - Math.pow(1 - p, 3); // easeOutCubic
        node.textContent = Math.round(target * eased).toLocaleString("id-ID");
        if (p < 1) requestAnimationFrame(tick);
      }
      requestAnimationFrame(tick);
    });
  }

  /* ========================================================================
     3. RECENT CITIZENS TABLE
     ======================================================================== */
  function renderCitizens() {
    const body = $("#citizensTable");
    if (!body) return;
    citizens.forEach((c) => {
      const tr = el("tr");
      tr.innerHTML =
        `<td>
           <div class="person">
             <img class="person__avatar" src="${avatar(c.initials)}" alt="Foto ${escapeHtml(c.name)}" />
             <div>
               <div class="person__name">${escapeHtml(c.name)}</div>
               <div class="person__sub">${escapeHtml(c.role)}</div>
             </div>
           </div>
         </td>
         <td class="mono">${escapeHtml(c.nik)}</td>
         <td class="mono">${escapeHtml(c.kk)}</td>
         <td>${escapeHtml(c.hamlet)}</td>
         <td><span class="badge-soft is-${c.status}">${statusLabel[c.status]}</span></td>
         <td class="text-end">
           <div class="dropdown">
             <button class="btn btn-icon btn-ghost border-0" type="button" data-bs-toggle="dropdown" aria-label="Aksi baris">
               <i class="bi bi-three-dots-vertical"></i>
             </button>
             <ul class="dropdown-menu dropdown-menu-end">
               <li><a class="dropdown-item" href="#"><i class="bi bi-eye"></i> Lihat</a></li>
               <li><a class="dropdown-item" href="#"><i class="bi bi-pencil"></i> Ubah</a></li>
               <li><a class="dropdown-item text-danger" href="#"><i class="bi bi-trash"></i> Hapus</a></li>
             </ul>
           </div>
         </td>`;
      body.appendChild(tr);
    });
  }

  /* ========================================================================
     4. EDUCATION BAR CHART (CSS-only bars)
     ======================================================================== */
  function renderEducationChart() {
    const wrap = $("#educationChart");
    if (!wrap) return;
    const max = Math.max(...education.map((d) => d.value));
    education.forEach((d) => {
      const pct = Math.round((d.value / max) * 100);
      const col = el("div", { class: "bar-chart__col" });
      col.innerHTML =
        `<div class="bar-chart__bar" style="height:0" title="${d.label}: ${d.value.toLocaleString("id-ID")}"></div>` +
        `<div class="bar-chart__label">${escapeHtml(d.label)}</div>`;
      wrap.appendChild(col);
      requestAnimationFrame(() => {
        col.querySelector(".bar-chart__bar").style.height = pct + "%";
      });
    });
  }

  /* ========================================================================
     5. OCCUPATION METERS
     ======================================================================== */
  function renderOccupation() {
    const wrap = $("#occupationChart");
    if (!wrap) return;
    occupation.forEach((d) => {
      const meter = el("div", { class: "meter" });
      meter.innerHTML =
        `<div class="meter__head"><span>${escapeHtml(d.label)}</span><span>${d.value}%</span></div>` +
        `<div class="meter__track"><div class="meter__fill" style="width:0; background:${d.color}"></div></div>`;
      wrap.appendChild(meter);
      requestAnimationFrame(() => {
        meter.querySelector(".meter__fill").style.width = d.value + "%";
      });
    });
  }

  /* ========================================================================
     6. ACTIVITY TIMELINE
     ======================================================================== */
  function renderTimeline() {
    const list = $("#activityTimeline");
    if (!list) return;
    activities.forEach((a) => {
      const li = el("li", { class: "timeline__item" });
      li.innerHTML =
        `<span class="timeline__dot" style="background:${a.bg}"><i class="bi ${a.icon}"></i></span>` +
        `<p class="timeline__title">${escapeHtml(a.title)}</p>` +
        `<p class="timeline__desc">${escapeHtml(a.desc)}</p>` +
        `<p class="timeline__meta">${escapeHtml(a.meta)}</p>`;
      list.appendChild(li);
    });
  }

  /* ========================================================================
     7. UPCOMING TASKS
     ======================================================================== */
  function renderTasks() {
    const wrap = $("#taskList");
    if (!wrap) return;
    tasks.forEach((t, i) => {
      const id = "task-" + i;
      const row = el("div", { class: "task" });
      row.innerHTML =
        `<input class="form-check-input" type="checkbox" id="${id}" ${t.done ? "checked" : ""} />` +
        `<label class="flex-grow-1" for="${id}">
           <span class="task__title ${t.done ? "done" : ""}">${escapeHtml(t.title)}</span>
           <span class="d-block task__meta">${escapeHtml(t.meta)}</span>
         </label>`;
      const cb = row.querySelector("input");
      cb.addEventListener("change", () => {
        row.querySelector(".task__title").classList.toggle("done", cb.checked);
      });
      wrap.appendChild(row);
    });
  }

  /* ========================================================================
     8. ADD CITIZEN FORM VALIDATION (vanilla)
     ======================================================================== */
  function initForm() {
    const form  = $("#addCitizenForm");
    const alert = $("#formAlert");
    if (!form) return;

    form.addEventListener("submit", (e) => {
      e.preventDefault();
      e.stopPropagation();

      const nik = $("#cNik");
      const nikValid = /^\d{16}$/.test(nik.value.trim());
      nik.setCustomValidity(nikValid ? "" : "invalid");

      if (!form.checkValidity()) {
        form.classList.add("was-validated");
        return;
      }

      alert.classList.remove("d-none");
      alert.classList.add("d-flex");
      form.reset();
      form.classList.remove("was-validated");

      setTimeout(() => {
        alert.classList.add("d-none");
        alert.classList.remove("d-flex");
        const modalEl = $("#addCitizenModal");
        const modal = bootstrap.Modal.getInstance(modalEl);
        if (modal) modal.hide();
      }, 1600);
    });

    $("#cNik").addEventListener("input", (e) => e.target.setCustomValidity(""));
  }

  /* ========================================================================
     9. BOOT
     ======================================================================== */
  document.addEventListener("DOMContentLoaded", () => {
    renderCitizens();
    renderEducationChart();
    renderOccupation();
    renderTimeline();
    renderTasks();
    initForm();
    animateCounters();
  });
})();

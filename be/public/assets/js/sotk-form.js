/* ==========================================================================
   Smart Desa — Form SOTK (Info Desa → SOTK). Hanya UX:
   - saklar "Lowong" → nama tidak wajib + kartu diredupkan;
   - pilih Perangkat Desa → isi nama & NIPD (dan pratinjau foto);
   - kotak otomatis (dari Perangkat Desa) tidak punya saklar Lowong; namanya hanya-baca;
   - pratinjau bagan ikut berubah saat mengetik (belum tersimpan);
   - tab Pratinjau tampil → garis bagan digambar ulang.
   Simpan + popup konfirmasi/error: form-ux.js (SD.formGuard).
   ========================================================================== */
(function () {
  "use strict";

  document.addEventListener("DOMContentLoaded", () => {
    const form = document.getElementById("dataForm");
    if (!form) return;
    const gambar = () => window.SotkBagan && window.SotkBagan.gambar();

    function sinkron(slotEl) {
      const kode = slotEl.dataset.slotForm;
      const nilai = (f) => {
        const el = slotEl.querySelector(`[data-f="${f}"]`);
        return el ? el.value.trim() : "";
      };
      const saklar = slotEl.querySelector(".js-lowong"); // tidak ada pada kotak otomatis
      const lowong = !!saklar && saklar.checked;
      const kosong = lowong || nilai("nama") === "";
      const jabatan = nilai("jabatan");
      const nama = kosong ? "(LOWONG)" : nilai("nama").toUpperCase();
      const foto = slotEl.querySelector(".sotk-slot__foto img");

      slotEl.classList.toggle("is-lowong", lowong);
      if (saklar) {
        const nm = slotEl.querySelector('[data-f="nama"]');
        nm.required = !lowong;
        if (lowong) nm.setCustomValidity("");
        // Ditautkan → nama & NIPD mengikuti Perangkat Desa
        const tertaut = !!slotEl.querySelector(".js-perangkat").value;
        nm.readOnly = tertaut;
        slotEl.querySelector('[data-f="nipd"]').readOnly = tertaut;
      }
      const judul = slotEl.querySelector("[data-judul]");
      if (judul) judul.textContent = jabatan || "(tanpa jabatan)";

      document.querySelectorAll(`#sotk .org-card[data-slot="${kode}"]`).forEach((kartu) => {
        kartu.classList.toggle("is-lowong", kosong);
        if (kartu.hasAttribute("data-sembunyi-lowong")) kartu.hidden = kosong; // staf lowong tidak tampil
        kartu.querySelector('[data-f="jabatan"]').textContent = jabatan;
        kartu.querySelector('[data-f="nama"]').textContent = nama;
        const nipd = kartu.querySelector('[data-f="nipd"]');
        nipd.textContent = "NIPD. " + nilai("nipd");
        nipd.hidden = kosong || !nilai("nipd");
        const hp = kartu.querySelector('[data-f="hp"]');
        hp.querySelector("span").textContent = nilai("hp");
        hp.hidden = kosong || !nilai("hp");
        if (foto) kartu.querySelector(".org-card__foto").src = foto.src;
        // Data modal detail ikut pratinjau
        try {
          const d = JSON.parse(kartu.dataset.detail);
          const digit = nilai("hp").replace(/\D/g, "");
          Object.assign(d, {
            jabatan: jabatan.toUpperCase(), nama,
            nipd: kosong ? null : nilai("nipd") || null,
            hp: kosong ? null : nilai("hp") || null,
            wa: kosong || !digit ? null : digit.replace(/^0/, "62").replace(/^8/, "628"),
            foto: foto ? foto.src : d.foto,
          });
          kartu.dataset.detail = JSON.stringify(d);
        } catch (e) { /* abaikan */ }
      });
    }

    const semuaSlot = Array.from(form.querySelectorAll("[data-slot-form]"));
    semuaSlot.forEach((slotEl) => {
      slotEl.addEventListener("input", () => { sinkron(slotEl); gambar(); });
      slotEl.addEventListener("change", (e) => {
        // Pilih perangkat → isi nama & NIPD (+ foto bila belum ada unggahan baru)
        if (e.target.classList.contains("js-perangkat")) {
          const opt = e.target.selectedOptions[0];
          if (opt && opt.value) {
            slotEl.querySelector('[data-f="nama"]').value = opt.dataset.nama || "";
            slotEl.querySelector('[data-f="nipd"]').value = opt.dataset.nipd || "";
            slotEl.querySelector(".js-lowong").checked = false;
            const img = slotEl.querySelector(".sotk-slot__foto img");
            const file = slotEl.querySelector('input[type="file"]');
            if (img && opt.dataset.foto && !(file && file.files.length)) img.src = opt.dataset.foto;
          }
        }
        // Pratinjau foto: form-ux.js mengganti src lebih dulu → tunggu satu tick
        setTimeout(() => { sinkron(slotEl); gambar(); }, 0);
      });
    });

    form.addEventListener("reset", () => setTimeout(() => {
      semuaSlot.forEach((slotEl) => {
        const img = slotEl.querySelector(".sotk-slot__foto img");
        if (img && img.dataset.asli) img.src = img.dataset.asli;
        sinkron(slotEl);
      });
      gambar();
    }, 0));

    const tab = document.getElementById("tab-bagan");
    if (tab) tab.addEventListener("shown.bs.tab", gambar);
  });
})();

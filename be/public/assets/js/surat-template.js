/* ==========================================================================
   Smart Desa — Village Information System
   surat-template.js · Editor template jenis surat (Pengaturan Surat).

   1. TinyMCE (self-host CDN, license_key 'gpl') + menu "Kode Isian" bertingkat
      per kelompok (Desa / Surat / Pemohon). Daftar kode dari
      <script type="application/json" id="kodeIsianData">[{kode,keterangan,kelompok}]</script>
      (Laravel: App\Support\KodeIsian::untukEditor()).
   2. Panel samping: daftar kode (klik = sisipkan) + "Kode di Template" — kode
      yang dipakai; kuning = di luar daftar sistem (nanti: kode kustom).
   3. Pratinjau (.js-pratinjau) → modal #pratinjauModal:
      - Laravel: form[data-pratinjau-url] → POST isi editor + NIK pemohon contoh
        (#pratinjauNik) → JSON {html} hasil App\Support\SuratMerge.
      - Prototipe statis (tanpa URL): isi editor apa adanya.
      Tombol Cetak (.js-print-surat) di modal → tutup modal → salin hasil
      pratinjau ke .print-sheet → window.print() (modal ditutup dulu agar
      lembar tidak tercetak dua kali).
   4. Simpan WAJIB lewat SD.formGuard (popup error / konfirmasi). TinyMCE
      disalin ke <textarea> via triggerSave() SEBELUM validasi — submit natif
      dari formGuard tidak memicu event submit yang biasa dipakai TinyMCE.
   Textarea ber-[data-readonly] (template Sistem) → editor hanya-baca.
   ========================================================================== */
(function () {
  "use strict";

  const $ = (s, c = document) => c.querySelector(s);
  const RE_KODE = /\[([a-z0-9_.]+)\]/gi;

  document.addEventListener("DOMContentLoaded", () => {
    const textarea = $("#templateEditor");
    const form = $("#templateForm");
    if (!textarea) return;

    let daftar = [];
    try { daftar = JSON.parse(($("#kodeIsianData") || {}).textContent || "[]"); } catch (_) { daftar = []; }
    const dikenal = new Set(daftar.map((k) => k.kode.toLowerCase()));
    const kelompok = [...new Set(daftar.map((k) => k.kelompok))];
    const readonly = textarea.hasAttribute("data-readonly");
    const editor = () => window.tinymce && window.tinymce.get("templateEditor");

    /* -- 2. Kode yang dipakai template -- */
    function renderTerpakai() {
      const box = $("#kodeTerpakai");
      const ed = editor();
      if (!box || !ed) return;
      const html = ed.getContent();
      const kode = [...new Set([...html.matchAll(RE_KODE)].map((m) => m[1].toLowerCase()))];
      if (!kode.length) { box.textContent = "Belum ada kode isian."; return; }
      box.innerHTML = kode
        .map((k) => `<span class="badge-soft ${dikenal.has(k) ? "is-active" : "is-pending"} mono">[${window.SD.escapeHtml(k)}]</span>`)
        .join("");
    }

    function sisipkan(kode) {
      const ed = editor();
      if (!ed || readonly) return;
      ed.insertContent(`[${kode}]`);
      ed.focus();
    }

    /* Panel daftar kode (klik = sisipkan) */
    const panel = $("#kodeDaftar");
    if (panel) {
      panel.innerHTML = kelompok.map((g) => `
        <div class="small fw-semibold text-muted-2 px-2 pt-2">${window.SD.escapeHtml(g)}</div>
        ${daftar.filter((k) => k.kelompok === g).map((k) => `
          <button type="button" class="btn btn-ghost btn-sm w-100 text-start d-flex flex-column align-items-start py-1"
                  data-kode="${window.SD.escapeHtml(k.kode)}" ${readonly ? "disabled" : ""}>
            <span class="mono">[${window.SD.escapeHtml(k.kode)}]</span>
            <span class="text-muted-2" style="font-size:.75rem">${window.SD.escapeHtml(k.keterangan)}</span>
          </button>`).join("")}`).join("");
      panel.addEventListener("click", (e) => {
        const b = e.target.closest("[data-kode]");
        if (b) sisipkan(b.dataset.kode);
      });
    }

    /* -- 1. Editor -- */
    if (typeof window.tinymce !== "undefined") {
      window.tinymce.init({
        selector: "#templateEditor",
        height: 680,
        menubar: "file edit view insert format tools table",
        plugins: "advlist lists table code image link autolink pagebreak",
        toolbar:
          "undo redo | blocks fontfamily fontsize | bold italic underline | " +
          "alignleft aligncenter alignright alignjustify | bullist numlist | " +
          "table pagebreak | kodeisian | code",
        toolbar_mode: "wrap",
        promotion: false,
        license_key: "gpl",
        readonly: readonly,
        content_style:
          "body { font-family: Arial, sans-serif; font-size: 12pt; line-height: 1.6; " +
          "max-width: 720px; margin: 0 auto; padding: 24px; background: #fff; }",
        setup(ed) {
          ed.ui.registry.addMenuButton("kodeisian", {
            text: "Kode Isian",
            fetch(cb) {
              cb(kelompok.map((g) => ({
                type: "nestedmenuitem",
                text: g,
                getSubmenuItems: () => daftar.filter((k) => k.kelompok === g).map((k) => ({
                  type: "menuitem",
                  text: `[${k.kode}] — ${k.keterangan}`,
                  onAction: () => ed.insertContent(`[${k.kode}]`),
                })),
              })));
            },
          });
          ed.on("init change keyup SetContent", renderTerpakai);
        },
      });
    }

    /* -- 3. Pratinjau -- */
    const modalEl = $("#pratinjauModal");
    const isiPratinjau = $("#pratinjauIsi");
    let hasilPratinjau = null; // HTML hasil merge terakhir (untuk dicetak)

    function syncPrintSheet() {
      const sheet = $("#printSheet");
      const ed = editor();
      if (sheet && ed) sheet.innerHTML = hasilPratinjau !== null ? hasilPratinjau : ed.getContent();
    }
    window.addEventListener("beforeprint", syncPrintSheet);

    async function ambilPratinjau() {
      const ed = editor();
      const html = ed ? ed.getContent() : textarea.value;
      const url = form && form.dataset.pratinjauUrl;
      if (!url) return html; // prototipe statis
      const data = new FormData();
      data.append("_token", ($('input[name="_token"]', form) || {}).value || "");
      data.append("template_html", html);
      const nik = $("#pratinjauNik");
      if (nik && nik.value) data.append("nik", nik.value);
      const res = await fetch(url, { method: "POST", body: data, headers: { Accept: "application/json" } });
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      return (await res.json()).html;
    }

    document.querySelectorAll(".js-pratinjau").forEach((b) => b.addEventListener("click", async () => {
      const label = b.innerHTML;
      b.disabled = true;
      b.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Memuat…';
      try {
        hasilPratinjau = await ambilPratinjau();
        if (isiPratinjau) isiPratinjau.innerHTML = hasilPratinjau;
        if (modalEl && window.bootstrap) window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
        else { syncPrintSheet(); window.print(); }
      } catch (err) {
        window.SD.alert({ title: "Pratinjau gagal", message: "Template tidak dapat diproses. Coba lagi beberapa saat.", detail: String(err.message || err) });
      } finally {
        b.disabled = false;
        b.innerHTML = label;
      }
    }));

    document.querySelectorAll(".js-print-surat").forEach((b) => b.addEventListener("click", () => {
      const cetak = () => { syncPrintSheet(); window.print(); };
      if (modalEl && modalEl.classList.contains("show") && window.bootstrap) {
        modalEl.addEventListener("hidden.bs.modal", cetak, { once: true });
        window.bootstrap.Modal.getInstance(modalEl).hide();
      } else {
        hasilPratinjau = null; // cetak langsung dari editor
        cetak();
      }
    }));

    /* -- 4. Simpan -- */
    if (form && !readonly) {
      window.SD.formGuard(form, {
        entity: "template surat",
        isEdit: true,
        beforeValidate() { if (window.tinymce) window.tinymce.triggerSave(); },
        extraCheck() {
          const ed = editor();
          const teks = ed ? ed.getContent({ format: "text" }).trim() : textarea.value.trim();
          return teks ? [] : ["Isi template"];
        },
        detail() { return form.dataset.nama || ""; },
        // Prototipe HTML statis: <form data-demo> → tidak dikirim. Laravel: tanpa data-demo.
        demo: form.hasAttribute("data-demo") ? () => {
          const msg = $("#statusMsg");
          if (msg) msg.innerHTML = '<i class="bi bi-check-circle-fill text-success"></i> Template tersimpan (demo, tidak dikirim ke server).';
        } : undefined,
      });
    }
  });
})();

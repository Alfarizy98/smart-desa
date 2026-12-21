/* =============================================================================
   Aplikasi Web → Section Beranda
   Daftar: seret/naik-turun urutan, saklar tampil, peta halaman mini, tanda "belum disimpan".
   Edit  : repeater baris APBDes & produk UMKM, format rupiah + total, pilih gambar Media Library.
   ============================================================================= */
(function () {
  "use strict";
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));

  /* ===== 1. Daftar section ===== */
  const daftar = $("#sbDaftar");
  if (daftar) {
    const form = $("#sbForm");
    const mini = $("#sbMini");
    const belum = $("#sbBelum");
    const tandai = () => belum && belum.classList.remove("d-none");

    const segarkan = () => {
      $$(".sb-baris", daftar).forEach((li, i) => {
        $(".sb-nomor", li).textContent = i + 1;
        const cek = $("input[type=checkbox]", li);
        if (cek) li.classList.toggle("is-mati", !cek.checked);
        const blok = mini && $(`.sb-mini__blok[data-kunci="${li.dataset.kunci}"]`, mini);
        if (blok) {
          blok.classList.toggle("is-mati", cek ? !cek.checked : false);
          mini.insertBefore(blok, $(".sb-mini__kaki", mini));
        }
      });
    };

    daftar.addEventListener("change", (e) => {
      if (e.target.matches("input[type=checkbox]")) { segarkan(); tandai(); }
    });
    daftar.addEventListener("click", (e) => {
      const b = e.target.closest("[data-geser]");
      if (!b) return;
      const li = b.closest(".sb-baris");
      const naik = b.dataset.geser === "-1";
      const tujuan = naik ? li.previousElementSibling : li.nextElementSibling;
      if (!tujuan) return;
      if (naik) daftar.insertBefore(li, tujuan); else daftar.insertBefore(tujuan, li);
      li.classList.add("is-pindah");
      setTimeout(() => li.classList.remove("is-pindah"), 500);
      b.focus();
      segarkan(); tandai();
    });

    // Seret & lepas (HTML5)
    let diseret = null;
    daftar.addEventListener("dragstart", (e) => {
      diseret = e.target.closest(".sb-baris");
      if (!diseret) return;
      diseret.classList.add("is-diseret");
      e.dataTransfer.effectAllowed = "move";
      e.dataTransfer.setData("text/plain", diseret.dataset.kunci);
    });
    daftar.addEventListener("dragover", (e) => {
      if (!diseret) return;
      e.preventDefault();
      const atas = $$(".sb-baris:not(.is-diseret)", daftar).find((li) => {
        const r = li.getBoundingClientRect();
        return e.clientY < r.top + r.height / 2;
      });
      if (atas) daftar.insertBefore(diseret, atas); else daftar.appendChild(diseret);
    });
    daftar.addEventListener("dragend", () => {
      if (!diseret) return;
      diseret.classList.remove("is-diseret");
      diseret = null;
      segarkan(); tandai();
    });

    // Peringatan keluar halaman bila belum disimpan
    let terkirim = false;
    form.addEventListener("submit", () => { terkirim = true; });
    window.addEventListener("beforeunload", (e) => {
      if (!terkirim && belum && !belum.classList.contains("d-none")) { e.preventDefault(); e.returnValue = ""; }
    });
  }

  /* ===== 2. Form edit: repeater ===== */
  const rupiah = (n) => "Rp " + Math.round(n).toLocaleString("id-ID");
  const angka = (v) => parseInt(String(v || "").replace(/\D/g, ""), 10) || 0;
  let nomor = 1000;

  $$("[data-repeater]").forEach((rep) => {
    const wadah = $("[data-baris]", rep);
    const tpl = $("template", rep);
    const maks = parseInt(rep.dataset.maks || "50", 10);
    const kosong = $("[data-kosong]", rep);
    const tambah = $("[data-tambah]", rep);
    const gambarKosong = tpl.content.querySelector("[data-pratinjau]")?.getAttribute("src") || "";

    const hitung = () => {
      const anak = Array.from(wadah.children);
      if (kosong) kosong.hidden = anak.length > 0;
      if (tambah) tambah.disabled = anak.length >= maks;
      // Total & persen APBDes
      const tot = { anggaran: 0, realisasi: 0 };
      anak.forEach((tr) => {
        const a = angka($('[data-uang="anggaran"]', tr)?.value);
        const rIn = $('[data-uang="realisasi"]', tr);
        const r = angka(rIn?.value);
        tot.anggaran += a;
        tot.realisasi += r;
        const p = $("[data-persen]", tr);
        if (p) p.textContent = a && rIn && rIn.value.trim() ? Math.round((r / a) * 100) + "%" : "–";
      });
      const ta = $('[data-total="anggaran"]', rep);
      if (ta) {
        ta.textContent = rupiah(tot.anggaran);
        $('[data-total="realisasi"]', rep).textContent = rupiah(tot.realisasi);
        $('[data-total="persen"]', rep).textContent = (tot.anggaran ? Math.round((tot.realisasi / tot.anggaran) * 100) : 0) + "%";
      }
    };

    if (tambah) {
      tambah.addEventListener("click", () => {
        if (wadah.children.length >= maks) return;
        const html = tpl.innerHTML.replace(/__i__/g, String(nomor++));
        const tmp = document.createElement(wadah.tagName === "TBODY" ? "tbody" : "div");
        tmp.innerHTML = html.trim();
        const el = tmp.firstElementChild;
        wadah.appendChild(el);
        const f = $("input[type=text]", el);
        if (f) f.focus();
        hitung();
      });
    }

    wadah.addEventListener("click", async (e) => {
      const baris = e.target.closest("tr, .sbe-produk");
      if (!baris) return;
      if (e.target.closest("[data-hapus]")) {
        const terisi = $$("input[type=text]", baris).some((i) => i.value.trim());
        if (terisi && window.SD && SD.confirm) {
          const ok = await SD.confirm({
            title: "Hapus baris ini?", message: "Isian pada baris ini dibuang saat disimpan.",
            icon: "bi-trash3", tint: "tint-rose", confirmText: "Ya, hapus", confirmClass: "btn-danger",
          });
          if (!ok) return;
        }
        wadah.removeChild(baris);
        hitung();
      } else if (e.target.closest("[data-naik]")) {
        const atas = baris.previousElementSibling;
        if (atas) wadah.insertBefore(baris, atas);
      } else if (e.target.closest("[data-pilih-gambar]")) {
        if (!window.SD || !SD.pilihMedia) return;
        const it = await SD.pilihMedia({ folder: "Umum" });
        if (!it) return;
        $("[data-gambar]", baris).value = it.path || "";
        $("[data-pratinjau]", baris).src = it.url;
      } else if (e.target.closest("[data-buang-gambar]")) {
        $("[data-gambar]", baris).value = "";
        $("[data-pratinjau]", baris).src = gambarKosong;
      }
    });

    // Format ribuan saat mengetik nominal
    wadah.addEventListener("input", (e) => {
      const i = e.target.closest("[data-uang]");
      if (i) {
        const digit = i.value.replace(/\D/g, "");
        i.value = digit ? parseInt(digit, 10).toLocaleString("id-ID") : "";
      }
      hitung();
    });

    hitung();
  });
})();

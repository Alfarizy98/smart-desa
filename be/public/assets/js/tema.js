/* =============================================================================
   Pengaturan → Tema Web
   - Konfirmasi aksi (aktifkan / hapus / reset) lewat SD.confirm
   - Saring koleksi (Semua / Gratis / Premium)
   - Modal lisensi: action & nama tema mengikuti tombol pemicu
   - Pasang .zip: drag & drop + nama berkas
   - Sesuaikan: warna/font/radius → pratinjau miniatur langsung (variabel --m-*)
   ============================================================================= */
(function () {
  "use strict";
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));

  /* ---- 1. Konfirmasi form ------------------------------------------------ */
  $$("form[data-konfirmasi]").forEach((form) => {
    form.addEventListener("submit", async (e) => {
      if (form.dataset.dikonfirmasi === "1") return;
      e.preventDefault();
      const bahaya = form.dataset.bahaya === "1";
      const ok = window.SD && SD.confirm
        ? await SD.confirm({
            title: bahaya ? "Hapus tema?" : "Konfirmasi",
            message: form.dataset.konfirmasi,
            icon: bahaya ? "bi-trash3" : "bi-palette",
            tint: bahaya ? "tint-rose" : "tint-green",
            confirmText: bahaya ? "Ya, hapus" : "Ya, lanjutkan",
            confirmClass: bahaya ? "btn-danger" : "btn-primary",
          })
        : window.confirm(form.dataset.konfirmasi);
      if (!ok) return;
      form.dataset.dikonfirmasi = "1";
      const btn = form.querySelector("[type=submit]");
      if (btn) btn.disabled = true;
      HTMLFormElement.prototype.submit.call(form);
    });
  });

  /* ---- 2. Saring koleksi -------------------------------------------------- */
  $$("input[name=tm_saring]").forEach((r) =>
    r.addEventListener("change", () => {
      const v = r.value;
      $$("#tmGrid .tm-kartu").forEach((k) => {
        k.hidden = !!v && k.dataset.jenis !== v;
      });
    })
  );

  /* ---- 3. Modal lisensi --------------------------------------------------- */
  const lisForm = $("#lisensiForm");
  if (lisForm) {
    $$(".tm-btn-lisensi").forEach((b) =>
      b.addEventListener("click", () => {
        if (lisForm.action !== b.dataset.aksi) {
          lisForm.action = b.dataset.aksi;
          const ta = $("#lisensiKode");
          ta.value = "";
          ta.classList.remove("is-invalid");
        }
        $("#lisensiNama").textContent = b.dataset.nama;
      })
    );
    $("#lisensiModal").addEventListener("shown.bs.modal", () => $("#lisensiKode").focus());
    lisForm.addEventListener("submit", (e) => {
      const ta = $("#lisensiKode");
      ta.value = ta.value.trim();
      if (!ta.value) {
        e.preventDefault();
        ta.classList.add("is-invalid");
        ta.focus();
      }
    });
  }

  /* ---- 4. Pasang paket .zip ---------------------------------------------- */
  const inp = $("#tmPaket");
  if (inp) {
    const drop = $("#tmDrop");
    const nama = $("#tmPaketNama");
    const tombol = $("#tmPasang");
    const tampil = () => {
      const f = inp.files[0];
      nama.textContent = f ? `${f.name} · ${(f.size / 1048576).toFixed(2)} MB` : "Tarik & lepas paket tema (.zip) ke sini";
      tombol.disabled = !f;
      drop.classList.toggle("is-terisi", !!f);
    };
    inp.addEventListener("change", tampil);
    ["dragenter", "dragover"].forEach((ev) =>
      drop.addEventListener(ev, (e) => { e.preventDefault(); drop.classList.add("is-drag"); })
    );
    ["dragleave", "drop"].forEach((ev) =>
      drop.addEventListener(ev, (e) => { e.preventDefault(); drop.classList.remove("is-drag"); })
    );
    drop.addEventListener("drop", (e) => {
      const f = e.dataTransfer.files[0];
      if (!f) return;
      if (!/\.zip$/i.test(f.name)) {
        window.SD && SD.alert
          ? SD.alert({ title: "Bukan paket tema", message: "Pilih berkas berakhiran .zip.", icon: "bi-file-earmark-x", tint: "tint-rose" })
          : alert("Pilih berkas .zip");
        return;
      }
      const dt = new DataTransfer();
      dt.items.add(f);
      inp.files = dt.files;
      tampil();
    });
    $("#pasangForm").addEventListener("submit", () => {
      tombol.disabled = true;
      tombol.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Memasang…';
    });
  }

  /* ---- 5. Sesuaikan + pratinjau langsung --------------------------------- */
  const form = $("#opsiForm");
  const mock = $("#tmMockLangsung");
  if (!form || !mock) return;

  const VAR = { utama: "--m-u", utama_2: "--m-u2", gelap: "--m-g", aksen: "--m-a", latar: "--m-l" };
  const HEX = /^#[0-9a-f]{6}$/i;
  const awal = new FormData(form);

  const setWarna = (k, v, dari) => {
    if (!HEX.test(v)) return;
    v = v.toLowerCase();
    mock.style.setProperty(VAR[k], v);
    const pick = $(`[data-warna="${k}"]`, form);
    const teks = $(`[data-hex="${k}"]`, form);
    if (dari !== pick) pick.value = v;
    if (dari !== teks) teks.value = v;
    teks.classList.remove("is-invalid");
  };

  $$("[data-warna]", form).forEach((p) =>
    p.addEventListener("input", () => setWarna(p.dataset.warna, p.value, p))
  );
  $$("[data-hex]", form).forEach((t) => {
    t.addEventListener("input", () => {
      let v = t.value.trim();
      if (v && v[0] !== "#") v = "#" + v;
      if (HEX.test(v)) setWarna(t.dataset.hex, v, t);
    });
    t.addEventListener("blur", () => t.classList.toggle("is-invalid", !HEX.test(t.value.trim())));
  });
  $$("[data-asal]", form).forEach((b) =>
    b.addEventListener("click", () => {
      const k = b.dataset.asal;
      setWarna(k, $(`[data-hex="${k}"]`, form).dataset.asli);
    })
  );

  const setFont = (k, f) => {
    mock.style.setProperty(k === "judul" ? "--m-fj" : "--m-fi", `'${f}'`);
    const c = $(`[data-contoh-font="${k}"]`, form);
    if (c) c.style.fontFamily = `'${f}'`;
  };
  $$("[data-font]", form).forEach((s) => s.addEventListener("change", () => setFont(s.dataset.font, s.value)));

  const rad = $("#tmRadius");
  const radNilai = $("#tmRadiusNilai");
  const setRadius = (v) => {
    mock.style.setProperty("--m-r", v + "px");
    radNilai.textContent = v + "px";
  };
  rad.addEventListener("input", () => setRadius(rad.value));

  $("#tmUrungkan").addEventListener("click", () => {
    Object.keys(VAR).forEach((k) => setWarna(k, awal.get(`warna[${k}]`)));
    ["isi", "judul"].forEach((k) => {
      const v = awal.get(`font[${k}]`);
      $(`[data-font="${k}"]`, form).value = v;
      setFont(k, v);
    });
    rad.value = awal.get("radius");
    setRadius(rad.value);
  });

  form.addEventListener("submit", (e) => {
    const salah = $$("[data-hex]", form).filter((t) => {
      let v = t.value.trim();
      if (v && v[0] !== "#") v = "#" + v;
      t.value = v;
      const bad = !HEX.test(v);
      t.classList.toggle("is-invalid", bad);
      return bad;
    });
    if (salah.length) {
      e.preventDefault();
      salah[0].focus();
    }
  });

  if (window.SD && SD.formGuard) SD.formGuard(form);
})();

{{-- Rincian APBDes: pilihan rekening mengikuti kelompok; sumber dana hanya untuk belanja; isi modal ubah. Hanya UX. --}}
<script @nonce>
  document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll("[data-rincian-form]").forEach(function (box) {
      var kel = box.querySelector("[data-kelompok]");
      var rek = box.querySelector('select[name="rekening"]');
      var label = box.querySelector("[data-label-rekening]");
      var sumber = box.querySelector("[data-hanya-belanja]");
      box._atur = function () {
        var k = kel.value;
        var pertama = null;
        Array.prototype.forEach.call(rek.options, function (o) {
          var cocok = o.dataset.k === k;
          o.hidden = !cocok;
          o.disabled = !cocok;
          if (cocok && !pertama) pertama = o;
        });
        if (!rek.selectedOptions.length || rek.selectedOptions[0].disabled) rek.value = pertama ? pertama.value : "";
        label.textContent = k === "belanja" ? "Bidang" : "Kode Rekening";
        var belanja = k === "belanja";
        sumber.classList.toggle("d-none", !belanja);
        sumber.querySelector("select").disabled = !belanja;
      };
      kel.addEventListener("change", box._atur);
      box._atur();
    });

    var tambah = document.getElementById("rincianModal");
    document.querySelectorAll("[data-tambah-rincian]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        var box = tambah.querySelector("[data-rincian-form]");
        box.querySelector("[data-kelompok]").value = btn.dataset.tambahRincian;
        box._atur();
        bootstrap.Modal.getOrCreateInstance(tambah).show();
      });
    });

    var modal = document.getElementById("ubahRincianModal");
    if (!modal) return;
    var form = document.getElementById("ubahRincianForm");
    var box = form.querySelector("[data-rincian-form]");
    var isi = function (f, v) {
      var el = form.querySelector('[data-f="' + f + '"]');
      if (el) el.value = v || "";
    };
    document.querySelectorAll("[data-ubah-rincian]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        form.action = btn.dataset.action;
        form.querySelectorAll(".is-invalid").forEach(function (el) { el.classList.remove("is-invalid"); });
        box.querySelector("[data-kelompok]").value = btn.dataset.kelompok;
        box._atur();
        isi("id", btn.dataset.id);
        isi("kelompok_label", btn.dataset.kelompokLabel);
        isi("rekening", btn.dataset.rekening);
        isi("kode", btn.dataset.kode);
        isi("uraian", btn.dataset.uraian);
        if (btn.dataset.sumber) isi("sumber_dana", btn.dataset.sumber);
        isi("anggaran", btn.dataset.anggaran);
        isi("keterangan", btn.dataset.keterangan);
        bootstrap.Modal.getOrCreateInstance(modal).show();
      });
    });
  });
</script>

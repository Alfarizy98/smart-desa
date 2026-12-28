{{-- Modal PIN TTE & BSrE per pejabat (tab Tanda Tangan Elektronik di Pengaturan Umum Surat) --}}
<div class="modal fade" id="pinModal" tabindex="-1" aria-labelledby="pinModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post" action="#" novalidate data-pin-form>
      @csrf @method('PUT')
      <input type="hidden" name="bagian" value="tte" />
      <input type="hidden" name="_pin_untuk" value="" data-f="untuk" />
      <div class="modal-header">
        <h5 class="modal-title" id="pinModalLabel"><i class="bi bi-key text-warning me-1"></i> PIN TTE <span data-f="nama"></span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <p class="small text-muted-2">PIN 6 digit ini dimasukkan setiap kali pejabat menandatangani surat. Salah {{ \App\Models\TtePejabat::MAKS_GAGAL }}× berturut-turut → terkunci {{ \App\Models\TtePejabat::MENIT_KUNCI }} menit. Jangan berikan PIN kepada operator.</p>
        <div class="mb-3" data-f="blok-lama">
          <label class="form-label req" for="pinLama">PIN lama</label>
          <input type="password" class="form-control mono @error('pin_lama') is-invalid @enderror" id="pinLama" name="pin_lama" inputmode="numeric" maxlength="6" autocomplete="off" />
          <x-ferr for="pin_lama" />
        </div>
        <div class="row g-3">
          <div class="col-sm-6">
            <label class="form-label req" for="pinBaru">PIN baru</label>
            <input type="password" class="form-control mono @error('pin') is-invalid @enderror" id="pinBaru" name="pin" inputmode="numeric" maxlength="6" autocomplete="new-password" required />
            <x-ferr for="pin" />
          </div>
          <div class="col-sm-6">
            <label class="form-label req" for="pinUlang">Ulangi PIN baru</label>
            <input type="password" class="form-control mono" id="pinUlang" name="pin_confirmation" inputmode="numeric" maxlength="6" autocomplete="new-password" required />
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-check2"></i> Simpan PIN</button>
      </div>
    </form>
  </div>
</div>

<div class="modal fade" id="bsreModal" tabindex="-1" aria-labelledby="bsreModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post" action="#" novalidate data-bsre-form>
      @csrf @method('PUT')
      <input type="hidden" name="bagian" value="tte" />
      <input type="hidden" name="bsre_aktif" value="0" />
      <div class="modal-header">
        <h5 class="modal-title" id="bsreModalLabel"><i class="bi bi-patch-check text-primary me-1"></i> TTE BSrE <span data-f="nama"></span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <div class="form-check form-switch mb-3">
          <input class="form-check-input" type="checkbox" role="switch" id="bsreAktif" name="bsre_aktif" value="1" />
          <label class="form-check-label" for="bsreAktif">Pejabat ini terdaftar sebagai pengguna TTE BSrE</label>
        </div>
        <label class="form-label" for="bsreNik">NIK terdaftar di BSrE</label>
        <input type="text" class="form-control mono @error('bsre_nik') is-invalid @enderror" id="bsreNik" name="bsre_nik" inputmode="numeric" maxlength="16" autocomplete="off" />
        <x-ferr for="bsre_nik" />
        <div class="form-hint">NIK pemilik sertifikat elektronik (biasanya NIK pejabat sendiri). Passphrase sertifikat tidak disimpan aplikasi.</div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-check2"></i> Simpan</button>
      </div>
    </form>
  </div>
</div>


  <script>
    document.addEventListener("DOMContentLoaded", function () {
      var pin = document.getElementById("pinModal");
      pin.addEventListener("show.bs.modal", function (ev) {
        var t = ev.relatedTarget;
        if (!t) return;
        var f = pin.querySelector("[data-pin-form]");
        f.action = t.dataset.action;
        f.querySelectorAll('input[type="password"]').forEach(function (i) { i.value = ""; });
        f.querySelector('[data-f="untuk"]').value = t.dataset.action;
        pin.querySelector('[data-f="nama"]').textContent = "— " + t.dataset.nama;
        f.querySelector('[data-f="blok-lama"]').hidden = t.dataset.punya !== "1";
      });
      var bsre = document.getElementById("bsreModal");
      bsre.addEventListener("show.bs.modal", function (ev) {
        var t = ev.relatedTarget;
        if (!t) return;
        var f = bsre.querySelector("[data-bsre-form]");
        f.action = t.dataset.action;
        bsre.querySelector('[data-f="nama"]').textContent = "— " + t.dataset.nama;
        f.querySelector("#bsreNik").value = t.dataset.nik || "";
        f.querySelector("#bsreAktif").checked = t.dataset.aktif === "1";
      });
      // validasi PIN gagal → buka lagi modal pejabat yang sama
      @if ($errors->hasAny(['pin', 'pin_lama']) && old('_pin_untuk'))
        var btn = document.querySelector('[data-bs-target="#pinModal"][data-action="{{ old('_pin_untuk') }}"]');
        if (btn) btn.click();
      @endif
    });
  </script>


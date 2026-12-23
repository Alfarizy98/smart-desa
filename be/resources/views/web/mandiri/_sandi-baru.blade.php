{{-- PIN baru (6 digit angka) + ulangi --}}
<div class="mb-3">
  <label class="form-label" for="wmSandi">PIN <span>(6 digit angka)</span></label>
  <input type="password" class="form-control @error('password') is-invalid @enderror" id="wmSandi" name="password" inputmode="numeric" pattern="\d{6}" minlength="6" maxlength="6" autocomplete="new-password" aria-describedby="wmSandiKet" required />
  <x-ferr for="password" />
  <div class="form-text" id="wmSandiKet">Hindari angka berurutan/berulang (123456, 111111), tanggal lahir, atau potongan NIK dan no. HP.</div>
</div>
<div class="mb-3">
  <label class="form-label" for="wmSandi2">Ulangi PIN</label>
  <input type="password" class="form-control" id="wmSandi2" name="password_confirmation" inputmode="numeric" pattern="\d{6}" minlength="6" maxlength="6" autocomplete="new-password" required />
</div>
<div class="form-check mb-3">
  <input class="form-check-input" type="checkbox" id="wmTampilPin" data-tampil-pin />
  <label class="form-check-label small" for="wmTampilPin">Tampilkan PIN</label>
</div>

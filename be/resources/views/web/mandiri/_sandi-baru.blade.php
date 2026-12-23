{{-- Kata sandi baru + ulangi --}}
<div class="mb-3">
  <label class="form-label" for="wmSandi">Kata sandi</label>
  <input type="password" class="form-control @error('password') is-invalid @enderror" id="wmSandi" name="password" minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="wmSandiKet" required />
  <x-ferr for="password" />
  <div class="form-text" id="wmSandiKet">Minimal 8 karakter, berisi huruf dan angka.</div>
</div>
<div class="mb-3">
  <label class="form-label" for="wmSandi2">Ulangi kata sandi</label>
  <input type="password" class="form-control" id="wmSandi2" name="password_confirmation" minlength="8" maxlength="72" autocomplete="new-password" required />
</div>

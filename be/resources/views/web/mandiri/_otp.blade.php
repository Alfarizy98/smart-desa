<div class="mb-3">
  <label class="form-label" for="wmOtp">Kode OTP</label>
  <input type="text" class="form-control ws-kode-isi @error('otp') is-invalid @enderror" id="wmOtp" name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" title="6 angka" autocomplete="one-time-code" required />
  <x-ferr for="otp" />
</div>

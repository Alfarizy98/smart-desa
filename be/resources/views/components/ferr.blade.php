{{-- Pesan error validasi inline untuk satu field. Pakai: <x-ferr for="nama" />
     atau dengan pesan fallback khusus: <x-ferr for="nik" pesan="NIK wajib 16 digit." />

     Div .invalid-feedback SELALU dirender (tanpa d-block) supaya Bootstrap yang
     mengatur kapan tampil:
     - server-side: input diberi .is-invalid (via @error di class) → pesan @error tampil.
     - client-side: form .was-validated + field :invalid → pesan fallback tampil.
     Tanpa ini, validasi HTML5 hanya memberi border merah tanpa teks. --}}
@props(['for', 'pesan' => 'Isian ini belum sesuai.'])
<div class="invalid-feedback">@error($for){{ $message }}@else{{ $pesan }}@enderror</div>

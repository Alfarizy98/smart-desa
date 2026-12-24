{{-- Pop-up hasil pencocokan data saat daftar: data belum ada, atau tidak cocok. --}}
@php $belumAda = session('belum_ada'); @endphp
@if ($belumAda || session('tidak_cocok'))
  <div class="modal fade" id="wmHasil" tabindex="-1" aria-labelledby="wmHasilJudul" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h2 class="modal-title h5" id="wmHasilJudul">{{ $belumAda ? 'Data Anda belum ada di database' : 'Data tidak cocok' }}</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        @if ($belumAda)
          <form method="post" action="{{ route('web.mandiri.daftar.data-baru') }}" enctype="multipart/form-data">
            @csrf
            <div class="modal-body">
              <p>Kirim foto Kartu Keluarga (KK) agar petugas menginput data Anda. Petugas akan mengabari lewat no. HP setelah selesai.</p>
              <div class="mb-3">
                <label class="form-label" for="wmFotoKk">Foto KK <span>(JPG/PNG, maksimal 5 MB)</span></label>
                <input type="file" class="form-control @error('foto_kk') is-invalid @enderror" id="wmFotoKk" name="foto_kk" accept="image/jpeg,image/png" required />
                <x-ferr for="foto_kk" />
              </div>
              <div>
                <label class="form-label" for="wmHpKabar">No. HP untuk dikabari</label>
                <input type="tel" class="form-control @error('hp_kabar') is-invalid @enderror" id="wmHpKabar" name="hp_kabar" value="{{ old('hp_kabar', old('no_hp')) }}" maxlength="20" required />
                <x-ferr for="hp_kabar" />
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="ws-btn ws-btn--outline" data-bs-dismiss="modal">Perbaiki Data</button>
              <button type="submit" class="ws-btn ws-btn--primary">Kirim ke Petugas</button>
            </div>
          </form>
        @else
          @php $bolehAjukan = session()->has('mandiri.ajuan'); @endphp
          <div class="modal-body">
            <p class="mb-0">Data yang Anda isi tidak sama dengan data di desa, jadi kode OTP belum dikirim. Periksa kembali NIK, No. KK, nama, tempat dan tanggal lahir{{ $bolehAjukan ? ', atau ajukan verifikasi agar petugas mencocokkannya' : '' }}.</p>
          </div>
          <div class="modal-footer">
            <button type="button" class="ws-btn ws-btn--outline" data-bs-dismiss="modal">Perbaiki Data</button>
            @if ($bolehAjukan)
              <form method="post" action="{{ route('web.mandiri.daftar.verifikasi') }}">
                @csrf
                <button type="submit" class="ws-btn ws-btn--primary">Ajukan Verifikasi</button>
              </form>
            @endif
          </div>
        @endif
      </div>
    </div>
  </div>
@endif

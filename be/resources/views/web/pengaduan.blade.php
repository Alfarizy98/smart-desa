@extends('layouts.web')

@section('title', 'Pengaduan Warga')
@section('meta_description', 'Sampaikan pengaduan, keluhan, atau laporan kepada pemerintah desa secara online, boleh tanpa nama.')

@section('content')
  @include('web._layanan-kepala', ['status' => false, 'judul' => 'Pengaduan Warga',
      'ket' => 'Laporkan masalah di lingkungan Anda kepada pemerintah desa.'])

  <div class="container pt-4 pb-5">
    <div class="row g-5">
      <div class="col-lg-8">
        @include('web._layanan-pesan')
        <form method="post" action="{{ route('web.pengaduan.kirim') }}" enctype="multipart/form-data" class="ws-form" data-layanan-form>
          @csrf
          @include('web._layanan-jebakan')

          <fieldset>
            <legend>Isi pengaduan</legend>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label" for="wpKategori">Kategori</label>
                <select class="form-select @error('kategori') is-invalid @enderror" id="wpKategori" name="kategori" required>
                  <option value="">Pilih kategori</option>
                  @foreach (array_keys(\App\Models\Pengaduan::KATEGORI) as $k)
                    <option value="{{ $k }}" @selected(old('kategori') === $k)>{{ $k }}</option>
                  @endforeach
                </select>
                <x-ferr for="kategori" />
              </div>
              <div class="col-md-6">
                <label class="form-label" for="wpDusun">Dusun <span>(opsional)</span></label>
                <select class="form-select @error('wilayah_id') is-invalid @enderror" id="wpDusun" name="wilayah_id">
                  <option value="">Pilih dusun</option>
                  @foreach ($dusun as $d)
                    <option value="{{ $d->id }}" @selected((int) old('wilayah_id') === $d->id)>{{ $d->nama }}</option>
                  @endforeach
                </select>
                <x-ferr for="wilayah_id" />
              </div>
              <div class="col-12">
                <label class="form-label" for="wpJudul">Judul</label>
                <input type="text" class="form-control @error('judul') is-invalid @enderror" id="wpJudul" name="judul" value="{{ old('judul') }}" minlength="5" maxlength="200" placeholder="mis. Lampu jalan mati di depan balai dusun" required />
                <x-ferr for="judul" />
              </div>
              <div class="col-12">
                <label class="form-label" for="wpIsi">Penjelasan</label>
                <textarea class="form-control @error('isi') is-invalid @enderror" id="wpIsi" name="isi" rows="6" minlength="20" maxlength="3000" aria-describedby="wpIsiKet" required>{{ old('isi') }}</textarea>
                <x-ferr for="isi" />
                <div class="form-text" id="wpIsiKet">Ceritakan apa yang terjadi dan sejak kapan. Minimal 20 karakter.</div>
              </div>
              <div class="col-12">
                <label class="form-label" for="wpLokasi">Lokasi kejadian <span>(opsional)</span></label>
                <input type="text" class="form-control @error('lokasi') is-invalid @enderror" id="wpLokasi" name="lokasi" value="{{ old('lokasi') }}" maxlength="255" placeholder="mis. Pertigaan dekat SDN 1" />
                <x-ferr for="lokasi" />
              </div>
              <div class="col-12">
                <label class="form-label" for="wpFoto">Foto <span>(opsional)</span></label>
                <input type="file" class="form-control @error('lampiran') is-invalid @enderror" id="wpFoto" name="lampiran" accept="image/jpeg,image/png,image/webp" aria-describedby="wpFotoKet" data-perkecil />
                <x-ferr for="lampiran" />
                <div class="form-text" id="wpFotoKet" aria-live="polite">Satu foto JPG, PNG, atau WebP, maksimal 2 MB. Foto besar diperkecil otomatis.</div>
              </div>
            </div>
          </fieldset>

          <fieldset>
            <legend>Data pelapor</legend>
            <div class="form-check mb-3">
              <input class="form-check-input" type="checkbox" id="wpAnonim" name="anonim" value="1" @checked(old('anonim')) data-anonim="#wpIdentitas" aria-describedby="wpAnonimKet" />
              <label class="form-check-label" for="wpAnonim">Kirim sebagai anonim</label>
              <div class="form-text mt-0" id="wpAnonimKet">Nama, NIK, dan no. HP tidak disimpan. Petugas tidak bisa menghubungi Anda, jadi pantau tanggapannya lewat Cek Status.</div>
            </div>
            <div class="row g-3" id="wpIdentitas">
              <div class="col-md-6">
                <label class="form-label" for="wpNama">Nama</label>
                <input type="text" class="form-control @error('nama_pelapor') is-invalid @enderror" id="wpNama" name="nama_pelapor" value="{{ old('nama_pelapor') }}" maxlength="150" autocomplete="name" required />
                <x-ferr for="nama_pelapor" />
              </div>
              <div class="col-md-6">
                <label class="form-label" for="wpHp">No. HP <span>(opsional)</span></label>
                <input type="tel" class="form-control @error('kontak') is-invalid @enderror" id="wpHp" name="kontak" value="{{ old('kontak') }}" maxlength="20" autocomplete="tel" placeholder="08…" />
                <x-ferr for="kontak" />
              </div>
              <div class="col-md-6">
                <label class="form-label" for="wpNik">NIK <span>(opsional)</span></label>
                <input type="text" class="form-control @error('nik_pelapor') is-invalid @enderror" id="wpNik" name="nik_pelapor" value="{{ old('nik_pelapor') }}" inputmode="numeric" pattern="[0-9]{16}" maxlength="16" title="16 angka" autocomplete="off" />
                <x-ferr for="nik_pelapor" />
              </div>
            </div>
          </fieldset>

          <button type="submit" class="ws-btn ws-btn--primary">Kirim Pengaduan</button>
        </form>
      </div>

      <aside class="col-lg-4">
        <h2 class="ws-sidebar-title">Setelah dikirim</h2>
        <ol class="ws-urutan">
          <li>Anda menerima nomor tiket dan kode lacak. Simpan keduanya.</li>
          <li>Petugas desa memeriksa dan menanggapi pengaduan.</li>
          <li>Tanggapan bisa dibaca di <a href="{{ route('web.pengaduan.status') }}">Cek Status</a>.</li>
        </ol>
        <p class="small text-muted">Untuk keadaan darurat, hubungi 112 atau datangi petugas terdekat. Form ini tidak dipantau 24 jam.</p>
      </aside>
    </div>
  </div>
@endsection

@push('scripts')
  <script src="{{ asset('assets/js/web-layanan.js') }}?v={{ filemtime(public_path('assets/js/web-layanan.js')) }}"></script>
@endpush

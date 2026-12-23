{{-- Tambah dokumen: nama, jenis, file (pilih file / kamera), bagikan ke anggota KK. --}}
@extends('web.mandiri._tata', ['lebar' => 'dasbor'])

@use('App\Models\DokumenWarga')

@section('title', 'Tambah Dokumen — Layanan Mandiri')

@section('isi')
  <a class="ws-kembali" href="{{ route('web.mandiri.dokumen') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke Dokumen</a>

  <form method="post" action="{{ route('web.mandiri.dokumen.simpan') }}" enctype="multipart/form-data" class="ws-ajukan" novalidate data-layanan-form>
    @csrf
    <div class="ws-ajukan__kartu">
      <h1>Tambah dokumen</h1>

      <div class="ws-ajukan__isian">
        <label for="wmNamaDok">Nama dokumen</label>
        <input type="text" class="form-control @error('nama') is-invalid @enderror" id="wmNamaDok" name="nama" value="{{ old('nama') }}" maxlength="100" placeholder="Contoh: KTP {{ \Illuminate\Support\Str::title(mb_strtolower(auth('warga')->user()->nama)) }}" required />
        <x-ferr for="nama" pesan="Tulis nama dokumen." />
      </div>

      <div class="ws-ajukan__isian">
        <label for="wmJenisDok">Jenis dokumen</label>
        <select class="form-select @error('jenis') is-invalid @enderror" id="wmJenisDok" name="jenis" required>
          <option value="">Pilih jenis dokumen</option>
          @foreach (DokumenWarga::JENIS as $j)
            <option value="{{ $j }}" @selected(old('jenis') === $j)>{{ $j }}</option>
          @endforeach
        </select>
        <x-ferr for="jenis" pesan="Pilih jenis dokumen." />
      </div>

      <div class="ws-ajukan__isian" data-berkas data-maks="{{ DokumenWarga::MAKS_KB * 1024 }}">
        <label for="wmBerkasNama">File dokumen</label>
        <input type="text" class="form-control ws-berkas__nama @error('berkas') is-invalid @enderror" id="wmBerkasNama" value="" placeholder="Belum ada file dipilih" readonly tabindex="-1" aria-describedby="wmBerkasKet" />
        <input type="file" class="visually-hidden" id="wmBerkas" name="berkas" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" data-berkas-utama required />
        <input type="file" class="visually-hidden" id="wmKamera" accept="image/*" capture="environment" data-berkas-kamera />
        <div class="ws-berkas__tombol">
          <label for="wmBerkas" class="ws-berkas__pilih"><i class="bi bi-folder2-open" aria-hidden="true"></i> Pilih file</label>
          <label for="wmKamera" class="ws-berkas__pilih"><i class="bi bi-camera-fill" aria-hidden="true"></i> Kamera</label>
        </div>
        <x-ferr for="berkas" pesan="Pilih file atau ambil foto dokumen." />
        <small id="wmBerkasKet">JPG, PNG, atau PDF, maksimal 10 MB.</small>
      </div>

      @if ($punyaKk)
        <div class="form-check form-switch ws-berkas__kk">
          <input class="form-check-input" type="checkbox" role="switch" id="wmUntukKk" name="untuk_keluarga" value="1" @checked(old('untuk_keluarga')) />
          <label class="form-check-label" for="wmUntukKk">Berlaku juga untuk anggota keluarga<small>Dokumen tampil juga di akun anggota satu Kartu Keluarga.</small></label>
        </div>
      @endif
    </div>

    <button type="submit" class="ws-ajukan__lanjut ws-pesan-kirim"><i class="bi bi-check-lg" aria-hidden="true"></i> Simpan</button>
  </form>
@endsection

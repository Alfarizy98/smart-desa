@extends('web.mandiri._tata')

@section('title', 'Ajukan Surat — Layanan Mandiri')

@section('isi')
  <h1>Ajukan surat</h1>
  @if ($jenisList->isEmpty())
    <p class="ws-akun__ket">Belum ada surat yang bisa diajukan secara online. Silakan datang ke kantor desa.</p>
  @else
    <p class="ws-akun__ket">Atas nama <strong>{{ $akun->penduduk->nama }}</strong>. Nama, NIK, dan alamat pada surat diambil dari data desa.</p>
    <form method="post" action="{{ route('web.mandiri.surat.kirim') }}" class="ws-form" data-layanan-form>
      @csrf
      <div class="mb-3">
        <label class="form-label" for="wmJenis">Jenis surat</label>
        <select class="form-select @error('jenis_surat_id') is-invalid @enderror" id="wmJenis" name="jenis_surat_id" data-syarat-pilih required>
          <option value="">Pilih jenis surat</option>
          @foreach ($jenisList as $j)
            <option value="{{ $j->id }}" @selected((string) old('jenis_surat_id') === (string) $j->id)>{{ $j->nama }}</option>
          @endforeach
        </select>
        <x-ferr for="jenis_surat_id" />
      </div>
      {{-- Tanpa JavaScript semua daftar tampil; web-layanan.js menyisakan yang sesuai pilihan --}}
      @foreach ($jenisList as $j)
        @if ($j->syarat->isNotEmpty())
          <div class="ws-syarat mb-3" data-syarat="{{ $j->id }}">
            <strong>Bawa ke kantor desa untuk {{ $j->nama }}:</strong>
            <ul>
              @foreach ($j->syarat as $s)
                <li>{{ $s->nama }}@if (! $s->wajib) (opsional)@endif</li>
              @endforeach
            </ul>
          </div>
        @endif
      @endforeach
      <div class="mb-4">
        <label class="form-label" for="wmPerlu">Keperluan</label>
        <textarea class="form-control @error('keperluan') is-invalid @enderror" id="wmPerlu" name="keperluan" rows="3" minlength="5" maxlength="255" aria-describedby="wmPerluKet" required>{{ old('keperluan') }}</textarea>
        <x-ferr for="keperluan" />
        <div class="form-text" id="wmPerluKet">Contoh: persyaratan mendaftar sekolah anak. Tulisan ini dipakai di surat.</div>
      </div>
      <button type="submit" class="ws-btn ws-btn--primary">Kirim Permohonan</button>
    </form>
  @endif
  <p class="mt-3 mb-0 text-center"><a class="ws-tautan" href="{{ route('web.mandiri.beranda') }}">Kembali</a></p>
@endsection

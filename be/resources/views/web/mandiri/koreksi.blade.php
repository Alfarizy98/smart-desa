@extends('web.mandiri._tata')

@section('title', 'Ajukan Koreksi — Layanan Mandiri')

@section('isi')
  <h1>Ajukan koreksi data</h1>
  <p class="ws-akun__ket">Petugas memeriksa laporan ini sebelum mengubah data desa.</p>
  <form method="post" action="{{ route('web.mandiri.koreksi.kirim') }}" class="ws-form" data-layanan-form>
    @csrf
    <div class="mb-3">
      <label class="form-label" for="wmBagian">Data yang salah</label>
      <select class="form-select @error('bagian') is-invalid @enderror" id="wmBagian" name="bagian" required>
        <option value="">Pilih data</option>
        @foreach ($bagian as $nama => $isi)<option value="{{ $nama }}" @selected(old('bagian') === $nama)>{{ $nama }} (tercatat: {{ $isi ?: '-' }})</option>@endforeach
      </select>
      <x-ferr for="bagian" />
    </div>
    <div class="mb-4">
      <label class="form-label" for="wmBenar">Seharusnya</label>
      <input type="text" class="form-control @error('seharusnya') is-invalid @enderror" id="wmBenar" name="seharusnya" value="{{ old('seharusnya') }}" maxlength="255" required />
      <x-ferr for="seharusnya" />
    </div>
    <button type="submit" class="ws-btn ws-btn--primary">Kirim Laporan</button>
  </form>
  <p class="mt-3 mb-0 text-center"><a class="ws-tautan" href="{{ route('web.mandiri.beranda') }}">Kembali</a></p>
@endsection

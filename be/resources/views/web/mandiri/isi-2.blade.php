@extends('web.mandiri._tata', ['tahap' => 2, 'langkahnya' => ['Pemohon', 'Data surat', 'Tinjau', 'Kirim']])

@section('title', 'Data Surat — '.$jenis->nama)

@section('isi')
  <h1>{{ $jenis->nama }}</h1>
  <p class="ws-akun__ket">Atas nama <strong>{{ $draf->pemohon?->nama }}</strong>. Isian ini dicetak di surat.</p>
  <form method="post" action="{{ route('web.mandiri.surat.simpan', [$jenis->id, 2]) }}" class="ws-form" data-layanan-form data-draf="{{ route('web.mandiri.surat.draf', $jenis->id) }}">
    @csrf
    @foreach ($manual as $k)
      <div class="mb-3">
        <label class="form-label" for="wmIsian{{ $loop->index }}">{{ $k->keterangan }}</label>
        <input type="text" class="form-control @error('isian.'.$k->kode) is-invalid @enderror" id="wmIsian{{ $loop->index }}" name="isian[{{ $k->kode }}]" value="{{ old('isian.'.$k->kode, $draf->isian[$k->kode] ?? '') }}" maxlength="255" required />
        <x-ferr :for="'isian.'.$k->kode" />
      </div>
    @endforeach
    <div class="mb-4">
      <label class="form-label" for="wmPerlu">Keperluan</label>
      <textarea class="form-control @error('keperluan') is-invalid @enderror" id="wmPerlu" name="keperluan" rows="3" minlength="5" maxlength="255" aria-describedby="wmPerluKet" required>{{ old('keperluan', $draf->keperluan) }}</textarea>
      <x-ferr for="keperluan" />
      <div class="form-text" id="wmPerluKet">Contoh: persyaratan mendaftar sekolah anak.</div>
    </div>
    <button type="submit" class="ws-btn ws-btn--primary">Lanjut</button>
  </form>
  @include('web.mandiri._draf-ket', ['kembali' => route('web.mandiri.surat.isi', [$jenis->id, 1])])
@endsection

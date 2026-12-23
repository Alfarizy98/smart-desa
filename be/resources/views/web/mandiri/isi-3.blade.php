@extends('web.mandiri._tata', ['tahap' => 3, 'langkahnya' => ['Pemohon', 'Data surat', 'Tinjau', 'Kirim']])

@section('title', 'Tinjau — '.$jenis->nama)

@section('isi')
  <h1>Tinjau pengajuan</h1>
  <p class="ws-akun__ket">{{ $jenis->nama }}</p>
  @error('batas')<div class="alert alert-danger" role="alert">{{ $message }}</div>@enderror
  <div class="ws-tinjau">
    <div><h2>Pemohon</h2><a class="ws-tautan" href="{{ route('web.mandiri.surat.isi', [$jenis->id, 1]) }}">Ubah<span class="visually-hidden"> pemohon</span></a></div>
    <dl class="ws-ringkas"><dt>Nama</dt><dd>{{ $draf->pemohon->nama }}</dd><dt>NIK</dt><dd>{{ $draf->pemohon->nik ?? '-' }}</dd></dl>
    <div><h2>Data surat</h2><a class="ws-tautan" href="{{ route('web.mandiri.surat.isi', [$jenis->id, 2]) }}">Ubah<span class="visually-hidden"> data surat</span></a></div>
    <dl class="ws-ringkas">
      @foreach ($manual as $k)<dt>{{ $k->keterangan }}</dt><dd>{{ $draf->isian[$k->kode] ?? '-' }}</dd>@endforeach
      <dt>Keperluan</dt><dd>{{ $draf->keperluan }}</dd>
    </dl>
  </div>
  <form method="post" action="{{ route('web.mandiri.surat.kirim', $jenis->id) }}" class="ws-form" data-layanan-form>
    @csrf
    <div class="form-check mb-4">
      <input class="form-check-input @error('pernyataan') is-invalid @enderror" type="checkbox" name="pernyataan" id="wmNyata" value="1" required />
      <label class="form-check-label" for="wmNyata">Saya menyatakan data di atas benar dan dapat dipertanggungjawabkan.</label>
      <x-ferr for="pernyataan" />
    </div>
    <button type="submit" class="ws-btn ws-btn--primary">Kirim Pengajuan</button>
  </form>
@endsection

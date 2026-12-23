@extends('web.mandiri._tata', ['tahap' => 1, 'langkahnya' => ['Pemohon', 'Data surat', 'Tinjau', 'Kirim']])

@section('title', 'Data Pemohon — '.$jenis->nama)

@section('isi')
  <h1>{{ $jenis->nama }}</h1>
  @include('web.mandiri._info-surat')
  <h2 class="ws-tanya">Surat ini untuk siapa?</h2>
  @error('batas')<div class="alert alert-danger" role="alert">{{ $message }}</div>@enderror
  <form method="post" action="{{ route('web.mandiri.surat.simpan', [$jenis->id, 1]) }}" class="ws-form" data-layanan-form data-draf="{{ route('web.mandiri.surat.draf', $jenis->id) }}">
    @csrf
    @foreach ($calon as $c)
      @php $tutup = $c->isNonWarga() && ! $jenis->boleh_non_warga; @endphp
      <label class="ws-pilih @if ($tutup) is-tutup @endif">
        <input class="form-check-input" type="radio" name="penduduk_id" value="{{ $c->id }}" @checked((int) old('penduduk_id', $draf->penduduk_id) === $c->id) @disabled($tutup) required />
        <span><strong>{{ $c->nama }}</strong><small>{{ $loop->first ? 'Saya sendiri' : ($c->shdk ?: 'Anggota KK') }} · NIK {{ \App\Models\Penduduk::samarkanNik($c->nik) ?? '-' }}@if ($tutup) · khusus warga desa @endif</small></span>
      </label>
    @endforeach
    @error('penduduk_id')<p class="text-danger small" role="alert">{{ $message }}</p>@enderror
    <p class="form-text mb-4">Nama, NIK, dan alamat pada surat diambil dari data desa.</p>
    <button type="submit" class="ws-btn ws-btn--primary">Lanjut</button>
  </form>
  @include('web.mandiri._draf-ket', ['kembali' => route('web.mandiri.beranda')])
@endsection

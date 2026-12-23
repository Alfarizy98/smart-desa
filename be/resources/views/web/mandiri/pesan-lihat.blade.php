{{-- Satu percakapan warga ↔ petugas, dengan form balasan. --}}
@extends('web.mandiri._tata', ['lebar' => 'dasbor'])

@section('title', $akar->subjek.' — Pesan')

@section('isi')
  <a class="ws-kembali" href="{{ route('web.mandiri.pesan') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke Pesan</a>

  <div class="ws-ajukan__kartu ws-utas">
    <h1>{{ $akar->subjek }}</h1>

    <ol class="ws-utas__daftar">
      @foreach ($percakapan as $m)
        <li id="pesan-{{ $m->id }}" @class(['ws-utas__pesan', 'is-saya' => $m->dariWarga(), 'is-sorot' => $m->id === $sorot && $percakapan->count() > 1])>
          <span class="ws-utas__dari">{{ $m->dariWarga() ? 'Anda' : 'Petugas Desa' }}</span>
          <div class="ws-utas__gelembung">{!! nl2br(e($m->isi)) !!}</div>
          <time datetime="{{ $m->created_at->toIso8601String() }}">{{ $m->created_at->translatedFormat('d F Y H:i') }}@if ($m->dariWarga() && $m->dibaca_at) · Dibaca petugas @endif</time>
        </li>
      @endforeach
    </ol>

    @if ($percakapan->doesntContain(fn ($m) => ! $m->dariWarga()))
      <p class="ws-utas__tunggu"><i class="bi bi-hourglass-split" aria-hidden="true"></i> Menunggu balasan petugas.</p>
    @endif

    <form method="post" action="{{ route('web.mandiri.pesan.balas', $akar->id) }}" class="ws-utas__balas" novalidate data-layanan-form>
      @csrf
      <label class="visually-hidden" for="wmBalas">Tulis balasan</label>
      <textarea class="form-control @error('isi') is-invalid @enderror" id="wmBalas" name="isi" rows="3" maxlength="2000" placeholder="Tulis balasan" required>{{ old('isi') }}</textarea>
      <x-ferr for="isi" pesan="Tulis isi balasan." />
      <button type="submit" class="ws-ajukan__lanjut"><i class="bi bi-send" aria-hidden="true"></i> Kirim balasan</button>
    </form>
  </div>
@endsection

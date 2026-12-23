@extends('layouts.app')

@section('title', 'Smart Desa — Pesan: '.$akar->subjek)

@php $bolehBalas = auth()->user()?->can('pesan_warga.tambah'); $akun = $akar->akun; @endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>{{ $akar->subjek }}</h1>
            <p>Dari <strong>{{ $akun?->nama ?? 'akun yang sudah dihapus' }}</strong>@if ($akun) · NIK <span class="mono">{{ $akun->nik }}</span>@endif · dimulai {{ $akar->created_at->translatedFormat('d F Y H:i') }}.</p>
          </div>
          <a href="{{ route('pesan-warga.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left-circle"></i> Kembali ke Pesan Warga</a>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert"><i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}</div>
        @endif

        <div class="row g-3">
          <div class="col-12 col-xl-8">
            <div class="card">
              <div class="card-header"><h2 class="card-title"><i class="bi bi-chat-dots text-success me-1"></i> Percakapan</h2></div>
              <div class="card-body">
                <ol class="sd-utas">
                  @foreach ($percakapan as $m)
                    <li id="pesan-{{ $m->id }}" @class(['sd-utas__pesan', 'is-petugas' => ! $m->dariWarga()])>
                      <span class="sd-utas__dari">{{ $m->dariWarga() ? ($akun?->nama ?? 'Warga') : 'Petugas'.($m->petugas ? ' · '.$m->petugas->name : '') }}</span>
                      <div class="sd-utas__gelembung">{!! nl2br(e($m->isi)) !!}</div>
                      <time datetime="{{ $m->created_at->toIso8601String() }}">{{ $m->created_at->translatedFormat('d M Y H:i') }}@if (! $m->dariWarga()) · {{ $m->dibaca_at ? 'dibaca warga' : 'belum dibaca warga' }}@endif</time>
                    </li>
                  @endforeach
                </ol>

                @if ($bolehBalas)
                  <form method="post" action="{{ route('pesan-warga.balas', $akar->id) }}" class="border-top pt-3" novalidate>
                    @csrf
                    <label class="form-label" for="balasIsi">Balas pesan</label>
                    <textarea class="form-control @error('isi') is-invalid @enderror" id="balasIsi" name="isi" rows="4" maxlength="2000" placeholder="Tulis balasan untuk warga…" required>{{ old('isi') }}</textarea>
                    <x-ferr for="isi" pesan="Tulis isi balasan." />
                    <div class="form-text">Warga mendapat pemberitahuan dan membaca balasan di menu Pesan Layanan Mandiri.</div>
                    <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2 mt-2"><i class="bi bi-send"></i> Kirim Balasan</button>
                  </form>
                @else
                  <p class="text-muted-2 small mb-0 border-top pt-3"><i class="bi bi-lock"></i> Anda hanya bisa membaca pesan ini.</p>
                @endif
              </div>
            </div>
          </div>
          <div class="col-12 col-xl-4">
            <div class="card">
              <div class="card-header"><h2 class="card-title"><i class="bi bi-person-badge text-success me-1"></i> Pengirim</h2></div>
              <div class="card-body">
                @if ($akun)
                  <div class="bio-grid">
                    <div class="bio-item bio-item--wide"><div class="bio-item__label">Nama</div><div class="bio-item__value">{{ $akun->nama }}
                      @if ($akun->penduduk_id && auth()->user()?->can('penduduk.lihat'))<a class="small fw-normal ms-1" href="{{ route('penduduk.show', $akun->penduduk_id) }}" title="Lihat data penduduk"><i class="bi bi-box-arrow-up-right"></i></a>@endif</div></div>
                    <div class="bio-item bio-item--wide"><div class="bio-item__label">NIK</div><div class="bio-item__value mono">{{ $akun->nik }}</div></div>
                    <div class="bio-item bio-item--wide"><div class="bio-item__label">No. HP</div><div class="bio-item__value mono">{{ $akun->no_hp ?: '-' }}</div></div>
                    <div class="bio-item bio-item--wide"><div class="bio-item__label">Status akun</div><div class="bio-item__value">{{ $akun->status }}</div></div>
                  </div>
                @else
                  <p class="text-muted-2 mb-0">Akun warga ini sudah dihapus.</p>
                @endif
              </div>
            </div>
          </div>
        </div>
@endsection

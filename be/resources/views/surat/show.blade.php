@extends('layouts.app')

@section('title', ($surat->no_surat ?? 'Surat').' — Smart Desa')

@section('content')

        <div class="page-head">
          <div>
            <h1>{{ $surat->nama_surat }}</h1>
            <p><span class="mono">{{ $surat->no_surat ?? 'Belum bernomor' }}</span> · {{ $surat->nama_pemohon }}
              · {{ $surat->tanggal->translatedFormat('j F Y') }}
              <span class="badge-soft {{ $surat->status === 'Selesai' ? 'is-active' : 'is-pending' }}">{{ $surat->status }}</span></p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('cetak-surat.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Cetak Surat Lain</a>
            <a href="{{ route('surat.pdf', $surat) }}" class="btn btn-soft d-inline-flex align-items-center gap-2"><i class="bi bi-file-earmark-pdf"></i> Unduh PDF</a>
            <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-2" onclick="window.print()"><i class="bi bi-printer"></i> Cetak</button>
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}
          </div>
        @endif

        <div class="row g-3">
          <div class="col-xl-8 order-2 order-xl-1">
            {{-- isi_html = hasil merge (nilai sudah di-escape) + suntingan admin di TinyMCE --}}
            <article class="letter-sheet mx-auto">{!! $surat->isi_html !!}</article>
          </div>
          <div class="col-xl-4 order-1 order-xl-2">
            <div class="card">
              <div class="card-header"><h2 class="card-title"><i class="bi bi-info-circle text-success me-1"></i> Rincian Surat</h2></div>
              <div class="card-body">
                <dl class="row mb-0 small">
                  <dt class="col-5 text-muted-2 fw-normal">Nomor</dt><dd class="col-7 mono">{{ $surat->no_surat ?? '—' }}</dd>
                  <dt class="col-5 text-muted-2 fw-normal">Jenis</dt><dd class="col-7">{{ $surat->nama_surat }}</dd>
                  <dt class="col-5 text-muted-2 fw-normal">Pemohon</dt>
                  <dd class="col-7">
                    @if ($surat->penduduk)
                      <a href="{{ route('penduduk.show', $surat->penduduk) }}">{{ $surat->nama_pemohon }}</a>
                      @if ($surat->penduduk->isNonWarga()) <span class="badge-soft is-pending">Non-warga</span> @endif
                    @else
                      {{ $surat->nama_pemohon }}
                    @endif
                    <div class="mono text-muted-2">{{ $surat->nik_pemohon ?? 'tanpa NIK' }}</div>
                  </dd>
                  <dt class="col-5 text-muted-2 fw-normal">Tanggal</dt><dd class="col-7">{{ $surat->tanggal->translatedFormat('j F Y') }}</dd>
                  <dt class="col-5 text-muted-2 fw-normal">Keperluan</dt><dd class="col-7">{{ $surat->keperluan ?? '—' }}</dd>
                  <dt class="col-5 text-muted-2 fw-normal">Penanda tangan</dt>
                  <dd class="col-7">{{ $surat->penandatangan ?? '—' }}<div class="text-muted-2">{{ $surat->jabatan_penandatangan }}</div></dd>
                  @foreach ($surat->isian_manual ?? [] as $kode => $nilai)
                    <dt class="col-5 text-muted-2 fw-normal mono">[{{ $kode }}]</dt><dd class="col-7">{{ $nilai }}</dd>
                  @endforeach
                </dl>
              </div>
            </div>
          </div>
        </div>
@endsection

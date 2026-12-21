@extends('layouts.web')

@php
  use App\Models\JdihDokumen;
@endphp

@section('title', $q !== '' ? 'Pencarian JDIH: '.$q : 'JDIH — Produk Hukum Desa')
@section('meta_description', 'Jaringan Dokumentasi dan Informasi Hukum (JDIH) Desa — kumpulan Peraturan Desa, Perkades, dan Keputusan Kepala Desa.')

@section('content')
  <section class="ws-band">
    <div class="container">
      <ol class="ws-crumb" aria-label="Breadcrumb">
        <li><a href="{{ route('web.beranda') }}">Beranda</a></li>
        <li>JDIH</li>
      </ol>
      <h1>JDIH — Produk Hukum Desa</h1>
      <p>Jaringan Dokumentasi dan Informasi Hukum Desa ({{ $ringkas['total'] }} dokumen terbit · {{ $ringkas['berlaku'] }} berlaku).</p>
    </div>
  </section>

  <div class="container ws-tarik pb-5">
    {{-- Pencarian + Filter Tahun & Status --}}
    <form class="ws-cari-bar mb-3 flex-wrap" action="{{ route('web.jdih') }}" method="get" role="search">
      @if ($jenisAktif !== '')
        <input type="hidden" name="jenis" value="{{ $jenisAktif }}" />
      @endif
      <label for="wsCariJdih" class="visually-hidden">Cari produk hukum</label>
      <input type="search" class="form-control flex-grow-1" id="wsCariJdih" name="q" value="{{ $q }}" placeholder="Cari judul, nomor peraturan, subjek, atau abstrak…" maxlength="100" />
      <select class="form-select" name="tahun" aria-label="Filter tahun" style="max-width: 140px;">
        <option value="">Semua Tahun</option>
        @foreach ($daftarTahun as $th)
          <option value="{{ $th }}" @selected($tahunAktif === (string) $th)>{{ $th }}</option>
        @endforeach
      </select>
      <select class="form-select" name="status_hukum" aria-label="Filter status hukum" style="max-width: 160px;">
        <option value="">Semua Status</option>
        @foreach (array_keys(JdihDokumen::STATUS_HUKUM) as $st)
          <option value="{{ $st }}" @selected($statusAktif === $st)>{{ $st }}</option>
        @endforeach
      </select>
      <button type="submit" class="ws-btn ws-btn--primary"><i class="bi bi-search"></i> Cari</button>
    </form>

    {{-- Chip Jenis Peraturan --}}
    <div class="ws-chips mb-4">
      <a href="{{ route('web.jdih', array_filter(['q' => $q, 'tahun' => $tahunAktif, 'status_hukum' => $statusAktif])) }}" @class(['active' => $jenisAktif === ''])>Semua Jenis</a>
      @foreach (JdihDokumen::JENIS as $j)
        <a href="{{ route('web.jdih', array_filter(['jenis' => $j, 'q' => $q, 'tahun' => $tahunAktif, 'status_hukum' => $statusAktif])) }}" @class(['active' => $jenisAktif === $j])>{{ $j }}</a>
      @endforeach
    </div>

    <div class="row g-5">
      <div class="col-lg-8">
        <h2 class="ws-sidebar-title">
          @if ($q !== '')
            Hasil pencarian “{{ $q }}” <small class="text-muted fw-normal">({{ $dokumen->total() }})</small>
          @else
            Daftar Produk Hukum <small class="text-muted fw-normal">({{ $dokumen->total() }})</small>
          @endif
        </h2>

        @forelse ($dokumen as $d)
          <article class="card border-0 shadow-sm rounded-3 mb-3">
            <div class="card-body p-4">
              <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <div class="d-flex flex-wrap align-items-center gap-2">
                  <span class="badge text-bg-success-subtle text-success-emphasis border border-success-subtle">{{ $d->jenis }}</span>
                  <span class="badge {{ $d->status_hukum === 'Berlaku' ? 'text-bg-success' : ($d->status_hukum === 'Diubah' ? 'text-bg-warning' : 'text-bg-secondary') }}">{{ $d->status_hukum }}</span>
                </div>
                <small class="text-muted font-monospace">No. {{ $d->nomor }} · Tahun {{ $d->tahun }}</small>
              </div>

              <h3 class="h5 fw-bold mb-2">
                <a href="{{ route('web.jdih.detail', $d->slug) }}" class="text-decoration-none text-dark">{{ $d->judul }}</a>
              </h3>

              <div class="ws-meta mb-2">
                @if ($d->tanggal_penetapan)
                  <span><i class="bi bi-calendar3"></i> Ditetapkan {{ $d->tanggal_penetapan->translatedFormat('d F Y') }}</span>
                @endif
                @if ($d->bidang_hukum)
                  <span><i class="bi bi-tag"></i> {{ $d->bidang_hukum }}</span>
                @endif
              </div>

              @if ($d->abstrak)
                <p class="text-muted small ws-clamp-2 mb-3">{{ $d->abstrak }}</p>
              @endif

              <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="{{ route('web.jdih.detail', $d->slug) }}" class="btn btn-outline-success btn-sm">
                  <i class="bi bi-file-earmark-text me-1"></i> Lihat Metadata
                </a>
                @if ($d->file_pdf)
                  <a href="{{ route('web.jdih.unduh', ['slug' => $d->slug, 'stream' => 1]) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-eye me-1"></i> Pratinjau PDF
                  </a>
                  <a href="{{ route('web.jdih.unduh', $d->slug) }}" class="btn btn-success btn-sm">
                    <i class="bi bi-download me-1"></i> Unduh PDF
                  </a>
                @endif
              </div>
            </div>
          </article>
        @empty
          <div class="ws-kosong">
            <i class="bi bi-bank2"></i>
            {{ $q !== '' || $jenisAktif !== '' || $tahunAktif !== '' || $statusAktif !== '' ? 'Tidak ada produk hukum yang cocok dengan filter Anda.' : 'Belum ada produk hukum JDIH yang diterbitkan.' }}
          </div>
        @endforelse

        @if ($dokumen->hasPages())
          <nav class="ws-paging mt-4 d-flex justify-content-center" aria-label="Halaman JDIH">
            {{ $dokumen->onEachSide(1)->links('pagination::bootstrap-5') }}
          </nav>
        @endif
      </div>

      <aside class="col-lg-4">
        <div class="ws-sticky">
          <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-body">
              <h2 class="h6 fw-bold mb-2"><i class="bi bi-bank2 text-success me-1"></i> Tentang JDIH Desa</h2>
              <p class="small text-muted mb-0">
                Jaringan Dokumentasi dan Informasi Hukum (JDIH) menyediakan akses terbuka terhadap Peraturan Desa, Peraturan Kepala Desa, dan Keputusan Kepala Desa sesuai standar metadata Permenkumham No. 8 Tahun 2019.
              </p>
            </div>
          </div>

          <h2 class="ws-sidebar-title">Berita Terkini</h2>
          @forelse ($terkini as $t)
            <a class="ws-populer" href="{{ $t->url }}">
              <h4 class="ws-clamp-2">{{ $t->judul }}</h4>
              <div class="ws-meta">
                <span><i class="bi bi-calendar3"></i>{{ $t->tanggal_terbit?->translatedFormat('d M Y') }}</span>
              </div>
            </a>
          @empty
            <p class="text-muted small">Belum ada berita.</p>
          @endforelse
        </div>
      </aside>
    </div>
  </div>
@endsection

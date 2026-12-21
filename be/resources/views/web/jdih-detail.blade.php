@extends('layouts.web')

@section('title', $dokumen->judul . ' — JDIH Desa')
@section('meta_description', $dokumen->abstrak ? \Illuminate\Support\Str::limit($dokumen->abstrak, 155) : ($dokumen->jenis.' Nomor '.$dokumen->nomor.' Tahun '.$dokumen->tahun))

@section('content')
  <section class="ws-band">
    <div class="container">
      <ol class="ws-crumb" aria-label="Breadcrumb">
        <li><a href="{{ route('web.beranda') }}">Beranda</a></li>
        <li><a href="{{ route('web.jdih') }}">JDIH</a></li>
        <li>{{ $dokumen->nomor }}</li>
      </ol>
      <h1>{{ $dokumen->judul }}</h1>
      <p>{{ $dokumen->jenis }} · Nomor {{ $dokumen->nomor }} · Tahun {{ $dokumen->tahun }}</p>
    </div>
  </section>

  <div class="container ws-tarik pb-5">
    <div class="row g-5">
      <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-3 mb-4">
          <div class="card-body p-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-3 border-bottom">
              <h2 class="h6 fw-bold mb-0"><i class="bi bi-bank2 text-success me-1"></i> Metadata Produk Hukum</h2>
              <span class="badge {{ $dokumen->status_hukum === 'Berlaku' ? 'text-bg-success' : ($dokumen->status_hukum === 'Diubah' ? 'text-bg-warning' : 'text-bg-secondary') }}">{{ $dokumen->status_hukum }}</span>
            </div>

            <dl class="row mb-0 g-2 small">
              @foreach ([
                ['Tipe Dokumen', $dokumen->tipe_dokumen],
                ['Jenis / Bentuk Peraturan', $dokumen->jenis],
                ['Nomor Peraturan', $dokumen->nomor],
                ['Tahun Terbit', $dokumen->tahun],
                ['T.E.U. Badan / Pemrakarsa', $dokumen->teu_badan ?: '-'],
                ['Tempat Penetapan', $dokumen->tempat_penetapan ?: '-'],
                ['Tanggal Penetapan', $dokumen->tanggal_penetapan?->translatedFormat('d F Y') ?: '-'],
                ['Tanggal Pengundangan', $dokumen->tanggal_pengundangan?->translatedFormat('d F Y') ?: '-'],
                ['Sumber', $dokumen->sumber ?: '-'],
                ['Bidang Hukum', $dokumen->bidang_hukum ?: '-'],
                ['Subjek / Kata Kunci', $dokumen->subjek ?: '-'],
                ['Bahasa', $dokumen->bahasa ?: 'Bahasa Indonesia'],
              ] as [$lbl, $isi])
                <dt class="col-sm-4 text-muted fw-medium">{{ $lbl }}</dt>
                <dd class="col-sm-8 mb-1">{{ $isi }}</dd>
              @endforeach
            </dl>
          </div>
        </div>

        @if ($dokumen->abstrak || $dokumen->catatan)
          <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-body p-4">
              @if ($dokumen->abstrak)
                <h2 class="h6 fw-bold mb-2"><i class="bi bi-journal-text text-success me-1"></i> Abstrak / Materi Pokok</h2>
                <p class="text-muted mb-3" style="white-space: pre-line;">{{ $dokumen->abstrak }}</p>
              @endif
              @if ($dokumen->catatan)
                <h2 class="h6 fw-bold mb-2">Catatan Status</h2>
                <p class="text-muted mb-0" style="white-space: pre-line;">{{ $dokumen->catatan }}</p>
              @endif
            </div>
          </div>
        @endif

        @if ($dokumen->file_pdf)
          <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
              <div class="d-flex align-items-center gap-3">
                <i class="bi bi-file-earmark-pdf-fill text-danger fs-2"></i>
                <div>
                  <div class="fw-semibold">{{ $dokumen->file_nama_asli ?: ($dokumen->slug.'.pdf') }}</div>
                  <small class="text-muted">{{ $dokumen->file_ukuran_teks ?: 'Naskah PDF Resmi' }}</small>
                </div>
              </div>
              <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('web.jdih.unduh', ['slug' => $dokumen->slug, 'stream' => 1]) }}" target="_blank" rel="noopener" class="btn btn-outline-success btn-sm">
                  <i class="bi bi-eye me-1"></i> Pratinjau PDF
                </a>
                <a href="{{ route('web.jdih.unduh', $dokumen->slug) }}" class="btn btn-success btn-sm">
                  <i class="bi bi-download me-1"></i> Unduh PDF
                </a>
              </div>
            </div>
          </div>
        @endif

        <div class="mt-4">
          <a href="{{ route('web.jdih') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar JDIH</a>
        </div>
      </div>

      <aside class="col-lg-4">
        <div class="ws-sticky">
          @if ($terkait->isNotEmpty())
            <h2 class="ws-sidebar-title">Produk Hukum Sejenis</h2>
            @foreach ($terkait as $item)
              <a class="ws-populer" href="{{ route('web.jdih.detail', $item->slug) }}">
                <h4 class="ws-clamp-2">{{ $item->judul }}</h4>
                <div class="ws-meta">
                  <span><i class="bi bi-file-earmark-text"></i> No. {{ $item->nomor }}</span>
                  <span><i class="bi bi-calendar3"></i> {{ $item->tahun }}</span>
                </div>
              </a>
            @endforeach
          @endif

          <h2 class="ws-sidebar-title mt-4">Berita Terkini</h2>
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

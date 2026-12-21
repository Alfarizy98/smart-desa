@extends('layouts.app')

@section('title', $dokumen->judul . ' — JDIH · ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@section('content')
        <div class="page-head">
          <div>
            <h1>Rincian <span>Dokumen JDIH</span></h1>
            <p>{{ $dokumen->jenis }} · Nomor <strong class="mono">{{ $dokumen->nomor }}</strong> · Tahun <strong>{{ $dokumen->tahun }}</strong></p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('jdih.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali</a>
            @if ($dokumen->file_pdf)
              <a href="{{ route('jdih.unduh', ['jdih' => $dokumen, 'stream' => 1]) }}" target="_blank" rel="noopener" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-eye"></i> Pratinjau PDF</a>
              <a href="{{ route('jdih.unduh', $dokumen) }}" class="btn btn-soft d-inline-flex align-items-center gap-2"><i class="bi bi-download"></i> Unduh PDF</a>
            @endif
            @can('jdih.ubah')
              <a href="{{ route('jdih.edit', $dokumen) }}" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-pencil"></i> Ubah</a>
            @endcan
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}
          </div>
        @endif

        <div class="row g-3">
          <div class="col-lg-8">
            <div class="card mb-3">
              <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <h2 class="card-title mb-0"><i class="bi bi-bank2 text-success me-1"></i> Metadata Produk Hukum</h2>
                <div class="d-flex gap-1">
                  <span class="badge-soft {{ $dokumen->badge_status_hukum }}">{{ $dokumen->status_hukum }}</span>
                  <span class="badge-soft {{ $dokumen->status_publikasi === 'Terbit' ? 'is-info' : 'is-pending' }}">{{ $dokumen->status_publikasi }}</span>
                </div>
              </div>
              <div class="card-body">
                <h3 class="h5 fw-bold mb-3">{{ $dokumen->judul }}</h3>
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
                    <dt class="col-sm-4 text-muted-2 fw-medium">{{ $lbl }}</dt>
                    <dd class="col-sm-8 mb-1">{{ $isi }}</dd>
                  @endforeach
                </dl>
              </div>
            </div>

            @if ($dokumen->abstrak || $dokumen->catatan)
              <div class="card">
                <div class="card-header">
                  <h2 class="card-title mb-0"><i class="bi bi-journal-text text-success me-1"></i> Abstrak &amp; Catatan</h2>
                </div>
                <div class="card-body">
                  @if ($dokumen->abstrak)
                    <h4 class="h6 text-muted-2 text-uppercase small fw-bold">Abstrak / Materi Pokok</h4>
                    <p class="mb-3" style="white-space: pre-line;">{{ $dokumen->abstrak }}</p>
                  @endif
                  @if ($dokumen->catatan)
                    <h4 class="h6 text-muted-2 text-uppercase small fw-bold">Catatan Status</h4>
                    <p class="mb-0" style="white-space: pre-line;">{{ $dokumen->catatan }}</p>
                  @endif
                </div>
              </div>
            @endif
          </div>

          <div class="col-lg-4">
            <div class="card mb-3">
              <div class="card-header">
                <h2 class="card-title mb-0"><i class="bi bi-file-earmark-pdf text-danger me-1"></i> Berkas Digital</h2>
              </div>
              <div class="card-body">
                @if ($dokumen->file_pdf)
                  <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="stat-chip__icon tint-rose"><i class="bi bi-file-earmark-pdf-fill"></i></div>
                    <div class="overflow-hidden">
                      <div class="fw-semibold text-truncate">{{ $dokumen->file_nama_asli ?: basename($dokumen->file_pdf) }}</div>
                      <small class="text-muted-2">{{ $dokumen->file_ukuran_teks ?: 'Dokumen PDF' }}</small>
                    </div>
                  </div>
                  <div class="d-grid gap-2">
                    <a href="{{ route('jdih.unduh', ['jdih' => $dokumen, 'stream' => 1]) }}" target="_blank" rel="noopener" class="btn btn-primary btn-sm"><i class="bi bi-eye me-1"></i> Buka Pratinjau PDF</a>
                    <a href="{{ route('jdih.unduh', $dokumen) }}" class="btn btn-ghost btn-sm"><i class="bi bi-download me-1"></i> Unduh Berkas</a>
                  </div>
                @else
                  <p class="text-muted-2 small mb-2">Belum ada berkas PDF yang diunggah untuk dokumen ini.</p>
                  @can('jdih.ubah')
                    <a href="{{ route('jdih.edit', $dokumen) }}#sec-berkas" class="btn btn-soft btn-sm"><i class="bi bi-upload me-1"></i> Unggah PDF Sekarang</a>
                  @endcan
                @endif
              </div>
            </div>

            <div class="card">
              <div class="card-body small text-muted-2">
                <div class="mb-1"><strong>Diinput oleh:</strong> {{ $dokumen->user?->name ?? 'Sistem / Seeder' }}</div>
                <div class="mb-1"><strong>Dibuat:</strong> {{ $dokumen->created_at?->translatedFormat('d M Y H:i') }}</div>
                <div><strong>Diperbarui:</strong> {{ $dokumen->updated_at?->translatedFormat('d M Y H:i') }}</div>
              </div>
            </div>
          </div>
        </div>
@endsection

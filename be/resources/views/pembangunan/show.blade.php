@extends('layouts.app')

@section('title', $kegiatan->judul . ' — Pembangunan · ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@push('styles')
  <link href="{{ asset('assets/css/peta.css') }}?v={{ filemtime(public_path('assets/css/peta.css')) }}" rel="stylesheet" />
@endpush

@section('content')
        <div class="page-head">
          <div>
            <h1>Rincian <span>Kegiatan Pembangunan</span></h1>
            <p>{{ $kegiatan->bidang ?: 'Pembangunan' }} · Tahun Anggaran <strong>{{ $kegiatan->tahun_anggaran }}</strong></p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('pembangunan.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali</a>
            @if ($kegiatan->status_publikasi === 'Terbit')
              <a href="{{ route('web.pembangunan.detail', $kegiatan->slug) }}" target="_blank" rel="noopener" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-box-arrow-up-right"></i> Lihat di Web</a>
            @endif
            @can('pembangunan.ubah')
              <button type="button" class="btn btn-soft d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#dokModal"><i class="bi bi-camera"></i> Catat Progres</button>
              <a href="{{ route('pembangunan.edit', $kegiatan) }}" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-pencil"></i> Ubah</a>
            @endcan
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert"><i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}</div>
        @endif

        <div class="row g-3">
          <div class="col-lg-8">
            <div class="card mb-3">
              <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <h2 class="card-title mb-0"><i class="bi bi-cone-striped text-success me-1"></i> Data Kegiatan</h2>
                <div class="d-flex gap-1">
                  <span class="badge-soft {{ $kegiatan->badge_status }}">{{ $kegiatan->status }}</span>
                  <span class="badge-soft {{ $kegiatan->status_publikasi === 'Terbit' ? 'is-info' : 'is-pending' }}">{{ $kegiatan->status_publikasi }}</span>
                </div>
              </div>
              <div class="card-body">
                <h3 class="h5 fw-bold mb-3">{{ $kegiatan->judul }}</h3>
                <div class="mb-3">
                  <div class="d-flex justify-content-between small mb-1"><span class="text-muted-2">Progres fisik</span><strong class="mono">{{ $kegiatan->progres }}%</strong></div>
                  <div class="pb-progres" role="progressbar" aria-label="Progres kegiatan" aria-valuenow="{{ $kegiatan->progres }}" aria-valuemin="0" aria-valuemax="100"><div class="pb-progres__isi" style="width: {{ $kegiatan->progres }}%"></div></div>
                </div>
                <dl class="pb-dl">
                  @foreach ([
                    ['Bidang', $kegiatan->bidang ?: '-'],
                    ['Sumber Dana', $kegiatan->sumber_dana],
                    ['Anggaran', $kegiatan->anggaran_teks],
                    ['Sifat Proyek', $kegiatan->sifat_proyek],
                    ['Volume', $kegiatan->volume ?: '-'],
                    ['Pelaksana', $kegiatan->pelaksana ?: '-'],
                    ['Tanggal Mulai', $kegiatan->tanggal_mulai?->translatedFormat('d F Y') ?: '-'],
                    ['Target Selesai', $kegiatan->tanggal_selesai?->translatedFormat('d F Y') ?: '-'],
                    ['Lokasi', $kegiatan->lokasi_teks],
                    ['Manfaat', $kegiatan->manfaat ?: '-'],
                    ['Keterangan', $kegiatan->keterangan ?: '-'],
                  ] as [$lbl, $isi])
                    <dt>{{ $lbl }}</dt><dd>{{ $isi }}</dd>
                  @endforeach
                </dl>
              </div>
            </div>

            <div class="card">
              <div class="card-header d-flex align-items-center justify-content-between gap-2">
                <h2 class="card-title mb-0"><i class="bi bi-camera text-success me-1"></i> Dokumentasi Progres <small class="text-muted-2 fw-normal">({{ $kegiatan->dokumentasi->count() }})</small></h2>
                @can('pembangunan.ubah')
                  <button type="button" class="btn btn-soft btn-sm" data-bs-toggle="modal" data-bs-target="#dokModal"><i class="bi bi-plus-lg"></i> Catat Progres</button>
                @endcan
              </div>
              <div class="card-body">
                @forelse ($kegiatan->dokumentasi as $d)
                  @if ($loop->first)<ol class="pb-linimasa">@endif
                  <li class="pb-linimasa__item">
                    <span class="pb-linimasa__angka @if($d->persentase >= 100) is-selesai @endif">{{ $d->persentase }}%</span>
                    <div class="pb-linimasa__isi">
                      <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <strong>{{ $d->tanggal->translatedFormat('d F Y') }}</strong>
                        @can('pembangunan.ubah')
                          <button type="button" class="btn btn-ghost btn-sm" title="Hapus dokumentasi" aria-label="Hapus dokumentasi {{ $d->tanggal->translatedFormat('d F Y') }}"
                                  data-bs-toggle="modal" data-bs-target="#hapusModal" data-action="{{ route('pembangunan.dokumentasi.destroy', [$kegiatan, $d]) }}" data-judul="Dokumentasi {{ $d->tanggal->translatedFormat('d F Y') }} ({{ $d->persentase }}%)"><i class="bi bi-trash text-danger"></i></button>
                        @endcan
                      </div>
                      @if ($d->keterangan)<p class="mb-0 small" style="white-space: pre-line;">{{ $d->keterangan }}</p>@endif
                      @if ($d->foto_url)<a href="{{ $d->foto_url }}" target="_blank" rel="noopener"><img class="pb-linimasa__foto" src="{{ $d->foto_url }}" alt="Foto progres {{ $d->persentase }}%" loading="lazy" /></a>@endif
                      <small class="text-muted-2 d-block mt-1">Dicatat {{ $d->user?->name ?: 'sistem' }} · {{ $d->created_at?->translatedFormat('d M Y H:i') }}</small>
                    </div>
                  </li>
                  @if ($loop->last)</ol>@endif
                @empty
                  <div class="empty-state py-4"><i class="bi bi-camera"></i><p>Belum ada dokumentasi. Catat progres pertama untuk memperbarui persentase kegiatan.</p></div>
                @endforelse
              </div>
            </div>
          </div>

          <div class="col-lg-4">
            <div class="card mb-3">
              <div class="card-header"><h2 class="card-title mb-0"><i class="bi bi-image text-success me-1"></i> Foto Utama</h2></div>
              <div class="card-body">
                @if ($kegiatan->foto_url)
                  <img class="pb-foto" src="{{ $kegiatan->foto_url }}" alt="Foto {{ $kegiatan->judul }}" />
                @else
                  <div class="pb-foto pb-foto--kosong"><i class="bi bi-image"></i></div>
                @endif
              </div>
            </div>
            <div class="card mb-3">
              <div class="card-header"><h2 class="card-title mb-0"><i class="bi bi-geo-alt text-success me-1"></i> Titik Lokasi</h2></div>
              <div class="card-body">
                @if ($kegiatan->punya_koordinat)
                  <p class="mono small mb-2">{{ $kegiatan->latitude }}, {{ $kegiatan->longitude }}</p>
                  <a class="btn btn-soft btn-sm" href="https://www.openstreetmap.org/?mlat={{ $kegiatan->latitude }}&mlon={{ $kegiatan->longitude }}#map=18/{{ $kegiatan->latitude }}/{{ $kegiatan->longitude }}" target="_blank" rel="noopener"><i class="bi bi-map"></i> Buka di OpenStreetMap</a>
                @else
                  <p class="small text-muted-2 mb-0">Belum ada titik koordinat. Tambahkan lewat <strong>Ubah</strong> → Lokasi &amp; Peta agar kegiatan tampil di Peta Desa.</p>
                @endif
              </div>
            </div>
            <div class="card">
              <div class="card-body small text-muted-2">
                Dibuat {{ $kegiatan->user?->name ?: 'sistem' }} · {{ $kegiatan->created_at?->translatedFormat('d M Y H:i') }}<br>
                Diperbarui {{ $kegiatan->updated_at?->translatedFormat('d M Y H:i') }}
              </div>
            </div>
          </div>
        </div>
@endsection

@push('modals')
  @can('pembangunan.ubah')
    <div class="modal fade" id="dokModal" tabindex="-1" aria-labelledby="dokModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-lg">
        <form class="modal-content" id="dataForm" method="post" enctype="multipart/form-data" novalidate
              action="{{ route('pembangunan.dokumentasi.store', $kegiatan) }}" data-entity="Dokumentasi Progres" data-title-html="Dokumentasi Progres">
          @csrf
          <div class="modal-header">
            <h5 class="modal-title" id="dokModalLabel"><i class="bi bi-camera text-success me-1"></i> Catat Progres Kegiatan</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <label class="form-label req" for="dkTanggal">Tanggal</label>
                <x-datepicker id="dkTanggal" name="tanggal" :value="old('tanggal', today()->format('Y-m-d'))" required />
              </div>
              <div class="col-md-6">
                <label class="form-label req" for="dkPersen">Progres Fisik (%)</label>
                <div class="input-group has-validation">
                  <input type="number" class="form-control mono @error('persentase') is-invalid @enderror" id="dkPersen" name="persentase" min="0" max="100" value="{{ old('persentase', min(100, $kegiatan->progres + 25)) }}" required />
                  <span class="input-group-text">%</span>
                  <x-ferr for="persentase" pesan="Isi angka 0–100." />
                </div>
              </div>
              <div class="col-12">
                <label class="form-label" for="dkKet">Keterangan</label>
                <textarea class="form-control @error('keterangan') is-invalid @enderror" id="dkKet" name="keterangan" rows="2" maxlength="1000" placeholder="mis. Pemadatan badan jalan selesai, mulai pengaspalan lapis pertama">{{ old('keterangan') }}</textarea>
                <x-ferr for="keterangan" />
              </div>
            </div>
            @include('pembangunan._foto', ['foto' => null, 'punya' => false, 'id' => 'dk'])
            <div class="form-hint mt-2"><i class="bi bi-info-circle"></i> Persentase kegiatan mengikuti dokumentasi dengan tanggal terbaru. 100% = Selesai.</div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan Dokumentasi</button>
          </div>
        </form>
      </div>
    </div>
    @can('artikel.lihat')
      @include('media._pemilih')
    @endcan
  @endcan
  @include('pembangunan._modal-hapus', ['judul' => 'Hapus Dokumentasi?', 'pesan' => 'akan dihapus. Progres kegiatan dihitung ulang dari dokumentasi terbaru yang tersisa.'])
@endpush

@push('scripts')
  @can('pembangunan.ubah')
    <script src="{{ asset('assets/js/form-ux.js') }}"></script>
    @can('artikel.lihat')<script src="{{ asset('assets/js/media-pemilih.js') }}"></script>@endcan
    <script src="{{ asset('assets/js/pembangunan-form.js') }}?v={{ filemtime(public_path('assets/js/pembangunan-form.js')) }}"></script>
    @if ($errors->any())
      <script @nonce>document.addEventListener("DOMContentLoaded", function () { bootstrap.Modal.getOrCreateInstance(document.getElementById("dokModal")).show(); });</script>
    @endif
  @endcan
@endpush

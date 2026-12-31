@extends('layouts.app')

@section('title', 'Cetak Surat — Smart Desa')

@php
  // Pemohon dari daftar Penduduk ikut di semua tautan form & pencarian
  $bawa = $pemohon ? ['penduduk' => $pemohon->id] : [];
  $bisa = fn ($s) => ! $pemohon?->isNonWarga() || $s->boleh_non_warga;
@endphp

@section('content')

        <div class="page-head">
          <div>
            <h1>Cetak <span>Surat</span></h1>
            <p>Klik kategori surat untuk melihat daftar surat yang tersedia di {{ $identitasDesa->sebutan_desa }} {{ $identitasDesa->nama_desa }}.</p>
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}
          </div>
        @endif

        @if ($pemohon)
          <div class="alert alert-info d-flex flex-wrap align-items-center gap-2" role="status">
            <i class="bi bi-person-check-fill"></i>
            <span>Membuat surat untuk <strong>{{ $pemohon->nama }}</strong> ({{ $pemohon->nik ?? 'tanpa NIK' }}). Pilih jenis suratnya.</span>
            @if ($pemohon->status_dasar !== 'hidup')<span class="badge-soft is-dead">Status: {{ ucfirst($pemohon->status_dasar) }}</span>@endif
            <a class="ms-auto" href="{{ route('cetak-surat.index') }}">Tanpa pemohon</a>
          </div>
        @endif

        <!-- Pencarian cepat: pilih judul → langsung ke form buat surat (value = URL form) -->
        <div class="card mb-3">
          <div class="card-body">
            <div class="row g-3 align-items-end">
              <div class="col-lg-7">
                <label class="form-label" for="cariSurat">Cari Cepat Judul Surat yang Akan Dicetak</label>
                <select class="form-select" id="cariSurat" data-placeholder="--- Cari Judul Surat Yang Akan Dicetak ---">
                  <option value=""></option>
                  @foreach ($semua->filter($bisa) as $s)
                    <option value="{{ route('cetak-surat.form', [$s] + $bawa) }}">{{ $s->nama }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-lg-5">
                <label class="form-label" for="saringSurat">Saring Nama Surat atau Kode</label>
                <form class="d-flex align-items-center gap-2" method="get" action="{{ route('cetak-surat.index') }}" role="search">
                  @if ($pemohon)<input type="hidden" name="penduduk" value="{{ $pemohon->id }}" />@endif
                  <div class="position-relative flex-grow-1">
                    <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-muted-2" aria-hidden="true"></i>
                    <input type="search" class="form-control ps-5" id="saringSurat" name="q" value="{{ $q }}"
                           placeholder="Ketik nama surat atau kode…" aria-label="Saring surat" style="height: 40px;" />
                  </div>
                  <button class="btn btn-primary d-inline-flex align-items-center justify-content-center gap-1 px-3 flex-shrink-0" type="submit" style="height: 40px;">
                    <i class="bi bi-search"></i><span>Cari</span>
                  </button>
                  @if ($q !== '')
                    <a class="btn btn-ghost d-inline-flex align-items-center justify-content-center flex-shrink-0" href="{{ route('cetak-surat.index', $bawa) }}" title="Reset pencarian" style="height: 40px; width: 40px;"><i class="bi bi-arrow-counterclockwise"></i></a>
                  @endif
                </form>
              </div>
            </div>
          </div>
        </div>

        <div class="d-flex align-items-center justify-content-between mb-3">
          <span class="text-muted-2 small">
            <strong>{{ $kategoriGrup->count() }}</strong> kategori · <strong>{{ $totalSurat }}</strong> surat aktif
            @if ($q !== '') untuk pencarian “<strong>{{ $q }}</strong>”@endif
          </span>
          <span class="text-muted-2 small d-none d-md-inline"><i class="bi bi-hand-index-thumb me-1"></i> Klik kategori untuk membuka daftar surat</span>
        </div>

        @forelse ($kategoriGrup as $grup)
          @php
            $tints = ['tint-green', 'tint-blue', 'tint-amber', 'tint-purple', 'tint-cyan', 'tint-rose'];
            $tint = $tints[$loop->index % count($tints)];
            $bukaAwal = $q !== '';
          @endphp
          <div class="surat-cat-card mb-3 {{ $bukaAwal ? 'is-open' : '' }}" data-cat-card>
            <button type="button" class="surat-cat-card__head" aria-expanded="{{ $bukaAwal ? 'true' : 'false' }}">
              <span class="stat-chip__icon {{ $tint }}"><i class="bi bi-folder2-open"></i></span>
              <span class="surat-cat-card__meta">
                <strong>{{ $grup['nama'] }}</strong>
                @if ($grup['deskripsi'])
                  <small>{{ $grup['deskripsi'] }}</small>
                @endif
              </span>
              <span class="badge-soft is-info">{{ $grup['surat']->count() }} surat</span>
              <i class="bi bi-chevron-down surat-cat-card__chev" aria-hidden="true"></i>
            </button>

            <div class="surat-cat-card__body">
              <div class="surat-cat-card__inner">
                @if ($grup['surat']->isEmpty())
                  <div class="p-3 text-muted-2 small">
                    <i class="bi bi-info-circle me-1"></i> Belum ada surat aktif di kategori ini. Atur melalui <a href="{{ route('jenis-surat.index') }}">Pengaturan Surat</a>.
                  </div>
                @else
                  <div class="table-wrap">
                    <table class="table align-middle mb-0">
                      <thead>
                        <tr>
                          <th scope="col">No</th>
                          <th scope="col">Aksi</th>
                          <th scope="col">Nama Surat</th>
                          <th scope="col">Kode / Klasifikasi</th>
                          <th scope="col">Lampiran</th>
                        </tr>
                      </thead>
                      <tbody>
                        @foreach ($grup['surat'] as $s)
                          <tr>
                            <td class="text-muted-2">{{ $loop->iteration }}</td>
                            <td class="text-nowrap">
                              <div class="d-inline-flex align-items-center gap-1">
                                @if (! $bisa($s))
                                  <span class="badge-soft is-inactive" title="Jenis surat ini tidak untuk non-warga">Khusus warga</span>
                                @elseif ($s->template_html)
                                  <a href="{{ route('cetak-surat.form', [$s] + $bawa) }}" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1">
                                    <i class="bi bi-file-earmark-plus"></i> Buat Surat
                                  </a>
                                @else
                                  <a href="{{ route('jenis-surat.template', $s) }}" class="btn btn-soft btn-sm d-inline-flex align-items-center gap-1" title="Template belum disusun">
                                    <i class="bi bi-file-earmark-code"></i> Susun Template
                                  </a>
                                @endif
                                <form method="post" action="{{ route('jenis-surat.favorit', $s) }}" class="d-inline">
                                  @csrf
                                  @if ($s->favorit)
                                    <button class="btn btn-icon btn-ghost border-0" type="submit" title="Hapus dari favorit" aria-label="Hapus {{ $s->nama }} dari favorit"><i class="bi bi-star-fill text-warning"></i></button>
                                  @else
                                    <button class="btn btn-icon btn-ghost border-0" type="submit" title="Jadikan favorit" aria-label="Jadikan {{ $s->nama }} favorit"><i class="bi bi-star text-muted-2"></i></button>
                                  @endif
                                </form>
                              </div>
                            </td>
                            <td class="fw-semibold">{{ $s->nama }}</td>
                            <td class="mono">{{ $s->kode_klasifikasi }}</td>
                            <td class="text-muted-2 small">{{ $s->lampiran_teks ?: '—' }}</td>
                          </tr>
                        @endforeach
                      </tbody>
                    </table>
                  </div>
                @endif
              </div>
            </div>
          </div>
        @empty
          <div class="card">
            <div class="card-body">
              <div class="empty-state">
                <i class="bi bi-envelope-paper"></i>
                <p>Tidak ada jenis surat aktif{{ $q !== '' ? ' yang cocok' : '' }}. Aktifkan lewat menu Pengaturan Surat.</p>
              </div>
            </div>
          </div>
        @endforelse
@endsection

@push('scripts')
  <script src="{{ asset('assets/js/surat-cetak.js') }}"></script>
  <script @nonce>
    document.addEventListener("DOMContentLoaded", function () {
      document.querySelectorAll("[data-cat-card]").forEach(function (card) {
        var btn = card.querySelector(".surat-cat-card__head");
        if (!btn) return;
        btn.addEventListener("click", function () {
          var open = card.classList.toggle("is-open");
          btn.setAttribute("aria-expanded", open ? "true" : "false");
        });
      });
    });
  </script>
@endpush

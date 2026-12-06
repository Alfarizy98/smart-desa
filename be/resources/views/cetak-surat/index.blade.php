@extends('layouts.app')

@section('title', 'Cetak Surat — Smart Desa')

@php
  $sortLink = fn (string $kolom) => request()->fullUrlWithQuery([
      'sort' => $kolom,
      'dir' => request('sort') === $kolom && request('dir') !== 'desc' ? 'desc' : 'asc',
  ]);
@endphp

@section('content')

        <div class="page-head">
          <div>
            <h1>Cetak <span>Surat</span></h1>
            <p>Pilih jenis surat yang akan dibuat untuk penduduk {{ $identitasDesa->sebutan_desa }} {{ $identitasDesa->nama_desa }}.</p>
          </div>
          <a href="{{ route('jenis-surat.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2">
            <i class="bi bi-gear"></i> Pengaturan Surat
          </a>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}
          </div>
        @endif

        <!-- Pencarian cepat: pilih judul → langsung ke form buat surat (value = URL form) -->
        <div class="card mb-3">
          <div class="card-body">
            <label class="form-label" for="cariSurat">Cari Judul Surat yang Akan Dicetak</label>
            <select class="form-select" id="cariSurat" data-placeholder="--- Cari Judul Surat Yang Akan Dicetak ---">
              <option value=""></option>
              @foreach ($semua as $s)
                <option value="{{ route('cetak-surat.form', $s) }}">{{ $s->nama }}</option>
              @endforeach
            </select>
          </div>
        </div>

        <div class="card">
          <div class="card-header flex-column align-items-stretch">
            <div class="table-toolbar">
              <form class="search-inline" method="get" action="{{ route('cetak-surat.index') }}" role="search">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" class="form-control" name="q" value="{{ request('q') }}"
                       placeholder="Cari nama surat atau kode…" aria-label="Cari di tabel" />
              </form>
              <div class="d-flex align-items-center gap-2">
                <span class="text-muted-2 small d-none d-md-inline">{{ $jenis->total() }} surat aktif</span>
                <a class="btn btn-ghost btn-sm d-inline-flex align-items-center gap-1" href="{{ route('cetak-surat.index') }}">
                  <i class="bi bi-arrow-clockwise"></i> <span class="d-none d-sm-inline">Muat ulang</span>
                </a>
              </div>
            </div>
          </div>

          <div class="table-wrap">
            <table class="table align-middle mb-0" id="cetakTable">
              <thead>
                <tr>
                  <th scope="col">No</th>
                  <th scope="col">Aksi</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('nama') }}">Nama Surat <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('kode_klasifikasi') }}">Kode / Klasifikasi <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">Lampiran</th>
                </tr>
              </thead>
              <tbody id="cetakBody">
                @forelse ($jenis as $s)
                  <tr>
                    <td class="text-muted-2">{{ $jenis->firstItem() + $loop->index }}</td>
                    <td class="text-nowrap">
                      <div class="d-inline-flex align-items-center gap-1">
                        @if ($s->template_html)
                          <a href="{{ route('cetak-surat.form', $s) }}" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1">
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
                @empty
                  <tr><td colspan="5">
                    <div class="empty-state"><i class="bi bi-envelope-paper"></i><p>Tidak ada jenis surat aktif{{ request('q') ? ' yang cocok' : '' }}. Aktifkan lewat menu Pengaturan Surat.</p></div>
                  </td></tr>
                @endforelse
              </tbody>
            </table>
          </div>

          <div class="table-foot">
            <span class="text-muted-2 small">{{ $jenis->firstItem() ?? 0 }}–{{ $jenis->lastItem() ?? 0 }} dari {{ $jenis->total() }} surat</span>
            <nav aria-label="Navigasi halaman">{{ $jenis->onEachSide(1)->links('pagination::bootstrap-5') }}</nav>
          </div>
        </div>
@endsection

@push('scripts')
  <script src="{{ asset('assets/js/surat-cetak.js') }}"></script>
@endpush

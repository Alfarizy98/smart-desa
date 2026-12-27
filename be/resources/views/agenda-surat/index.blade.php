@extends('layouts.app')

@section('title', 'Agenda Surat · ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@php
  use App\Models\Surat;
  $masuk = $jenis === 'Masuk';
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>Agenda <span>Surat</span></h1>
            <p>Pencatatan surat masuk dan surat keluar dinas — sumber Buku Agenda dan Buku Ekspedisi. Surat layanan warga dari menu Cetak Surat otomatis masuk <a href="{{ route('buku-administrasi.show', 'agenda-keluar') }}">Buku Agenda Surat Keluar</a>.</p>
          </div>
          @can('buku_administrasi.tambah')
            <a href="{{ route('agenda-surat.create', ['jenis' => $jenis]) }}" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-plus-lg"></i> Catat Surat {{ $jenis }}</a>
          @endcan
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert"><i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}</div>
        @endif

        <div class="row g-3 mb-4">
          @foreach ([
            [$stats['masuk'], 'tint-blue', 'bi-envelope-arrow-down', 'Surat Masuk ' . now()->year],
            [$stats['keluar'], 'tint-green', 'bi-envelope-arrow-up', 'Surat Keluar ' . now()->year],
            [$stats['bulan'], 'tint-amber', 'bi-calendar-month', 'Tercatat Bulan Ini'],
          ] as [$nilai, $tint, $ikon, $label])
            <div class="col-6 col-lg-4">
              <div class="stat-chip">
                <span class="stat-chip__icon {{ $tint }}"><i class="bi {{ $ikon }}"></i></span>
                <div><div class="stat-chip__value">{{ $nilai }}</div><div class="stat-chip__label">{{ $label }}</div></div>
              </div>
            </div>
          @endforeach
        </div>

        <ul class="nav nav-pills sd-pill-tabs gap-2 mb-3">
          @foreach (['Masuk' => 'bi-envelope-arrow-down', 'Keluar' => 'bi-envelope-arrow-up'] as $j => $ikon)
            <li class="nav-item"><a class="nav-link d-inline-flex align-items-center gap-2 @if($jenis === $j) active @endif" href="{{ route('agenda-surat.index', ['jenis' => $j]) }}"><i class="bi {{ $ikon }}"></i> Surat {{ $j }}</a></li>
          @endforeach
        </ul>

        <div class="card">
          <div class="card-header flex-column align-items-stretch">
            <form class="table-toolbar flex-wrap" method="get" action="{{ route('agenda-surat.index') }}" role="search">
              <input type="hidden" name="jenis" value="{{ $jenis }}" />
              <div class="search-inline">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari perihal, {{ $masuk ? 'pengirim' : 'tujuan' }}, atau nomor surat…" aria-label="Cari agenda" />
              </div>
              <div class="d-flex gap-2">
                <select class="form-select" name="tahun" aria-label="Tahun" onchange="this.form.submit()" data-native style="width:auto; padding-right: 2.5rem">
                  <option value="">Semua tahun</option>
                  @foreach ($tahunList as $th)<option value="{{ $th }}" @selected((int) request('tahun') === (int) $th)>{{ $th }}</option>@endforeach
                </select>
                <select class="form-select" name="bulan" aria-label="Bulan" onchange="this.form.submit()" data-native style="width:auto; padding-right: 2.5rem">
                  <option value="">Semua bulan</option>
                  @foreach (Surat::BULAN as $no => $nm)<option value="{{ $no }}" @selected((int) request('bulan') === $no)>{{ $nm }}</option>@endforeach
                </select>
              </div>
            </form>
          </div>
          <div class="table-wrap">
            <table class="table align-middle mb-0">
              <thead>
                <tr>
                  <th scope="col">No. Agenda</th>
                  <th scope="col">Aksi</th>
                  <th scope="col">{{ $masuk ? 'Diterima' : 'Dikirim' }}</th>
                  <th scope="col">Nomor &amp; Tgl Surat</th>
                  <th scope="col">{{ $masuk ? 'Pengirim' : 'Ditujukan Kepada' }}</th>
                  <th scope="col">Perihal</th>
                  <th scope="col">{{ $masuk ? 'Disposisi' : 'Keterangan' }}</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($agenda as $a)
                  <tr>
                    <td class="mono text-nowrap fw-semibold">{{ $a->nomor_agenda }}/{{ $a->tahun }}</td>
                    <td class="text-nowrap">
                      <div class="row-actions">
                        @can('buku_administrasi.ubah')
                          <a href="{{ route('agenda-surat.edit', $a) }}" class="btn btn-ghost" title="Ubah" aria-label="Ubah agenda {{ $a->nomor_agenda }}"><i class="bi bi-pencil text-warning"></i></a>
                        @endcan
                        @can('buku_administrasi.hapus')
                          <button type="button" class="btn btn-ghost" title="Hapus" aria-label="Hapus agenda {{ $a->nomor_agenda }}" data-bs-toggle="modal" data-bs-target="#hapusModal" data-action="{{ route('agenda-surat.destroy', $a) }}" data-judul="Agenda {{ $a->nomor_agenda }}/{{ $a->tahun }} — {{ \Illuminate\Support\Str::limit($a->perihal, 40) }}"><i class="bi bi-trash text-danger"></i></button>
                        @endcan
                      </div>
                    </td>
                    <td class="text-nowrap">{{ $a->tanggal->translatedFormat('d M Y') }}</td>
                    <td><span class="mono">{{ $a->nomor_surat ?: '-' }}</span><small class="d-block text-muted-2">{{ $a->tanggal_surat?->translatedFormat('d M Y') }}</small></td>
                    <td>{{ $a->pihak }}</td>
                    <td>{{ $a->perihal }}</td>
                    <td><small>{{ ($masuk ? $a->disposisi : $a->keterangan) ?: '-' }}</small></td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
          <div class="empty-state @if($agenda->isNotEmpty()) d-none @endif"><i class="bi bi-envelope-paper"></i><p>Belum ada surat {{ strtolower($jenis) }} yang tercatat.</p></div>
          <div class="table-foot">
            <form class="per-page" method="get" action="{{ route('agenda-surat.index') }}">
              @foreach (request()->except(['per_page', 'page']) as $k => $nilai)<input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />@endforeach
              <span>Tampilkan</span>
              <select class="form-select" name="per_page" aria-label="Data per halaman" onchange="this.form.submit()" data-native>
                @foreach ([15, 25, 50] as $pp)<option @selected($agenda->perPage() === $pp)>{{ $pp }}</option>@endforeach
              </select>
              <span class="d-none d-sm-inline">dari {{ $agenda->firstItem() ?? 0 }}–{{ $agenda->lastItem() ?? 0 }} · {{ $agenda->total() }} surat</span>
            </form>
            <nav aria-label="Navigasi halaman">{{ $agenda->onEachSide(1)->links('pagination::bootstrap-5') }}</nav>
          </div>
        </div>
@endsection

@push('modals')
  @include('pembangunan._modal-hapus', ['judul' => 'Hapus Catatan Agenda?', 'pesan' => 'akan dihapus dari buku agenda. Nomor agenda berikutnya tidak berubah.'])
@endpush

@extends('layouts.app')

@section('title', 'Pemantauan Balita · ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@php
  use App\Http\Controllers\KesehatanBalitaController;
  use App\Support\Antropometri;
  $dusunList = \App\Models\Wilayah::where('level', 'dusun')->orderBy('urutan')->pluck('nama');
@endphp

@push('styles')
  <link href="{{ asset('assets/css/kesehatan.css') }}?v={{ filemtime(public_path('assets/css/kesehatan.css')) }}" rel="stylesheet" />
@endpush

@section('content')
        <div class="page-head">
          <div>
            <h1>Pemantauan <span>Balita</span></h1>
            <p>Status gizi tiap balita dari pengukuran terakhir: TB/U (stunting), BB/TB (wasting), BB/U (underweight).</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('kesehatan.balita.ekspor', request()->query()) }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-file-earmark-excel"></i> Ekspor Excel</a>
            @can('kesehatan.tambah')
              <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#ukurModal"><i class="bi bi-plus-lg"></i> Catat Pengukuran</button>
            @endcan
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert"><i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}</div>
        @endif

        <div class="row g-3 mb-4">
          @foreach ([
            [$stats['balita'], 'tint-blue', 'bi-emoji-smile', 'Balita', null],
            [$stats['ditimbang'], 'tint-green', 'bi-check2-circle', 'Diukur Bulan Ini', 'belum-bulan-ini'],
            [$stats['stunting'], 'tint-rose', 'bi-arrow-down-up', 'Stunting', 'stunting'],
            [$stats['belum'], 'tint-amber', 'bi-hourglass', 'Belum Pernah Diukur', 'belum-pernah'],
          ] as [$nilai, $tint, $ikon, $label, $st])
            <div class="col-6 col-lg-3">
              <div class="stat-chip">
                <span class="stat-chip__icon {{ $tint }}"><i class="bi {{ $ikon }}"></i></span>
                <div><div class="stat-chip__value">{{ $nilai }}</div><div class="stat-chip__label">{{ $label }}</div></div>
              </div>
            </div>
          @endforeach
        </div>

        <form class="card filter-panel mb-3" method="get" action="{{ route('kesehatan.balita.index') }}">
          <div class="card-header"><h2 class="card-title"><i class="bi bi-funnel-fill text-success me-1"></i> Filter Balita</h2></div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-md-6 col-lg-4">
                <label class="form-label" for="fStatus">Status Gizi</label>
                <select class="form-select" id="fStatus" name="status" data-search="false">
                  <option value="">Semua</option>
                  @foreach (KesehatanBalitaController::FILTER_STATUS as $k => $lbl)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $lbl }}</option>@endforeach
                </select>
              </div>
              <div class="col-md-6 col-lg-3">
                <label class="form-label" for="fDusun">Dusun</label>
                <select class="form-select" id="fDusun" name="dusun" data-search="false">
                  <option value="">Semua Dusun</option>
                  @foreach ($dusunList as $d)<option @selected(request('dusun') === $d)>{{ $d }}</option>@endforeach
                </select>
              </div>
              <div class="col-md-6 col-lg-3">
                <label class="form-label" for="fPosyandu">Posyandu</label>
                <select class="form-select" id="fPosyandu" name="posyandu" data-search="false">
                  <option value="">Semua</option>
                  @foreach ($posyandu as $py)<option value="{{ $py->id }}" @selected((int) request('posyandu') === $py->id)>{{ $py->nama }}</option>@endforeach
                </select>
              </div>
              <div class="col-md-6 col-lg-2">
                <label class="form-label" for="fJk">Jenis Kelamin</label>
                <select class="form-select" id="fJk" name="jenis_kelamin" data-search="false">
                  <option value="">Semua</option>
                  <option value="L" @selected(request('jenis_kelamin') === 'L')>Laki-laki</option>
                  <option value="P" @selected(request('jenis_kelamin') === 'P')>Perempuan</option>
                </select>
              </div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-3">
              <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="submit"><i class="bi bi-search"></i> Terapkan Filter</button>
              <a class="btn btn-ghost d-inline-flex align-items-center gap-2" href="{{ route('kesehatan.balita.index') }}"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
            </div>
          </div>
        </form>

        <div class="card">
          <div class="card-header flex-column align-items-stretch">
            <div class="table-toolbar">
              <form class="search-inline" method="get" action="{{ route('kesehatan.balita.index') }}" role="search">
                @foreach (request()->only(['status', 'dusun', 'posyandu', 'jenis_kelamin', 'per_page']) as $k => $nilai)<input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />@endforeach
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari nama, NIK, atau nomor KK…" aria-label="Cari balita" />
              </form>
              <span class="text-muted-2 small d-none d-md-inline">{{ $balita->total() }} balita</span>
            </div>
          </div>
          <div class="table-wrap">
            <table class="table align-middle mb-0">
              <thead>
                <tr>
                  <th scope="col">No</th>
                  <th scope="col">Balita</th>
                  <th scope="col">Umur</th>
                  <th scope="col">Ukur Terakhir</th>
                  <th scope="col">BB / TB</th>
                  <th scope="col">TB/U</th>
                  <th scope="col">BB/TB</th>
                  <th scope="col">BB/U</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($balita as $b)
                  @php $p = $b->pengukuranTerakhir; $umur = $b->tanggal_lahir->diff(today()); @endphp
                  <tr>
                    <td class="text-muted-2">{{ $balita->firstItem() + $loop->index }}</td>
                    <td>
                      <a href="{{ route('kesehatan.balita.show', $b) }}" class="fw-semibold text-reset text-decoration-none d-block">{{ $b->nama }}</a>
                      <small class="text-muted-2">{{ $b->jenis_kelamin === 'P' ? 'P' : 'L' }} · Ibu: {{ $b->nama_ibu ?: '-' }} · {{ $b->dusun ?: '-' }}</small>
                    </td>
                    <td class="text-nowrap">{{ $umur->y * 12 + $umur->m }} bln</td>
                    <td class="text-nowrap">
                      @if ($p)
                        {{ $p->tanggal_ukur->translatedFormat('d M Y') }}
                        @if ($p->tanggal_ukur->lt(now()->startOfMonth()))<small class="d-block text-warning"><i class="bi bi-clock-history"></i> belum bulan ini</small>@endif
                      @else
                        <span class="badge-soft is-pending">Belum diukur</span>
                      @endif
                    </td>
                    <td class="mono text-nowrap">{{ $p ? str_replace('.', ',', $p->berat_badan) . ' kg' : '-' }}<small class="d-block text-muted-2">{{ $p?->tinggi_badan ? str_replace('.', ',', $p->tinggi_badan) . ' cm' : '' }}</small></td>
                    @foreach (['status_tbu' => 'z_tbu', 'status_bbtb' => 'z_bbtb', 'status_bbu' => 'z_bbu'] as $st => $z)
                      <td>
                        @if ($p?->{$st})
                          <div class="ks-status"><span class="badge-soft {{ Antropometri::BADGE[$p->{$st}] ?? '' }}">{{ $p->{$st} }}</span><span class="ks-z mono">z {{ number_format($p->{$z}, 2, ',', '') }}</span></div>
                        @else
                          <span class="text-muted-2">-</span>
                        @endif
                      </td>
                    @endforeach
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
          <div class="empty-state @if($balita->isNotEmpty()) d-none @endif"><i class="bi bi-emoji-smile"></i><p>Tidak ada balita yang cocok. Balita diambil otomatis dari data penduduk (warga hidup, umur 0–60 bulan).</p></div>
          <div class="table-foot">
            <form class="per-page" method="get" action="{{ route('kesehatan.balita.index') }}">
              @foreach (request()->except(['per_page', 'page']) as $k => $nilai)<input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />@endforeach
              <span>Tampilkan</span>
              <select class="form-select" name="per_page" aria-label="Data per halaman" onchange="this.form.submit()" data-native>
                @foreach ([15, 25, 50] as $pp)<option @selected($balita->perPage() === $pp)>{{ $pp }}</option>@endforeach
              </select>
              <span class="d-none d-sm-inline">dari {{ $balita->firstItem() ?? 0 }}–{{ $balita->lastItem() ?? 0 }} · {{ $balita->total() }} balita</span>
            </form>
            <nav aria-label="Navigasi halaman">{{ $balita->onEachSide(1)->links('pagination::bootstrap-5') }}</nav>
          </div>
        </div>
@endsection

@can('kesehatan.tambah')
  @push('modals')
    @include('kesehatan.balita._modal-ukur', ['anak' => null])
  @endpush
  @push('scripts')
    <script src="{{ asset('assets/js/form-ux.js') }}"></script>
    <script src="{{ asset('assets/js/penduduk-select.js') }}"></script>
    @if ($errors->any())
      <script>document.addEventListener("DOMContentLoaded", function () { bootstrap.Modal.getOrCreateInstance(document.getElementById("ukurModal")).show(); });</script>
    @endif
  @endpush
@endcan

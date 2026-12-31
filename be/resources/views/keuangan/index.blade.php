@extends('layouts.app')

@section('title', 'Keuangan Desa · ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@php
  use App\Models\KeuanganApbdes;
  $rp = fn ($n) => KeuanganApbdes::rupiah($n);
  $bukaBuat = $errors->any() && old('_form') === 'buat';
@endphp

@push('styles')
  <link href="{{ asset('assets/css/keuangan.css') }}?v={{ filemtime(public_path('assets/css/keuangan.css')) }}" rel="stylesheet" />
@endpush

@section('content')
        <div class="page-head">
          <div>
            <h1>Keuangan <span>Desa</span></h1>
            <p>APBDes per tahun anggaran: rincian pendapatan, belanja per bidang, pembiayaan, dan realisasinya.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            @if ($daftar->contains('terbit', true))
              <a href="{{ route('web.keuangan') }}" target="_blank" rel="noopener" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-box-arrow-up-right"></i> Lihat di Web</a>
            @endif
            @can('keuangan.tambah')
              <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#buatModal"><i class="bi bi-plus-lg"></i> Buat APBDes</button>
            @endcan
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert"><i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}</div>
        @endif

        @if ($terbaru)
          @php $r = $terbaru->ring; @endphp
          <div class="row g-3 mb-4">
            @foreach ([
              ['tint-green', 'bi-arrow-down-left-circle', $rp($r['pendapatan']['anggaran']), 'Pendapatan '.$terbaru->tahun],
              ['tint-rose', 'bi-arrow-up-right-circle', $rp($r['belanja']['anggaran']), 'Belanja '.$terbaru->tahun],
              ['tint-blue', 'bi-graph-up-arrow', str_replace('.', ',', $r['belanja']['persen']).'%', 'Realisasi Belanja'],
              ['tint-amber', 'bi-wallet2', $rp($r['silpa']['realisasi']), 'Sisa Kas (Realisasi)'],
            ] as [$tint, $ikon, $nilai, $label])
              <div class="col-6 col-lg-3">
                <div class="stat-chip">
                  <span class="stat-chip__icon {{ $tint }}"><i class="bi {{ $ikon }}"></i></span>
                  <div><div class="stat-chip__value" style="font-size: 1.05rem;">{{ $nilai }}</div><div class="stat-chip__label">{{ $label }}</div></div>
                </div>
              </div>
            @endforeach
          </div>
        @endif

        <div class="card">
          <div class="card-header"><h2 class="card-title mb-0"><i class="bi bi-cash-coin text-success me-1"></i> Daftar APBDes</h2></div>
          <div class="table-wrap">
            <table class="table align-middle mb-0">
              <thead>
                <tr>
                  <th scope="col">Aksi</th>
                  <th scope="col">Tahun</th>
                  <th scope="col">Status</th>
                  <th scope="col" class="text-end">Pendapatan</th>
                  <th scope="col" class="text-end">Belanja</th>
                  <th scope="col" style="min-width: 150px;">Realisasi Belanja</th>
                  <th scope="col" class="text-end">Surplus / Defisit</th>
                  <th scope="col">Publikasi</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($daftar as $a)
                  @php $r = $a->ring; @endphp
                  <tr>
                    <td class="text-nowrap">
                      <div class="row-actions">
                        <a href="{{ route('keuangan.show', $a) }}" class="btn btn-ghost" title="Rincian anggaran" aria-label="Buka APBDes {{ $a->tahun }}"><i class="bi bi-eye text-primary"></i></a>
                        <a href="{{ route('keuangan.realisasi.index', $a) }}" class="btn btn-ghost" title="Realisasi" aria-label="Realisasi APBDes {{ $a->tahun }}"><i class="bi bi-receipt text-success"></i></a>
                        @can('keuangan.hapus')
                          <button type="button" class="btn btn-ghost" title="Hapus" aria-label="Hapus APBDes {{ $a->tahun }}" data-bs-toggle="modal" data-bs-target="#hapusModal" data-action="{{ route('keuangan.destroy', $a) }}" data-judul="APBDes {{ $a->tahun }}"><i class="bi bi-trash text-danger"></i></button>
                        @endcan
                      </div>
                    </td>
                    <td><a href="{{ route('keuangan.show', $a) }}" class="fw-bold text-reset text-decoration-none mono">{{ $a->tahun }}</a>
                      @if ($a->nomor_perdes)<small class="text-muted-2 d-block">Perdes {{ $a->nomor_perdes }}</small>@endif
                    </td>
                    <td><span class="badge-soft {{ KeuanganApbdes::BADGE_STATUS[$a->status] ?? 'is-inactive' }}">{{ $a->status }}</span></td>
                    <td class="text-end mono text-nowrap">{{ $rp($r['pendapatan']['anggaran']) }}</td>
                    <td class="text-end mono text-nowrap">{{ $rp($r['belanja']['anggaran']) }}</td>
                    <td>
                      <div class="ku-bar is-keluar"><span style="width: {{ min(100, $r['belanja']['persen']) }}%"></span></div>
                      <span class="ku-persen">{{ str_replace('.', ',', $r['belanja']['persen']) }}% · {{ $rp($r['belanja']['realisasi']) }}</span>
                    </td>
                    <td class="text-end mono text-nowrap {{ $r['surplus']['anggaran'] < 0 ? 'text-danger' : '' }}">{{ $rp($r['surplus']['anggaran']) }}</td>
                    <td>
                      @if ($a->terbit)
                        <span class="badge-soft is-active"><i class="bi bi-globe2"></i> Terbit</span>
                      @else
                        <span class="badge-soft is-inactive">Internal</span>
                      @endif
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
          <div class="empty-state @if($daftar->isNotEmpty()) d-none @endif">
            <i class="bi bi-cash-coin"></i>
            <p>Belum ada APBDes. Buat APBDes tahun berjalan untuk mulai mencatat anggaran dan realisasi.</p>
          </div>
        </div>
@endsection

@push('modals')
  @can('keuangan.tambah')
    <div class="modal fade" id="buatModal" tabindex="-1" aria-labelledby="buatModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-lg">
        <form class="modal-content" method="post" action="{{ route('keuangan.store') }}" novalidate>
          @csrf
          <input type="hidden" name="_form" value="buat" />
          <div class="modal-header">
            <h5 class="modal-title" id="buatModalLabel"><i class="bi bi-plus-circle text-success me-1"></i> Buat APBDes</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            @include('keuangan._field-apbdes', ['px' => 'bt', 'aktif' => $bukaBuat, 'apb' => null, 'sumberSalin' => $daftar])
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
          </div>
        </form>
      </div>
    </div>
  @endcan
  @include('pembangunan._modal-hapus', ['judul' => 'Hapus APBDes?', 'pesan' => 'beserta seluruh rincian anggaran dan transaksi realisasinya akan dihapus permanen.'])
@endpush

@push('scripts')
  @include('keuangan._script-apbdes')
  @if ($bukaBuat)
    <script @nonce>document.addEventListener("DOMContentLoaded", function () { bootstrap.Modal.getOrCreateInstance(document.getElementById("buatModal")).show(); });</script>
  @endif
@endpush

@extends('layouts.app')

@section('title', $item->nama_barang . ' · Buku Inventaris Desa · ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@php
  use App\Models\InventarisDesa;
  [$ikon, $tint, $kib] = InventarisDesa::GOLONGAN_INFO[$item->golongan] ?? ['bi-box-seam', 'tint-green', '-'];
  $tgl = fn ($d) => $d ? $d->translatedFormat('d F Y') : '-';
  $umur = max(0, (int) now()->year - $item->tahun_perolehan);
@endphp

@push('styles')
  <link href="{{ asset('assets/css/inventaris.css') }}?v={{ filemtime(public_path('assets/css/inventaris.css')) }}" rel="stylesheet" />
@endpush

@section('content')
        <div class="page-head">
          <div>
            <h1>Detail <span>Aset</span></h1>
            <p>Kartu inventaris satu aset desa — bisa dicetak atau diunduh sebagai PDF.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('inventaris.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Daftar Aset</a>
            <a href="{{ route('inventaris.pdf', $item) }}" target="_blank" rel="noopener" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-printer"></i> Cetak</a>
            <a href="{{ route('inventaris.pdf', [$item, 'unduh' => 1]) }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-file-earmark-pdf"></i> Unduh PDF</a>
            @can('buku_administrasi.ubah')
              <a href="{{ route('inventaris.edit', $item) }}" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-pencil"></i> Ubah</a>
            @endcan
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert"><i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}</div>
        @endif

        <div class="card mb-3">
          <div class="card-body">
            <div class="inv-head">
              <span class="inv-head__icon {{ $tint }}"><i class="bi {{ $ikon }}"></i></span>
              <div class="inv-head__meta">
                <h2>{{ $item->nama_barang }}</h2>
                <p><span class="mono">{{ $item->kode_barang }}</span> · KIB {{ $kib }} — {{ $item->golongan }}</p>
                <span class="badge-soft {{ $item->badge_kondisi }} mt-2 d-inline-block">{{ $item->kondisi_teks }}</span>
              </div>
              <div class="inv-nilai">
                <small>Nilai Perolehan</small>
                <strong class="mono">{{ $item->harga_teks }}</strong>
                <small>{{ $item->jumlah_teks }} · diperoleh {{ $item->tahun_perolehan }}@if($umur > 0) ({{ $umur }} tahun lalu)@endif</small>
              </div>
            </div>
          </div>
        </div>

        <div class="row g-3">
          <div class="col-lg-7">
            <div class="card h-100">
              <div class="card-header"><h2 class="card-title"><i class="bi {{ $item->isTanah() ? 'bi-bounding-box' : 'bi-box-seam' }} text-success me-1"></i> {{ $item->isTanah() ? 'Data Bidang Tanah' : 'Data Barang' }}</h2></div>
              <div class="card-body">
                <dl class="inv-dl">
                  <dt>Kode Register</dt><dd class="mono">{{ $item->kode_barang }}</dd>
                  <dt>Nama Aset</dt><dd>{{ $item->nama_barang }}</dd>
                  <dt>Golongan</dt><dd>{{ $item->golongan }}</dd>
                  @if ($item->isTanah())
                    <dt>Luas</dt><dd class="mono">{{ $item->luas_teks ?? '-' }}</dd>
                    <dt>Status Hak</dt><dd>{{ $item->status_hak ?: '-' }}</dd>
                    <dt>No. Sertifikat/Persil</dt><dd class="mono">{{ $item->nomor_sertifikat ?: '-' }}</dd>
                    <dt>Kelas Tanah</dt><dd>{{ $item->kelas ?: '-' }}</dd>
                    <dt>Penggunaan</dt><dd>{{ $item->penggunaan ?: '-' }}</dd>
                    <dt>Patok Tanda Batas</dt><dd><span class="inv-flag {{ $item->patok_batas ? 'is-ada' : 'is-tidak' }}"><i class="bi {{ $item->patok_batas ? 'bi-check-circle-fill' : 'bi-dash-circle' }}"></i> {{ $item->patok_batas ? 'Ada' : 'Tidak ada' }}</span></dd>
                    <dt>Papan Nama</dt><dd><span class="inv-flag {{ $item->papan_nama ? 'is-ada' : 'is-tidak' }}"><i class="bi {{ $item->papan_nama ? 'bi-check-circle-fill' : 'bi-dash-circle' }}"></i> {{ $item->papan_nama ? 'Ada' : 'Tidak ada' }}</span></dd>
                  @else
                    <dt>Merk/Tipe/Ukuran</dt><dd>{{ $item->merk_tipe ?: '-' }}</dd>
                    <dt>Jumlah</dt><dd class="mono">{{ $item->jumlah }} {{ $item->satuan }}</dd>
                    <dt>Kondisi</dt><dd>{{ $item->kondisi }}</dd>
                  @endif
                  <dt>Lokasi/Penempatan</dt><dd>{{ $item->lokasi ?: '-' }}</dd>
                  <dt>Keterangan</dt><dd style="white-space: pre-line;">{{ $item->keterangan ?: '-' }}</dd>
                </dl>
              </div>
            </div>
          </div>
          <div class="col-lg-5">
            <div class="card mb-3">
              <div class="card-header"><h2 class="card-title"><i class="bi bi-cash-stack text-success me-1"></i> Perolehan</h2></div>
              <div class="card-body">
                <dl class="inv-dl">
                  <dt>Tahun Perolehan</dt><dd class="mono">{{ $item->tahun_perolehan }}</dd>
                  @if ($item->isTanah())<dt>Tanggal Perolehan</dt><dd>{{ $tgl($item->tanggal_perolehan) }}</dd>@endif
                  <dt>Asal Perolehan</dt><dd>{{ $item->asal }}</dd>
                  <dt>Nilai Perolehan</dt><dd class="mono">{{ $item->harga_teks }}</dd>
                  @if (! $item->isTanah() && $item->jumlah > 1)<dt>Nilai per {{ $item->satuan }}</dt><dd class="mono">{{ InventarisDesa::rupiah(intdiv($item->harga, $item->jumlah)) }}</dd>@endif
                </dl>
              </div>
            </div>
            <div class="card">
              <div class="card-header"><h2 class="card-title"><i class="bi bi-clock-history text-success me-1"></i> Riwayat</h2></div>
              <div class="card-body">
                <ul class="inv-timeline">
                  <li><i class="bi bi-plus-lg tint-green"></i><div>Diperoleh ({{ $item->asal }})<small>{{ $item->isTanah() && $item->tanggal_perolehan ? $tgl($item->tanggal_perolehan) : 'Tahun ' . $item->tahun_perolehan }}</small></div></li>
                  @if ($item->mutasi)
                    <li><i class="bi bi-arrow-left-right tint-blue"></i><div>Mutasi<small>{{ $item->mutasi }}</small></div></li>
                  @endif
                  @if ($item->dihapus)
                    <li><i class="bi bi-archive tint-rose"></i><div>Dihapuskan — {{ $item->alasan_hapus }}<small>{{ $tgl($item->tanggal_hapus) }}</small></div></li>
                  @else
                    <li><i class="bi bi-check2 tint-amber"></i><div>Masih dimiliki desa<small>Diperbarui {{ $item->updated_at?->translatedFormat('d F Y') }}</small></div></li>
                  @endif
                </ul>
              </div>
            </div>
          </div>
        </div>

        @can('buku_administrasi.hapus')
          <div class="d-flex justify-content-end mt-3">
            <button type="button" class="btn btn-ghost text-danger d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#hapusModal" data-action="{{ route('inventaris.destroy', $item) }}" data-judul="{{ $item->nama_barang }} ({{ $item->kode_barang }})"><i class="bi bi-trash"></i> Hapus Data Aset</button>
          </div>
        @endcan
@endsection

@push('modals')
  @include('pembangunan._modal-hapus', ['judul' => 'Hapus Data Aset?', 'pesan' => 'akan dihapus permanen dari buku inventaris. Untuk aset yang rusak/dijual/disumbangkan/ditukar, sebaiknya isi Penghapusan di form ubah agar riwayatnya tetap tercatat.'])
@endpush

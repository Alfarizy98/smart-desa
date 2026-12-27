@extends('layouts.app')

@section('title', 'Ibu Hamil · ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@php
  use App\Models\KesehatanKehamilan;
  $sortLink = fn (string $kolom) => request()->fullUrlWithQuery(['sort' => $kolom, 'dir' => request('sort') === $kolom && request('dir') === 'asc' ? 'desc' : 'asc', 'page' => null]);
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>Ibu <span>Hamil</span></h1>
            <p>Sasaran ibu hamil: usia kehamilan, perkiraan lahir (HPL), dan faktor risiko tinggi. Status hamil otomatis tersinkron ke data penduduk.</p>
          </div>
          @can('kesehatan.tambah')
            <a href="{{ route('kesehatan.ibu-hamil.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-plus-lg"></i> Catat Ibu Hamil</a>
          @endcan
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert"><i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}</div>
        @endif

        <div class="row g-3 mb-4">
          @foreach ([
            [$stats['hamil'], 'tint-blue', 'bi-person-heart', 'Sedang Hamil'],
            [$stats['risiko'], 'tint-rose', 'bi-exclamation-octagon', 'Risiko Tinggi'],
            [$stats['hpl'], 'tint-amber', 'bi-calendar-heart', 'HPL ≤ 30 Hari'],
            [$stats['tanpa_kia'], 'tint-purple', 'bi-journal-medical', 'Belum Punya Buku KIA'],
          ] as [$nilai, $tint, $ikon, $label])
            <div class="col-6 col-lg-3">
              <div class="stat-chip">
                <span class="stat-chip__icon {{ $tint }}"><i class="bi {{ $ikon }}"></i></span>
                <div><div class="stat-chip__value">{{ $nilai }}</div><div class="stat-chip__label">{{ $label }}</div></div>
              </div>
            </div>
          @endforeach
        </div>

        <div class="card">
          <div class="card-header flex-column align-items-stretch">
            <form class="table-toolbar flex-wrap" method="get" action="{{ route('kesehatan.ibu-hamil.index') }}" role="search">
              <div class="search-inline">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari nama atau NIK ibu…" aria-label="Cari ibu hamil" />
              </div>
              <div class="d-flex flex-wrap gap-2">
                <select class="form-select" name="status" aria-label="Status" onchange="this.form.submit()" data-native style="width:auto; padding-right: 2.5rem">
                  <option value="">Semua status</option>
                  @foreach (KesehatanKehamilan::STATUS as $s)<option @selected(request('status') === $s)>{{ $s }}</option>@endforeach
                </select>
                <select class="form-select" name="risiko" aria-label="Risiko" onchange="this.form.submit()" data-native style="width:auto; padding-right: 2.5rem">
                  <option value="">Semua risiko</option>
                  <option value="1" @selected(request('risiko') === '1')>Risiko tinggi</option>
                </select>
                @if ($posyandu->isNotEmpty())
                  <select class="form-select" name="posyandu" aria-label="Posyandu" onchange="this.form.submit()" data-native style="width:auto; padding-right: 2.5rem">
                    <option value="">Semua posyandu</option>
                    @foreach ($posyandu as $py)<option value="{{ $py->id }}" @selected((int) request('posyandu') === $py->id)>{{ $py->nama }}</option>@endforeach
                  </select>
                @endif
              </div>
            </form>
          </div>
          <div class="table-wrap">
            <table class="table align-middle mb-0">
              <thead>
                <tr>
                  <th scope="col">No</th>
                  <th scope="col">Aksi</th>
                  <th scope="col">Ibu</th>
                  <th scope="col">Kehamilan</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('hpht') }}">HPHT <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('hpl') }}">HPL <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">Faktor Risiko</th>
                  <th scope="col">Status</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($kehamilan as $k)
                  <tr>
                    <td class="text-muted-2">{{ $kehamilan->firstItem() + $loop->index }}</td>
                    <td class="text-nowrap">
                      <div class="row-actions">
                        @can('kesehatan.ubah')
                          <a href="{{ route('kesehatan.ibu-hamil.edit', $k) }}" class="btn btn-ghost" title="Ubah" aria-label="Ubah data {{ $k->penduduk?->nama }}"><i class="bi bi-pencil text-warning"></i></a>
                        @endcan
                        @can('kesehatan.hapus')
                          <button type="button" class="btn btn-ghost" title="Hapus" aria-label="Hapus data {{ $k->penduduk?->nama }}" data-bs-toggle="modal" data-bs-target="#hapusModal" data-action="{{ route('kesehatan.ibu-hamil.destroy', $k) }}" data-judul="Kehamilan {{ $k->penduduk?->nama }} (ke-{{ $k->kehamilan_ke }})"><i class="bi bi-trash text-danger"></i></button>
                        @endcan
                      </div>
                    </td>
                    <td>
                      <span class="fw-semibold d-block">{{ $k->penduduk?->nama }}</span>
                      <small class="text-muted-2">{{ $k->penduduk?->umur }} th · {{ $k->penduduk?->dusun ?: '-' }}@if($k->posyandu) · {{ $k->posyandu->nama }}@endif</small>
                    </td>
                    <td class="text-nowrap">
                      Ke-{{ $k->kehamilan_ke }}
                      @if ($k->status === 'Hamil')<small class="d-block text-muted-2">{{ $k->usia_teks }} · Trimester {{ $k->trimester }}</small>@endif
                    </td>
                    <td class="text-nowrap">{{ $k->hpht->translatedFormat('d M Y') }}</td>
                    <td class="text-nowrap">
                      {{ $k->hpl->translatedFormat('d M Y') }}
                      @if ($k->status === 'Hamil')
                        @php $sisa = (int) today()->diffInDays($k->hpl, false); @endphp
                        <small class="d-block {{ $sisa < 0 ? 'text-danger' : ($sisa <= 30 ? 'text-warning' : 'text-muted-2') }}">{{ $sisa < 0 ? 'lewat ' . abs($sisa) . ' hari' : $sisa . ' hari lagi' }}</small>
                      @endif
                    </td>
                    <td>
                      @forelse ($k->faktor_risiko ?? [] as $f)
                        <span class="badge-soft is-dead d-inline-block mb-1">{{ rtrim($f, '*') }}</span>
                      @empty
                        <small class="text-muted-2">-</small>
                      @endforelse
                    </td>
                    <td>
                      <span class="badge-soft {{ $k->badge_status }}">{{ $k->status }}</span>
                      @if ($k->tanggal_selesai)<small class="d-block text-muted-2">{{ $k->tanggal_selesai->translatedFormat('d M Y') }}</small>@endif
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
          <div class="empty-state @if($kehamilan->isNotEmpty()) d-none @endif"><i class="bi bi-person-heart"></i><p>Belum ada data ibu hamil.</p></div>
          <div class="table-foot">
            <form class="per-page" method="get" action="{{ route('kesehatan.ibu-hamil.index') }}">
              @foreach (request()->except(['per_page', 'page']) as $k => $nilai)<input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />@endforeach
              <span>Tampilkan</span>
              <select class="form-select" name="per_page" aria-label="Data per halaman" onchange="this.form.submit()" data-native>
                @foreach ([15, 25, 50] as $pp)<option @selected($kehamilan->perPage() === $pp)>{{ $pp }}</option>@endforeach
              </select>
              <span class="d-none d-sm-inline">dari {{ $kehamilan->firstItem() ?? 0 }}–{{ $kehamilan->lastItem() ?? 0 }} · {{ $kehamilan->total() }} data</span>
            </form>
            <nav aria-label="Navigasi halaman">{{ $kehamilan->onEachSide(1)->links('pagination::bootstrap-5') }}</nav>
          </div>
        </div>
@endsection

@push('modals')
  @include('pembangunan._modal-hapus', ['judul' => 'Hapus Data Kehamilan?', 'pesan' => 'akan dihapus. Status hamil di data penduduk ikut diperbarui.'])
@endpush

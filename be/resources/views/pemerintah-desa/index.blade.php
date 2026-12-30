@extends('layouts.app')

@section('title', 'Pemerintah Desa — Smart Desa')

@php
  $eksporQ = request()->only(['q', 'jabatan', 'status', 'jenis_kelamin', 'pendidikan', 'sort', 'dir']);
  $tgl = fn ($d) => $d ? $d->translatedFormat('d M Y') : '-';
@endphp

@section('content')
        <div class="page-head">
          <div><h1>Pemerintah <span>Desa</span></h1><p>Struktur &amp; data perangkat (aparatur) {{ $desa->sebutan_desa }} {{ $desa->nama_desa }}.</p></div>
          <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-ghost d-inline-flex align-items-center gap-2" type="button" data-print><i class="bi bi-printer"></i> Cetak</button>
            <div class="dropdown"><button class="btn btn-ghost d-inline-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown"><i class="bi bi-download"></i> Unduh <i class="bi bi-chevron-down small"></i></button><ul class="dropdown-menu dropdown-menu-end"><li><a class="dropdown-item" href="{{ route('pemerintah-desa.ekspor', ['format' => 'excel'] + $eksporQ) }}"><i class="bi bi-file-earmark-excel text-success"></i> Excel</a></li><li><a class="dropdown-item" href="{{ route('pemerintah-desa.ekspor', ['format' => 'pdf'] + $eksporQ) }}"><i class="bi bi-file-earmark-pdf text-danger"></i> PDF</a></li></ul></div>
            <a class="btn btn-primary d-inline-flex align-items-center gap-2" href="{{ route('pemerintah-desa.create') }}"><i class="bi bi-plus-lg"></i> Tambah Perangkat</a>
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}
          </div>
        @endif

        <div class="row g-3 mb-4">
          <div class="col-6 col-lg-3"><div class="stat-chip"><span class="stat-chip__icon tint-green"><i class="bi bi-person-badge-fill"></i></span><div><div class="stat-chip__value">{{ $stats['total'] }}</div><div class="stat-chip__label">Total Perangkat</div></div></div></div>
          <div class="col-6 col-lg-3"><div class="stat-chip"><span class="stat-chip__icon tint-blue"><i class="bi bi-person-check-fill"></i></span><div><div class="stat-chip__value">{{ $stats['aktif'] }}</div><div class="stat-chip__label">Aktif</div></div></div></div>
          <div class="col-6 col-lg-3"><div class="stat-chip"><span class="stat-chip__icon tint-cyan"><i class="bi bi-gender-male"></i></span><div><div class="stat-chip__value">{{ $stats['l'] }}</div><div class="stat-chip__label">Laki-laki</div></div></div></div>
          <div class="col-6 col-lg-3"><div class="stat-chip"><span class="stat-chip__icon tint-rose"><i class="bi bi-gender-female"></i></span><div><div class="stat-chip__value">{{ $stats['p'] }}</div><div class="stat-chip__label">Perempuan</div></div></div></div>
        </div>
        <form class="card filter-panel mb-3" method="get" action="{{ route('pemerintah-desa.index') }}">
          <div class="card-header"><h2 class="card-title"><i class="bi bi-funnel-fill text-success me-1"></i> Filter Data</h2></div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-6 col-md-4 col-lg-3"><label class="form-label" for="fJabatan">Jabatan</label><select class="form-select" id="fJabatan" name="jabatan"><option value="">Semua</option>@foreach ($opsiJabatan as $o)<option @selected(request('jabatan') === $o)>{{ $o }}</option>@endforeach</select></div>
              <div class="col-6 col-md-4 col-lg-3"><label class="form-label" for="fStatus">Status</label><select class="form-select" id="fStatus" name="status"><option value="">Semua</option>@foreach (\App\Models\PemerintahDesa::STATUS as $o)<option @selected(request('status') === $o)>{{ $o }}</option>@endforeach</select></div>
              <div class="col-6 col-md-4 col-lg-3"><label class="form-label" for="fSex">Jenis Kelamin</label><select class="form-select" id="fSex" name="jenis_kelamin"><option value="">Semua</option>@foreach (\App\Models\PemerintahDesa::JK as $k => $o)<option value="{{ $k }}" @selected(request('jenis_kelamin') === $k)>{{ $o }}</option>@endforeach</select></div>
              <div class="col-6 col-md-4 col-lg-3"><label class="form-label" for="fPend">Pendidikan</label><select class="form-select" id="fPend" name="pendidikan"><option value="">Semua</option>@foreach ($opsiPendidikan as $o)<option @selected(request('pendidikan') === $o)>{{ $o }}</option>@endforeach</select></div>
            </div>
            @if (request('q'))<input type="hidden" name="q" value="{{ request('q') }}" />@endif
            <div class="d-flex flex-wrap gap-2 mt-3">
              <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="submit"><i class="bi bi-search"></i> Terapkan Filter</button>
              <a class="btn btn-ghost d-inline-flex align-items-center gap-2" href="{{ route('pemerintah-desa.index') }}"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
            </div>
          </div>
        </form>
        @if ($stafSotk->isNotEmpty())
          <div class="card mb-3" id="stafSotk">
            <div class="card-header">
              <div>
                <h2 class="card-title">Staf di bagan SOTK yang belum terdaftar</h2>
                <small class="text-muted-2">Namanya baru diketik di SOTK. Lengkapi NIK &amp; datanya agar masuk daftar perangkat desa.</small>
              </div>
              <span class="badge-soft is-pending flex-shrink-0">{{ $stafSotk->count() }} orang</span>
            </div>
            <div class="table-wrap">
              <table class="table align-middle mb-0">
                <thead><tr><th scope="col">Nama</th><th scope="col">Jabatan</th><th scope="col" class="text-end">Aksi</th></tr></thead>
                <tbody>
                  @foreach ($stafSotk as $s)
                    <tr>
                      <td class="fw-semibold">{{ $s['nama'] }}</td>
                      <td>{{ $s['jabatan'] }}</td>
                      <td class="text-end">
                        @can('pemdes.tambah')
                          <a class="btn btn-soft btn-sm" href="{{ route('pemerintah-desa.create', ['nama' => $s['nama'], 'jabatan_id' => $s['jabatan_id']]) }}"><i class="bi bi-person-plus"></i> Lengkapi Data</a>
                        @else
                          <span class="small text-muted-2">Perlu izin Tambah</span>
                        @endcan
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          </div>
        @endif

        <div class="card">
          <div class="card-header flex-column align-items-stretch">
            <div class="table-toolbar">
              <form class="search-inline" method="get" action="{{ route('pemerintah-desa.index') }}" role="search"><i class="bi bi-search" aria-hidden="true"></i>@foreach (request()->only(['jabatan', 'status', 'jenis_kelamin', 'pendidikan']) as $k => $nilai)<input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />@endforeach<input type="search" class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari nama, jabatan, atau NIK…" aria-label="Cari perangkat" /></form>
              <div class="d-flex align-items-center gap-2"><span class="text-muted-2 small d-none d-md-inline">{{ $perangkat->total() }} data</span><a class="btn btn-ghost btn-sm d-inline-flex align-items-center gap-1" href="{{ route('pemerintah-desa.index') }}"><i class="bi bi-arrow-clockwise"></i> <span class="d-none d-sm-inline">Muat ulang</span></a></div>
            </div>
          </div>
          <div class="table-wrap">
            <table class="table align-middle mb-0" id="pemTable">
              <thead><tr><th scope="col">No</th><th scope="col">Aksi</th><th scope="col">Nama</th><th scope="col">NIK</th><th scope="col">Jabatan</th><th scope="col">L/P</th><th scope="col">Pendidikan</th><th scope="col">No. SK</th><th scope="col">Status</th></tr></thead>
              <tbody id="tableBody">
                @forelse ($perangkat as $p)
                  @php
                    $atas = $p->id === $idPertama;
                    $bawah = $p->id === $idTerakhir;
                    $detail = [
                        'foto' => $p->foto_url, 'nama' => $p->nama_lengkap, 'jabatan' => $p->jabatan?->nama ?? '-',
                        'nik' => $p->nik ?? '-', 'nip' => $p->nip, 'nipd' => $p->nipd, 'jenis_kelamin' => \App\Models\PemerintahDesa::JK[$p->jenis_kelamin] ?? '-',
                        'ttl' => trim(($p->tempat_lahir ?? '-').', '.$tgl($p->tanggal_lahir)),
                        'pendidikan' => $p->pendidikan ?? '-', 'pangkat_golongan' => $p->pangkat_golongan,
                        'no_sk' => $p->no_sk_pengangkatan ?? '-', 'tgl_angkat' => $tgl($p->tanggal_sk_pengangkatan),
                        'status' => $p->status_pegawai, 'aktif' => $p->isAktif(),
                        'edit' => route('pemerintah-desa.edit', $p), 'biodata' => route('pemerintah-desa.biodata', $p),
                    ];
                  @endphp
                  <tr>
                    <td class="text-muted-2">{{ $perangkat->firstItem() + $loop->index }}</td>
                    <td><div class="row-actions"><form method="post" action="{{ route('pemerintah-desa.urutan', $p) }}" class="d-inline">@csrf @method('PUT')<input type="hidden" name="arah" value="turun" /><button type="submit" class="btn btn-ghost @if($bawah) is-disabled @endif" @if($bawah) tabindex="-1" aria-disabled="true" @endif title="Turunkan urutan" aria-label="Turunkan urutan {{ $p->nama }}"><i class="bi bi-arrow-down text-success"></i></button></form><form method="post" action="{{ route('pemerintah-desa.urutan', $p) }}" class="d-inline">@csrf @method('PUT')<input type="hidden" name="arah" value="naik" /><button type="submit" class="btn btn-ghost @if($atas) is-disabled @endif" @if($atas) tabindex="-1" aria-disabled="true" @endif title="Naikkan urutan" aria-label="Naikkan urutan {{ $p->nama }}"><i class="bi bi-arrow-up text-success"></i></button></form><button type="button" class="btn btn-ghost" data-bs-toggle="modal" data-bs-target="#detailModal" data-perangkat="{{ json_encode($detail) }}" title="Rincian" aria-label="Rincian {{ $p->nama }}"><i class="bi bi-eye text-purple"></i></button><a href="{{ route('pemerintah-desa.edit', $p) }}" class="btn btn-ghost" title="Edit" aria-label="Edit {{ $p->nama }}"><i class="bi bi-pencil text-warning"></i></a><button type="button" class="btn btn-ghost" data-bs-toggle="modal" data-bs-target="#deleteModal" data-action="{{ route('pemerintah-desa.destroy', $p) }}" data-nama="{{ $p->nama_lengkap }}" data-aktif="{{ $p->isAktif() ? '1' : '0' }}" title="Hapus" aria-label="Hapus {{ $p->nama }}"><i class="bi bi-trash text-danger"></i></button></div></td>
                    <td>
                      <div class="person"><img class="person__avatar" src="{{ $p->foto_url }}" alt="Foto {{ $p->nama_lengkap }}" />
                        <div><div class="person__name">{{ $p->nama_lengkap }}</div><div class="person__sub">@if ($p->nip)NIP: {{ $p->nip }}@else NIPD: {{ $p->nipd ?? '-' }}@endif</div></div>
                      </div>
                    </td>
                    <td class="mono">{{ $p->nik ?? '-' }}</td>
                    <td class="fw-semibold">{{ $p->jabatan?->nama ?? '-' }}</td>
                    <td><span class="gender-pill {{ strtolower($p->jenis_kelamin) }}">{{ $p->jenis_kelamin }}</span></td>
                    <td>{{ $p->pendidikan ?? '-' }}</td>
                    <td class="mono">{{ $p->no_sk_pengangkatan ?? '-' }}</td>
                    <td><span class="badge-soft {{ $p->isAktif() ? 'is-active' : 'is-inactive' }}">{{ $p->status_pegawai }}</span></td>
                  </tr>
                @empty
                  <tr><td colspan="9">
                    <div class="empty-state"><i class="bi bi-person-badge"></i><p>{{ request()->hasAny(['q', 'jabatan', 'status', 'jenis_kelamin', 'pendidikan']) ? 'Tidak ada perangkat yang cocok dengan filter/pencarian.' : 'Belum ada perangkat desa. Klik "Tambah Perangkat" untuk menambahkan.' }}</p></div>
                  </td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
          <div class="table-foot">
            <form class="per-page" method="get" action="{{ route('pemerintah-desa.index') }}">
              @foreach (request()->except(['per_page', 'page']) as $k => $nilai)
                <input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />
              @endforeach
              <span>Tampilkan</span>
              <select class="form-select" name="per_page" aria-label="Data per halaman" onchange="this.form.submit()">
                @foreach ([10, 15, 25, 50] as $pp)
                  <option @selected((int) request('per_page', 15) === $pp)>{{ $pp }}</option>
                @endforeach
              </select>
              <span class="d-none d-sm-inline">dari {{ $perangkat->firstItem() ?? 0 }}–{{ $perangkat->lastItem() ?? 0 }} · {{ $perangkat->total() }} data</span>
            </form>
            <nav aria-label="Navigasi halaman">{{ $perangkat->onEachSide(1)->links('pagination::bootstrap-5') }}</nav>
          </div>
        </div>
@endsection

@push('modals')
  <div class="modal fade" id="detailModal" tabindex="-1" aria-labelledby="detailLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable"><div class="modal-content">
      <div class="modal-header"><h5 class="modal-title d-flex align-items-center gap-2" id="detailLabel"><i class="bi bi-person-vcard text-success"></i> Rincian Perangkat</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
      <div class="modal-body">
        <div class="d-flex align-items-center gap-3 mb-4"><img src="" alt="" id="detailFoto" style="width:64px;height:64px;border-radius:16px;object-fit:cover;" /><div><h4 class="mb-1" id="detailNama">-</h4><span class="badge-soft is-active" id="detailJabatan">-</span></div></div>
        <div class="row g-2">
          @foreach (['nama' => 'Nama', 'jabatan' => 'Jabatan', 'nik' => 'NIK', 'nip' => 'NIP', 'pangkat_golongan' => 'Pangkat/Golongan', 'nipd' => 'NIPD', 'jenis_kelamin' => 'Jenis Kelamin', 'ttl' => 'Tempat, Tgl Lahir', 'pendidikan' => 'Pendidikan', 'no_sk' => 'No. SK', 'tgl_angkat' => 'Tgl Pengangkatan'] as $f => $label)
            {{-- NIP + Pangkat hanya bila NIP terisi (ASN); NIPD hanya bila terisi — diatur pemerintah-desa.js --}}
            <div class="col-sm-6" data-detail-row="{{ $f }}"><div class="info-row py-2 border-0"><div><div class="info-row__label">{{ $label }}</div><div class="info-row__value {{ in_array($f, ['nik', 'nip', 'nipd', 'no_sk'], true) ? 'mono' : '' }}" data-detail="{{ $f }}">-</div></div></div></div>
          @endforeach
          <div class="col-12"><div class="info-row py-2 border-0"><div><div class="info-row__label">Status</div><div class="info-row__value"><span class="badge-soft is-active" id="detailStatus">-</span></div></div></div></div>
        </div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Tutup</button><a class="btn btn-soft" href="#" id="detailBiodata" target="_blank" rel="noopener"><i class="bi bi-printer"></i> Cetak Biodata</a><a class="btn btn-primary" href="#" id="detailEdit"><i class="bi bi-pencil"></i> Ubah Data</a></div>
    </div></div>
  </div>

  <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
      <div class="modal-body text-center p-4">
        <div class="stat-card__icon tint-rose mx-auto mb-3" style="width:60px;height:60px;font-size:1.8rem;"><i class="bi bi-exclamation-triangle"></i></div>
        <h5 class="mb-1" id="deleteLabel">Hapus perangkat ini?</h5>
        <p class="text-muted-2 mb-4" id="deleteInfo">Data yang dihapus tidak dapat dikembalikan.</p>
        <form method="post" action="#" id="deleteForm" class="d-flex gap-2 justify-content-center">@csrf @method('DELETE')<button type="button" class="btn btn-ghost px-4" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-danger px-4"><i class="bi bi-trash"></i> Hapus</button></form>
      </div>
    </div></div>
  </div>
@endpush

@push('scripts')
  <script src="{{ asset('assets/js/pemerintah-desa.js') }}"></script>
@endpush

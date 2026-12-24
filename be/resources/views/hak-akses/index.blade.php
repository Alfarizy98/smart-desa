@extends('layouts.app')

@section('title', 'Smart Desa — Hak Akses')

@php
  use App\Models\HakAkses;
  $lama = old('_modal');
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>Hak <span>Akses</span></h1>
            <p>Kelola grup hak akses berdasarkan jabatan atau custom beserta matriks izin tiap modul.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('pengguna.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2">
              <i class="bi bi-people"></i> Daftar Pengguna
            </a>
            @can('pengguna.tambah')
              <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="button" data-bs-toggle="modal" data-bs-target="#addHakModal">
                <i class="bi bi-plus-lg"></i> Tambah Hak Akses
              </button>
            @endcan
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}
          </div>
        @endif

        <div class="row g-3 mb-4">
          @foreach ([['total', 'tint-green', 'bi-shield-lock-fill', 'Total Hak Akses'], ['aktif', 'tint-blue', 'bi-check-circle-fill', 'Aktif'], ['nonaktif', 'tint-amber', 'bi-slash-circle', 'Nonaktif'], ['pengguna', 'tint-purple', 'bi-people-fill', 'Pengguna Ternaungi']] as [$k, $tint, $ikon, $label])
            <div class="col-6 col-lg-3">
              <div class="stat-chip">
                <span class="stat-chip__icon {{ $tint }}"><i class="bi {{ $ikon }}"></i></span>
                <div>
                  <div class="stat-chip__value">{{ $stats[$k] }}</div>
                  <div class="stat-chip__label">{{ $label }}</div>
                </div>
              </div>
            </div>
          @endforeach
        </div>

        <div class="card">
          <div class="card-header">
            <h2 class="card-title"><i class="bi bi-shield-lock text-success me-1"></i> Daftar Hak Akses ({{ $hakAkses->count() }})</h2>
          </div>

          <div class="table-wrap">
            <table class="table align-middle mb-0" id="hakAksesTable">
              <thead>
                <tr>
                  <th scope="col">No</th>
                  <th scope="col">Nama Hak Akses</th>
                  <th scope="col">Jabatan</th>
                  <th scope="col">Deskripsi</th>
                  <th scope="col">Izin</th>
                  <th scope="col">Pengguna</th>
                  <th scope="col">Status</th>
                  <th scope="col" class="text-end">Aksi</th>
                </tr>
              </thead>
              <tbody id="hakAksesBody">
                @foreach ($hakAkses as $h)
                  @php
                    $data = ['id' => $h->id, 'nama' => $h->nama, 'jabatan_id' => $h->jabatan_id, 'deskripsi' => $h->deskripsi, 'status' => $h->status,
                             'inti' => (bool) $h->inti, 'izin' => $h->izin ?? [], 'action' => route('hak-akses.update', $h)];
                  @endphp
                  <tr>
                    <td class="text-muted-2">{{ $loop->iteration }}</td>
                    <td class="text-nowrap"><span class="badge-soft {{ $h->badge }}">{{ $h->nama }}</span></td>
                    <td class="text-nowrap">
                      @if ($h->jabatan)
                        <span class="fw-medium">{{ $h->jabatan->nama }}</span>
                        <small class="text-muted-2 d-block">{{ $h->jabatan->kode }}</small>
                      @elseif ($h->inti)
                        <span class="text-muted-2">Inti Sistem</span>
                      @else
                        <span class="text-soft">Umum / Custom</span>
                      @endif
                    </td>
                    <td class="text-muted-2">{{ $h->deskripsi ?: '-' }}</td>
                    <td class="text-nowrap text-muted-2">{{ $h->inti ? 'Penuh' : $h->jumlah_izin.' izin' }}</td>
                    <td>
                      @if ($h->pengguna_count)
                        <a class="nik-link" href="{{ route('pengguna.index', ['hak_akses' => $h->nama]) }}">{{ $h->pengguna_count }} pengguna</a>
                      @else
                        <span class="text-soft">Belum dipakai</span>
                      @endif
                    </td>
                    <td><span class="badge-soft {{ $h->status === 'Aktif' ? 'is-active' : 'is-inactive' }}">{{ $h->status }}</span></td>
                    <td class="text-end">
                      <div class="row-actions">
                        @if (auth()->user()->can('pengguna.ubah') && auth()->user()->bolehBerikan($h))
                          <button type="button" class="btn btn-ghost" title="Ubah" aria-label="Ubah hak akses {{ $h->nama }}" data-bs-toggle="modal" data-bs-target="#editHakModal" data-hak="{{ json_encode($data) }}"><i class="bi bi-pencil text-warning"></i></button>
                        @endif
                        @if (auth()->user()->can('pengguna.hapus') && auth()->user()->bolehBerikan($h))
                          @if ($h->inti)
                            <button type="button" class="btn btn-ghost is-disabled" title="Hak akses inti, tidak dapat dihapus" aria-label="Hapus hak akses {{ $h->nama }} (dinonaktifkan)" tabindex="-1" aria-disabled="true"><i class="bi bi-trash text-danger"></i></button>
                          @elseif ($h->pengguna_count)
                            <button type="button" class="btn btn-ghost is-disabled" title="Masih dipakai {{ $h->pengguna_count }} pengguna" aria-label="Hapus hak akses {{ $h->nama }} (dinonaktifkan)" tabindex="-1" aria-disabled="true"><i class="bi bi-trash text-danger"></i></button>
                          @else
                            <button type="button" class="btn btn-ghost" title="Hapus" aria-label="Hapus hak akses {{ $h->nama }}" data-bs-toggle="modal" data-bs-target="#deleteHakModal" data-action="{{ route('hak-akses.destroy', $h) }}" data-nama="{{ $h->nama }}"><i class="bi bi-trash text-danger"></i></button>
                          @endif
                        @endif
                      </div>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>

          <div class="empty-state @if($hakAkses->isNotEmpty()) d-none @endif" id="emptyState">
            <i class="bi bi-shield-lock"></i>
            <p>Belum ada hak akses. Klik "Tambah Hak Akses" untuk membuat.</p>
          </div>
        </div>
@endsection

@push('modals')
  @foreach (['add' => ['tambah', 'Tambah Hak Akses', 'bi-shield-plus', route('hak-akses.store'), 'Simpan Hak Akses'],
             'edit' => ['', 'Ubah Hak Akses', 'bi-pencil', '#', 'Perbarui Hak Akses']] as $p => [$modal, $judul, $ikon, $aksi, $tombol])
    @php
      $isi = $p === 'add' && $lama === 'tambah';
      $o = fn ($f, $d = '') => $isi ? old($f, $d) : $d;
      $izinLama = $isi ? (array) old('perm', []) : [];
    @endphp
    <div class="modal fade" id="{{ $p }}HakModal" tabindex="-1" aria-labelledby="{{ $p }}HakLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
        <form class="modal-content" method="post" action="{{ $aksi }}" id="{{ $p }}HakForm" novalidate>
          @csrf
          @if ($p === 'edit') @method('PUT') @endif
          <input type="hidden" name="_modal" value="{{ $modal }}" />
          <div class="modal-header">
            <h5 class="modal-title d-flex align-items-center gap-2" id="{{ $p }}HakLabel"><i class="bi {{ $ikon }} text-success"></i> {{ $judul }}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
              <div class="row g-3 mb-3">
                <div class="col-md-4">
                  <label class="form-label" for="{{ $p }}Jabatan">Berdasarkan Jabatan</label>
                  <select class="form-select" id="{{ $p }}Jabatan" name="jabatan_id">
                    <option value="">- Umum / Custom (Tanpa Jabatan) -</option>
                    @foreach ($jabatanList as $j)
                      <option value="{{ $j->id }}" data-nama="{{ $j->nama }}" data-tupoksi="{{ $j->tupoksi ?? '' }}" @selected((string) $o('jabatan_id') === (string) $j->id)>{{ $j->nama }} ({{ $j->kode }})</option>
                    @endforeach
                  </select>
                  <div class="form-hint mt-1">Opsional — kaitkan grup ini dengan jabatan perangkat desa.</div>
                </div>
                <div class="col-md-4">
                  <label class="form-label req" for="{{ $p }}Nama">Nama Hak Akses</label>
                  <input type="text" class="form-control" id="{{ $p }}Nama" name="nama" value="{{ $o('nama') }}" maxlength="60" placeholder="mis. Kaur Keuangan" required />
                  <div class="invalid-feedback">Nama hak akses wajib diisi.</div>
                </div>
                <div class="col-md-4">
                  <label class="form-label" for="{{ $p }}Deskripsi">Deskripsi</label>
                  <input type="text" class="form-control" id="{{ $p }}Deskripsi" name="deskripsi" value="{{ $o('deskripsi') }}" maxlength="255" placeholder="Deskripsi singkat peran ini (opsional)." />
                </div>
              </div>
              <div class="mb-3">
                <label class="form-label req d-block">Status</label>
                <div class="segmented" role="radiogroup" aria-label="Status hak akses">
                  <input type="radio" name="status" id="{{ $p }}StAktif" value="Aktif" @checked($o('status', 'Aktif') === 'Aktif') />
                  <label for="{{ $p }}StAktif"><i class="bi bi-check-circle"></i> Aktif</label>
                  <input type="radio" name="status" id="{{ $p }}StNonaktif" value="Nonaktif" @checked($o('status', 'Aktif') === 'Nonaktif') />
                  <label for="{{ $p }}StNonaktif"><i class="bi bi-slash-circle"></i> Nonaktif</label>
                </div>
              </div>

              @if ($p === 'edit')
                <div class="d-none" id="editInti">
                  <div class="alert alert-info d-flex align-items-start gap-2 mb-0" role="note">
                    <i class="bi bi-shield-fill-check"></i>
                    <div>Hak akses inti <strong>Super Admin</strong> selalu memiliki izin penuh dan tidak dapat dinonaktifkan. Yang bisa diubah hanya nama &amp; deskripsi.</div>
                  </div>
                </div>
              @endif

              <hr class="my-4" />

              <div class="d-flex align-items-center justify-content-between mb-2">
                <label class="form-label mb-0">Matriks Izin Modul</label>
                <button type="button" class="btn btn-ghost btn-sm js-check-all" data-target="#{{ $p }}PermTable">
                  <i class="bi bi-check2-square"></i> Pilih Semua
                </button>
              </div>
              <p class="form-hint mb-2"><i class="bi bi-info-circle"></i> Mencentang Tambah/Ubah/Hapus otomatis memberi izin Lihat.</p>
              <div class="table-wrap">
                <table class="table table-sm align-middle mb-0 perm-table" id="{{ $p }}PermTable">
                  <thead>
                    <tr>
                      <th scope="col">Modul</th>
                      @foreach (HakAkses::AKSI as $a => $labelAksi)
                        <th scope="col" class="text-center">{{ $labelAksi }}</th>
                      @endforeach
                    </tr>
                  </thead>
                  <tbody>
                    @foreach (HakAkses::MODUL as $grup => $modul)
                      <tr class="perm-group"><td colspan="{{ count(HakAkses::AKSI) + 1 }}">{{ $grup }}</td></tr>
                      @foreach ($modul as $kunci => $label)
                        <tr>
                          <td>{{ $label }}</td>
                          @foreach (HakAkses::AKSI as $a => $labelAksi)
                            <td class="text-center"><input class="form-check-input" type="checkbox" name="perm[{{ $kunci }}][]" value="{{ $a }}" aria-label="{{ $labelAksi }} {{ $label }}" @checked(in_array($a, (array) ($izinLama[$kunci] ?? []), true)) /></td>
                          @endforeach
                        </tr>
                      @endforeach
                    @endforeach
                  </tbody>
                </table>
              </div>
            </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> {{ $tombol }}</button>
          </div>
        </form>
      </div>
    </div>
  @endforeach

  <div class="modal fade" id="deleteHakModal" tabindex="-1" aria-labelledby="deleteHakLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-body text-center p-4">
          <div class="stat-card__icon tint-rose mx-auto mb-3" style="width:60px;height:60px;font-size:1.8rem;"><i class="bi bi-exclamation-triangle"></i></div>
          <h5 class="mb-1" id="deleteHakLabel">Hapus Hak Akses?</h5>
          <p class="text-muted-2 mb-4">Hak akses <strong id="deleteNama">-</strong> akan dihapus permanen beserta matriks izinnya.</p>
          <form method="post" action="#" id="deleteHakForm" class="d-flex gap-2 justify-content-center">
            @csrf @method('DELETE')
            <button type="button" class="btn btn-ghost px-4" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-danger px-4"><i class="bi bi-trash"></i> Hapus</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <script type="application/json" id="hakAksesLama">@json($lama ? ['modal' => $lama, 'input' => session()->getOldInput()] : null)</script>
@endpush

@push('scripts')
  <script src="{{ asset('assets/js/hak-akses.js') }}"></script>
@endpush

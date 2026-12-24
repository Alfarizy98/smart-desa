@extends('layouts.app')

@section('title', 'Smart Desa — Daftar Pengguna')

@php
  $sortLink = fn (string $kolom, string $awal = 'asc') => request()->fullUrlWithQuery([
      'sort' => $kolom,
      'dir' => request('sort') === $kolom ? (request('dir') === 'desc' ? 'asc' : 'desc') : $awal,
      'page' => null,
  ]);
  $avatar = fn (string $inisial) => "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='80' height='80'><defs><linearGradient id='g' x1='0' y1='0' x2='1' y2='1'><stop offset='0' stop-color='%23198754'/><stop offset='1' stop-color='%2334b877'/></linearGradient></defs><rect width='80' height='80' rx='18' fill='url(%23g)'/><text x='50%' y='54%' font-family='Arial' font-size='30' fill='white' text-anchor='middle' dominant-baseline='middle'>".e($inisial)."</text></svg>";
  $saya = auth()->user();
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>Daftar <span>Pengguna</span></h1>
            <p>Kelola akun pengguna aplikasi Smart Desa beserta hak aksesnya.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            @can('pengguna.tambah')
              <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="button" data-bs-toggle="modal" data-bs-target="#addUserModal">
                <i class="bi bi-person-plus"></i> Tambah Pengguna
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
          @foreach ([['total', 'tint-green', 'bi-people-fill', 'Total Pengguna'], ['aktif', 'tint-blue', 'bi-check-circle-fill', 'Aktif'], ['nonaktif', 'tint-amber', 'bi-slash-circle', 'Nonaktif'], ['hari_ini', 'tint-purple', 'bi-box-arrow-in-right', 'Login Hari Ini']] as [$k, $tint, $ikon, $label])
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

        <form class="card filter-panel mb-3" method="get" action="{{ route('pengguna.index') }}">
          <div class="card-header">
            <h2 class="card-title"><i class="bi bi-funnel-fill text-success me-1"></i> Filter Data</h2>
          </div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-12 col-md-4 col-lg-3">
                <label class="form-label" for="fHak">Hak Akses</label>
                <select class="form-select" id="fHak" name="hak_akses">
                  <option value="">Semua</option>
                  @foreach ($hakAksesList as $h)
                    <option @selected(request('hak_akses') === $h->nama)>{{ $h->nama }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-6 col-md-4 col-lg-3">
                <label class="form-label" for="fStatus">Status</label>
                <select class="form-select" id="fStatus" name="status">
                  <option value="">Semua</option>
                  @foreach (['Aktif', 'Nonaktif'] as $s)
                    <option @selected(request('status') === $s)>{{ $s }}</option>
                  @endforeach
                </select>
              </div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-3">
              <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="submit"><i class="bi bi-search"></i> Terapkan Filter</button>
              <a class="btn btn-ghost d-inline-flex align-items-center gap-2" href="{{ route('pengguna.index') }}"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
            </div>
          </div>
        </form>

        <div class="card">
          <div class="card-header flex-column align-items-stretch">
            <div class="table-toolbar">
              <form class="search-inline" method="get" action="{{ route('pengguna.index') }}" role="search">
                @foreach (request()->only(['hak_akses', 'status', 'per_page']) as $k => $nilai)
                  <input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />
                @endforeach
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari nama, username, atau email…" aria-label="Cari di tabel" />
              </form>
              <div class="d-flex align-items-center gap-2">
                <span class="text-muted-2 small d-none d-md-inline">{{ $pengguna->total() }} pengguna</span>
                <a class="btn btn-ghost btn-sm d-inline-flex align-items-center gap-1" href="{{ route('pengguna.index') }}"><i class="bi bi-arrow-clockwise"></i> <span class="d-none d-sm-inline">Muat ulang</span></a>
              </div>
            </div>
          </div>

          <div class="table-wrap">
            <table class="table align-middle mb-0" id="penggunaTable">
              <thead>
                <tr>
                  <th scope="col">No</th>
                  <th scope="col">Aksi</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('nama') }}">Pengguna <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                  <th scope="col">Email</th>
                  <th scope="col">Hak Akses</th>
                  <th scope="col">Status</th>
                  <th scope="col"><a class="text-reset text-decoration-none" href="{{ $sortLink('login_terakhir', 'desc') }}">Login Terakhir <i class="bi bi-arrow-down-up small text-soft"></i></a></th>
                </tr>
              </thead>
              <tbody id="penggunaBody">
                @foreach ($pengguna as $u)
                  @php
                    $diriSendiri = $u->is($saya);
                    $bolehKelola = $saya->bolehKelola($u);
                    $data = ['id' => $u->id, 'nama' => $u->name, 'username' => $u->username, 'email' => $u->email,
                             'hak_akses_id' => $u->hak_akses_id, 'status' => $u->status, 'sendiri' => $diriSendiri,
                             'action' => route('pengguna.update', $u)];
                  @endphp
                  <tr>
                    <td class="text-muted-2">{{ $pengguna->firstItem() + $loop->index }}</td>
                    <td class="text-nowrap">
                      <div class="row-actions">
                        @if (! $bolehKelola && ($saya->can('pengguna.ubah') || $saya->can('pengguna.hapus')))
                          <span class="text-soft" title="Izin akun ini lebih tinggi dari Anda; hanya Super Admin yang dapat mengelolanya"><i class="bi bi-lock" aria-hidden="true"></i><span class="visually-hidden">Hanya Super Admin yang dapat mengelola akun ini</span></span>
                        @endif
                        @if ($bolehKelola && $saya->can('pengguna.ubah'))
                          <button type="button" class="btn btn-ghost" title="Ubah" aria-label="Ubah pengguna {{ $u->name }}" data-bs-toggle="modal" data-bs-target="#editUserModal" data-user="{{ json_encode($data) }}"><i class="bi bi-pencil text-warning"></i></button>
                          <button type="button" class="btn btn-ghost" title="Reset Kata Sandi" aria-label="Reset kata sandi {{ $u->name }}" data-bs-toggle="modal" data-bs-target="#resetPassModal" data-action="{{ route('pengguna.reset-password', $u) }}" data-nama="{{ $u->name }}"><i class="bi bi-key text-info"></i></button>
                        @endif
                        @if ($bolehKelola && $saya->can('pengguna.hapus'))
                          @if ($diriSendiri)
                            <button type="button" class="btn btn-ghost is-disabled" title="Akun sendiri, tidak dapat dihapus" aria-label="Hapus pengguna {{ $u->name }} (dinonaktifkan)" tabindex="-1" aria-disabled="true"><i class="bi bi-trash text-danger"></i></button>
                          @else
                            <button type="button" class="btn btn-ghost" title="Hapus" aria-label="Hapus pengguna {{ $u->name }}" data-bs-toggle="modal" data-bs-target="#deleteUserModal" data-action="{{ route('pengguna.destroy', $u) }}" data-nama="{{ $u->name }}"><i class="bi bi-trash text-danger"></i></button>
                          @endif
                        @endif
                      </div>
                    </td>
                    <td>
                      <div class="person">
                        <img class="person__avatar" src="{{ $avatar($u->inisial) }}" alt="Foto {{ $u->name }}" />
                        <div>
                          <div class="person__name">{{ $u->name }} @if($diriSendiri)<span class="badge-soft is-info ms-1">Anda</span>@endif</div>
                          <div class="person__sub">{{ '@'.$u->username }}</div>
                        </div>
                      </div>
                    </td>
                    <td class="text-nowrap">{{ $u->email }}</td>
                    <td>
                      @if($u->hakAkses)
                        <div class="d-flex flex-wrap align-items-center gap-1">
                          <span class="badge-soft {{ $u->hakAkses->badge }}">{{ $u->hakAkses->nama }}</span>
                          @if($u->punyaIzinKhusus())
                            <span class="badge-soft is-purple" title="Izin disesuaikan khusus oleh Super Admin">Custom</span>
                          @endif
                        </div>
                        @if($u->hakAkses->jabatan)
                          <small class="d-block text-muted-2 mt-1"><i class="bi bi-briefcase me-1"></i>{{ $u->hakAkses->jabatan->nama }}</small>
                        @endif
                      @else
                        <span class="text-soft">-</span>
                      @endif
                    </td>
                    <td><span class="badge-soft {{ $u->status === 'Aktif' ? 'is-active' : 'is-inactive' }}">{{ $u->status }}</span></td>
                    <td class="text-nowrap text-muted-2">{{ $u->login_terakhir?->translatedFormat('d M Y H:i') ?? 'Belum pernah' }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>

          <div class="empty-state @if($pengguna->isNotEmpty()) d-none @endif" id="emptyState">
            <i class="bi bi-inbox"></i>
            <p>Tidak ada pengguna yang cocok dengan filter.</p>
          </div>

          <div class="table-foot">
            <form class="per-page" method="get" action="{{ route('pengguna.index') }}">
              @foreach (request()->except(['per_page', 'page']) as $k => $nilai)
                <input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />
              @endforeach
              <span>Tampilkan</span>
              <select class="form-select" name="per_page" aria-label="Data per halaman" onchange="this.form.submit()">
                @foreach ([25, 50] as $pp)
                  <option @selected($pengguna->perPage() === $pp)>{{ $pp }}</option>
                @endforeach
              </select>
              <span class="d-none d-sm-inline">dari {{ $pengguna->firstItem() ?? 0 }}–{{ $pengguna->lastItem() ?? 0 }} · {{ $pengguna->total() }} pengguna</span>
            </form>
            <nav aria-label="Navigasi halaman">{{ $pengguna->onEachSide(1)->links('pagination::bootstrap-5') }}</nav>
          </div>
        </div>
@endsection

@push('modals')
  @php
    $opsiPeran = fn (bool $semua) => $hakAksesList->map(fn ($h) => [
        'id' => $h->id,
        'nama' => $h->nama.($h->jabatan ? ' · '.$h->jabatan->kode : '').($h->status !== 'Aktif' ? ' (Nonaktif)' : ''),
        'aktif' => $h->status === 'Aktif' && $saya->bolehBerikan($h), // false = hanya tampil bila memang peran akun itu
    ])->filter(fn ($h) => $semua || $h['aktif']);
    $lama = old('_modal');
  @endphp

  {{-- Tambah Pengguna --}}
  <div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title d-flex align-items-center gap-2" id="addUserLabel"><i class="bi bi-person-plus text-success"></i> Tambah Pengguna</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <form method="post" action="{{ route('pengguna.store') }}" id="addUserForm" novalidate>
          @csrf
          <input type="hidden" name="_modal" value="tambah" />
          @php $o = fn ($f, $d = '') => $lama === 'tambah' ? old($f, $d) : $d; @endphp
          <div class="modal-body">
            <div class="mb-3">
              <label class="form-label req" for="amNama">Nama Lengkap</label>
              <input type="text" class="form-control" id="amNama" name="nama" value="{{ $o('nama') }}" maxlength="100" placeholder="mis. Siti Nurjanah" required />
              <div class="invalid-feedback">Nama lengkap wajib diisi.</div>
            </div>
            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <label class="form-label req" for="amUsername">Username</label>
                <input type="text" class="form-control" id="amUsername" name="username" value="{{ $o('username') }}" placeholder="mis. siti.nurjanah" pattern="[a-z0-9._\-]{3,50}" autocomplete="off" required />
                <div class="invalid-feedback">3–50 karakter: huruf kecil, angka, titik, garis bawah, tanda hubung.</div>
              </div>
              <div class="col-md-6">
                <label class="form-label req" for="amEmail">Email</label>
                <input type="email" class="form-control" id="amEmail" name="email" value="{{ $o('email') }}" placeholder="nama@desa.go.id" required />
                <div class="invalid-feedback">Masukkan email yang valid.</div>
              </div>
            </div>
            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <label class="form-label req" for="amPass">Kata Sandi</label>
                <input type="password" class="form-control" id="amPass" name="password" minlength="8" autocomplete="new-password" required />
                <div class="invalid-feedback">Minimal 8 karakter.</div>
              </div>
              <div class="col-md-6">
                <label class="form-label req" for="amPassConfirm">Konfirmasi Kata Sandi</label>
                <input type="password" class="form-control" id="amPassConfirm" name="password_confirmation" autocomplete="new-password" required />
                <div class="invalid-feedback">Konfirmasi tidak cocok.</div>
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label req" for="amHak">Hak Akses</label>
              <select class="form-select" id="amHak" name="hak_akses_id" required>
                <option value="" @selected(! $o('hak_akses_id')) disabled>- Pilih Hak Akses -</option>
                @foreach ($opsiPeran(false) as $h)
                  <option value="{{ $h['id'] }}" @selected((string) $o('hak_akses_id') === (string) $h['id'])>{{ $h['nama'] }}</option>
                @endforeach
              </select>
              <div class="invalid-feedback">Pilih hak akses.</div>
            </div>
            <div class="mb-1">
              <label class="form-label req d-block">Status</label>
              <div class="segmented" role="radiogroup" aria-label="Status pengguna">
                <input type="radio" name="status" id="amStAktif" value="Aktif" @checked($o('status', 'Aktif') === 'Aktif') />
                <label for="amStAktif"><i class="bi bi-check-circle"></i> Aktif</label>
                <input type="radio" name="status" id="amStNonaktif" value="Nonaktif" @checked($o('status', 'Aktif') === 'Nonaktif') />
                <label for="amStNonaktif"><i class="bi bi-slash-circle"></i> Nonaktif</label>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan Pengguna</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  {{-- Ubah Pengguna (diisi JS dari data-user tombol) --}}
  <div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title d-flex align-items-center gap-2" id="editUserLabel"><i class="bi bi-pencil text-success"></i> Ubah Pengguna</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <form method="post" action="#" id="editUserForm" novalidate>
          @csrf @method('PUT')
          <input type="hidden" name="_modal" value="" />
          <div class="modal-body">
            <div class="mb-3">
              <label class="form-label req" for="emNama">Nama Lengkap</label>
              <input type="text" class="form-control" id="emNama" name="nama" maxlength="100" required />
              <div class="invalid-feedback">Nama lengkap wajib diisi.</div>
            </div>
            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <label class="form-label req" for="emUsername">Username</label>
                <input type="text" class="form-control" id="emUsername" name="username" pattern="[a-z0-9._\-]{3,50}" autocomplete="off" required />
                <div class="invalid-feedback">3–50 karakter: huruf kecil, angka, titik, garis bawah, tanda hubung.</div>
              </div>
              <div class="col-md-6">
                <label class="form-label req" for="emEmail">Email</label>
                <input type="email" class="form-control" id="emEmail" name="email" required />
                <div class="invalid-feedback">Masukkan email yang valid.</div>
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label req" for="emHak">Hak Akses</label>
              <select class="form-select" id="emHak" name="hak_akses_id" required>
                @foreach ($opsiPeran(true) as $h)
                  <option value="{{ $h['id'] }}" data-aktif="{{ $h['aktif'] ? 1 : 0 }}">{{ $h['nama'] }}</option>
                @endforeach
              </select>
              <div class="form-hint mt-1 d-none" id="emSendiri"><i class="bi bi-lock"></i> Hak akses &amp; status akun Anda sendiri tidak dapat diubah.</div>
            </div>
            <div class="mb-1">
              <label class="form-label req d-block">Status</label>
              <div class="segmented" role="radiogroup" aria-label="Status pengguna">
                <input type="radio" name="status" id="emStAktif" value="Aktif" />
                <label for="emStAktif"><i class="bi bi-check-circle"></i> Aktif</label>
                <input type="radio" name="status" id="emStNonaktif" value="Nonaktif" />
                <label for="emStNonaktif"><i class="bi bi-slash-circle"></i> Nonaktif</label>
              </div>
            </div>
            <div class="form-hint mt-3"><i class="bi bi-info-circle"></i> Untuk mengganti kata sandi, gunakan aksi "Reset Kata Sandi" pada tabel.</div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Perbarui Pengguna</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  {{-- Reset Kata Sandi --}}
  <div class="modal fade" id="resetPassModal" tabindex="-1" aria-labelledby="resetPassLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title d-flex align-items-center gap-2" id="resetPassLabel"><i class="bi bi-key text-success"></i> Reset Kata Sandi</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <form method="post" action="#" id="resetPassForm" novalidate>
          @csrf @method('PUT')
          <div class="modal-body">
            <p class="text-muted-2 mb-3">Kata sandi baru untuk <strong id="rpNama">pengguna ini</strong>. Sesi masuknya di perangkat lain akan berakhir; pengguna disarankan menggantinya setelah masuk.</p>
            <div class="mb-3">
              <label class="form-label req" for="rpPass">Kata Sandi Baru</label>
              <input type="password" class="form-control" id="rpPass" name="password" minlength="8" autocomplete="new-password" required />
              <div class="invalid-feedback">Minimal 8 karakter.</div>
            </div>
            <div class="mb-1">
              <label class="form-label req" for="rpPassConfirm">Konfirmasi Kata Sandi</label>
              <input type="password" class="form-control" id="rpPassConfirm" name="password_confirmation" autocomplete="new-password" required />
              <div class="invalid-feedback">Konfirmasi tidak cocok.</div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-key"></i> Reset Kata Sandi</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  {{-- Hapus --}}
  <div class="modal fade" id="deleteUserModal" tabindex="-1" aria-labelledby="deleteUserLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-body text-center p-4">
          <div class="stat-card__icon tint-rose mx-auto mb-3" style="width:60px;height:60px;font-size:1.8rem;"><i class="bi bi-exclamation-triangle"></i></div>
          <h5 class="mb-1" id="deleteUserLabel">Hapus Pengguna?</h5>
          <p class="text-muted-2 mb-4">Akun <strong id="deleteNama">-</strong> tidak akan bisa lagi digunakan untuk masuk. Riwayat yang pernah dibuatnya (arsip surat, log) tetap tersimpan. Bila hanya sementara, pilih <em>Nonaktif</em> saja.</p>
          <form method="post" action="#" id="deleteUserForm" class="d-flex gap-2 justify-content-center">
            @csrf @method('DELETE')
            <button type="button" class="btn btn-ghost px-4" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-danger px-4"><i class="bi bi-trash"></i> Hapus</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  {{-- Input lama saat validasi server gagal → modal dibuka lagi dgn isian sebelumnya --}}
  <script type="application/json" id="penggunaLama">@json($lama ? ['modal' => $lama, 'input' => session()->getOldInput()] : null)</script>
@endpush

@push('scripts')
  <script src="{{ asset('assets/js/pengguna.js') }}"></script>
@endpush

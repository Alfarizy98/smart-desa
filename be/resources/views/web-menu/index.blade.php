@extends('layouts.app')

@section('title', ($induk ? 'Submenu '.$induk->judul : 'Menu Navbar').' — Smart Desa')

@php
  use App\Models\WebMenu;
  $bolehUbah = auth()->user()?->can('web_menu.ubah');
  $bolehHapus = auth()->user()?->can('web_menu.hapus');
  $halamanPerPath = $halaman->keyBy(fn ($h) => '/halaman/'.$h->slug);
  $kategoriPerPath = $kategori->keyBy(fn ($k) => '/kategori/'.$k->slug);
  $namaDesa = \App\Models\IdentitasDesa::ambil()->nama_desa;
  $label = $induk ? 'Submenu' : 'Menu';
@endphp

@section('content')
        <div class="page-head">
          <div>
            @if ($induk)
              <a href="{{ route('menu-web.index') }}" class="small text-muted-2 d-inline-flex align-items-center gap-1 mb-1"><i class="bi bi-arrow-left"></i> Menu Navbar</a>
              <h1>Submenu <span>{{ $induk->judul }}</span></h1>
              <p>Submenu tampil sebagai dropdown di bawah menu <strong>{{ $induk->judul }}</strong>.</p>
            @else
              <h1>Menu <span>Navbar</span></h1>
              <p>Atur menu navigasi web publik{{ $namaDesa ? ' Desa '.$namaDesa : '' }}. Klik <i class="bi bi-list-nested"></i> untuk mengelola submenu tiap menu.</p>
            @endif
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-ghost d-inline-flex align-items-center gap-2" href="{{ route('web.beranda') }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Lihat Web</a>
            @can('web_menu.tambah')
              <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="button" data-bs-toggle="modal" data-bs-target="#addMenuModal"><i class="bi bi-plus-lg"></i> Tambah {{ $label }}</button>
            @endcan
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert"><i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}</div>
        @endif

        @unless ($induk)
          <div class="row g-3 mb-4">
            @foreach ([['total', 'tint-green', 'bi-list-nested', 'Total Menu'], ['utama', 'tint-blue', 'bi-menu-button-wide', 'Menu Utama'], ['sub', 'tint-purple', 'bi-arrow-return-right', 'Submenu'], ['nonaktif', 'tint-amber', 'bi-slash-circle', 'Nonaktif']] as [$k, $tint, $ikon, $lbl])
              <div class="col-6 col-lg-3">
                <div class="stat-chip">
                  <span class="stat-chip__icon {{ $tint }}"><i class="bi {{ $ikon }}"></i></span>
                  <div><div class="stat-chip__value">{{ $stats[$k] }}</div><div class="stat-chip__label">{{ $lbl }}</div></div>
                </div>
              </div>
            @endforeach
          </div>
        @endunless

        <div class="card">
          <div class="card-header">
            <h2 class="card-title"><i class="bi bi-list-nested text-success me-1"></i> {{ $induk ? 'Daftar Submenu' : 'Susunan Menu Utama' }}</h2>
            <span class="text-muted-2 small">Urutan tampil sesuai daftar di bawah</span>
          </div>
          <div class="table-wrap">
            <table class="table align-middle mb-0" id="menuTable">
              <thead>
                <tr>
                  <th scope="col">No</th>
                  <th scope="col">Aksi</th>
                  <th scope="col">Judul {{ $label }}</th>
                  <th scope="col">Tipe Tautan</th>
                  <th scope="col">Tujuan</th>
                  <th scope="col">Status</th>
                </tr>
              </thead>
              <tbody id="menuBody">
                @forelse ($menu as $m)
                  @php
                    $data = [
                        'id' => $m->id, 'judul' => $m->judul, 'tipe_tautan' => $m->tipe_tautan, 'status' => $m->status,
                        'buka_tab_baru' => $m->buka_tab_baru, 'tetap' => $m->isTetap(),
                        'halaman_id' => $halamanPerPath[$m->target]->id ?? null,
                        'kategori_id' => $kategoriPerPath[$m->target]->id ?? null,
                        'url_luar' => $m->tipe_tautan === WebMenu::LUAR ? $m->target : '',
                        'action' => route('menu-web.update', $m),
                    ];
                    $rusak = ($m->tipe_tautan === WebMenu::HALAMAN && ! $data['halaman_id']) || ($m->tipe_tautan === WebMenu::KATEGORI && ! $data['kategori_id']);
                  @endphp
                  <tr>
                    <td class="text-muted-2">{{ $loop->iteration }}</td>
                    <td class="text-nowrap">
                      <div class="row-actions">
                        @if ($bolehUbah)
                          @foreach (['naik' => [$loop->first, 'bi-arrow-up', 'Naikkan'], 'turun' => [$loop->last, 'bi-arrow-down', 'Turunkan']] as $arah => [$mati, $ikon, $lbl])
                            <form method="post" action="{{ route('menu-web.urutan', $m) }}" class="d-inline">@csrf @method('PUT')<input type="hidden" name="arah" value="{{ $arah }}" /><button type="submit" class="btn btn-ghost @if ($mati) is-disabled @endif" @if ($mati) tabindex="-1" aria-disabled="true" @endif title="{{ $lbl }} urutan" aria-label="{{ $lbl }} urutan {{ $m->judul }}"><i class="bi {{ $ikon }} text-success"></i></button></form>
                          @endforeach
                        @endif
                        @if (! $induk && ! $m->isTetap())
                          <a href="{{ route('menu-web.submenu', $m) }}" class="btn btn-ghost" title="Kelola submenu ({{ $m->anak_count }})" aria-label="Kelola submenu {{ $m->judul }}"><i class="bi bi-list-nested text-primary"></i></a>
                        @endif
                        @if ($bolehUbah)
                          <button type="button" class="btn btn-ghost" title="Ubah" aria-label="Ubah {{ $m->judul }}" data-bs-toggle="modal" data-bs-target="#editMenuModal" data-menu="{{ json_encode($data) }}"><i class="bi bi-pencil text-warning"></i></button>
                          <form method="post" action="{{ route('menu-web.status', $m) }}" class="d-inline">@csrf @method('PUT')
                            <button type="submit" class="btn btn-ghost" title="{{ $m->isAktif() ? 'Nonaktifkan (sembunyikan dari navbar)' : 'Aktifkan' }}" aria-label="{{ $m->isAktif() ? 'Nonaktifkan' : 'Aktifkan' }} {{ $m->judul }}"><i class="bi {{ $m->isAktif() ? 'bi-unlock' : 'bi-lock' }} text-muted-2"></i></button>
                          </form>
                        @endif
                        @if ($bolehHapus)
                          @if ($m->isTetap())
                            <button type="button" class="btn btn-ghost is-disabled" tabindex="-1" aria-disabled="true" title="Menu tetap, tidak dapat dihapus" aria-label="Hapus {{ $m->judul }} (dinonaktifkan)"><i class="bi bi-trash text-danger"></i></button>
                          @else
                            <button type="button" class="btn btn-ghost" title="Hapus" aria-label="Hapus {{ $m->judul }}" data-bs-toggle="modal" data-bs-target="#deleteMenuModal" data-action="{{ route('menu-web.destroy', $m) }}" data-nama="{{ $m->judul }}"><i class="bi bi-trash text-danger"></i></button>
                          @endif
                        @endif
                      </div>
                    </td>
                    <td>
                      <span class="fw-semibold">@if ($m->isTetap())<i class="bi bi-house-door text-muted-2 me-1"></i>@endif{{ $m->judul }}</span>
                      @if (! $induk && ! $m->isTetap())
                        <div class="small"><a href="{{ route('menu-web.submenu', $m) }}" class="text-muted-2"><i class="bi bi-arrow-return-right"></i> {{ $m->anak_count ? $m->anak_count.' submenu' : 'Belum ada submenu' }}</a></div>
                      @endif
                    </td>
                    <td><span class="badge-soft {{ WebMenu::BADGE[$m->tipe_tautan] ?? 'is-inactive' }}">{{ $m->tipe_tautan }}</span></td>
                    <td class="mono text-muted-2">
                      {{ $m->target }}
                      @if ($m->buka_tab_baru)<i class="bi bi-box-arrow-up-right small" title="Dibuka di tab baru"></i>@endif
                      @if ($rusak)<div class="small text-danger"><i class="bi bi-exclamation-triangle"></i> Tujuan tidak ditemukan</div>@endif
                    </td>
                    <td><span class="badge-soft {{ $m->isAktif() ? 'is-active' : 'is-inactive' }}">{{ $m->status }}</span></td>
                  </tr>
                @empty
                  <tr><td colspan="6"><div class="empty-state"><i class="bi bi-list-nested"></i><p>Belum ada {{ strtolower($label) }}. Klik "Tambah {{ $label }}".</p></div></td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
@endsection

@push('styles')
  <style>
    .wm-modal-dialog { max-width: 560px; }
    .wm-modal-body { padding: 1.25rem 1.35rem; }
    .wm-parent-info {
      display: flex; align-items: flex-start; gap: .55rem;
      padding: .65rem .85rem; border-radius: 10px;
      background: #f8faf9; border: 1px solid #e2e8f0;
      font-size: .85rem; color: #475569; line-height: 1.45;
    }
    .wm-parent-info i { margin-top: .1rem; font-size: 1rem; flex: none; }
    .wm-tipe-grid {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: .5rem;
    }
    .wm-tipe-item input {
      position: absolute; opacity: 0; pointer-events: none;
    }
    .wm-tipe-item label {
      display: flex; align-items: center; gap: .45rem;
      width: 100%; height: 100%; min-height: 42px;
      padding: .5rem .7rem; margin: 0;
      border-radius: 10px; border: 1px solid #e2e8f0;
      background: #f8fafc; color: #475569;
      font-size: .84rem; font-weight: 500; line-height: 1.2;
      cursor: pointer; user-select: none;
      transition: background .15s ease, border-color .15s ease, color .15s ease, box-shadow .15s ease;
    }
    .wm-tipe-item label i { font-size: .95rem; flex: none; opacity: .85; }
    .wm-tipe-item label:hover {
      background: #fff; border-color: #cbd5e1; color: #0f172a;
    }
    .wm-tipe-item input:checked + label {
      background: #eef6f1; border-color: #198754; color: #146c43; font-weight: 600;
      box-shadow: 0 0 0 2px rgba(25, 135, 84, .12);
    }
    .wm-tipe-item input:checked + label i { opacity: 1; color: #198754; }
    .wm-tipe-item input:focus-visible + label {
      outline: 2px solid #198754; outline-offset: 2px;
    }
    /* Susun label di atas input/select agar tidak terpotong 2 baris di samping dropdown */
    .wm-modal-body .cond-group.wm-cond.show {
      display: block;
    }
    .wm-modal-body .cond-group.wm-cond .form-label {
      display: block; margin-bottom: .35rem;
    }
    .wm-modal-body .cond-group.wm-cond .ts-wrapper {
      width: 100%;
    }
    .wm-status-row {
      display: flex; align-items: center; justify-content: space-between; gap: 1rem;
    }
    @media (max-width: 575.98px) {
      .wm-tipe-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
  </style>
@endpush

@push('modals')
  <div class="modal fade" id="addMenuModal" tabindex="-1" aria-labelledby="addMenuLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered wm-modal-dialog">
      <div class="modal-content">
        <div class="modal-header align-items-center">
          <h5 class="modal-title d-flex align-items-center gap-2 m-0" id="addMenuLabel"><i class="bi bi-plus-square text-success"></i> Tambah {{ $label }}</h5>
          <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <form id="addMenuForm" method="post" action="{{ route('menu-web.store') }}" novalidate>
          @csrf
          <input type="hidden" name="_modal" value="tambah" />
          @include('web-menu._field', ['p' => 'am'])
          <div class="modal-footer">
            <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan {{ $label }}</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="modal fade" id="editMenuModal" tabindex="-1" aria-labelledby="editMenuLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered wm-modal-dialog">
      <div class="modal-content">
        <div class="modal-header align-items-center">
          <h5 class="modal-title d-flex align-items-center gap-2 m-0" id="editMenuLabel"><i class="bi bi-pencil text-success"></i> Ubah {{ $label }}</h5>
          <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <form id="editMenuForm" method="post" action="#" novalidate>
          @csrf @method('PUT')
          <input type="hidden" name="_modal" value="" id="emModal" />
          @include('web-menu._field', ['p' => 'em'])
          <div class="px-3 pb-2 small text-muted-2 d-none" id="emTetapInfo"><i class="bi bi-info-circle"></i> Menu Beranda adalah menu tetap: hanya nama dan status yang dapat diubah.</div>
          <div class="modal-footer">
            <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan Perubahan</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="modal fade" id="deleteMenuModal" tabindex="-1" aria-labelledby="deleteMenuLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-body text-center p-4">
          <div class="stat-card__icon tint-rose mx-auto mb-3" style="width:60px;height:60px;font-size:1.8rem;"><i class="bi bi-exclamation-triangle"></i></div>
          <h5 class="mb-1" id="deleteMenuLabel">Hapus {{ strtolower($label) }} <span id="deleteNama">-</span>?</h5>
          <p class="text-muted-2 mb-4">{{ $label }} akan hilang dari navbar web publik.@unless ($induk) Menu yang masih punya submenu tidak dapat dihapus.@endunless</p>
          <form method="post" action="#" id="deleteForm" class="d-flex gap-2 justify-content-center">
            @csrf @method('DELETE')
            <button type="button" class="btn btn-ghost px-4" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-danger px-4"><i class="bi bi-trash"></i> Hapus</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  @if (old('_modal'))
    <script type="application/json" id="modalLama">@json(['modal' => old('_modal'), 'input' => old()])</script>
  @endif
@endpush

@push('scripts')
  <script src="{{ asset('assets/js/web-menu.js') }}?v={{ filemtime(public_path('assets/js/web-menu.js')) }}"></script>
@endpush

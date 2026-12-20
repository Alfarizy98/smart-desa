@extends('layouts.app')

@section('title', 'Kategori Artikel — Smart Desa')

@php
  $bolehUbah = auth()->user()?->can('artikel.ubah');
  $bolehHapus = auth()->user()?->can('artikel.hapus');
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>Kategori <span>Artikel</span></h1>
            <p>Kelola kategori untuk mengelompokkan artikel di web publik desa.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('artikel.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali ke Artikel</a>
            @can('artikel.tambah')
              <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="button" data-bs-toggle="modal" data-bs-target="#addKategoriModal">
                <i class="bi bi-plus-lg"></i> Tambah Kategori
              </button>
            @endcan
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert"><i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}</div>
        @endif

        <div class="card">
          <div class="card-header">
            <h2 class="card-title"><i class="bi bi-tags text-success me-1"></i> Daftar Kategori ({{ $kategori->count() }})</h2>
            <span class="text-muted-2 small">{{ $totalArtikel }} artikel terkelompok</span>
          </div>
          <div class="table-wrap">
            <table class="table align-middle mb-0" id="kategoriTable">
              <thead>
                <tr>
                  <th scope="col">No</th>
                  <th scope="col">Kategori</th>
                  <th scope="col">Slug</th>
                  <th scope="col">Deskripsi</th>
                  <th scope="col">Artikel</th>
                  <th scope="col">Status</th>
                  <th scope="col" class="text-end">Aksi</th>
                </tr>
              </thead>
              <tbody id="kategoriBody">
                @forelse ($kategori as $k)
                  <tr>
                    <td class="text-muted-2">{{ $loop->iteration }}</td>
                    <td class="text-nowrap fw-semibold"><span class="color-swatch me-1" style="background:{{ $k->warna }}" aria-hidden="true"></span> {{ $k->nama }}</td>
                    <td class="mono">
                      @if ($k->isAktif())<a class="text-reset" href="{{ route('web.kategori', $k->slug) }}" target="_blank" rel="noopener" title="Buka di web">/{{ $k->slug }}</a>@else/{{ $k->slug }}@endif
                    </td>
                    <td class="text-muted-2">{{ $k->deskripsi ?? '-' }}</td>
                    <td><a class="nik-link" href="{{ route('artikel.index', ['kategori' => $k->nama]) }}">{{ $k->artikel_count }} artikel</a></td>
                    <td><span class="badge-soft {{ $k->isAktif() ? 'is-active' : 'is-inactive' }}">{{ $k->status }}</span></td>
                    <td class="text-end">
                      <div class="d-inline-flex gap-1">
                        @if ($bolehUbah)
                          <button class="btn btn-icon btn-ghost border-0" type="button" title="Ubah" aria-label="Ubah kategori {{ $k->nama }}"
                                  data-bs-toggle="modal" data-bs-target="#editKategoriModal"
                                  data-kategori="{{ json_encode($k->only(['id', 'nama', 'slug', 'warna', 'deskripsi', 'status']) + ['action' => route('kategori-artikel.update', $k)]) }}">
                            <i class="bi bi-pencil"></i>
                          </button>
                        @endif
                        @if ($bolehHapus)
                          <button class="btn btn-icon btn-ghost border-0" type="button" title="Hapus" aria-label="Hapus kategori {{ $k->nama }}"
                                  data-bs-toggle="modal" data-bs-target="#deleteKategoriModal"
                                  data-action="{{ route('kategori-artikel.destroy', $k) }}" data-nama="{{ $k->nama }}">
                            <i class="bi bi-trash text-danger"></i>
                          </button>
                        @endif
                      </div>
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="7"><div class="empty-state"><i class="bi bi-tags"></i><p>Belum ada kategori. Klik "Tambah Kategori".</p></div></td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
@endsection

@push('modals')
  <div class="modal fade" id="addKategoriModal" tabindex="-1" aria-labelledby="addKategoriLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title d-flex align-items-center gap-2" id="addKategoriLabel"><i class="bi bi-tag text-success"></i> Tambah Kategori</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <form id="addKategoriForm" method="post" action="{{ route('kategori-artikel.store') }}" novalidate>
          @csrf
          <input type="hidden" name="_modal" value="tambah" />
          @include('artikel-kategori._field', ['p' => 'am'])
          <div class="modal-footer">
            <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan Kategori</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="modal fade" id="editKategoriModal" tabindex="-1" aria-labelledby="editKategoriLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title d-flex align-items-center gap-2" id="editKategoriLabel"><i class="bi bi-pencil text-success"></i> Ubah Kategori</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <form id="editKategoriForm" method="post" action="#" novalidate>
          @csrf @method('PUT')
          <input type="hidden" name="_modal" value="" id="emModal" />
          @include('artikel-kategori._field', ['p' => 'em'])
          <div class="modal-footer">
            <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan Perubahan</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="modal fade" id="deleteKategoriModal" tabindex="-1" aria-labelledby="deleteKategoriLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-body text-center p-4">
          <div class="stat-card__icon tint-rose mx-auto mb-3" style="width:60px;height:60px;font-size:1.8rem;"><i class="bi bi-exclamation-triangle"></i></div>
          <h5 class="mb-1" id="deleteKategoriLabel">Hapus kategori <span id="deleteNama">-</span>?</h5>
          <p class="text-muted-2 mb-4">Penghapusan ditolak bila kategori masih dipakai artikel atau Menu Navbar. Nonaktifkan kategori bila hanya ingin menyembunyikannya.</p>
          <form method="post" action="#" id="deleteForm" class="d-flex gap-2 justify-content-center">
            @csrf @method('DELETE')
            <button type="button" class="btn btn-ghost px-4" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-danger px-4"><i class="bi bi-trash"></i> Hapus</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  {{-- Validasi server gagal → modal asal dibuka lagi dengan isian terakhir --}}
  @if (old('_modal'))
    <script type="application/json" id="modalLama">@json(['modal' => old('_modal'), 'input' => old()])</script>
  @endif
@endpush

@push('scripts')
  <script src="{{ asset('assets/js/artikel-kategori.js') }}"></script>
@endpush

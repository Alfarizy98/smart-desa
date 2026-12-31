@extends('layouts.app')

@section('title', 'Halaman Statis — Smart Desa')

@php
  $bolehUbah = auth()->user()?->can('web_menu.ubah');
  $bolehHapus = auth()->user()?->can('web_menu.hapus');
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>Halaman <span>Statis</span></h1>
            <p>Halaman tetap web publik seperti profil, sejarah, visi &amp; misi, dan kontak desa. Tautkan ke navbar lewat Menu Navbar.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('menu-web.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-list-nested"></i> Menu Navbar</a>
            @can('web_menu.tambah')
              <a href="{{ route('halaman-statis.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-plus-lg"></i> Tambah Halaman</a>
            @endcan
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert"><i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}</div>
        @endif

        <div class="card">
          <div class="card-header flex-column align-items-stretch">
            <div class="table-toolbar">
              <form class="search-inline" method="get" action="{{ route('halaman-statis.index') }}" role="search">
                @if (request('status'))<input type="hidden" name="status" value="{{ request('status') }}" />@endif
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari judul atau slug…" aria-label="Cari halaman" />
              </form>
              <div class="d-flex align-items-center gap-2">
                <span class="text-muted-2 small d-none d-md-inline">{{ $jumlah['total'] }} halaman · {{ $jumlah['terbit'] }} terbit</span>
                @foreach (['' => 'Semua', 'Terbit' => 'Terbit', 'Draf' => 'Draf'] as $s => $label)
                  <a href="{{ route('halaman-statis.index', array_filter(['status' => $s, 'q' => request('q')])) }}"
                     class="btn btn-sm {{ (string) request('status') === $s ? 'btn-primary' : 'btn-ghost' }}">{{ $label }}</a>
                @endforeach
              </div>
            </div>
          </div>
          <div class="table-wrap">
            <table class="table align-middle mb-0">
              <thead>
                <tr>
                  <th scope="col">No</th>
                  <th scope="col">Judul</th>
                  <th scope="col">Tipe</th>
                  <th scope="col">Alamat / Tujuan</th>
                  <th scope="col">Menu Navbar</th>
                  <th scope="col">Diperbarui</th>
                  <th scope="col">Status</th>
                  <th scope="col" class="text-end">Aksi</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($halaman as $h)
                  @php
                    $nMenu = $dipakaiMenu[$h->path] ?? 0;
                    $tipe = $h->tipe_tautan ?: \App\Models\HalamanStatis::KONTEN;
                  @endphp
                  <tr>
                    <td class="text-muted-2">{{ $loop->iteration }}</td>
                    <td>
                      <div class="fw-semibold">{{ $h->judul }}</div>
                      @if ($h->ringkasan)<div class="small text-muted-2">{{ \Illuminate\Support\Str::limit($h->ringkasan, 90) }}</div>@endif
                    </td>
                    <td><span class="badge-soft {{ \App\Models\HalamanStatis::BADGE[$tipe] ?? 'is-moved' }}">{{ $tipe }}</span></td>
                    <td class="mono">
                      @if ($h->isTerbit())
                        <a class="text-reset" href="{{ $h->href_tujuan }}" target="_blank" rel="noopener" title="Buka di web">{{ $h->isTautan() ? $h->target : $h->path }}</a>
                      @else
                        {{ $h->isTautan() ? $h->target : $h->path }}
                      @endif
                      @if ($h->isTautan() && $h->buka_tab_baru)<i class="bi bi-box-arrow-up-right small ms-1" title="Dibuka di tab baru"></i>@endif
                    </td>
                    <td>@if ($nMenu)<span class="badge-soft is-moved"><i class="bi bi-link-45deg"></i> {{ $nMenu }} menu</span>@else<span class="text-soft small">Belum ditautkan</span>@endif</td>
                    <td class="text-nowrap text-muted-2">{{ $h->updated_at?->translatedFormat('d M Y') }}</td>
                    <td><span class="badge-soft {{ $h->isTerbit() ? 'is-active' : 'is-inactive' }}">{{ $h->status }}</span></td>
                    <td class="text-end">
                      <div class="d-inline-flex gap-1">
                        @if ($h->isTerbit())
                          <a class="btn btn-icon btn-ghost border-0" href="{{ $h->href_tujuan }}" target="_blank" rel="noopener" title="Lihat di web" aria-label="Lihat {{ $h->judul }} di web"><i class="bi bi-box-arrow-up-right"></i></a>
                        @endif
                        @if ($bolehUbah)
                          <a class="btn btn-icon btn-ghost border-0" href="{{ route('halaman-statis.edit', $h) }}" title="Ubah" aria-label="Ubah {{ $h->judul }}"><i class="bi bi-pencil"></i></a>
                        @endif
                        @if ($bolehHapus)
                          <button class="btn btn-icon btn-ghost border-0" type="button" title="Hapus" aria-label="Hapus {{ $h->judul }}"
                                  data-bs-toggle="modal" data-bs-target="#deleteModal" data-action="{{ route('halaman-statis.destroy', $h) }}" data-nama="{{ $h->judul }}">
                            <i class="bi bi-trash text-danger"></i>
                          </button>
                        @endif
                      </div>
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="8"><div class="empty-state"><i class="bi bi-file-earmark-text"></i><p>{{ request()->hasAny(['q', 'status']) ? 'Tidak ada halaman yang cocok.' : 'Belum ada halaman statis. Klik "Tambah Halaman".' }}</p></div></td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
@endsection

@push('modals')
  <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-body text-center p-4">
          <div class="stat-card__icon tint-rose mx-auto mb-3" style="width:60px;height:60px;font-size:1.8rem;"><i class="bi bi-exclamation-triangle"></i></div>
          <h5 class="mb-1" id="deleteLabel">Hapus halaman <span id="deleteNama">-</span>?</h5>
          <p class="text-muted-2 mb-4">Ditolak bila halaman masih ditautkan di Menu Navbar. Ubah status ke Draf bila hanya ingin menyembunyikannya.</p>
          <form method="post" action="#" id="deleteForm" class="d-flex gap-2 justify-content-center">
            @csrf @method('DELETE')
            <button type="button" class="btn btn-ghost px-4" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-danger px-4"><i class="bi bi-trash"></i> Hapus</button>
          </form>
        </div>
      </div>
    </div>
  </div>
@endpush

@push('scripts')
  <script @nonce>
    document.getElementById('deleteModal')?.addEventListener('show.bs.modal', (ev) => {
      const t = ev.relatedTarget;
      if (!t) return;
      document.getElementById('deleteForm').action = t.dataset.action;
      document.getElementById('deleteNama').textContent = t.dataset.nama || '-';
    });
  </script>
@endpush

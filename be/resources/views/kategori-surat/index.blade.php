@extends('layouts.app')

@section('title', 'Kategori Surat — Smart Desa')

@php
  $modalError = $errors->any() ? old('_modal') : null;
  $bolehTambah = auth()->user()?->can('surat_pengaturan.tambah');
  $bolehUbah = auth()->user()?->can('surat_pengaturan.ubah');
  $bolehHapus = auth()->user()?->can('surat_pengaturan.hapus');
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>Kategori <span>Surat</span></h1>
            <p>Kelola pengelompokan jenis surat yang tampil sebagai menu dropdown di halaman Cetak Surat.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-ghost d-inline-flex align-items-center gap-2" href="{{ route('jenis-surat.index') }}">
              <i class="bi bi-arrow-left"></i> Pengaturan Surat
            </a>
            @if ($bolehTambah)
              <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="button"
                      data-bs-toggle="modal" data-bs-target="#addKatSuratModal">
                <i class="bi bi-plus-lg"></i> Tambah Kategori
              </button>
            @endif
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}
          </div>
        @endif

        <div class="card">
          <div class="card-header d-flex align-items-center justify-content-between">
            <h2 class="card-title mb-0"><i class="bi bi-folder2-open text-success me-1"></i> Daftar Kategori Surat ({{ $kategori->count() }})</h2>
            <span class="text-muted-2 small">Urutan tampil di Cetak Surat sesuai kolom Urutan</span>
          </div>

          <div class="table-wrap">
            <table class="table align-middle mb-0">
              <thead>
                <tr>
                  <th scope="col">No</th>
                  <th scope="col">Aksi</th>
                  <th scope="col">Nama Kategori</th>
                  <th scope="col">Deskripsi</th>
                  <th scope="col" class="text-center">Urutan</th>
                  <th scope="col" class="text-center">Jumlah Surat</th>
                  <th scope="col">Status</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($kategori as $k)
                  @php
                    $data = [
                        'id' => $k->id,
                        'nama' => $k->nama,
                        'deskripsi' => $k->deskripsi ?? '',
                        'urutan' => $k->urutan,
                        'status' => $k->aktif ? 'Aktif' : 'Nonaktif',
                    ];
                  @endphp
                  <tr>
                    <td class="text-muted-2">{{ $loop->iteration }}</td>
                    <td class="text-nowrap">
                      <div class="row-actions">
                        @if ($bolehUbah)
                          <button class="btn btn-ghost" type="button" title="Ubah" aria-label="Ubah {{ $k->nama }}"
                                  data-bs-toggle="modal" data-bs-target="#editKatSuratModal"
                                  data-action="{{ route('kategori-surat.update', $k) }}"
                                  data-kat="{{ json_encode($data) }}"><i class="bi bi-pencil text-warning"></i></button>
                        @endif
                        @if ($bolehHapus)
                          <button class="btn btn-ghost" type="button" title="Hapus" aria-label="Hapus {{ $k->nama }}"
                                  data-bs-toggle="modal" data-bs-target="#deleteKatSuratModal"
                                  data-action="{{ route('kategori-surat.destroy', $k) }}"
                                  data-nama="{{ $k->nama }}" data-jumlah="{{ $k->jenis_surat_count }}"><i class="bi bi-trash text-danger"></i></button>
                        @endif
                      </div>
                    </td>
                    <td class="fw-semibold">{{ $k->nama }}</td>
                    <td class="text-muted-2">{{ $k->deskripsi ?: '—' }}</td>
                    <td class="text-center mono">{{ $k->urutan }}</td>
                    <td class="text-center">
                      <a href="{{ route('jenis-surat.index', ['kategori' => $k->id]) }}" class="badge-soft is-info text-decoration-none">{{ $k->jenis_surat_count }} surat</a>
                    </td>
                    <td><span class="badge-soft {{ $k->aktif ? 'is-active' : 'is-inactive' }}">{{ $k->aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="7">
                      <div class="empty-state"><i class="bi bi-folder2"></i><p>Belum ada kategori surat.</p></div>
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
@endsection

@push('modals')
  @foreach ([
    'add' => ['addKatSuratModal', 'ak', 'Tambah Kategori Surat', 'bi-folder-plus', 'Simpan Kategori', route('kategori-surat.store')],
    'edit' => ['editKatSuratModal', 'ek', 'Ubah Kategori Surat', 'bi-pencil', 'Perbarui Kategori', old('_id') ? route('kategori-surat.update', old('_id')) : '#'],
  ] as $mode => [$mid, $p, $judul, $ikon, $tombol, $aksi])
    @php $o = fn (string $f, $d = '') => $modalError === $mode ? old($f, $d) : $d; @endphp
    <div class="modal fade" id="{{ $mid }}" tabindex="-1" aria-labelledby="{{ $mid }}Label" aria-hidden="true"
         @if ($modalError === $mode) data-auto-open @endif>
      <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" action="{{ $aksi }}" novalidate>
          @csrf
          @if ($mode === 'edit') @method('PUT') @endif
          <input type="hidden" name="_modal" value="{{ $mode }}" />
          <input type="hidden" name="_id" value="{{ $o('_id') }}" />
          <div class="modal-header">
            <h5 class="modal-title d-flex align-items-center gap-2" id="{{ $mid }}Label"><i class="bi {{ $ikon }} text-success"></i> {{ $judul }}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3">
              <label class="form-label req" for="{{ $p }}Nama">Nama Kategori</label>
              <input type="text" class="form-control @if($modalError === $mode) @error('nama') is-invalid @enderror @endif" id="{{ $p }}Nama" name="nama" value="{{ $o('nama') }}" maxlength="80" placeholder="mis. Surat Keterangan" required />
              <x-ferr for="nama" pesan="Nama kategori wajib diisi." />
            </div>
            <div class="mb-3">
              <label class="form-label" for="{{ $p }}Desk">Deskripsi</label>
              <input type="text" class="form-control" id="{{ $p }}Desk" name="deskripsi" value="{{ $o('deskripsi') }}" maxlength="255" placeholder="Penjelasan singkat kategori (opsional)" />
            </div>
            <div class="row g-3">
              <div class="col-5">
                <label class="form-label" for="{{ $p }}Urutan">Urutan Tampil</label>
                <input type="number" class="form-control mono" id="{{ $p }}Urutan" name="urutan" value="{{ $o('urutan') }}" min="0" max="999" placeholder="Otomatis" />
              </div>
              <div class="col-7">
                <label class="form-label req d-block">Status</label>
                <div class="segmented" role="radiogroup" aria-label="Status kategori">
                  <input type="radio" name="status" id="{{ $p }}StAktif" value="Aktif" @checked($o('status', 'Aktif') === 'Aktif') />
                  <label for="{{ $p }}StAktif"><i class="bi bi-check-circle"></i> Aktif</label>
                  <input type="radio" name="status" id="{{ $p }}StNonaktif" value="Nonaktif" @checked($o('status') === 'Nonaktif') />
                  <label for="{{ $p }}StNonaktif"><i class="bi bi-slash-circle"></i> Nonaktif</label>
                </div>
              </div>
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

  <div class="modal fade" id="deleteKatSuratModal" tabindex="-1" aria-labelledby="deleteKatSuratLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-body text-center p-4">
          <div class="stat-card__icon tint-rose mx-auto mb-3" style="width:60px;height:60px;font-size:1.8rem;"><i class="bi bi-exclamation-triangle"></i></div>
          <h5 class="mb-1" id="deleteKatSuratLabel">Hapus Kategori Surat?</h5>
          <p class="text-muted-2 mb-4" id="deleteKatSuratPesan">Kategori akan dihapus. Jenis surat di dalamnya akan dipindahkan ke Tanpa Kategori.</p>
          <form method="post" action="#" id="deleteKatSuratForm" class="d-flex gap-2 justify-content-center">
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
    document.addEventListener("DOMContentLoaded", function () {
      var editModal = document.getElementById("editKatSuratModal");
      if (editModal) {
        editModal.addEventListener("show.bs.modal", function (ev) {
          var t = ev.relatedTarget;
          if (!t || !t.dataset.kat) return;
          var d = JSON.parse(t.dataset.kat);
          var f = editModal.querySelector("form");
          f.action = t.dataset.action;
          f.querySelector('[name="_id"]').value = d.id;
          f.querySelector('[name="nama"]').value = d.nama;
          f.querySelector('[name="deskripsi"]').value = d.deskripsi || "";
          f.querySelector('[name="urutan"]').value = d.urutan;
          f.querySelectorAll('[name="status"]').forEach(function (r) { r.checked = r.value === d.status; });
        });
      }
      var delModal = document.getElementById("deleteKatSuratModal");
      if (delModal) {
        delModal.addEventListener("show.bs.modal", function (ev) {
          var t = ev.relatedTarget;
          if (!t) return;
          document.getElementById("deleteKatSuratForm").action = t.dataset.action;
          var jml = Number(t.dataset.jumlah || 0);
          document.getElementById("deleteKatSuratPesan").textContent =
            'Kategori "' + (t.dataset.nama || '-') + '" akan dihapus.' +
            (jml > 0 ? ' ' + jml + ' jenis surat di dalamnya otomatis menjadi Tanpa Kategori.' : '');
        });
      }
      document.querySelectorAll("[data-auto-open]").forEach(function (m) {
        window.bootstrap && window.bootstrap.Modal.getOrCreateInstance(m).show();
      });
    });
  </script>
@endpush

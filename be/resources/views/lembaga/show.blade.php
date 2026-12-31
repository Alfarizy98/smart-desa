@extends('layouts.app')

@section('title', $lembaga->nama . ' — Lembaga · ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@php
  use App\Models\Lembaga;
  $ubahId = old('_ubah');
  $ubahAnggota = $ubahId ? $lembaga->anggota->firstWhere('id', (int) $ubahId) : null;
  $jmlPengurus = $lembaga->anggota->where('jabatan', '!=', 'Anggota')->count();
@endphp

@push('styles')
  <link href="{{ asset('assets/css/peta.css') }}?v={{ filemtime(public_path('assets/css/peta.css')) }}" rel="stylesheet" />
@endpush

@section('content')
        <div class="page-head">
          <div>
            <h1>Rincian <span>Lembaga</span></h1>
            <p>{{ $lembaga->kategori }} · <span class="mono">{{ $lembaga->kode }}</span></p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('lembaga.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali</a>
            @if ($lembaga->status === 'Aktif')
              <a href="{{ route('web.lembaga.detail', $lembaga) }}" target="_blank" rel="noopener" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-box-arrow-up-right"></i> Lihat di Web</a>
            @endif
            @can('lembaga.ubah')
              <button type="button" class="btn btn-soft d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#anggotaModal"><i class="bi bi-person-plus"></i> Tambah Anggota</button>
              <a href="{{ route('lembaga.edit', $lembaga) }}" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-pencil"></i> Ubah</a>
            @endcan
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert"><i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}</div>
        @endif

        <div class="row g-3">
          <div class="col-lg-8">
            <div class="card mb-3">
              <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <h2 class="card-title mb-0"><i class="bi bi-diagram-3 text-success me-1"></i> Profil Lembaga</h2>
                <span class="badge-soft {{ $lembaga->status === 'Aktif' ? 'is-active' : 'is-inactive' }}">{{ $lembaga->status }}</span>
              </div>
              <div class="card-body">
                <h3 class="h5 fw-bold mb-3">{{ $lembaga->nama }}</h3>
                <dl class="pb-dl">
                  @foreach ([
                    ['Kode', $lembaga->kode],
                    ['Kategori', $lembaga->kategori],
                    ['Nomor SK', $lembaga->no_sk ?: '-'],
                    ['Tanggal SK', $lembaga->tanggal_sk?->translatedFormat('d F Y') ?: '-'],
                    ['Alamat Sekretariat', $lembaga->alamat ?: '-'],
                    ['Telepon', $lembaga->telepon ?: '-'],
                    ['Deskripsi', $lembaga->deskripsi ?: '-'],
                  ] as [$lbl, $isi])
                    <dt>{{ $lbl }}</dt><dd style="white-space: pre-line;">{{ $isi }}</dd>
                  @endforeach
                </dl>
              </div>
            </div>

            <div class="card">
              <div class="card-header d-flex align-items-center justify-content-between gap-2">
                <h2 class="card-title mb-0"><i class="bi bi-people text-success me-1"></i> Pengurus &amp; Anggota <small class="text-muted-2 fw-normal">({{ $lembaga->anggota->count() }})</small></h2>
                @can('lembaga.ubah')
                  <button type="button" class="btn btn-soft btn-sm" data-bs-toggle="modal" data-bs-target="#anggotaModal"><i class="bi bi-plus-lg"></i> Tambah</button>
                @endcan
              </div>
              @if ($lembaga->anggota->isNotEmpty())
                <div class="table-wrap">
                  <table class="table align-middle mb-0">
                    <thead>
                      <tr>
                        <th scope="col">No</th>
                        <th scope="col">Nama / NIK</th>
                        <th scope="col">Jabatan</th>
                        <th scope="col">No. Anggota</th>
                        <th scope="col">Bergabung</th>
                        @can('lembaga.ubah')<th scope="col" class="text-end">Aksi</th>@endcan
                      </tr>
                    </thead>
                    <tbody>
                      @foreach ($lembaga->anggota as $a)
                        @php $p = $a->penduduk; @endphp
                        <tr>
                          <td class="text-muted-2">{{ $loop->iteration }}</td>
                          <td>
                            <span class="fw-semibold d-block">{{ $p?->nama ?? '-' }}</span>
                            <small class="text-muted-2 mono">{{ $p?->nik ?: 'tanpa NIK' }}</small>
                            @if ($p && ($p->status_dasar !== 'hidup' || $p->status_warga !== 'warga'))
                              <span class="badge-soft is-dead ms-1">{{ $p->status_dasar !== 'hidup' ? ucfirst($p->status_dasar) : 'Non-warga' }}</span>
                            @endif
                          </td>
                          <td><span class="badge-soft {{ $a->jabatan === 'Anggota' ? 'is-info' : 'is-purple' }}">{{ $a->jabatan }}</span></td>
                          <td class="mono">{{ $a->no_anggota ?: '-' }}</td>
                          <td class="text-nowrap">{{ $a->tanggal_bergabung?->translatedFormat('d M Y') ?: '-' }}</td>
                          @can('lembaga.ubah')
                            <td class="text-end text-nowrap">
                              <div class="row-actions justify-content-end">
                                <button type="button" class="btn btn-ghost" title="Ubah" aria-label="Ubah keanggotaan {{ $p?->nama }}"
                                        data-ubah-anggota
                                        data-action="{{ route('lembaga.anggota.update', [$lembaga, $a]) }}"
                                        data-id="{{ $a->id }}"
                                        data-nama="{{ $p?->nama }} ({{ $p?->nik ?: 'tanpa NIK' }})"
                                        data-jabatan="{{ $a->jabatan }}"
                                        data-no-anggota="{{ $a->no_anggota }}"
                                        data-no-sk="{{ $a->no_sk }}"
                                        data-tanggal="{{ $a->tanggal_bergabung?->format('Y-m-d') }}"
                                        data-keterangan="{{ $a->keterangan }}"><i class="bi bi-pencil text-warning"></i></button>
                                <button type="button" class="btn btn-ghost" title="Keluarkan" aria-label="Keluarkan {{ $p?->nama }}"
                                        data-bs-toggle="modal" data-bs-target="#hapusModal" data-action="{{ route('lembaga.anggota.destroy', [$lembaga, $a]) }}" data-judul="{{ $p?->nama }} ({{ $a->jabatan }})"><i class="bi bi-person-dash text-danger"></i></button>
                              </div>
                            </td>
                          @endcan
                        </tr>
                      @endforeach
                    </tbody>
                  </table>
                </div>
              @else
                <div class="card-body">
                  <div class="empty-state py-4"><i class="bi bi-people"></i><p>Belum ada anggota. Tambahkan pengurus (Ketua, Sekretaris, Bendahara) dan anggota dari data penduduk.</p></div>
                </div>
              @endif
            </div>
          </div>

          <div class="col-lg-4">
            <div class="card mb-3">
              <div class="card-header"><h2 class="card-title mb-0"><i class="bi bi-image text-success me-1"></i> Logo</h2></div>
              <div class="card-body">
                @if ($lembaga->logo_url)
                  <img class="pb-foto" src="{{ $lembaga->logo_url }}" alt="Logo {{ $lembaga->nama }}" style="object-fit: contain;" />
                @else
                  <div class="pb-foto pb-foto--kosong"><i class="bi bi-diagram-3"></i></div>
                @endif
              </div>
            </div>
            <div class="card mb-3">
              <div class="card-header"><h2 class="card-title mb-0"><i class="bi bi-bar-chart text-success me-1"></i> Ringkasan</h2></div>
              <div class="card-body">
                <dl class="pb-dl mb-0">
                  <dt>Ketua</dt><dd>{{ $lembaga->anggota->firstWhere('jabatan', 'Ketua')?->penduduk?->nama ?? '-' }}</dd>
                  <dt>Pengurus</dt><dd>{{ $jmlPengurus }} orang</dd>
                  <dt>Anggota</dt><dd>{{ $lembaga->anggota->count() - $jmlPengurus }} orang</dd>
                  <dt>Laki-laki</dt><dd>{{ $lembaga->anggota->filter(fn ($a) => $a->penduduk?->jenis_kelamin === 'L')->count() }}</dd>
                  <dt>Perempuan</dt><dd>{{ $lembaga->anggota->filter(fn ($a) => $a->penduduk?->jenis_kelamin === 'P')->count() }}</dd>
                </dl>
              </div>
            </div>
            <div class="card">
              <div class="card-body small text-muted-2">
                Dibuat {{ $lembaga->created_at?->translatedFormat('d M Y H:i') }}<br>
                Diperbarui {{ $lembaga->updated_at?->translatedFormat('d M Y H:i') }}
              </div>
            </div>
          </div>
        </div>
@endsection

@push('modals')
  @can('lembaga.ubah')
    <datalist id="daftarJabatan">
      @foreach (Lembaga::JABATAN as $j)<option value="{{ $j }}"></option>@endforeach
      @foreach ($lembaga->isBpd() ? Lembaga::JABATAN_BIDANG_BPD : [] as $j)<option value="{{ $j }}"></option>@endforeach
    </datalist>

    {{-- Tambah anggota --}}
    <div class="modal fade" id="anggotaModal" tabindex="-1" aria-labelledby="anggotaModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-lg">
        <form class="modal-content" id="dataForm" method="post" novalidate
              action="{{ route('lembaga.anggota.store', $lembaga) }}" data-entity="Anggota Lembaga" data-title-html="Anggota Lembaga">
          @csrf
          <div class="modal-header">
            <h5 class="modal-title" id="anggotaModalLabel"><i class="bi bi-person-plus text-success me-1"></i> Tambah Anggota {{ $lembaga->nama }}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <div class="row g-3">
              <div class="col-12">
                <label class="form-label req" for="agPenduduk">Penduduk</label>
                <select class="form-select js-penduduk-select @if(! $ubahId) @error('penduduk_id') is-invalid @enderror @endif" id="agPenduduk" name="penduduk_id" required
                        data-value-field="id" data-url="{{ route('penduduk.cari') }}" data-placeholder="-- Cari NIK / Nama Penduduk --">
                  <option value=""></option>
                  @if (! $ubahId && old('penduduk_id') && ($lama = \App\Models\Penduduk::find(old('penduduk_id'))))
                    <option value="{{ $lama->id }}" selected>{{ $lama->nama }} - {{ $lama->nik }}</option>
                  @endif
                </select>
                @if (! $ubahId)<x-ferr for="penduduk_id" pesan="Pilih penduduk." />@endif
                <div class="form-hint">Hanya warga desa yang masih hidup. Satu penduduk hanya sekali per lembaga.</div>
              </div>
              @include('lembaga._field-anggota', ['px' => 'ag', 'aktif' => ! $ubahId, 'nilai' => []])
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan Anggota</button>
          </div>
        </form>
      </div>
    </div>

    {{-- Ubah anggota --}}
    <div class="modal fade" id="ubahAnggotaModal" tabindex="-1" aria-labelledby="ubahAnggotaModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-lg">
        <form class="modal-content" id="ubahAnggotaForm" method="post" novalidate
              action="{{ $ubahAnggota ? route('lembaga.anggota.update', [$lembaga, $ubahAnggota]) : '#' }}">
          @csrf
          @method('PUT')
          <input type="hidden" name="_ubah" value="{{ $ubahId }}" data-f="id" />
          <div class="modal-header">
            <h5 class="modal-title" id="ubahAnggotaModalLabel"><i class="bi bi-pencil text-warning me-1"></i> Ubah Keanggotaan</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <div class="row g-3">
              <div class="col-12">
                <label class="form-label">Penduduk</label>
                <input type="text" class="form-control" readonly data-f="nama"
                       value="{{ $ubahAnggota ? $ubahAnggota->penduduk?->nama . ' (' . ($ubahAnggota->penduduk?->nik ?: 'tanpa NIK') . ')' : '' }}" />
              </div>
              @include('lembaga._field-anggota', ['px' => 'ub', 'aktif' => (bool) $ubahId, 'nilai' => []])
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Perbarui</button>
          </div>
        </form>
      </div>
    </div>
  @endcan
  @include('pembangunan._modal-hapus', ['judul' => 'Keluarkan Anggota?', 'pesan' => 'akan dikeluarkan dari lembaga ini. Data penduduk tidak terhapus.'])
@endpush

@push('scripts')
  @can('lembaga.ubah')
    <script src="{{ asset('assets/js/form-ux.js') }}"></script>
    <script src="{{ asset('assets/js/penduduk-select.js') }}"></script>
    <script @nonce>
      document.addEventListener("DOMContentLoaded", function () {
        var modal = document.getElementById("ubahAnggotaModal");
        var form = document.getElementById("ubahAnggotaForm");
        var isi = function (f, v) {
          var el = form.querySelector('[data-f="' + f + '"]');
          if (!el) return;
          el.value = v || "";
          el.dispatchEvent(new Event("change", { bubbles: true }));
        };
        document.querySelectorAll("[data-ubah-anggota]").forEach(function (btn) {
          btn.addEventListener("click", function () {
            form.action = btn.dataset.action;
            form.querySelectorAll(".is-invalid").forEach(function (el) { el.classList.remove("is-invalid"); });
            isi("id", btn.dataset.id);
            isi("nama", btn.dataset.nama);
            isi("jabatan", btn.dataset.jabatan);
            isi("no_anggota", btn.dataset.noAnggota);
            isi("no_sk", btn.dataset.noSk);
            /* tanggal: input datepicker tanpa data-f */
            var tgl = document.getElementById("ubTgl"); if (tgl) { tgl.value = btn.dataset.tanggal || ""; tgl.dispatchEvent(new Event("change", { bubbles: true })); }
            isi("keterangan", btn.dataset.keterangan);
            bootstrap.Modal.getOrCreateInstance(modal).show();
          });
        });
        @if ($errors->any())
          bootstrap.Modal.getOrCreateInstance(document.getElementById("{{ $ubahAnggota ? 'ubahAnggotaModal' : 'anggotaModal' }}")).show();
        @endif
      });
    </script>
  @endcan
@endpush

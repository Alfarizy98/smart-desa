@extends('layouts.app')

@section('title', $program->nama . ' — Bantuan Sosial · ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@php
  $form = $errors->any() ? old('_form') : null;
  $ubahP = $form === 'ubah' ? \App\Models\BantuanPenerima::with('penduduk')->find((int) old('_ubah')) : null;
  $bisaUbah = auth()->user()?->can('bantuan.ubah');
  $kk = $program->isKeluarga();
@endphp

@push('styles')
  <link href="{{ asset('assets/css/keuangan.css') }}?v={{ filemtime(public_path('assets/css/keuangan.css')) }}" rel="stylesheet" />
  <link href="{{ asset('assets/css/peta.css') }}?v={{ filemtime(public_path('assets/css/peta.css')) }}" rel="stylesheet" />
@endpush

@section('content')
        <div class="page-head">
          <div>
            <h1>{{ $program->nama }}</h1>
            <p>
              <span class="badge-soft {{ $program->status === 'Aktif' ? 'is-active' : 'is-inactive' }}">{{ $program->status }}</span>
              · Sasaran {{ $kk ? 'Keluarga (per KK)' : 'Penduduk (per orang)' }} · {{ $program->asal_dana }} · {{ $program->periode }}
            </p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('bantuan.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali</a>
            <a href="{{ route('bantuan.ekspor', $program) }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-file-earmark-spreadsheet"></i> Ekspor Excel</a>
            @can('bantuan.ubah')
              <a href="{{ route('bantuan.edit', $program) }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-pencil"></i> Ubah Program</a>
              <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#tambahModal"><i class="bi bi-person-plus"></i> Tambah Penerima</button>
            @endcan
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert"><i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}</div>
        @endif

        <div class="row g-3 mb-4">
          <div class="col-lg-8">
            <div class="row g-3">
              @foreach ([
                ['penerima', 'tint-blue', $kk ? 'bi-house-heart-fill' : 'bi-people-fill', $kk ? 'KK Penerima' : 'Penerima', null],
                ['lain', 'tint-amber', 'bi-layers-fill', 'Juga di Program Lain', 'lain'],
                ['masalah', 'tint-rose', 'bi-exclamation-triangle-fill', 'Data Perlu Dicek', 'masalah'],
              ] as [$k, $tint, $ikon, $label, $tanda])
                <div class="col-sm-4">
                  <a class="stat-chip text-decoration-none" href="{{ route('bantuan.show', array_filter([$program->id, 'tanda' => $tanda])) }}">
                    <span class="stat-chip__icon {{ $tint }}"><i class="bi {{ $ikon }}"></i></span>
                    <div><div class="stat-chip__value">{{ number_format($stats[$k], 0, ',', '.') }}</div><div class="stat-chip__label">{{ $label }}</div></div>
                  </a>
                </div>
              @endforeach
            </div>
          </div>
          <div class="col-lg-4">
            <div class="card h-100">
              <div class="card-body small">
                <dl class="pb-dl mb-0">
                  <dt>Bentuk</dt><dd>{{ $program->bentuk }}</dd>
                  <dt>Nilai</dt><dd>{{ $program->nilai ? 'Rp '.number_format($program->nilai, 0, ',', '.').' / penerima' : '-' }}</dd>
                  @if ($program->nilai)
                    <dt>Total</dt><dd class="fw-semibold">Rp {{ number_format($program->nilai * $stats['penerima'], 0, ',', '.') }} / penyaluran</dd>
                  @endif
                </dl>
                @if ($program->deskripsi)<p class="text-muted-2 mt-2 mb-0" style="white-space: pre-line;">{{ $program->deskripsi }}</p>@endif
              </div>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="card-header flex-column align-items-stretch">
            <div class="table-toolbar flex-wrap gap-2">
              <form class="search-inline" method="get" action="{{ route('bantuan.show', $program) }}" role="search">
                @foreach (request()->only(['tanda', 'per_page']) as $k => $nilai)
                  <input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />
                @endforeach
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari nama, NIK, atau nomor kartu…" aria-label="Cari penerima" />
              </form>
              <ul class="nav nav-pills sd-pill-tabs gap-2">
                @foreach (['' => 'Semua', 'lain' => 'Juga di program lain', 'masalah' => 'Perlu dicek'] as $t => $lbl)
                  <li class="nav-item"><a class="nav-link py-1 @if((string) request('tanda') === $t) active @endif" href="{{ route('bantuan.show', array_filter([$program->id, 'tanda' => $t ?: null, 'q' => request('q')])) }}">{{ $lbl }}</a></li>
                @endforeach
              </ul>
            </div>
          </div>

          <div class="table-wrap">
            <table class="table align-middle mb-0">
              <thead>
                <tr>
                  <th scope="col">No</th>
                  <th scope="col">{{ $kk ? 'Perwakilan KK' : 'Penerima' }}</th>
                  @if ($kk)<th scope="col">No. KK</th>@endif
                  <th scope="col">Alamat</th>
                  <th scope="col">No. Kartu</th>
                  <th scope="col">Catatan</th>
                  @if ($bisaUbah)<th scope="col" class="text-end">Aksi</th>@endif
                </tr>
              </thead>
              <tbody>
                @foreach ($penerima as $b)
                  @php $d = $b->penduduk; @endphp
                  <tr>
                    <td class="text-muted-2">{{ $penerima->firstItem() + $loop->index }}</td>
                    <td>
                      <span class="fw-semibold d-block">{{ $d?->nama ?? '-' }}</span>
                      <small class="text-muted-2 mono">{{ $d?->nik ?: 'tanpa NIK' }}</small>
                    </td>
                    @if ($kk)<td class="mono small">{{ $b->keluarga?->no_kk ?? '-' }}</td>@endif
                    <td class="small">{{ $d?->dusun ?: '-' }}<span class="text-muted-2 d-block">RT {{ $d?->rt ?: '-' }} / RW {{ $d?->rw ?: '-' }}</span></td>
                    <td class="mono small">{{ $b->nomor_kartu ?: '-' }}
                      @if ($b->tanggal_terdaftar)<small class="text-muted-2 d-block">sejak {{ $b->tanggal_terdaftar->translatedFormat('d M Y') }}</small>@endif
                    </td>
                    <td>
                      @foreach ($b->catatan['masalah'] as $m)
                        <span class="badge-soft is-dead bs-flag mb-1"><i class="bi bi-exclamation-triangle"></i> {{ $m }}</span>
                      @endforeach
                      @if ($b->catatan['program_lain'])
                        <span class="badge-soft is-pending bs-flag mb-1" title="Penerima ini (atau anggota KK-nya) juga terdaftar di program aktif lain"><i class="bi bi-layers"></i> Juga: {{ implode(', ', $b->catatan['program_lain']) }}</span>
                      @endif
                      @if (! $b->catatan['masalah'] && ! $b->catatan['program_lain'])
                        <span class="text-muted-2 small">-</span>
                      @endif
                      @if ($b->keterangan)<small class="text-muted-2 d-block">{{ $b->keterangan }}</small>@endif
                    </td>
                    @if ($bisaUbah)
                      <td class="text-end text-nowrap">
                        <div class="row-actions justify-content-end">
                          <button type="button" class="btn btn-ghost" title="Ubah" aria-label="Ubah data {{ $d?->nama }}"
                                  data-ubah-penerima
                                  data-action="{{ route('bantuan.penerima.update', [$program, $b]) }}"
                                  data-id="{{ $b->id }}"
                                  data-nama="{{ $d?->nama }} ({{ $d?->nik ?: 'tanpa NIK' }})"
                                  data-kartu="{{ $b->nomor_kartu }}"
                                  data-tanggal="{{ $b->tanggal_terdaftar?->format('Y-m-d') }}"
                                  data-keterangan="{{ $b->keterangan }}"><i class="bi bi-pencil text-warning"></i></button>
                          <button type="button" class="btn btn-ghost" title="Keluarkan" aria-label="Keluarkan {{ $d?->nama }}" data-bs-toggle="modal" data-bs-target="#hapusModal" data-action="{{ route('bantuan.penerima.destroy', [$program, $b]) }}" data-judul="{{ $d?->nama }}"><i class="bi bi-person-dash text-danger"></i></button>
                        </div>
                      </td>
                    @endif
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>

          <div class="empty-state @if($penerima->isNotEmpty()) d-none @endif">
            <i class="bi bi-people"></i>
            <p>{{ request()->hasAny(['q', 'tanda']) ? 'Tidak ada penerima yang cocok.' : 'Belum ada penerima. Tambahkan dari data penduduk.' }}</p>
          </div>

          <div class="table-foot">
            <form class="per-page" method="get" action="{{ route('bantuan.show', $program) }}">
              @foreach (request()->except(['per_page', 'page']) as $k => $nilai)
                <input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />
              @endforeach
              <span>Tampilkan</span>
              <select class="form-select" name="per_page" aria-label="Data per halaman" onchange="this.form.submit()">
                @foreach ([25, 50, 100] as $pp)
                  <option @selected($penerima->perPage() === $pp)>{{ $pp }}</option>
                @endforeach
              </select>
              <span class="d-none d-sm-inline">dari {{ $penerima->firstItem() ?? 0 }}–{{ $penerima->lastItem() ?? 0 }} · {{ $penerima->total() }} penerima</span>
            </form>
            <nav aria-label="Navigasi halaman">{{ $penerima->onEachSide(1)->links('pagination::bootstrap-5') }}</nav>
          </div>
        </div>
@endsection

@push('modals')
  @can('bantuan.ubah')
    @foreach ([['tambahModal', 'tambah'], ['ubahModal', 'ubah']] as [$idModal, $jenis])
      @php
        $aktif = $form === $jenis;
        $nilai = fn (string $k) => $aktif ? old($k) : null;
        $err = fn (string $k) => $aktif && $errors->has($k) ? 'is-invalid' : '';
        $pesan = fn (string $k, string $b) => $aktif && $errors->has($k) ? $errors->first($k) : $b;
        $px = $jenis === 'tambah' ? 'tp' : 'up';
      @endphp
      <div class="modal fade" id="{{ $idModal }}" tabindex="-1" aria-labelledby="{{ $idModal }}Label" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
          <form class="modal-content" method="post" novalidate
                action="{{ $jenis === 'tambah' ? route('bantuan.penerima.store', $program) : ($ubahP ? route('bantuan.penerima.update', [$program, $ubahP]) : '#') }}">
            @csrf
            @if ($jenis === 'ubah') @method('PUT') <input type="hidden" name="_ubah" value="{{ $ubahP?->id }}" data-f="id" /> @endif
            <input type="hidden" name="_form" value="{{ $jenis }}" />
            <div class="modal-header">
              <h5 class="modal-title" id="{{ $idModal }}Label"><i class="bi {{ $jenis === 'tambah' ? 'bi-person-plus text-success' : 'bi-pencil text-warning' }} me-1"></i> {{ $jenis === 'tambah' ? 'Tambah Penerima' : 'Ubah Data Penerima' }}</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
              <div class="row g-3">
                <div class="col-12">
                  @if ($jenis === 'tambah')
                    <label class="form-label req" for="tpPenduduk">{{ $kk ? 'Anggota KK yang Mewakili' : 'Penduduk' }}</label>
                    <select class="form-select js-penduduk-select {{ $err('penduduk_id') }}" id="tpPenduduk" name="penduduk_id" required
                            data-value-field="id" data-url="{{ route('penduduk.cari', array_filter(['hidup' => 1, 'ada_kk' => $kk ? 1 : null])) }}" data-placeholder="-- Cari NIK / Nama Penduduk --">
                      <option value=""></option>
                      @if ($aktif && old('penduduk_id') && ($lama = \App\Models\Penduduk::find(old('penduduk_id'))))
                        <option value="{{ $lama->id }}" selected>{{ $lama->nama }} - {{ $lama->nik }}</option>
                      @endif
                    </select>
                    <div class="invalid-feedback">{{ $pesan('penduduk_id', 'Pilih penduduk.') }}</div>
                    <div class="form-hint">{{ $kk ? 'Biasanya kepala keluarga. KK-nya otomatis tercatat; satu KK hanya sekali per program.' : 'Hanya warga desa yang masih hidup.' }}</div>
                  @else
                    <label class="form-label">Penerima</label>
                    <input type="text" class="form-control" readonly data-f="nama" value="{{ $ubahP ? $ubahP->penduduk?->nama.' ('.($ubahP->penduduk?->nik ?: 'tanpa NIK').')' : '' }}" />
                  @endif
                </div>
                <div class="col-sm-6">
                  <label class="form-label" for="{{ $px }}Kartu">Nomor Kartu Peserta</label>
                  <input type="text" class="form-control mono {{ $err('nomor_kartu') }}" id="{{ $px }}Kartu" name="nomor_kartu" maxlength="50" value="{{ $nilai('nomor_kartu') }}" data-f="kartu" />
                  <div class="invalid-feedback">{{ $pesan('nomor_kartu', 'Nomor kartu tidak valid.') }}</div>
                </div>
                <div class="col-sm-6">
                  <label class="form-label" for="{{ $px }}Tgl">Tanggal Terdaftar</label>
                  <div class="input-group js-datepicker has-validation" id="dp-{{ $px }}Tgl" data-td-target-input="nearest" data-td-target-toggle="nearest">
                    <input type="text" class="form-control {{ $err('tanggal_terdaftar') }}" id="{{ $px }}Tgl" name="tanggal_terdaftar" value="{{ $nilai('tanggal_terdaftar') }}" data-td-target="#dp-{{ $px }}Tgl" autocomplete="off" placeholder="yyyy-mm-dd" />
                    <span class="input-group-text" data-td-target="#dp-{{ $px }}Tgl" data-td-toggle="datetimepicker" role="button"><i class="bi bi-calendar3"></i></span>
                    <div class="invalid-feedback">{{ $pesan('tanggal_terdaftar', 'Tanggal tidak valid.') }}</div>
                  </div>
                </div>
                <div class="col-12">
                  <label class="form-label" for="{{ $px }}Ket">Keterangan</label>
                  <input type="text" class="form-control" id="{{ $px }}Ket" name="keterangan" maxlength="255" value="{{ $nilai('keterangan') }}" data-f="keterangan" placeholder="mis. Desil 1 DTKS, lansia tunggal" />
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
            </div>
          </form>
        </div>
      </div>
    @endforeach
  @endcan
  @include('pembangunan._modal-hapus', ['judul' => 'Keluarkan Penerima?', 'pesan' => 'akan dikeluarkan dari daftar penerima program ini. Data penduduk tidak terhapus.'])
@endpush

@push('scripts')
  @can('bantuan.ubah')
    <script src="{{ asset('assets/js/penduduk-select.js') }}"></script>
    <script>
      document.addEventListener("DOMContentLoaded", function () {
        var modal = document.getElementById("ubahModal");
        var form = modal.querySelector("form");
        var isi = function (f, v) { var el = form.querySelector('[data-f="' + f + '"]'); if (el) el.value = v || ""; };
        document.querySelectorAll("[data-ubah-penerima]").forEach(function (btn) {
          btn.addEventListener("click", function () {
            form.action = btn.dataset.action;
            form.querySelectorAll(".is-invalid").forEach(function (el) { el.classList.remove("is-invalid"); });
            isi("id", btn.dataset.id);
            isi("nama", btn.dataset.nama);
            isi("kartu", btn.dataset.kartu);
            var tgl = document.getElementById("upTgl"); tgl.value = btn.dataset.tanggal || ""; tgl.dispatchEvent(new Event("change", { bubbles: true }));
            isi("keterangan", btn.dataset.keterangan);
            bootstrap.Modal.getOrCreateInstance(modal).show();
          });
        });
        @if ($form === 'tambah' || $form === 'ubah')
          bootstrap.Modal.getOrCreateInstance(document.getElementById("{{ $form === 'ubah' ? 'ubahModal' : 'tambahModal' }}")).show();
        @endif
      });
    </script>
  @endcan
@endpush

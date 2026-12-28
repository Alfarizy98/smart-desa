@extends('layouts.app')

@section('title', 'Realisasi APBDes ' . $apbdes->tahun . ' · ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@php
  use App\Models\KeuanganAnggaran;
  use App\Models\KeuanganApbdes;
  $rp = fn ($n) => KeuanganApbdes::rupiah($n);
  $form = $errors->any() ? old('_form') : null;
  $ubahT = $form === 'ubah' ? \App\Models\KeuanganRealisasi::find((int) old('_ubah')) : null;
  $catat = (int) request('catat');
  $bisaCatat = auth()->user()?->can('keuangan.ubah') && $apbdes->bolehRealisasi();
  $bulanNama = collect(range(1, 12))->mapWithKeys(fn ($b) => [$b => \Illuminate\Support\Carbon::create(2000, $b)->translatedFormat('F')]);
@endphp

@push('styles')
  <link href="{{ asset('assets/css/keuangan.css') }}?v={{ filemtime(public_path('assets/css/keuangan.css')) }}" rel="stylesheet" />
@endpush

@section('content')
        <div class="page-head">
          <div>
            <h1>Realisasi <span>APBDes {{ $apbdes->tahun }}</span></h1>
            <p>Transaksi penerimaan dan pengeluaran kas desa. Realisasi tiap rincian = jumlah transaksinya.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('keuangan.show', $apbdes) }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Rincian APBDes</a>
            @can('buku_administrasi.lihat')
              <a href="{{ route('buku-administrasi.show', ['buku' => 'kas-umum', 'tahun' => $apbdes->tahun]) }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-printer"></i> Buku Kas Umum</a>
            @endcan
            @if ($bisaCatat)
              <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#catatModal"><i class="bi bi-plus-lg"></i> Catat Transaksi</button>
            @endif
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert"><i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}</div>
        @endif
        @if (! $apbdes->bolehRealisasi())
          <div class="alert alert-warning d-flex align-items-center gap-2" role="alert"><i class="bi bi-info-circle-fill"></i> APBDes {{ $apbdes->tahun }} masih Rancangan. Tetapkan APBDes lebih dulu untuk mencatat transaksi.</div>
        @endif

        <div class="row g-3 mb-4">
          @foreach ([
            ['tint-green', 'bi-arrow-down-left-circle', $rp($stats['masuk']), 'Penerimaan'],
            ['tint-rose', 'bi-arrow-up-right-circle', $rp($stats['keluar']), 'Pengeluaran'],
            ['tint-blue', 'bi-wallet2', $rp($stats['saldo']), 'Saldo (Penerimaan − Pengeluaran)'],
            ['tint-amber', 'bi-receipt', $stats['jumlah'], 'Transaksi'],
          ] as [$tint, $ikon, $nilai, $label])
            <div class="col-6 col-lg-3">
              <div class="stat-chip">
                <span class="stat-chip__icon {{ $tint }}"><i class="bi {{ $ikon }}"></i></span>
                <div><div class="stat-chip__value" style="font-size: 1.05rem;">{{ $nilai }}</div><div class="stat-chip__label">{{ $label }}</div></div>
              </div>
            </div>
          @endforeach
        </div>

        <div class="card">
          <div class="card-header flex-column align-items-stretch">
            <form class="table-toolbar flex-wrap gap-2" method="get" action="{{ route('keuangan.realisasi.index', $apbdes) }}">
              <div class="search-inline">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari uraian atau nomor bukti…" aria-label="Cari transaksi" />
              </div>
              <div class="d-flex flex-wrap gap-2">
                <select class="form-select" name="bulan" data-native style="width:auto; padding-right: 2.5rem" aria-label="Bulan" onchange="this.form.submit()">
                  <option value="">Semua bulan</option>
                  @foreach ($bulanNama as $b => $nm)
                    <option value="{{ $b }}" @selected((int) request('bulan') === $b)>{{ $nm }}</option>
                  @endforeach
                </select>
                <select class="form-select" name="kelompok" data-native style="width:auto; padding-right: 2.5rem" aria-label="Kelompok" onchange="this.form.submit()">
                  <option value="">Semua kelompok</option>
                  @foreach (KeuanganAnggaran::KELOMPOK as $k => [$lbl])
                    <option value="{{ $k }}" @selected(request('kelompok') === $k)>{{ $lbl }}</option>
                  @endforeach
                </select>
              </div>
            </form>
          </div>

          <div class="table-wrap">
            <table class="table align-middle mb-0">
              <thead>
                <tr>
                  <th scope="col">No</th>
                  <th scope="col">Tanggal</th>
                  <th scope="col">No. Bukti</th>
                  <th scope="col" class="ku-uraian">Uraian</th>
                  <th scope="col">Rincian Anggaran</th>
                  <th scope="col" class="text-end">Penerimaan</th>
                  <th scope="col" class="text-end">Pengeluaran</th>
                  @if ($bisaCatat)<th scope="col" class="text-end">Aksi</th>@endif
                </tr>
              </thead>
              <tbody>
                @foreach ($transaksi as $t)
                  @php $keluar = $t->anggaran->isPengeluaran(); @endphp
                  <tr>
                    <td class="text-muted-2">{{ $transaksi->firstItem() + $loop->index }}</td>
                    <td class="text-nowrap">{{ $t->tanggal->translatedFormat('d M Y') }}</td>
                    <td class="mono">{{ $t->nomor_bukti ?: '-' }}</td>
                    <td>{{ $t->uraian }}</td>
                    <td>
                      <span class="d-block small">{{ $t->anggaran->label }}</span>
                      <small class="text-muted-2">{{ KeuanganAnggaran::KELOMPOK[$t->anggaran->kelompok][0] }}</small>
                    </td>
                    <td class="text-end mono text-nowrap ku-kas-masuk">{{ $keluar ? '' : $rp($t->jumlah) }}</td>
                    <td class="text-end mono text-nowrap ku-kas-keluar">{{ $keluar ? $rp($t->jumlah) : '' }}</td>
                    @if ($bisaCatat)
                      <td class="text-end text-nowrap">
                        <div class="row-actions justify-content-end">
                          <button type="button" class="btn btn-ghost" title="Ubah" aria-label="Ubah transaksi {{ $t->uraian }}"
                                  data-ubah-transaksi
                                  data-action="{{ route('keuangan.realisasi.update', [$apbdes, $t]) }}"
                                  data-id="{{ $t->id }}"
                                  data-anggaran="{{ $t->anggaran_id }}"
                                  data-tanggal="{{ $t->tanggal->format('Y-m-d') }}"
                                  data-uraian="{{ $t->uraian }}"
                                  data-bukti="{{ $t->nomor_bukti }}"
                                  data-jumlah="{{ number_format($t->jumlah, 0, ',', '.') }}"><i class="bi bi-pencil text-warning"></i></button>
                          <button type="button" class="btn btn-ghost" title="Hapus" aria-label="Hapus transaksi {{ $t->uraian }}" data-bs-toggle="modal" data-bs-target="#hapusModal" data-action="{{ route('keuangan.realisasi.destroy', [$apbdes, $t]) }}" data-judul="{{ $t->uraian }} ({{ $rp($t->jumlah) }})"><i class="bi bi-trash text-danger"></i></button>
                        </div>
                      </td>
                    @endif
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>

          <div class="empty-state @if($transaksi->isNotEmpty()) d-none @endif">
            <i class="bi bi-receipt"></i>
            <p>Belum ada transaksi{{ request()->hasAny(['bulan', 'kelompok', 'q']) ? ' yang cocok dengan filter' : '' }}.</p>
          </div>

          <div class="table-foot">
            <form class="per-page" method="get" action="{{ route('keuangan.realisasi.index', $apbdes) }}">
              @foreach (request()->except(['per_page', 'page', 'catat']) as $k => $nilai)
                <input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />
              @endforeach
              <span>Tampilkan</span>
              <select class="form-select" name="per_page" aria-label="Data per halaman" onchange="this.form.submit()">
                @foreach ([25, 50, 100] as $pp)
                  <option @selected($transaksi->perPage() === $pp)>{{ $pp }}</option>
                @endforeach
              </select>
              <span class="d-none d-sm-inline">dari {{ $transaksi->firstItem() ?? 0 }}–{{ $transaksi->lastItem() ?? 0 }} · {{ $transaksi->total() }} transaksi</span>
            </form>
            <nav aria-label="Navigasi halaman">{{ $transaksi->onEachSide(1)->links('pagination::bootstrap-5') }}</nav>
          </div>
        </div>
@endsection

@push('modals')
  @if ($bisaCatat)
    @foreach ([['catatModal', 'catat', null, 'Catat Transaksi', 'bi-plus-circle text-success'], ['ubahModal', 'ubah', $ubahT, 'Ubah Transaksi', 'bi-pencil text-warning']] as [$idModal, $jenis, $lama, $judul, $ikon])
      @php
        $aktif = $form === $jenis;
        $nilai = fn (string $k, $bawaan = null) => $aktif ? old($k, $bawaan) : $bawaan;
        $err = fn (string $k) => $aktif && $errors->has($k) ? 'is-invalid' : '';
        $pesan = fn (string $k, string $b) => $aktif && $errors->has($k) ? $errors->first($k) : $b;
        $px = $jenis === 'catat' ? 'ct' : 'ut';
        $terpilih = (string) $nilai('anggaran_id', $jenis === 'catat' && $catat ? $catat : null);
      @endphp
      <div class="modal fade" id="{{ $idModal }}" tabindex="-1" aria-labelledby="{{ $idModal }}Label" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
          <form class="modal-content" method="post" novalidate data-transaksi-form
                action="{{ $jenis === 'catat' ? route('keuangan.realisasi.store', $apbdes) : ($lama ? route('keuangan.realisasi.update', [$apbdes, $lama]) : '#') }}">
            @csrf
            @if ($jenis === 'ubah') @method('PUT') <input type="hidden" name="_ubah" value="{{ $lama?->id }}" data-f="id" /> @endif
            <input type="hidden" name="_form" value="{{ $jenis }}" />
            <div class="modal-header">
              <h5 class="modal-title" id="{{ $idModal }}Label"><i class="bi {{ $ikon }} me-1"></i> {{ $judul }}</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label req" for="{{ $px }}Anggaran">Rincian Anggaran</label>
                  <select class="form-select {{ $err('anggaran_id') }}" id="{{ $px }}Anggaran" name="anggaran_id" data-f="anggaran" required data-placeholder="-- Pilih rincian --">
                    <option value=""></option>
                    @foreach (KeuanganAnggaran::KELOMPOK as $k => [$lbl])
                      @php $isi = $rincian->where('kelompok', $k); @endphp
                      @continue($isi->isEmpty())
                      <optgroup label="{{ $lbl }}">
                        @foreach ($isi as $r)
                          <option value="{{ $r->id }}" @selected($terpilih === (string) $r->id)>{{ $r->label }} — {{ $r->isPengeluaran() ? 'sisa '.$rp($r->sisa) : 'target '.$rp($r->anggaran) }}</option>
                        @endforeach
                      </optgroup>
                    @endforeach
                  </select>
                  <div class="invalid-feedback">{{ $pesan('anggaran_id', 'Pilih rincian anggaran.') }}</div>
                  <div class="form-hint">Pendapatan &amp; penerimaan pembiayaan = uang masuk; belanja &amp; pengeluaran pembiayaan = uang keluar (tidak boleh melebihi sisa anggaran).</div>
                </div>
                <div class="col-sm-5">
                  <label class="form-label req" for="{{ $px }}Tgl">Tanggal</label>
                  <div class="input-group js-datepicker has-validation" id="dp-{{ $px }}Tgl" data-td-target-input="nearest" data-td-target-toggle="nearest">
                    <input type="text" class="form-control {{ $err('tanggal') }}" id="{{ $px }}Tgl" name="tanggal" value="{{ $nilai('tanggal', $jenis === 'catat' ? (now()->year === $apbdes->tahun ? now()->format('Y-m-d') : '') : '') }}" data-td-target="#dp-{{ $px }}Tgl" autocomplete="off" placeholder="yyyy-mm-dd" required />
                    <span class="input-group-text" data-td-target="#dp-{{ $px }}Tgl" data-td-toggle="datetimepicker" role="button"><i class="bi bi-calendar3"></i></span>
                    <div class="invalid-feedback">{{ $pesan('tanggal', 'Tanggal wajib diisi.') }}</div>
                  </div>
                </div>
                <div class="col-sm-7">
                  <label class="form-label" for="{{ $px }}Bukti">Nomor Bukti</label>
                  <input type="text" class="form-control mono {{ $err('nomor_bukti') }}" id="{{ $px }}Bukti" name="nomor_bukti" maxlength="60" value="{{ $nilai('nomor_bukti') }}" data-f="bukti" placeholder="mis. BKU/{{ $apbdes->tahun }}/001" />
                  <div class="invalid-feedback">{{ $pesan('nomor_bukti', 'Nomor bukti tidak valid.') }}</div>
                </div>
                <div class="col-sm-7">
                  <label class="form-label req" for="{{ $px }}Uraian">Uraian</label>
                  <input type="text" class="form-control {{ $err('uraian') }}" id="{{ $px }}Uraian" name="uraian" maxlength="200" value="{{ $nilai('uraian') }}" data-f="uraian" required placeholder="mis. Pencairan Dana Desa Tahap I" />
                  <div class="invalid-feedback">{{ $pesan('uraian', 'Uraian wajib diisi.') }}</div>
                </div>
                <div class="col-sm-5">
                  <label class="form-label req" for="{{ $px }}Jumlah">Jumlah (Rp)</label>
                  <input type="text" inputmode="numeric" class="form-control mono text-end {{ $err('jumlah') }}" id="{{ $px }}Jumlah" name="jumlah" value="{{ $nilai('jumlah') }}" data-f="jumlah" data-rupiah required placeholder="0" />
                  <div class="invalid-feedback">{{ $pesan('jumlah', 'Jumlah wajib diisi.') }}</div>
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
  @endif
  @include('pembangunan._modal-hapus', ['judul' => 'Hapus Transaksi?', 'pesan' => 'akan dihapus; realisasi rinciannya ikut berkurang.'])
@endpush

@push('scripts')
  @if ($bisaCatat)
    <script src="{{ asset('assets/js/pembangunan-form.js') }}?v={{ filemtime(public_path('assets/js/pembangunan-form.js')) }}"></script>
    <script>
      document.addEventListener("DOMContentLoaded", function () {
        var modal = document.getElementById("ubahModal");
        var form = modal.querySelector("form");
        var isi = function (f, v) {
          var el = form.querySelector('[data-f="' + f + '"]');
          if (!el) return;
          if (el.tomselect) el.tomselect.setValue(v || "", true); else el.value = v || "";
        };
        document.querySelectorAll("[data-ubah-transaksi]").forEach(function (btn) {
          btn.addEventListener("click", function () {
            form.action = btn.dataset.action;
            form.querySelectorAll(".is-invalid").forEach(function (el) { el.classList.remove("is-invalid"); });
            isi("id", btn.dataset.id);
            isi("anggaran", btn.dataset.anggaran);
            var tgl = document.getElementById("utTgl"); tgl.value = btn.dataset.tanggal || ""; tgl.dispatchEvent(new Event("change", { bubbles: true }));
            isi("uraian", btn.dataset.uraian);
            isi("bukti", btn.dataset.bukti);
            isi("jumlah", btn.dataset.jumlah);
            bootstrap.Modal.getOrCreateInstance(modal).show();
          });
        });
        @if ($form === 'catat' || $form === 'ubah' || ($catat && ! $errors->any()))
          bootstrap.Modal.getOrCreateInstance(document.getElementById("{{ $form === 'ubah' ? 'ubahModal' : 'catatModal' }}")).show();
        @endif
      });
    </script>
  @endif
@endpush

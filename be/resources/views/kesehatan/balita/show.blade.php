@extends('layouts.app')

@section('title', $anak->nama . ' — Pemantauan Balita · ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@php
  use App\Support\Antropometri;
  $umur = $anak->tanggal_lahir->diff(today());
  $koma = fn ($v, $d = 1) => $v === null ? '-' : number_format($v, $d, ',', '');
@endphp

@push('styles')
  <link href="{{ asset('assets/css/kesehatan.css') }}?v={{ filemtime(public_path('assets/css/kesehatan.css')) }}" rel="stylesheet" />
@endpush

@section('content')
        <div class="page-head">
          <div>
            <h1>Pertumbuhan <span>{{ $anak->nama }}</span></h1>
            <p>{{ $anak->jenis_kelamin === 'P' ? 'Perempuan' : 'Laki-laki' }} · Lahir {{ $anak->tanggal_lahir->translatedFormat('d F Y') }} ({{ $umur->y * 12 + $umur->m }} bulan {{ $umur->d }} hari) · {{ $anak->dusun ?: '-' }}</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('kesehatan.balita.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali</a>
            @if ($masihBalita)
              @can('kesehatan.tambah')
                <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#ukurModal" data-ukur-tambah><i class="bi bi-plus-lg"></i> Catat Pengukuran</button>
              @endcan
            @endif
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert"><i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}</div>
        @endif
        @if (session('peringatan'))
          <div class="alert alert-warning d-flex align-items-center gap-2" role="alert"><i class="bi bi-exclamation-triangle-fill"></i> {{ session('peringatan') }}</div>
        @endif
        @unless ($masihBalita)
          <div class="alert alert-info d-flex align-items-center gap-2" role="alert"><i class="bi bi-info-circle-fill"></i> Anak ini sudah berumur lebih dari 60 bulan. Riwayat tetap tersimpan; pengukuran baru tidak lagi dinilai dengan standar balita.</div>
        @endunless

        <div class="row g-3 mb-3">
          @foreach ([['TB/U (Stunting)', 'status_tbu', 'z_tbu'], ['BB/TB (Wasting)', 'status_bbtb', 'z_bbtb'], ['BB/U (Underweight)', 'status_bbu', 'z_bbu']] as [$lbl, $st, $z])
            <div class="col-md-4">
              <div class="stat-chip">
                <span class="stat-chip__icon {{ $terakhir?->{$st} && (Antropometri::BADGE[$terakhir->{$st}] ?? '') === 'is-active' ? 'tint-green' : ($terakhir?->{$st} ? 'tint-rose' : 'tint-blue') }}"><i class="bi bi-clipboard2-pulse"></i></span>
                <div>
                  <div class="stat-chip__label">{{ $lbl }}</div>
                  <div class="stat-chip__value fs-6">{{ $terakhir?->{$st} ?? 'Belum ada data' }}</div>
                  @if ($terakhir?->{$z} !== null)<small class="text-muted-2 mono">z-skor {{ $koma($terakhir->{$z}, 2) }} · {{ $terakhir->tanggal_ukur->translatedFormat('d M Y') }}</small>@endif
                </div>
              </div>
            </div>
          @endforeach
        </div>

        <div class="row g-3 mb-3">
          @foreach ($grafik as $kode => $g)
            <div class="col-xl-6">
              <div class="card h-100">
                <div class="card-header"><h2 class="card-title mb-0"><i class="bi bi-graph-up text-success me-1"></i> {{ $g['judul'] }}</h2></div>
                <div class="card-body">
                  @if (count($g['titik']))
                    @include('kesehatan._grafik', ['g' => $g])
                  @else
                    <div class="empty-state py-4"><i class="bi bi-graph-up"></i><p>Belum ada data {{ $kode === 'tbu' ? 'panjang/tinggi badan' : 'berat badan' }}.</p></div>
                  @endif
                </div>
              </div>
            </div>
          @endforeach
        </div>

        <div class="card">
          <div class="card-header d-flex justify-content-between align-items-center">
            <h2 class="card-title mb-0"><i class="bi bi-clock-history text-success me-1"></i> Riwayat Pengukuran <small class="text-muted-2 fw-normal">({{ $riwayat->count() }})</small></h2>
            <small class="text-muted-2">Ibu: {{ $anak->nama_ibu ?: '-' }} · NIK anak: <span class="mono">{{ $anak->nik ?: '-' }}</span></small>
          </div>
          <div class="table-wrap">
            <table class="table align-middle mb-0">
              <thead>
                <tr>
                  <th>Tanggal</th><th>Umur</th><th class="text-end">BB (kg)</th><th class="text-end">PB/TB (cm)</th><th>TB/U</th><th>BB/TB</th><th>BB/U</th><th>Posyandu / Ket.</th>
                  @canany(['kesehatan.ubah', 'kesehatan.hapus'])<th class="text-end">Aksi</th>@endcanany
                </tr>
              </thead>
              <tbody>
                @forelse ($riwayat as $p)
                  <tr>
                    <td class="text-nowrap">{{ $p->tanggal_ukur->translatedFormat('d M Y') }}</td>
                    <td class="text-nowrap">{{ $p->umur_bulan }} bln</td>
                    <td class="text-end mono">{{ $koma($p->berat_badan, 2) }}</td>
                    <td class="text-end mono">{{ $koma($p->tinggi_badan) }}<small class="d-block text-muted-2">{{ $p->cara_ukur }}</small></td>
                    @foreach (['status_tbu' => 'z_tbu', 'status_bbtb' => 'z_bbtb', 'status_bbu' => 'z_bbu'] as $st => $z)
                      <td>@if ($p->{$st})<div class="ks-status"><span class="badge-soft {{ Antropometri::BADGE[$p->{$st}] ?? '' }}">{{ $p->{$st} }}</span><span class="ks-z mono">z {{ $koma($p->{$z}, 2) }}</span></div>@else - @endif</td>
                    @endforeach
                    <td><small>{{ $p->posyandu?->nama ?? '-' }}@if($p->vitamin_a) · Vit. A @endif @if($p->keterangan)<span class="d-block text-muted-2">{{ $p->keterangan }}</span>@endif</small></td>
                    @canany(['kesehatan.ubah', 'kesehatan.hapus'])
                      <td class="text-end text-nowrap">
                        <div class="row-actions justify-content-end">
                          @can('kesehatan.ubah')
                            <button type="button" class="btn btn-ghost" title="Ubah" aria-label="Ubah pengukuran {{ $p->tanggal_ukur->format('d-m-Y') }}" data-ukur-ubah
                                    data-action="{{ route('kesehatan.pengukuran.update', $p) }}" data-id="{{ $p->id }}" data-tanggal="{{ $p->tanggal_ukur->format('Y-m-d') }}"
                                    data-posyandu_id="{{ $p->posyandu_id }}" data-berat_badan="{{ $koma($p->berat_badan, 2) }}" data-tinggi_badan="{{ $p->tinggi_badan ? $koma($p->tinggi_badan) : '' }}"
                                    data-cara="{{ $p->cara_ukur }}" data-lingkar_kepala="{{ $p->lingkar_kepala ? $koma($p->lingkar_kepala) : '' }}" data-lila="{{ $p->lila ? $koma($p->lila) : '' }}"
                                    data-asi_eksklusif="{{ $p->asi_eksklusif === null ? '' : (int) $p->asi_eksklusif }}" data-vitamin_a="{{ (int) $p->vitamin_a }}" data-keterangan="{{ $p->keterangan }}"><i class="bi bi-pencil text-warning"></i></button>
                          @endcan
                          @can('kesehatan.hapus')
                            <button type="button" class="btn btn-ghost" title="Hapus" aria-label="Hapus pengukuran {{ $p->tanggal_ukur->format('d-m-Y') }}" data-bs-toggle="modal" data-bs-target="#hapusModal" data-action="{{ route('kesehatan.pengukuran.destroy', $p) }}" data-judul="Pengukuran {{ $p->tanggal_ukur->translatedFormat('d M Y') }}"><i class="bi bi-trash text-danger"></i></button>
                          @endcan
                        </div>
                      </td>
                    @endcanany
                  </tr>
                @empty
                  <tr><td colspan="9" class="text-center text-muted-2 py-4">Belum ada pengukuran. Catat penimbangan pertama dari tombol <strong>Catat Pengukuran</strong>.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
        <div class="form-hint mt-2"><i class="bi bi-info-circle"></i> Status dihitung dengan Standar Antropometri Anak (Permenkes No. 2 Tahun 2020 / WHO 2006). Hasil ini untuk skrining — diagnosis tetap oleh tenaga kesehatan.</div>
@endsection

@push('modals')
  @canany(['kesehatan.tambah', 'kesehatan.ubah'])
    @include('kesehatan.balita._modal-ukur', ['anak' => $anak])
  @endcanany
  @include('pembangunan._modal-hapus', ['judul' => 'Hapus Pengukuran?', 'pesan' => 'akan dihapus. Status gizi terakhir dihitung dari pengukuran yang tersisa.'])
@endpush

@push('scripts')
  @canany(['kesehatan.tambah', 'kesehatan.ubah'])
    <script src="{{ asset('assets/js/form-ux.js') }}"></script>
    <script @nonce>
      document.addEventListener("DOMContentLoaded", function () {
        var modal = document.getElementById("ukurModal");
        var form = document.getElementById("dataForm");
        if (!form) return;
        var metode = form.querySelector("[data-ukur-method]");
        var judul = form.querySelector("[data-ukur-judul]");
        var setNilai = function (el, v) { if (!el) return; el.value = v == null ? "" : v; el.dispatchEvent(new Event("change", { bubbles: true })); };
        var isi = function (d) {
          form.querySelectorAll(".is-invalid").forEach(function (el) { el.classList.remove("is-invalid"); });
          form.querySelectorAll("[data-ukur]").forEach(function (el) { setNilai(el, d[el.dataset.ukur]); });
          setNilai(document.getElementById("ukTgl"), d.tanggal);
          var cara = form.querySelector('[data-ukur-cara][value="' + (d.cara || "{{ $anak->tanggal_lahir->diffInDays(today()) >= 731 ? 'Berdiri' : 'Telentang' }}") + '"]');
          if (cara) cara.checked = true;
          var vit = form.querySelector("[data-ukur-cek]");
          if (vit) vit.checked = d.vitamin_a === "1";
        };
        document.querySelectorAll("[data-ukur-ubah]").forEach(function (btn) {
          btn.addEventListener("click", function () {
            form.action = btn.dataset.action;
            metode.disabled = false;
            judul.textContent = "Ubah Pengukuran";
            isi(Object.assign({}, btn.dataset));
            bootstrap.Modal.getOrCreateInstance(modal).show();
          });
        });
        document.querySelectorAll("[data-ukur-tambah]").forEach(function (btn) {
          btn.addEventListener("click", function () {
            if (!metode.disabled) {   // sebelumnya mode ubah → kosongkan
              form.action = form.dataset.actionTambah;
              metode.disabled = true;
              judul.textContent = "Catat Pengukuran";
              isi({ tanggal: "{{ today()->format('Y-m-d') }}" });
            }
          });
        });
        @if ($errors->any())
          bootstrap.Modal.getOrCreateInstance(modal).show();
        @endif
      });
    </script>
  @endcanany
@endpush

@extends('layouts.app')

@section('title', 'Kesehatan · ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@php use App\Support\Antropometri; @endphp

@push('styles')
  <link href="{{ asset('assets/css/kesehatan.css') }}?v={{ filemtime(public_path('assets/css/kesehatan.css')) }}" rel="stylesheet" />
@endpush

@section('content')
        <div class="page-head">
          <div>
            <h1>Dasbor <span>Kesehatan</span></h1>
            <p>Pemantauan status gizi balita (stunting, wasting, underweight) menurut Standar Antropometri Anak Permenkes No. 2 Tahun 2020, dan sasaran ibu hamil.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            @if (\App\Models\PengaturanWeb::ambil()->tampil_kesehatan)
              <a href="{{ route('web.kesehatan') }}" target="_blank" rel="noopener" class="btn btn-ghost d-inline-flex align-items-center gap-2" title="Data agregat tanpa identitas"><i class="bi bi-box-arrow-up-right"></i> Lihat di Web</a>
            @else
              <a href="{{ route('pengaturan-web.edit') }}#sec-beranda" class="btn btn-ghost d-inline-flex align-items-center gap-2" title="Halaman publik /kesehatan sedang dimatikan — aktifkan di Pengaturan Web"><i class="bi bi-eye-slash"></i> Tidak Tampil di Web</a>
            @endif
            <a href="{{ route('kesehatan.ibu-hamil.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-person-heart"></i> Ibu Hamil</a>
            <a href="{{ route('kesehatan.balita.index') }}" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-rulers"></i> Pemantauan Balita</a>
          </div>
        </div>

        <div class="row g-3 mb-4">
          @foreach ([
            [$stats['balita'], 'tint-blue', 'bi-emoji-smile', 'Balita (0–60 bulan)', 'Diukur bulan ini: ' . $stats['ditimbang'] . ' (' . $stats['persen_ditimbang'] . '%)'],
            [$stats['persen_stunting'] . '%', 'tint-rose', 'bi-arrow-down-up', 'Prevalensi Stunting', $stats['stunting'] . ' dari ' . $stats['dasar_stunting'] . ' balita terukur TB'],
            [$stats['persen_wasting'] . '%', 'tint-amber', 'bi-activity', 'Wasting (Gizi Kurang/Buruk)', $stats['wasting'] . ' dari ' . $stats['dasar_wasting'] . ' balita'],
            [$stats['persen_underweight'] . '%', 'tint-purple', 'bi-speedometer2', 'Underweight', $stats['underweight'] . ' dari ' . $stats['dasar_underweight'] . ' balita'],
          ] as [$nilai, $tint, $ikon, $label, $sub])
            <div class="col-6 col-lg-3">
              <div class="stat-chip">
                <span class="stat-chip__icon {{ $tint }}"><i class="bi {{ $ikon }}"></i></span>
                <div><div class="stat-chip__value">{{ $nilai }}</div><div class="stat-chip__label">{{ $label }}</div><small class="text-muted-2">{{ $sub }}</small></div>
              </div>
            </div>
          @endforeach
        </div>

        <div class="row g-3 mb-3">
          <div class="col-lg-8">
            <div class="card h-100">
              <div class="card-header flex-column align-items-start gap-1">
                <h2 class="card-title mb-0"><i class="bi bi-graph-down text-success me-1"></i> Tren Prevalensi Stunting 12 Bulan</h2>
                <small class="text-muted-2">Persentase balita pendek/sangat pendek dari pengukuran tiap bulan</small>
              </div>
              <div class="card-body d-flex align-items-end">
                @php $maksTren = max(10, $trenBulan->max('persen')); @endphp
                <div class="ks-tren" role="img" aria-label="Tren prevalensi stunting 12 bulan terakhir">
                  @foreach ($trenBulan as $t)
                    <div class="ks-tren__kol" title="{{ $t['label'] }}: {{ $t['stunting'] }} dari {{ $t['diukur'] }} balita diukur">
                      <span class="ks-tren__nilai">{{ $t['diukur'] ? $t['persen'] . '%' : '–' }}</span>
                      <span class="ks-tren__batang @if(! $t['diukur']) is-kosong @endif" style="height: {{ $t['diukur'] ? max(3, round($t['persen'] / $maksTren * 100)) : 3 }}%"></span>
                      <span class="ks-tren__label">{{ $t['label'] }}</span>
                    </div>
                  @endforeach
                </div>
              </div>
            </div>
          </div>
          <div class="col-lg-4">
            <div class="card h-100">
              <div class="card-header"><h2 class="card-title mb-0"><i class="bi bi-person-heart text-success me-1"></i> Ibu Hamil</h2></div>
              <div class="card-body">
                <div class="ks-ringkas mb-3">
                  <div><small>Hamil</small><strong class="fs-4">{{ $stats['hamil'] }}</strong></div>
                  <div><small>Risiko Tinggi</small><strong class="fs-4 text-danger">{{ $stats['risiko'] }}</strong></div>
                  <div><small>HPL ≤ 30 hr</small><strong class="fs-4">{{ $stats['hpl_dekat'] }}</strong></div>
                </div>
                @forelse ($hamilTerdekat as $k)
                  <div class="d-flex justify-content-between align-items-center py-2 @unless($loop->last) border-bottom @endunless">
                    <div class="min-w-0">
                      <a class="fw-semibold text-reset text-decoration-none d-block text-truncate" href="{{ route('kesehatan.ibu-hamil.edit', $k) }}">{{ $k->penduduk?->nama }}</a>
                      <small class="text-muted-2">{{ $k->usia_teks }} @if($k->risiko_tinggi)<span class="badge-soft is-dead ms-1">Risiko</span>@endif</small>
                    </div>
                    <small class="text-nowrap text-end">HPL<br><strong>{{ $k->hpl->translatedFormat('d M') }}</strong></small>
                  </div>
                @empty
                  <p class="text-muted-2 small mb-0">Belum ada ibu hamil yang dicatat.</p>
                @endforelse
              </div>
            </div>
          </div>
        </div>

        <div class="row g-3">
          <div class="col-lg-7">
            <div class="card h-100">
              <div class="card-header"><h2 class="card-title mb-0"><i class="bi bi-geo text-success me-1"></i> Rekap per Dusun</h2></div>
              <div class="table-wrap">
                <table class="table align-middle mb-0">
                  <thead><tr><th>Dusun</th><th class="text-end">Balita</th><th class="text-end">Terukur</th><th class="text-end">Stunting</th><th class="text-end">Wasting</th><th class="text-end">Underweight</th></tr></thead>
                  <tbody>
                    @forelse ($perDusun as $dusun => $r)
                      <tr>
                        <td>{{ $dusun }}</td>
                        <td class="text-end mono">{{ $r['balita'] }}</td>
                        <td class="text-end mono">{{ $r['terukur'] }}</td>
                        <td class="text-end mono">{{ $r['stunting'] }}</td>
                        <td class="text-end mono">{{ $r['wasting'] }}</td>
                        <td class="text-end mono">{{ $r['underweight'] }}</td>
                      </tr>
                    @empty
                      <tr><td colspan="6" class="text-center text-muted-2 py-4">Belum ada data balita.</td></tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
          </div>
          <div class="col-lg-5">
            <div class="card h-100">
              <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="card-title mb-0"><i class="bi bi-exclamation-triangle text-danger me-1"></i> Balita Perlu Perhatian</h2>
                <a class="small" href="{{ route('kesehatan.balita.index', ['status' => 'stunting']) }}">Semua</a>
              </div>
              <div class="card-body">
                @forelse ($perhatian as $b)
                  @php $p = $b->pengukuranTerakhir; @endphp
                  <div class="d-flex justify-content-between align-items-start gap-2 py-2 @unless($loop->last) border-bottom @endunless">
                    <div class="min-w-0">
                      <a class="fw-semibold text-reset text-decoration-none d-block text-truncate" href="{{ route('kesehatan.balita.show', $b) }}">{{ $b->nama }}</a>
                      <small class="text-muted-2">{{ $p->umur_bulan }} bln · {{ $b->dusun ?: '-' }} · diukur {{ $p->tanggal_ukur->translatedFormat('d M Y') }}</small>
                    </div>
                    <div class="text-end">
                      @foreach (array_unique(array_filter([$p->stunting ? $p->status_tbu : null, in_array($p->status_bbtb, Antropometri::WASTING, true) ? $p->status_bbtb : null, $p->status_bbu === 'Berat Badan Sangat Kurang' ? 'BB Sangat Kurang' : null])) as $st)
                        <span class="badge-soft {{ Antropometri::BADGE[$st] ?? 'is-dead' }} d-inline-block mb-1">{{ $st }}</span>
                      @endforeach
                    </div>
                  </div>
                @empty
                  <div class="empty-state py-3"><i class="bi bi-emoji-smile"></i><p>Tidak ada balita berstatus stunting/gizi buruk pada pengukuran terakhir.</p></div>
                @endforelse
              </div>
            </div>
          </div>
        </div>
@endsection

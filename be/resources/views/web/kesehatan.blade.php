@extends('layouts.web')

@php
  use App\Support\StatistikKesehatan;
  $pr = fn ($n) => str_replace('.', ',', (string) $n).'%';
  $maksTren = max(10, $trenBulan->max('persen'));
  $prevalensi = [
      ['Stunting (pendek & sangat pendek)', 'persen_stunting', 'stunting', 'dasar_stunting', '#e11d48', 'Tinggi/panjang badan menurut umur di bawah −2 SD standar WHO.'],
      ['Wasting (gizi kurang & gizi buruk)', 'persen_wasting', 'wasting', 'dasar_wasting', '#e8590c', 'Berat badan menurut tinggi badan di bawah −2 SD.'],
      ['Underweight (berat badan kurang)', 'persen_underweight', 'underweight', 'dasar_underweight', '#f59f00', 'Berat badan menurut umur di bawah −2 SD.'],
  ];
@endphp

@section('title', 'Data Kesehatan Desa')
@section('meta_description', 'Data agregat kesehatan desa: prevalensi stunting, wasting, dan underweight balita, cakupan penimbangan, ibu hamil, serta daftar posyandu.')

@push('meta')
  <link href="{{ asset('assets/css/web-data.css') }}?v={{ filemtime(public_path('assets/css/web-data.css')) }}" rel="stylesheet" />
@endpush

@section('content')
  <section class="ws-band">
    <div class="container">
      <ol class="ws-crumb" aria-label="Breadcrumb">
        <li><a href="{{ route('web.beranda') }}">Beranda</a></li>
        <li>Data Kesehatan</li>
      </ol>
      <h1>Data Kesehatan {{ $desa->sebutan_desa ?? 'Desa' }}</h1>
      <p>Pemantauan tumbuh kembang balita dan ibu hamil dari hasil penimbangan posyandu. Ditampilkan sebagai angka gabungan, tanpa identitas.</p>
    </div>
  </section>

  <div class="container ws-tarik pb-5">
    @if ($stats['balita'] === 0)
      <div class="ws-kosong"><i class="bi bi-heart-pulse"></i>Data pemantauan balita belum tersedia.</div>
    @else
      <div class="row g-3 mb-4">
        @foreach ([
          ['bi-emoji-smile', number_format($stats['balita'], 0, ',', '.'), 'Balita (0–59 bulan)', 'is-masuk'],
          ['bi-clipboard2-pulse', $pr($stats['persen_ditimbang']), 'Ditimbang bulan '.now()->translatedFormat('F'), 'is-surplus'],
          ['bi-rulers', $pr($stats['persen_stunting']), 'Prevalensi stunting', 'is-defisit'],
          ['bi-person-heart', number_format($stats['hamil'], 0, ',', '.'), 'Ibu hamil terpantau', 'is-keluar'],
        ] as [$ikon, $nilai, $label, $kelas])
          <div class="col-6 col-lg-3">
            <div class="ws-apb-ringkas {{ $kelas }}">
              <span class="ws-apb-ringkas__ikon"><i class="bi {{ $ikon }}"></i></span>
              <small>{{ $label }}</small>
              <strong>{{ $nilai }}</strong>
            </div>
          </div>
        @endforeach
      </div>

      <div class="row g-4 mb-4">
        <div class="col-lg-5">
          <div class="ws-kartu">
            <h3><i class="bi bi-activity"></i> Status Gizi Balita</h3>
            <div class="wd-prevalensi">
              @foreach ($prevalensi as [$label, $kp, $kn, $kd, $warna, $ket])
                <div>
                  <div class="d-flex justify-content-between gap-2"><span class="small fw-semibold">{{ $label }}</span><strong>{{ $pr($stats[$kp]) }}</strong></div>
                  <div class="ws-apb-bar" style="color: {{ $warna }};"><span style="width: {{ min(100, $stats[$kp]) }}%"></span></div>
                  <small class="text-muted">{{ $stats[$kn] }} dari {{ $stats[$kd] }} balita terukur. {{ $ket }}</small>
                </div>
              @endforeach
            </div>
            <p class="small text-muted mt-3 mb-0"><i class="bi bi-info-circle"></i> Dihitung dari penimbangan terakhir tiap balita, standar WHO (Permenkes No. 2 Tahun 2020).</p>
          </div>
        </div>
        <div class="col-lg-7">
          <div class="ws-kartu">
            <h3><i class="bi bi-graph-down"></i> Tren Prevalensi Stunting 12 Bulan</h3>
            <div class="wd-tren" role="img" aria-label="Tren prevalensi stunting 12 bulan terakhir">
              @foreach ($trenBulan as $t)
                <div class="wd-tren__kol" title="{{ $t['label'] }}: {{ $t['diukur'] ? $pr($t['persen']).' dari '.$t['diukur'].' balita diukur' : 'tidak ada pengukuran' }}">
                  <span class="wd-tren__nilai">{{ $t['diukur'] ? $pr($t['persen']) : '–' }}</span>
                  <span class="wd-tren__batang @if(! $t['diukur']) is-kosong @endif" style="height: {{ $t['diukur'] ? max(3, round($t['persen'] / $maksTren * 100)) : 3 }}%"></span>
                  <span class="wd-tren__label">{{ $t['label'] }}</span>
                </div>
              @endforeach
            </div>
          </div>
        </div>
      </div>

      <div class="row g-4">
        <div class="col-lg-7">
          <div class="ws-kartu">
            <h3><i class="bi bi-geo-alt"></i> Per Dusun</h3>
            <div class="table-responsive">
              <table class="table wd-tabel">
                <thead><tr><th>Dusun</th><th class="wd-angka">Balita</th><th class="wd-angka">Terukur</th><th>Prevalensi Stunting</th></tr></thead>
                <tbody>
                  @foreach ($perDusun as $nama => $d)
                    <tr>
                      <td>{{ $nama }}</td>
                      <td class="wd-angka">{{ $d['balita'] }}</td>
                      <td class="wd-angka">{{ $d['terukur'] }}</td>
                      <td>
                        @if ($d['samar'])
                          <small class="text-muted" title="Jumlah balita terukur terlalu sedikit untuk ditampilkan tanpa berisiko mengenali anak">disamarkan</small>
                        @else
                          <div class="wd-persen"><div class="ws-apb-bar" style="color: #e11d48;"><span style="width: {{ min(100, $d['persen_stunting']) }}%"></span></div><small>{{ $pr($d['persen_stunting']) }}</small></div>
                        @endif
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
            <p class="small text-muted mb-0">Dusun dengan kurang dari {{ StatistikKesehatan::MIN_SEL_PUBLIK }} balita terukur tidak ditampilkan rinciannya untuk melindungi privasi anak.</p>
          </div>
        </div>
        <div class="col-lg-5">
          <div class="ws-kartu h-auto mb-4">
            <h3><i class="bi bi-person-heart"></i> Ibu Hamil</h3>
            <div class="row text-center g-2">
              <div class="col-4"><div class="wd-angka-besar">{{ $stats['hamil'] }}</div><small class="text-muted">Terpantau</small></div>
              <div class="col-4"><div class="wd-angka-besar">{{ $stats['risiko'] }}</div><small class="text-muted">Risiko tinggi</small></div>
              <div class="col-4"><div class="wd-angka-besar">{{ $stats['hpl_dekat'] }}</div><small class="text-muted">Lahir ≤30 hari</small></div>
            </div>
          </div>
          <div class="ws-kartu h-auto">
            <h3><i class="bi bi-house-heart"></i> Posyandu</h3>
            @if ($posyandu->isEmpty())
              <p class="text-muted small mb-0">Daftar posyandu belum tersedia.</p>
            @else
              <ul class="list-unstyled mb-0 d-grid gap-2">
                @foreach ($posyandu as $p)
                  <li>
                    <a href="{{ route('web.lembaga.detail', $p) }}" class="fw-semibold text-decoration-none">{{ $p->nama }}</a>
                    @if ($p->alamat)<small class="text-muted d-block"><i class="bi bi-geo-alt"></i> {{ $p->alamat }}</small>@endif
                  </li>
                @endforeach
              </ul>
            @endif
          </div>
        </div>
      </div>
    @endif
  </div>
@endsection

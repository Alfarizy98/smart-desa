@extends('layouts.web')

@php
  use App\Models\KeuanganAnggaran;
  use App\Models\KeuanganApbdes;
  use App\Models\WebSection as WS;
  $rp = fn ($n) => KeuanganApbdes::rupiah($n);
  $pr = fn ($n) => str_replace('.', ',', (string) $n).'%';
@endphp

@section('title', 'Transparansi Keuangan Desa' . ($apbdes ? ' ' . $apbdes->tahun : ''))
@section('meta_description', 'Anggaran Pendapatan dan Belanja Desa (APBDes) beserta realisasinya: pendapatan, belanja per bidang, sumber dana, dan rincian kegiatan.')

@push('meta')
  <link href="{{ asset('assets/css/web-data.css') }}?v={{ filemtime(public_path('assets/css/web-data.css')) }}" rel="stylesheet" />
@endpush

@section('content')
  <section class="ws-band">
    <div class="container">
      <ol class="ws-crumb" aria-label="Breadcrumb">
        <li><a href="{{ route('web.beranda') }}">Beranda</a></li>
        <li>Keuangan Desa</li>
      </ol>
      <h1>Transparansi APBDes{{ $apbdes ? ' '.$apbdes->tahun : '' }}</h1>
      <p>Anggaran pendapatan dan belanja {{ strtolower($desa->sebutan_desa ?? 'desa') }} beserta realisasinya, terbuka untuk seluruh warga.</p>
    </div>
  </section>

  <div class="container ws-tarik pb-5">
    @if (! $apbdes)
      <div class="ws-kosong"><i class="bi bi-cash-coin"></i>Data APBDes belum dipublikasikan.</div>
    @else
      @if ($daftarTahun->count() > 1)
        <div class="ws-chips mb-4">
          @foreach ($daftarTahun as $th)
            <a href="{{ route('web.keuangan', ['tahun' => $th]) }}" @class(['active' => $th === $apbdes->tahun])>APBDes {{ $th }}</a>
          @endforeach
        </div>
      @endif

      <div class="row g-3 mb-3">
        @foreach ([['pendapatan', 'Pendapatan', 'bi-arrow-down-left-circle', 'is-masuk'], ['belanja', 'Belanja', 'bi-arrow-up-right-circle', 'is-keluar']] as [$k, $label, $ikon, $kelas])
          <div class="col-md-4">
            <div class="ws-apb-ringkas {{ $kelas }}">
              <span class="ws-apb-ringkas__ikon"><i class="bi {{ $ikon }}"></i></span>
              <small>{{ $label }}</small>
              <strong title="{{ $rp($ring[$k]['anggaran']) }}">{{ WS::rupiahRingkas($ring[$k]['anggaran']) }}</strong>
              <div class="ws-apb-bar"><span style="width: {{ min(100, $ring[$k]['persen']) }}%"></span></div>
              <small>Realisasi {{ WS::rupiahRingkas($ring[$k]['realisasi']) }} · <b>{{ $pr($ring[$k]['persen']) }}</b></small>
            </div>
          </div>
        @endforeach
        <div class="col-md-4">
          @php $surplus = $ring['surplus']['anggaran']; @endphp
          <div class="ws-apb-ringkas {{ $surplus >= 0 ? 'is-surplus' : 'is-defisit' }}">
            <span class="ws-apb-ringkas__ikon"><i class="bi bi-{{ $surplus >= 0 ? 'plus' : 'dash' }}-circle"></i></span>
            <small>{{ $surplus >= 0 ? 'Surplus' : 'Defisit' }}</small>
            <strong title="{{ $rp($surplus) }}">{{ WS::rupiahRingkas(abs($surplus)) }}</strong>
            <small>Ditutup pembiayaan netto {{ WS::rupiahRingkas($ring['netto']['anggaran']) }} · SiLPA {{ WS::rupiahRingkas($ring['silpa']['anggaran']) }}</small>
          </div>
        </div>
      </div>

      <div class="wd-info mb-4">
        <span><i class="bi bi-patch-check"></i> Status: <b>{{ $apbdes->status }}</b></span>
        @if ($apbdes->nomor_perdes)<span><i class="bi bi-file-earmark-text"></i> Perdes No. {{ $apbdes->nomor_perdes }}</span>@endif
        @if ($apbdes->tanggal_penetapan)<span><i class="bi bi-calendar-check"></i> Ditetapkan {{ $apbdes->tanggal_penetapan->translatedFormat('d F Y') }}</span>@endif
        <span><i class="bi bi-clock-history"></i> Diperbarui {{ $apbdes->updated_at->translatedFormat('d F Y') }}</span>
      </div>

      <div class="row g-4 mb-4">
        @foreach ([['pendapatan', 'Pendapatan per Sumber', 'bi-arrow-down-left-circle', 'is-masuk'], ['belanja', 'Belanja per Bidang', 'bi-arrow-up-right-circle', 'is-keluar']] as [$k, $judul, $ikon, $kelas])
          <div class="col-lg-6">
            <div class="ws-kartu">
              <h3><i class="bi {{ $ikon }}"></i> {{ $judul }}</h3>
              @if (empty($kel[$k]))
                <p class="text-muted small mb-0">Belum ada rincian.</p>
              @else
                @php $maks = max(1, collect($kel[$k])->max('anggaran')); @endphp
                <ul class="ws-apb-rinci {{ $kelas }}">
                  @foreach ($kel[$k] as $r)
                    @php $p = KeuanganApbdes::persen($r['realisasi'], $r['anggaran']); @endphp
                    <li>
                      <div class="d-flex justify-content-between gap-2">
                        <span>{{ $r['uraian'] }}</span>
                        <strong title="{{ $rp($r['anggaran']) }}">{{ WS::rupiahRingkas($r['anggaran']) }}</strong>
                      </div>
                      <div class="ws-apb-rinci__bar" style="--lebar: {{ round($r['anggaran'] / $maks * 100) }}%"><span style="width: {{ min(100, $p) }}%"></span></div>
                      <small>Realisasi {{ WS::rupiahRingkas($r['realisasi']) }} ({{ $pr($p) }})</small>
                    </li>
                  @endforeach
                </ul>
              @endif
            </div>
          </div>
        @endforeach
      </div>

      @if (! empty($kel['sumber']))
        <div class="ws-kartu mb-4">
          <h3><i class="bi bi-pie-chart"></i> Belanja menurut Sumber Dana</h3>
          @php $totalBelanja = max(1, $ring['belanja']['anggaran']); @endphp
          <div class="row g-3">
            @foreach ($kel['sumber'] as $r)
              <div class="col-sm-6 col-lg-3">
                <div class="small text-muted">{{ $r['uraian'] }}</div>
                <div class="fw-bold" title="{{ $rp($r['anggaran']) }}">{{ WS::rupiahRingkas($r['anggaran']) }}</div>
                <div class="ws-apb-bar mt-1" style="color: var(--ws-green);"><span style="width: {{ round($r['anggaran'] / $totalBelanja * 100) }}%"></span></div>
                <small class="text-muted">{{ $pr(KeuanganApbdes::persen($r['anggaran'], $totalBelanja)) }} dari total belanja</small>
              </div>
            @endforeach
          </div>
        </div>
      @endif

      @if ($kegiatan->isNotEmpty())
        <div class="ws-kartu mb-4">
          <h3><i class="bi bi-list-check"></i> Rincian Kegiatan Belanja</h3>
          <div class="table-responsive">
            <table class="table wd-tabel">
              <thead>
                <tr><th>Kode</th><th>Kegiatan</th><th>Sumber</th><th class="wd-angka">Anggaran</th><th class="wd-angka">Realisasi</th><th>Capaian</th></tr>
              </thead>
              <tbody>
                @foreach ($kegiatan->groupBy('rekening') as $bidang => $isi)
                  <tr class="wd-sub"><td colspan="6">{{ $bidang }}. {{ KeuanganAnggaran::REKENING['belanja'][$bidang] ?? '' }}</td></tr>
                  @foreach ($isi as $r)
                    <tr>
                      <td class="text-nowrap text-muted">{{ $r->kode ?: '-' }}</td>
                      <td>{{ $r->uraian }}</td>
                      <td class="text-nowrap" title="{{ KeuanganAnggaran::SUMBER_DANA[$r->sumber_dana] ?? '' }}">{{ $r->sumber_dana }}</td>
                      <td class="wd-angka">{{ $rp($r->anggaran) }}</td>
                      <td class="wd-angka">{{ $rp($r->realisasi_total) }}</td>
                      <td><div class="wd-persen"><div class="ws-apb-bar"><span style="width: {{ min(100, $r->persen) }}%"></span></div><small>{{ $pr($r->persen) }}</small></div></td>
                    </tr>
                  @endforeach
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
      @endif

      @if ($pembiayaan->isNotEmpty())
        <div class="ws-kartu">
          <h3><i class="bi bi-arrow-left-right"></i> Pembiayaan</h3>
          <div class="table-responsive">
            <table class="table wd-tabel">
              <thead><tr><th>Uraian</th><th>Jenis</th><th class="wd-angka">Anggaran</th><th class="wd-angka">Realisasi</th></tr></thead>
              <tbody>
                @foreach ($pembiayaan as $r)
                  <tr>
                    <td>{{ $r->uraian }}</td>
                    <td class="text-nowrap">{{ KeuanganAnggaran::KELOMPOK[$r->kelompok][0] }}</td>
                    <td class="wd-angka">{{ $rp($r->anggaran) }}</td>
                    <td class="wd-angka">{{ $rp($r->realisasi_total) }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
      @endif
    @endif
  </div>
@endsection

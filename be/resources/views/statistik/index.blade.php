@extends('layouts.app')

@section('title', 'Statistik Indeks Desa — Smart Desa')

@php
  use App\Models\IndeksDesa;
  $f = fn ($n) => IndeksDesa::format($n);
  $dim = IndeksDesa::DIMENSI;
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>Statistik <span>Indeks Desa</span></h1>
            <p>Hasil pengukuran Indeks Desa (ID) {{ $desa->sebutan_desa }} <strong>{{ $desa->nama_desa }}</strong> — Permendesa PDTT No. 9 Tahun 2024, pengganti IDM.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            @if ($riwayat->isNotEmpty())
              <div class="dropdown">
                <button class="btn btn-ghost d-inline-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-label="Pilih tahun">
                  <i class="bi bi-calendar-range"></i> {{ $terpilih->tahun }} <i class="bi bi-chevron-down small"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                  @foreach ($riwayat->sortByDesc('tahun') as $r)
                    <li><a class="dropdown-item @if ($r->is($terpilih)) active @endif" href="{{ route('statistik.index', ['tahun' => $r->tahun]) }}">{{ $r->tahun }}</a></li>
                  @endforeach
                </ul>
              </div>
            @endif
            <a class="btn btn-primary d-inline-flex align-items-center gap-2" href="{{ route('statistik.create') }}"><i class="bi bi-plus-lg"></i> Isi Data Tahun</a>
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}
          </div>
        @endif

        <div class="alert alert-info d-flex align-items-start gap-2 mb-4" role="note">
          <i class="bi bi-info-circle-fill mt-1"></i>
          <span>Data diisi manual sesuai hasil penetapan Indeks Desa dari Kemendesa PDTT. Sinkron otomatis dengan API Kemendesa akan ditambahkan kemudian.</span>
        </div>

        @if (! $terpilih)
          <div class="card">
            <div class="card-body text-center py-5">
              <div class="stat-card__icon tint-green mx-auto mb-3" style="width:64px;height:64px;font-size:1.8rem;"><i class="bi bi-pie-chart-fill"></i></div>
              <h5 class="mb-1">Belum ada data Indeks Desa</h5>
              <p class="text-muted-2 mb-3">Isi skor dan status hasil penetapan Kemendesa untuk mulai menampilkan statistik.</p>
              <a class="btn btn-primary" href="{{ route('statistik.create') }}"><i class="bi bi-plus-lg"></i> Isi Data Tahun</a>
            </div>
          </div>
        @else
          <!-- ===== KARTU RINGKAS ===== -->
          <div class="row g-3 mb-4">
            <div class="col-12 col-sm-6 col-xl-3">
              <div class="stat-card">
                <div class="stat-card__top"><div class="stat-card__icon tint-green"><i class="bi bi-award-fill"></i></div></div>
                <p class="stat-card__label">Skor Indeks Desa {{ $terpilih->tahun }}</p>
                <div class="stat-card__value" id="idSkor">{{ $f($terpilih->skor) }}</div>
                <div><span class="badge-soft {{ $terpilih->badge }}" id="idStatus">{{ $terpilih->status }}</span></div>
              </div>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
              <div class="stat-card">
                <div class="stat-card__top"><div class="stat-card__icon tint-blue"><i class="bi bi-arrow-left-right"></i></div></div>
                <p class="stat-card__label">Perubahan dari {{ $sebelum?->tahun ?? 'tahun sebelumnya' }}</p>
                <div class="stat-card__value" id="idSelisih">{{ $selisih === null ? '–' : ($selisih > 0 ? '+' : '').$f($selisih) }}</div>
                <div>
                  @if ($selisih === null)
                    <span class="stat-card__foot">belum ada data pembanding</span>
                  @else
                    <span class="stat-card__trend {{ $selisih >= 0 ? 'up' : 'down' }}"><i class="bi bi-arrow-{{ $selisih >= 0 ? 'up' : 'down' }}-right"></i> {{ $sebelum->status === $terpilih->status ? 'status tetap' : $sebelum->status.' → '.$terpilih->status }}</span>
                  @endif
                </div>
              </div>
            </div>
            @foreach ([['Dimensi tertinggi', $tertinggi, 'bi-trophy-fill', 'tint-amber'], ['Dimensi terendah', $terendah, 'bi-exclamation-diamond-fill', 'tint-rose']] as [$lbl, $kol, $ikon, $tint])
              <div class="col-12 col-sm-6 col-xl-3">
                <div class="stat-card">
                  <div class="stat-card__top"><div class="stat-card__icon {{ $tint }}"><i class="bi {{ $ikon }}"></i></div></div>
                  <p class="stat-card__label">{{ $lbl }}</p>
                  <div class="stat-card__value">{{ $kol ? $f($terpilih->{$kol}) : '–' }}</div>
                  <div><span class="stat-card__foot">{{ $kol ? $dim[$kol][0] : 'skor dimensi belum diisi' }}</span></div>
                </div>
              </div>
            @endforeach
          </div>

          <!-- ===== CAPAIAN + TREN ===== -->
          <div class="row g-3 mb-4">
            <div class="col-12 col-lg-4">
              <div class="card h-100">
                <div class="card-header">
                  <h2 class="card-title">Capaian Skor {{ $terpilih->tahun }}</h2>
                  <span class="badge-soft {{ $terpilih->badge }}">{{ $terpilih->status }}</span>
                </div>
                <div class="card-body">
                  <div class="donut" style="--p:{{ $terpilih->skor }}; --c1: var(--sd-primary); --c2: var(--sd-surface-2);" role="img"
                       aria-label="Skor Indeks Desa {{ $f($terpilih->skor) }} dari maksimal 100">
                    <div class="donut__center"><strong>{{ $f($terpilih->skor) }}</strong><small>dari 100</small></div>
                  </div>
                  <div class="mt-2">
                    <div class="info-row">
                      <span class="info-row__icon tint-blue"><i class="bi bi-database-fill"></i></span>
                      <div><div class="info-row__label">Sumber Data</div><div class="info-row__value">{{ $terpilih->sumber }}</div></div>
                    </div>
                    <div class="info-row">
                      <span class="info-row__icon tint-purple"><i class="bi bi-clock-history"></i></span>
                      <div><div class="info-row__label">Terakhir diperbarui</div><div class="info-row__value">{{ $terpilih->updated_at?->translatedFormat('j F Y, H:i') ?? '–' }}</div></div>
                    </div>
                    @if ($terpilih->keterangan)
                      <div class="info-row">
                        <span class="info-row__icon tint-amber"><i class="bi bi-chat-left-text-fill"></i></span>
                        <div><div class="info-row__label">Keterangan</div><div class="info-row__value fw-normal" style="font-size:.82rem">{{ $terpilih->keterangan }}</div></div>
                      </div>
                    @endif
                  </div>
                </div>
              </div>
            </div>

            <div class="col-12 col-lg-8">
              <div class="card h-100">
                <div class="card-header">
                  <h2 class="card-title">Tren Skor Indeks Desa per Tahun</h2>
                  <span class="small text-muted-2">klik batang untuk melihat tahun itu</span>
                </div>
                <div class="card-body d-flex flex-column justify-content-end">
                  <div class="bar-chart" id="idTren" style="height:340px" role="img" aria-label="Tren skor Indeks Desa per tahun">
                    @foreach ($riwayat as $r)
                      <a class="bar-chart__col text-decoration-none" style="min-width:0; max-width:120px" href="{{ route('statistik.index', ['tahun' => $r->tahun]) }}" title="{{ $r->tahun }}: {{ $f($r->skor) }} — {{ $r->status }}">
                        <span class="small fw-semibold text-dark">{{ $f($r->skor) }}</span>
                        <div class="bar-chart__bar" style="height:0; {{ $r->is($terpilih) ? '' : 'opacity:.4;' }}" data-height="{{ $r->skor }}"></div>
                        <div class="bar-chart__label @if ($r->is($terpilih)) fw-bold text-dark @endif">{{ $r->tahun }}</div>
                      </a>
                    @endforeach
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- ===== DIMENSI + RIWAYAT ===== -->
          <div class="row g-3 mb-4">
            <div class="col-12 col-xl-8">
              <div class="card h-100">
                <div class="card-header">
                  <h2 class="card-title">Skor per Dimensi {{ $terpilih->tahun }}</h2>
                  <a class="small text-decoration-none" href="{{ route('statistik.edit', $terpilih) }}"><i class="bi bi-pencil"></i> Ubah</a>
                </div>
                <div class="card-body" id="idDimensi">
                  @foreach ($dim as $kol => [$label, $ikon, $tint, $warna, $sub])
                    @php
                      $n = $terpilih->{$kol};
                      $lalu = $sebelum?->{$kol};
                    @endphp
                    <div class="meter">
                      <div class="meter__head">
                        <span><i class="bi {{ $ikon }} me-1" style="color:{{ $warna }}"></i> {{ $label }}</span>
                        <span>
                          {{ $f($n) }}
                          @if ($n !== null && $lalu !== null)
                            <small class="{{ $n >= $lalu ? 'text-success' : 'text-danger' }} ms-1" title="dibanding {{ $sebelum->tahun }}">{{ $n >= $lalu ? '▲' : '▼' }} {{ $f(abs($n - $lalu)) }}</small>
                          @endif
                        </span>
                      </div>
                      <div class="meter__track"><div class="meter__fill" style="width:0; background:{{ $warna }}" data-width="{{ $n ?? 0 }}"></div></div>
                      <div class="text-muted-2" style="font-size:.72rem; margin-top:.25rem;">{{ $sub }}</div>
                    </div>
                  @endforeach
                </div>
              </div>
            </div>

            <div class="col-12 col-xl-4">
              <div class="card h-100">
                <div class="card-header">
                  <h2 class="card-title">Riwayat per Tahun</h2>
                  <span class="small text-muted-2">{{ $riwayat->count() }} tahun</span>
                </div>
                <div class="table-wrap">
                  <table class="table align-middle mb-0">
                    <thead><tr><th scope="col">Tahun</th><th scope="col">Skor &amp; Status</th><th scope="col" class="text-end">Aksi</th></tr></thead>
                    <tbody>
                      @foreach ($riwayat->sortByDesc('tahun') as $r)
                        <tr @if ($r->is($terpilih)) class="table-active" @endif>
                          <td><a class="fw-semibold text-decoration-none" href="{{ route('statistik.index', ['tahun' => $r->tahun]) }}">{{ $r->tahun }}</a></td>
                          <td><span class="mono fw-semibold">{{ $f($r->skor) }}</span><br /><span class="badge-soft {{ $r->badge }} mt-1">{{ $r->status }}</span></td>
                          <td class="text-end"><div class="row-actions justify-content-end">
                            <a href="{{ route('statistik.edit', $r) }}" class="btn btn-ghost" title="Ubah" aria-label="Ubah Indeks Desa {{ $r->tahun }}"><i class="bi bi-pencil text-warning"></i></a>
                            <button type="button" class="btn btn-ghost" data-bs-toggle="modal" data-bs-target="#deleteModal" data-action="{{ route('statistik.destroy', $r) }}" data-tahun="{{ $r->tahun }}" title="Hapus" aria-label="Hapus Indeks Desa {{ $r->tahun }}"><i class="bi bi-trash text-danger"></i></button>
                          </div></td>
                        </tr>
                      @endforeach
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        @endif

        <!-- ===== INFO ===== -->
        <div class="row g-3">
          <div class="col-12 col-xl-8">
            <div class="card mb-3">
              <div class="card-header"><h2 class="card-title">Tentang Indeks Desa (ID)</h2></div>
              <div class="card-body">
                <p class="text-muted-2 mb-3">Indeks Desa mengukur tingkat kemajuan dan kemandirian desa (Permendesa PDTT No. 9 Tahun 2024), menggantikan Indeks Desa Membangun (IDM). Pengukurannya mencakup enam dimensi berikut dengan skala skor 0–100.</p>
                <div class="row g-3">
                  @foreach ($dim as [$label, $ikon, $tint, $warna, $sub])
                    <div class="col-md-6 col-lg-4">
                      <div class="info-row align-items-start border-0 py-1">
                        <span class="info-row__icon {{ $tint }}"><i class="bi {{ $ikon }}"></i></span>
                        <div><div class="info-row__label">{{ $label }}</div><div class="info-row__value fw-normal" style="font-size:.8rem;">{{ $sub }}</div></div>
                      </div>
                    </div>
                  @endforeach
                </div>
              </div>
            </div>
            <div class="card">
              <div class="card-header"><h2 class="card-title">Status Kemajuan &amp; Kemandirian Desa</h2></div>
              <div class="card-body">
                <p class="text-muted-2 small mb-2">Status ditetapkan Kemendesa PDTT dari hasil pengukuran tahunan (dari terendah ke tertinggi):</p>
                <div class="d-flex flex-wrap gap-2">
                  @foreach (IndeksDesa::STATUS as $s => $badge)
                    <span class="badge-soft {{ $badge }}">{{ $s }}</span>
                  @endforeach
                </div>
              </div>
            </div>
          </div>

          <div class="col-12 col-xl-4">
            <div class="card">
              <div class="card-header">
                <h2 class="card-title">Informasi {{ $desa->sebutan_desa }}</h2>
                <a href="{{ route('identitas-desa.edit') }}" class="small text-decoration-none">Ubah</a>
              </div>
              <div class="card-body py-1">
                @foreach ([
                    ['bi-geo-alt-fill', 'tint-green', 'Nama '.$desa->sebutan_desa, $desa->nama_desa, false],
                    ['bi-signpost-split-fill', 'tint-blue', 'Kecamatan', $desa->nama_kecamatan, false],
                    ['bi-signpost-2-fill', 'tint-purple', 'Kabupaten / Provinsi', collect([$desa->nama_kabupaten, $desa->nama_provinsi])->filter()->join(', '), false],
                    ['bi-upc-scan', 'tint-amber', 'Kode '.$desa->sebutan_desa, $desa->kode_desa, true],
                ] as [$ikon, $tint, $lbl, $nilai, $mono])
                  <div class="info-row">
                    <span class="info-row__icon {{ $tint }}"><i class="bi {{ $ikon }}"></i></span>
                    <div><div class="info-row__label">{{ $lbl }}</div><div class="info-row__value {{ $mono ? 'mono' : '' }}">{{ $nilai ?: '–' }}</div></div>
                  </div>
                @endforeach
              </div>
            </div>
          </div>
        </div>
@endsection

@push('modals')
  <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
      <div class="modal-body text-center p-4">
        <div class="stat-card__icon tint-rose mx-auto mb-3" style="width:60px;height:60px;font-size:1.8rem;"><i class="bi bi-exclamation-triangle"></i></div>
        <h5 class="mb-1" id="deleteLabel">Hapus data Indeks Desa ini?</h5>
        <p class="text-muted-2 mb-4">Skor, status, dan skor dimensi tahun ini akan dihapus permanen.</p>
        <form method="post" action="#" id="deleteForm" class="d-flex gap-2 justify-content-center">@csrf @method('DELETE')<button type="button" class="btn btn-ghost px-4" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-danger px-4"><i class="bi bi-trash"></i> Hapus</button></form>
      </div>
    </div></div>
  </div>
@endpush

@push('scripts')
  <script src="{{ asset('assets/js/statistik-id.js') }}"></script>
@endpush

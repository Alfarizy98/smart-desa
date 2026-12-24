@extends('layouts.app')

@section('title', 'Beranda — Smart Desa')

@php
  use App\Http\Controllers\DashboardController;
  use App\Models\PermohonanSurat;

  $angka = fn ($n) => number_format($n, 0, ',', '.');
  $persen = fn ($n) => str_replace('.', ',', (string) $n).'%';
  $badgeStatus = ['hidup' => 'is-active', 'mati' => 'is-dead', 'pindah' => 'is-moved', 'hilang' => 'is-inactive'];
  $maxPendidikan = max(1, max($pendidikan ?: [0]));
  $kartu = [
      ['Total Penduduk', 'tint-green', 'bi-people-fill', $stat['penduduk'], $stat['penduduk_baru'], 'penduduk baru bulan ini', route('penduduk.index'), route('penduduk.ekspor.excel')],
      ['Total Keluarga', 'tint-blue', 'bi-house-heart-fill', $stat['keluarga'], $stat['keluarga_baru'], 'KK baru bulan ini', route('kartu-keluarga.index'), null],
      ['Penduduk Laki-laki', 'tint-cyan', 'bi-gender-male', $stat['laki'], null, $persen($stat['pct_laki']).' dari total', route('penduduk.index', ['jenis_kelamin' => 'L']), null],
      ['Penduduk Perempuan', 'tint-rose', 'bi-gender-female', $stat['perempuan'], null, $persen($stat['pct_perempuan']).' dari total', route('penduduk.index', ['jenis_kelamin' => 'P']), null],
  ];
@endphp

@section('content')
        <!-- Sambutan -->
        <div class="page-head">
          <div>
            <h1>Selamat <span>datang</span> 👋</h1>
            <p>Berikut ringkasan data <strong>{{ $desa->sebutan_desa }} {{ $desa->nama_desa }}</strong> hari ini.</p>
          </div>
          <div class="d-flex gap-2">
            <a class="btn btn-ghost d-none d-sm-inline-flex align-items-center gap-2" href="{{ route('penduduk.ekspor.excel') }}">
              <i class="bi bi-download"></i> Ekspor
            </a>
            <a class="btn btn-primary d-inline-flex align-items-center gap-2" href="{{ route('penduduk.create') }}">
              <i class="bi bi-plus-lg"></i> Tambah Penduduk
            </a>
          </div>
        </div>

        @if ($mintaOtp?->isNotEmpty())
          <!-- ===== KODE OTP LAYANAN MANDIRI ===== -->
          <section class="card mb-4" aria-labelledby="otpJudul">
            <div class="card-header d-flex align-items-center justify-content-between gap-2">
              <h2 class="card-title" id="otpJudul">Permintaan kode OTP Layanan Mandiri</h2>
              <a class="small text-decoration-none" href="{{ route('warga-akun.index') }}">Semua akun warga</a>
            </div>
            <div class="card-body">
              <p class="text-muted-2 small mb-2">Pastikan yang meminta benar orangnya (cocokkan KTP atau telepon dulu) sebelum memberikan kode.</p>
              @foreach ($mintaOtp as $a)
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 py-2 @unless ($loop->last) border-bottom @endunless">
                  @include('warga-akun._identitas', ['a' => $a])
                  @include('warga-akun._kode', ['a' => $a])
                </div>
              @endforeach
            </div>
          </section>
        @endif

        <!-- ===== KARTU STATISTIK ===== -->
        <div class="row g-3 mb-4">
          @foreach ($kartu as [$label, $tint, $ikon, $nilai, $baru, $kaki, $detail, $ekspor])
            <div class="col-12 col-sm-6 col-xl-3">
              <div class="stat-card">
                <div class="stat-card__top">
                  <div class="stat-card__icon {{ $tint }}"><i class="bi {{ $ikon }}"></i></div>
                  <div class="dropdown">
                    <button class="btn btn-icon btn-ghost border-0" type="button" data-bs-toggle="dropdown" aria-label="Opsi {{ $label }}">
                      <i class="bi bi-three-dots"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                      <li><a class="dropdown-item" href="{{ $detail }}"><i class="bi bi-eye"></i> Lihat detail</a></li>
                      @if ($ekspor)
                        <li><a class="dropdown-item" href="{{ $ekspor }}"><i class="bi bi-download"></i> Ekspor</a></li>
                      @endif
                    </ul>
                  </div>
                </div>
                <p class="stat-card__label">{{ $label }}</p>
                <div class="stat-card__value" data-count="{{ $nilai }}">{{ $angka($nilai) }}</div>
                <div>
                  @if ($baru !== null)
                    <span class="stat-card__trend {{ $baru > 0 ? 'up' : '' }}">@if ($baru > 0)<i class="bi bi-arrow-up-right"></i> @endif+{{ $angka($baru) }}</span>
                  @endif
                  <span class="stat-card__foot">{{ $kaki }}</span>
                </div>
              </div>
            </div>
          @endforeach
        </div>

        <!-- ===== GRAFIK ===== -->
        <div class="row g-3 mb-4">
          <!-- Jenis kelamin (donat) -->
          <div class="col-12 col-lg-4">
            <div class="card h-100">
              <div class="card-header">
                <h2 class="card-title">Penduduk per Jenis Kelamin</h2>
                <span class="badge-soft is-active">Langsung</span>
              </div>
              <div class="card-body">
                <div class="donut" style="--p:{{ $stat['pct_laki'] }}; --c1: var(--sd-accent-cyan); --c2: var(--sd-accent-rose);" role="img"
                     aria-label="Rasio jenis kelamin: {{ $persen($stat['pct_laki']) }} laki-laki, {{ $persen($stat['pct_perempuan']) }} perempuan">
                  <div class="donut__center">
                    <strong>{{ $angka($stat['penduduk']) }}</strong>
                    <small>Total</small>
                  </div>
                </div>
                <div class="legend">
                  <span class="legend__item"><span class="legend__dot" style="background: var(--sd-accent-cyan)"></span> Laki-laki · {{ $persen($stat['pct_laki']) }}</span>
                  <span class="legend__item"><span class="legend__dot" style="background: var(--sd-accent-rose)"></span> Perempuan · {{ $persen($stat['pct_perempuan']) }}</span>
                </div>
              </div>
            </div>
          </div>

          <!-- Pendidikan (batang) -->
          <div class="col-12 col-lg-4">
            <div class="card h-100">
              <div class="card-header">
                <h2 class="card-title">Penduduk per Pendidikan</h2>
                <span class="small text-muted-2">dalam KK</span>
              </div>
              <div class="card-body">
                <div class="bar-chart" id="educationChart" style="gap:.6rem" role="img" aria-label="Penduduk berdasarkan tingkat pendidikan">
                  @foreach ($pendidikan as $jenjang => $n)
                    <div class="bar-chart__col" style="min-width:0">
                      <div class="bar-chart__bar" style="height:0" data-height="{{ round($n / $maxPendidikan * 100) }}" title="{{ $jenjang === 'Belum' ? 'Tidak/Belum Sekolah' : $jenjang }}: {{ $angka($n) }} orang"></div>
                      <div class="bar-chart__label">{{ $jenjang }}</div>
                    </div>
                  @endforeach
                </div>
              </div>
            </div>
          </div>

          <!-- Pekerjaan (meter) -->
          <div class="col-12 col-lg-4">
            <div class="card h-100">
              <div class="card-header">
                <h2 class="card-title">Penduduk per Pekerjaan</h2>
                <a href="{{ route('penduduk.index') }}" class="small text-decoration-none">Lihat semua</a>
              </div>
              <div class="card-body" id="occupationChart">
                @forelse ($pekerjaan as $p)
                  <div class="meter">
                    <div class="meter__head"><span>{{ $p['label'] }}</span><span title="{{ $angka($p['jumlah']) }} orang">{{ $p['pct'] }}%</span></div>
                    <div class="meter__track"><div class="meter__fill" style="width:0; background:{{ $p['warna'] }}" data-width="{{ $p['pct'] }}"></div></div>
                  </div>
                @empty
                  <p class="text-muted-2 small mb-0">Belum ada data pekerjaan.</p>
                @endforelse
              </div>
            </div>
          </div>
        </div>

        <!-- ===== SURAT TERCETAK (sumber: Arsip Layanan) ===== -->
        @php
          $bulanPendek = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
          $maxBulan = max(1, max($surat['per_bulan']));
          $maxJenis = max(1, (int) $surat['per_jenis']->max());
          $arsip = fn (array $q = []) => route('surat.index', $q);
        @endphp
        <div class="row g-3 mb-4" id="suratTercetak">
          <div class="col-12 col-xl-8">
            <div class="card h-100">
              <div class="card-header">
                <h2 class="card-title">Surat Tercetak</h2>
                <div class="d-flex align-items-center gap-2">
                  <div class="dropdown">
                    <button class="btn btn-ghost btn-sm" type="button" data-bs-toggle="dropdown" aria-label="Pilih tahun">{{ $surat['tahun'] }} <i class="bi bi-chevron-down"></i></button>
                    <ul class="dropdown-menu dropdown-menu-end">
                      @foreach ($surat['daftar_tahun'] as $th)
                        <li><a class="dropdown-item @if ($th === $surat['tahun']) active @endif" href="{{ route('beranda', ['tahun_surat' => $th]) }}#suratTercetak">{{ $th }}</a></li>
                      @endforeach
                    </ul>
                  </div>
                  <a class="btn btn-soft btn-sm d-inline-flex align-items-center gap-1" href="{{ $arsip() }}"><i class="bi bi-archive"></i> Lihat arsip</a>
                </div>
              </div>
              <div class="card-body">
                <div class="row g-2 mb-3">
                  @foreach ([
                      ['Tahun '.$surat['tahun'], $surat['total_tahun'], 'tint-green', 'bi-printer-fill', $arsip(['tahun' => $surat['tahun']])],
                      ['Bulan ini', $surat['bulan_ini'], 'tint-blue', 'bi-calendar-check', $arsip(['tahun' => now()->year, 'bulan' => now()->month])],
                      ['Total arsip', $surat['total'], 'tint-amber', 'bi-archive-fill', $arsip()],
                  ] as [$lbl, $n, $tint, $ikon, $url])
                    <div class="col-12 col-sm-4">
                      <a class="stat-chip text-decoration-none h-100" href="{{ $url }}" title="Lihat di Arsip Layanan">
                        <span class="stat-chip__icon {{ $tint }}"><i class="bi {{ $ikon }}"></i></span>
                        <div>
                          <div class="stat-chip__value">{{ $angka($n) }}</div>
                          <div class="stat-chip__label">{{ $lbl }}</div>
                        </div>
                      </a>
                    </div>
                  @endforeach
                </div>
                <div class="bar-chart" id="suratChart" style="height:180px; gap:.45rem" role="img" aria-label="Jumlah surat tercetak per bulan tahun {{ $surat['tahun'] }}">
                  @foreach ($surat['per_bulan'] as $bln => $n)
                    <a class="bar-chart__col text-decoration-none" style="min-width:0" href="{{ $arsip(['tahun' => $surat['tahun'], 'bulan' => $bln]) }}"
                       title="{{ \App\Models\Surat::BULAN[$bln] }} {{ $surat['tahun'] }}: {{ $angka($n) }} surat — lihat di arsip">
                      <span class="small fw-semibold {{ $n ? 'text-dark' : 'text-soft' }}">{{ $n }}</span>
                      <div class="bar-chart__bar" style="height:0; {{ $n ? '' : 'opacity:.25;' }}" data-height="{{ round($n / $maxBulan * 100) }}"></div>
                      <div class="bar-chart__label @if ($surat['tahun'] === now()->year && $bln === now()->month) fw-bold text-dark @endif">{{ $bulanPendek[$bln] }}</div>
                    </a>
                  @endforeach
                </div>
              </div>
            </div>
          </div>

          <div class="col-12 col-xl-4">
            <div class="card h-100">
              <div class="card-header">
                <h2 class="card-title">Jenis Surat Terbanyak</h2>
                <span class="small text-muted-2">{{ $surat['tahun'] }}</span>
              </div>
              <div class="card-body" id="suratJenis">
                @forelse ($surat['per_jenis'] as $jenis => $n)
                  <a class="meter d-block text-decoration-none text-reset" href="{{ $arsip(['tahun' => $surat['tahun'], 'jenis_surat' => $jenis]) }}" title="Lihat {{ $jenis }} di arsip">
                    <div class="meter__head"><span class="text-truncate me-2">{{ $jenis }}</span><span>{{ $angka($n) }}</span></div>
                    <div class="meter__track"><div class="meter__fill" style="width:0; background:{{ ['var(--sd-primary)', 'var(--sd-accent-blue)', 'var(--sd-accent-amber)', 'var(--sd-accent-purple)', 'var(--sd-accent-cyan)'][$loop->index % 5] }}" data-width="{{ round($n / $maxJenis * 100) }}"></div></div>
                  </a>
                @empty
                  <p class="text-muted-2 small mb-0">Belum ada surat tercetak pada {{ $surat['tahun'] }}.</p>
                @endforelse
                <a class="btn btn-ghost btn-sm w-100 mt-2" href="{{ route('cetak-surat.index') }}"><i class="bi bi-plus-lg"></i> Cetak surat baru</a>
              </div>
            </div>
          </div>
        </div>

        <!-- ===== GRID UTAMA ===== -->
        <div class="row g-3">

          <!-- Kolom kiri -->
          <div class="col-12 col-xl-8">

            @if ($terbaru)
            <!-- Penduduk terbaru -->
            <div class="card mb-3">
              <div class="card-header">
                <h2 class="card-title">Penduduk Terbaru</h2>
                <a class="btn btn-soft btn-sm" href="{{ route('penduduk.index') }}">Lihat semua</a>
              </div>
              <div class="table-wrap">
                <table class="table align-middle">
                  <thead>
                    <tr>
                      <th scope="col">Penduduk</th>
                      <th scope="col">NIK</th>
                      <th scope="col">Kartu Keluarga</th>
                      <th scope="col">Dusun</th>
                      <th scope="col">Status</th>
                      <th scope="col" class="text-end">Aksi</th>
                    </tr>
                  </thead>
                  <tbody id="citizensTable">
                    @forelse ($terbaru as $p)
                      <tr>
                        <td>
                          <div class="person">
                            @if ($p->foto)
                              <img class="person__avatar" src="{{ asset('storage/'.$p->foto) }}" alt="Foto {{ $p->nama }}" />
                            @else
                              <img class="person__avatar" src="data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='80' height='80'><defs><linearGradient id='g' x1='0' y1='0' x2='1' y2='1'><stop offset='0' stop-color='%23198754'/><stop offset='1' stop-color='%2334b877'/></linearGradient></defs><rect width='80' height='80' rx='18' fill='url(%23g)'/><text x='50%' y='54%' font-family='Arial' font-size='30' fill='white' text-anchor='middle' dominant-baseline='middle'>{{ $p->inisial }}</text></svg>" alt="Foto {{ $p->nama }}" />
                            @endif
                            <div>
                              <div class="person__name">{{ $p->nama }}</div>
                              <div class="person__sub">{{ $p->jenis_kelamin_label }}@if ($p->umur !== null) · {{ $p->umur }} thn @endif</div>
                            </div>
                          </div>
                        </td>
                        <td class="mono">{{ $p->nik_tersamar ?? '-' }}</td>
                        <td class="mono">{{ \App\Models\Penduduk::samarkanNik($p->no_kk) ?? '-' }}</td>
                        <td>{{ $p->dusun ?? '-' }}</td>
                        <td><span class="badge-soft {{ $badgeStatus[$p->status_dasar] ?? 'is-inactive' }}">{{ ucfirst($p->status_dasar) }}</span></td>
                        <td class="text-end">
                          <div class="dropdown">
                            <button class="btn btn-icon btn-ghost border-0" type="button" data-bs-toggle="dropdown" aria-label="Aksi untuk {{ $p->nama }}">
                              <i class="bi bi-three-dots-vertical"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                              <li><a class="dropdown-item" href="{{ route('penduduk.show', $p) }}"><i class="bi bi-eye"></i> Lihat</a></li>
                              <li><a class="dropdown-item" href="{{ route('penduduk.edit', $p) }}"><i class="bi bi-pencil"></i> Ubah</a></li>
                            </ul>
                          </div>
                        </td>
                      </tr>
                    @empty
                      <tr><td colspan="6" class="text-center text-muted-2 py-4">Belum ada data penduduk.</td></tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>

            @endif

            <!-- Aksi cepat -->
            <div class="card mb-3">
              <div class="card-header">
                <h2 class="card-title">Aksi Cepat</h2>
              </div>
              <div class="card-body">
                <div class="quick-grid">
                  <a class="quick-action text-decoration-none" href="{{ route('penduduk.create') }}">
                    <span class="quick-action__icon tint-green"><i class="bi bi-person-plus-fill"></i></span>
                    <span><strong class="d-block">Tambah Penduduk</strong><small>Daftarkan warga baru</small></span>
                  </a>
                  <a class="quick-action text-decoration-none" href="{{ route('kartu-keluarga.create') }}">
                    <span class="quick-action__icon tint-blue"><i class="bi bi-card-checklist"></i></span>
                    <span><strong class="d-block">Buat Kartu Keluarga</strong><small>Registrasi keluarga baru</small></span>
                  </a>
                  <a class="quick-action text-decoration-none" href="{{ route('cetak-surat.index') }}">
                    <span class="quick-action__icon tint-amber"><i class="bi bi-envelope-paper-fill"></i></span>
                    <span><strong class="d-block">Buat Surat</strong><small>Surat keterangan resmi</small></span>
                  </a>
                  <a class="quick-action text-decoration-none" href="{{ route('penduduk.ekspor.excel') }}">
                    <span class="quick-action__icon tint-purple"><i class="bi bi-file-earmark-bar-graph-fill"></i></span>
                    <span><strong class="d-block">Laporan Penduduk</strong><small>Unduh data penduduk (Excel)</small></span>
                  </a>
                </div>
              </div>
            </div>

            @if ($aktivitas)
            <!-- Aktivitas terbaru -->
            <div class="card">
              <div class="card-header">
                <h2 class="card-title">Aktivitas Terbaru</h2>
              </div>
              <div class="card-body">
                @if ($aktivitas->isEmpty())
                  <p class="text-muted-2 small mb-0">Belum ada aktivitas.</p>
                @else
                  <ul class="timeline" id="activityTimeline">
                    @foreach ($aktivitas as $a)
                      <li class="timeline__item">
                        <span class="timeline__dot" style="background:{{ $a['warna'] }}"><i class="bi {{ $a['ikon'] }}"></i></span>
                        <p class="timeline__title">{{ $a['judul'] }}</p>
                        <p class="timeline__desc">{{ $a['isi'] }}</p>
                        <p class="timeline__meta">{{ DashboardController::waktu($a['waktu']) }}</p>
                      </li>
                    @endforeach
                  </ul>
                @endif
              </div>
            </div>
            @endif
          </div>

          <!-- Panel kanan -->
          <div class="col-12 col-xl-4">

            @if ($permohonan)
            <!-- Permohonan surat yang perlu ditindaklanjuti -->
            <div class="card mb-3">
              <div class="card-header">
                <h2 class="card-title">Permohonan Surat</h2>
                <span class="badge-soft {{ $jumlahPermohonan ? 'is-pending' : 'is-active' }}">{{ $jumlahPermohonan }} perlu tindakan</span>
              </div>
              <div class="card-body py-1" id="taskList">
                @forelse ($permohonan as $pm)
                  @php [$kelas, $ikon] = PermohonanSurat::TAMPILAN[$pm->status] ?? ['is-inactive', 'bi-circle']; @endphp
                  <a class="task text-decoration-none" href="{{ route('permohonan-surat.index', ['q' => $pm->no_antrean ?: $pm->nama_pemohon]) }}">
                    <span class="badge-soft {{ $kelas }} flex-shrink-0" style="padding:.25rem .4rem" title="{{ $pm->status }}"><i class="bi {{ $ikon }}"></i></span>
                    <span class="flex-grow-1">
                      <span class="task__title d-block">{{ $pm->nama_surat }} — {{ $pm->nama_pemohon }}</span>
                      <span class="d-block task__meta">{{ $pm->status }} · dikirim {{ DashboardController::waktu($pm->tanggal_kirim) }}</span>
                    </span>
                  </a>
                @empty
                  <p class="text-muted-2 small my-3">Tidak ada permohonan yang menunggu. 🎉</p>
                @endforelse
                @if ($jumlahPermohonan > $permohonan->count())
                  <a class="d-block small text-decoration-none py-2" href="{{ route('permohonan-surat.index') }}">Lihat {{ $jumlahPermohonan - $permohonan->count() }} lainnya</a>
                @endif
              </div>
            </div>

            @endif

            <!-- Informasi desa -->
            <div class="card">
              <div class="card-header">
                <h2 class="card-title">Informasi {{ $desa->sebutan_desa }}</h2>
                <a href="{{ route('identitas-desa.edit') }}" class="small text-decoration-none">Ubah</a>
              </div>
              <div class="card-body py-1">
                <div class="info-row">
                  <span class="info-row__icon tint-green"><i class="bi bi-geo-alt-fill"></i></span>
                  <div>
                    <div class="info-row__label">{{ $desa->sebutan_desa }} / Kabupaten</div>
                    <div class="info-row__value">{{ $desa->nama_desa }}{{ $desa->nama_kabupaten ? ', '.$desa->nama_kabupaten : '' }}</div>
                  </div>
                </div>
                <div class="info-row">
                  <span class="info-row__icon tint-blue"><i class="bi bi-signpost-split-fill"></i></span>
                  <div>
                    <div class="info-row__label">Jumlah Dusun</div>
                    <div class="info-row__value"><a class="text-reset text-decoration-none" href="{{ route('wilayah.index') }}">{{ $wilayah['dusun'] }} Dusun · {{ $wilayah['rt'] }} RT</a></div>
                  </div>
                </div>
                <div class="info-row">
                  <span class="info-row__icon tint-amber"><i class="bi bi-rulers"></i></span>
                  <div>
                    <div class="info-row__label">Luas Wilayah</div>
                    <div class="info-row__value">{{ $desa->luas_wilayah !== null ? str_replace('.', ',', rtrim(rtrim(number_format((float) $desa->luas_wilayah, 2, '.', ''), '0'), '.')).' km²' : '-' }}</div>
                  </div>
                </div>
                <div class="info-row">
                  <span class="info-row__icon tint-purple"><i class="bi bi-person-vcard-fill"></i></span>
                  <div>
                    <div class="info-row__label">Kepala {{ $desa->sebutan_desa }}</div>
                    <div class="info-row__value">{{ $kades ?? $desa->nama_kepala_desa ?? '-' }}</div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
@endsection

@push('scripts')
  <script src="{{ asset('assets/js/dashboard.js') }}"></script>
@endpush

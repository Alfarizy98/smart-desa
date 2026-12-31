@extends('layouts.app')

@section('title', 'Cuaca & Peringatan Dini BMKG · ' . (\App\Models\PengaturanSistem::ambil()->nama_aplikasi ?: 'Smart Desa'))

@use('App\Models\PeringatanWarga', 'PW')

@php
  $lokal = fn ($t) => $t ? \Illuminate\Support\Carbon::parse($t)->timezone(config('app.timezone')) : null;
  $isian = 'Y-m-d\TH:i';
  // Kejadian + isian awal formulir "Kirim ke Warga"
  $data = $kejadian->map(function ($k) use ($lokal, $isian) {
      $akhir = $lokal($k['berakhir']);

      return $k + ['form' => [
          'kunci_sumber' => $k['kunci'], 'jenis' => $k['jenis'], 'tingkat' => $k['tingkat'],
          'judul' => \Illuminate\Support\Str::limit($k['judul'], 147), 'pesan' => $k['isi'],
          'anjuran' => PW::JENIS[$k['jenis']]['anjuran'],
          'mulai_pada' => $lokal($k['mulai'])?->format($isian) ?? '',
          'berakhir_pada' => ($akhir && $akhir->isFuture() ? $akhir : now()->addDay())->format($isian),
      ]];
  })->values();
  $aktif = $kejadian->whereIn('jenis', ['cuaca', 'tsunami', 'gelombang']);
  $gempa = $kejadian->whereIn('jenis', ['gempa', 'tsunami']);
  $hariIni = collect($prakiraan['hari'] ?? [])->flatten(1)->first();
  $otomatis = ['cuaca', 'tsunami', 'gelombang'];
@endphp

@push('styles')
  <link href="{{ asset('assets/css/bmkg.css') }}?v={{ filemtime(public_path('assets/css/bmkg.css')) }}" rel="stylesheet" />
@endpush

@section('content')
        <div class="page-head">
          <div>
            <h1>Cuaca & <span>Peringatan Dini</span></h1>
            <p>Desa {{ $lokasi['desa'] ?: '-' }}, Kec. {{ $lokasi['kecamatan'] ?: '-' }}, {{ $lokasi['provinsi'] ?: '-' }} · Sumber data: <a href="https://www.bmkg.go.id" target="_blank" rel="noopener">BMKG</a></p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <form method="post" action="{{ route('bmkg.segarkan') }}">@csrf
              <button type="submit" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-clockwise"></i> Ambil Ulang</button>
            </form>
            @can('bmkg.ubah')
              <button type="button" class="btn btn-ghost d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#aturModal"><i class="bi bi-gear"></i> Pengaturan</button>
            @endcan
            @can('bmkg.tambah')
              <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-2" data-kirim-jenis="lainnya"><i class="bi bi-plus-lg"></i> Buat Peringatan</button>
            @endcan
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert"><i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}</div>
        @endif
        @if ($errors->any())
          <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
        @endif
        @foreach ($lokasi['catatan'] as $c)
          <div class="alert alert-warning d-flex gap-2" role="alert"><i class="bi bi-exclamation-triangle-fill"></i> <span>{{ $c }}</span></div>
        @endforeach
        @if ($gagal)
          <div class="alert alert-warning" role="alert"><i class="bi bi-wifi-off me-1"></i> BMKG sedang tidak bisa dihubungi untuk sebagian data. Yang tampil adalah data terakhir yang berhasil diambil; periksa juga situs BMKG.</div>
        @endif

        <div class="row g-3 mb-3">
          <div class="col-xl-8">
            <div class="card h-100">
              <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <h2 class="card-title mb-0"><i class="bi bi-map text-success me-1"></i> Peta Peringatan</h2>
                <div class="bm-lapis" role="group" aria-label="Lapisan peta">
                  @foreach (['cuaca' => 'Cuaca', 'gelombang' => 'Gelombang', 'gempa' => 'Gempa', 'tsunami' => 'Tsunami'] as $j => $l)
                    <button type="button" class="bm-lapis__tombol is-aktif" aria-pressed="true" data-lapis="{{ $j }}"><i class="bi {{ PW::JENIS[$j]['ikon'] }}" aria-hidden="true"></i> {{ $l }}</button>
                  @endforeach
                </div>
              </div>
              <div class="card-body">
                <div class="bm-peta" id="bmPeta" role="region" aria-label="Peta peringatan BMKG"><span class="bm-peta__muat">Memuat peta…</span></div>
                <p class="bm-legenda">
                  <span><i class="bm-titik bm-titik--desa"></i> Kantor/titik desa</span>
                  @foreach (PW::TINGKAT as $k => $l)<span><i class="bm-titik bm-tk--{{ $k }}"></i> {{ $l }}</span>@endforeach
                </p>
              </div>
            </div>
          </div>
          <div class="col-xl-4">
            <div class="card mb-3">
              <div class="card-body">
                @if ($hariIni)
                  <div class="bm-kini">
                    <i class="bi {{ \App\Services\BmkgService::ikonCuaca($hariIni['kode']) }}" aria-hidden="true"></i>
                    <div><strong>{{ $hariIni['suhu'] }}°C</strong><span>{{ $hariIni['cuaca'] }}</span>
                      <small>Prakiraan pukul {{ substr($hariIni['waktu'], 11, 5) }} · kelembapan {{ $hariIni['lembap'] }}% · angin {{ $hariIni['angin'] }} km/j</small></div>
                  </div>
                @else
                  <p class="bm-kosong">Prakiraan belum tersedia.</p>
                @endif
              </div>
            </div>
            <div class="card">
              <div class="card-header"><h2 class="card-title mb-0"><i class="bi bi-shield-exclamation text-success me-1"></i> Status Peringatan Dini</h2></div>
              <div class="card-body">
                <ul class="bm-status">
                  @foreach (PW::JENIS as $j => $info)
                    @continue($j === 'lainnya' || $j === 'gempa')
                    @php $n = $aktif->where('jenis', $j)->count(); $perluAtur = $j === 'gelombang' && ! $atur->perairan; @endphp
                    <li>
                      <i class="bi {{ $info['ikon'] }}" aria-hidden="true"></i>
                      <span class="bm-status__nama">{{ $info['label'] }}
                        @if (! in_array($j, $otomatis, true))<small>Pantau di BMKG, kirim manual</small>
                        @elseif ($perluAtur)<small>Pilih perairan di Pengaturan</small>
                        @elseif ($n)<small class="text-danger fw-semibold">{{ $n }} peringatan aktif</small>
                        @else<small>Tidak ada peringatan</small>@endif
                      </span>
                      <a class="btn btn-ghost btn-sm" href="{{ $info['tautan'] }}" target="_blank" rel="noopener" title="Buka di situs BMKG" aria-label="Buka {{ $info['label'] }} di situs BMKG"><i class="bi bi-box-arrow-up-right"></i></a>
                      @can('bmkg.tambah')
                        <button type="button" class="btn btn-ghost btn-sm" data-kirim-jenis="{{ $j }}" title="Buat peringatan untuk warga" aria-label="Buat peringatan {{ $info['label'] }}"><i class="bi bi-send text-success"></i></button>
                      @endcan
                    </li>
                  @endforeach
                </ul>
              </div>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="card-header">
            <ul class="nav nav-pills gap-1" role="tablist">
              @foreach ([['peringatan', 'Peringatan Aktif', $aktif->count()], ['gempa', 'Gempa Bumi', $gempa->count()], ['prakiraan', 'Prakiraan 3 Hari', null], ['siaran', 'Dikirim ke Warga', $jumlahBerlaku]] as [$id, $label, $n])
                <li class="nav-item" role="presentation">
                  <button class="nav-link {{ $loop->first ? 'active' : '' }}" id="tab-{{ $id }}" type="button" role="tab" data-bs-toggle="pill" data-bs-target="#isi-{{ $id }}" aria-controls="isi-{{ $id }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $label }}@if ($n !== null) <span class="badge text-bg-light">{{ $n }}</span>@endif</button>
                </li>
              @endforeach
            </ul>
          </div>
          <div class="card-body tab-content">
            <div class="tab-pane fade show active" id="isi-peringatan" role="tabpanel" aria-labelledby="tab-peringatan">
              @forelse ($aktif as $k)
                @include('bmkg._kejadian', ['k' => $k])
              @empty
                <p class="bm-kosong"><i class="bi bi-check-circle text-success"></i> Tidak ada peringatan cuaca, tsunami, atau gelombang untuk wilayah desa saat ini.</p>
              @endforelse
              @if ($provinsiLain->isNotEmpty())
                <details class="mt-3">
                  <summary>Peringatan cuaca di provinsi lain ({{ $provinsiLain->count() }})</summary>
                  <ul class="small mt-2 mb-0">
                    @foreach ($provinsiLain as $i)
                      <li>@if (str_starts_with($i['tautan'], 'https://www.bmkg.go.id/'))<a href="{{ $i['tautan'] }}" target="_blank" rel="noopener">{{ $i['judul'] }}</a>@else{{ $i['judul'] }}@endif</li>
                    @endforeach
                  </ul>
                </details>
              @endif
            </div>

            <div class="tab-pane fade" id="isi-gempa" role="tabpanel" aria-labelledby="tab-gempa">
              <p class="small text-muted-2">Gempa terbaru, dirasakan, dan M 5,0+ se-Indonesia. Ditandai "dekat desa" bila jaraknya maksimal {{ $atur->radius_gempa }} km.</p>
              @forelse ($gempa as $k)
                @include('bmkg._kejadian', ['k' => $k])
              @empty
                <p class="bm-kosong">Data gempa belum tersedia.</p>
              @endforelse
            </div>

            <div class="tab-pane fade" id="isi-prakiraan" role="tabpanel" aria-labelledby="tab-prakiraan">
              @include('bmkg._prakiraan')
            </div>

            <div class="tab-pane fade" id="isi-siaran" role="tabpanel" aria-labelledby="tab-siaran">
              <div class="table-responsive">
                <table class="table align-middle">
                  <thead><tr><th>Aksi</th><th>Peringatan</th><th>Tingkat</th><th>Berlaku</th><th>Status</th></tr></thead>
                  <tbody>
                    @forelse ($siaran as $p)
                      <tr>
                        <td class="text-nowrap">
                          <div class="row-actions">
                            @can('bmkg.ubah')
                              <button type="button" class="btn btn-ghost" title="Ubah" aria-label="Ubah {{ $p->judul }}" data-ubah="{{ json_encode([
                                  'url' => route('bmkg.siaran.update', $p), 'id' => $p->id, 'jenis' => $p->jenis, 'tingkat' => $p->tingkat, 'judul' => $p->judul, 'pesan' => $p->pesan, 'anjuran' => $p->anjuran,
                                  'mulai_pada' => $p->mulai_pada->format($isian), 'berakhir_pada' => $p->berakhir_pada->format($isian), 'aktif' => $p->aktif,
                              ]) }}"><i class="bi bi-pencil text-warning"></i></button>
                            @endcan
                            @can('bmkg.hapus')
                              <form method="post" action="{{ route('bmkg.siaran.destroy', $p) }}" data-konfirmasi="Hapus peringatan ini?" data-konfirmasi-detail="{{ $p->judul }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-ghost" title="Hapus" aria-label="Hapus {{ $p->judul }}"><i class="bi bi-trash text-danger"></i></button>
                              </form>
                            @endcan
                          </div>
                        </td>
                        <td><span class="fw-semibold d-block">{{ $p->judul }}</span><small class="text-muted-2">{{ PW::JENIS[$p->jenis]['label'] ?? $p->jenis }} · {{ $p->pembuat?->name ?? '-' }}</small></td>
                        <td><span class="bm-lencana bm-tk--{{ $p->tingkat }}">{{ PW::TINGKAT[$p->tingkat] ?? $p->tingkat }}</span></td>
                        <td class="small text-nowrap">{{ $p->mulai_pada->translatedFormat('d M H.i') }} – {{ $p->berakhir_pada->translatedFormat('d M H.i') }}</td>
                        <td><span class="badge-soft {{ $p->sedang_berlaku ? 'is-active' : 'is-inactive' }}">{{ $p->sedang_berlaku ? 'Tampil di warga' : ($p->aktif ? 'Berakhir' : 'Ditarik') }}</span></td>
                      </tr>
                    @empty
                      <tr><td colspan="5" class="text-center text-muted-2 py-4">Belum ada peringatan yang dikirim ke warga.</td></tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
              {{ $siaran->fragment('isi-siaran')->links() }}
            </div>
          </div>
        </div>

        {{-- modal wajib di stack 'modals' (luar konten), kalau tidak tertimpa lapisan gelapnya sendiri --}}
        @push('modals')
          @include('bmkg._form')
        @endpush

        <script type="application/json" id="bmData">{!! json_encode([
            'desa' => $lokasi['lat'] === null ? null : ['lat' => $lokasi['lat'], 'lng' => $lokasi['lng'], 'nama' => 'Desa '.$lokasi['desa']],
            'kejadian' => $data,
            'jenis' => collect(PW::JENIS)->map(fn ($j) => ['label' => $j['label'], 'anjuran' => $j['anjuran']]),
            'sekarang' => now()->format($isian),
            'besok' => now()->addDay()->format($isian),
            'bisaKirim' => auth()->user()->can('bmkg.tambah'),
            'terkirim' => (object) $terkirim->all(),
            'ulang' => $errors->any() && old('judul') !== null ? [
                'url' => old('ubah_id') ? route('bmkg.siaran.update', (int) old('ubah_id')) : null,
                'isi' => collect(old())->only(['ubah_id', 'kunci_sumber', 'jenis', 'tingkat', 'judul', 'pesan', 'anjuran', 'mulai_pada', 'berakhir_pada', 'aktif']),
            ] : null,
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) !!}</script>
@endsection

@push('scripts')
  <script type="module" src="{{ asset('assets/js/bmkg.js') }}?v={{ filemtime(public_path('assets/js/bmkg.js')) }}"></script>
@endpush

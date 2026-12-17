@extends('layouts.app')

{{-- Satu view untuk tiga halaman FE: wilayah, wilayah-rw, wilayah-rt (prototipe statis).
     $level = level baris yang didaftar; $induk = simpul induk (null di daftar dusun). --}}
@php
  $L = \App\Models\Wilayah::LABEL[$level];
  $dusunInduk = $induk?->dusunNode();
  $cfg = [
      'dusun' => ['judul' => 'Wilayah <span>Administratif</span>', 'tabel' => 'wilayahTable', 'ikon' => 'bi-signpost-2',
                  'desc' => 'Daftar dusun beserta kepala dusun dan rekap wilayah/penduduk. Angka dapat diklik menuju data terfilter.',
                  'cari' => 'Cari dusun atau kepala dusun…', 'ketua' => 'Kepala Dusun',
                  'hapus' => 'Penghapusan ditolak jika masih ada penduduk / KK terdaftar pada dusun ini.'],
      'rw' => ['judul' => 'RW — <span>'.e($induk?->nama).'</span>', 'tabel' => 'rwTable', 'ikon' => 'bi-diagram-3',
               'desc' => 'Daftar Rukun Warga (RW) pada '.e($induk?->nama).'. Klik ikon rincian / angka RT untuk melihat daftar RT.',
               'cari' => 'Cari RW atau ketua RW…', 'ketua' => 'Ketua RW',
               'hapus' => 'Penghapusan ditolak jika masih ada RT / penduduk terdaftar pada RW ini.'],
      'rt' => ['judul' => 'RT — <span>'.e($dusunInduk?->nama).' / '.e($induk?->label).'</span>', 'tabel' => 'rtTable', 'ikon' => 'bi-diagram-2',
               'desc' => 'Daftar Rukun Tetangga (RT) pada '.e($induk?->label).', '.e($dusunInduk?->nama).'. Angka dapat diklik menuju data penduduk terfilter.',
               'cari' => 'Cari RT atau ketua RT…', 'ketua' => 'Ketua RT',
               'hapus' => 'Penghapusan ditolak jika masih ada penduduk terdaftar pada RT ini.'],
  ][$level];
  $urlIni = $induk ? route('wilayah.show', $induk) : route('wilayah.index');
  $modalId = $level.'Modal';
  // Modal yang dibuka ulang setelah error validasi server (isian dipertahankan)
  $modalError = $errors->any() ? old('_modal') : null;
  $o = fn (string $f, $d = '') => $modalError ? old($f, $d) : $d;
  $eksporQ = array_filter(['induk' => $induk?->id, 'q' => request('q')]);
@endphp

@section('title', strip_tags($cfg['judul']).' — Smart Desa')

@section('content')
        <div class="page-head">
          <div><h1>{!! $cfg['judul'] !!}</h1><p>{{ $cfg['desc'] }}</p></div>
          <div class="d-flex flex-wrap gap-2">
            @if ($level === 'rw')
              <a href="{{ route('wilayah.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Daftar Dusun</a>
            @elseif ($level === 'rt')
              <a href="{{ route('wilayah.show', $dusunInduk) }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Daftar RW</a>
            @endif
            <button class="btn btn-ghost d-inline-flex align-items-center gap-2" type="button" data-print><i class="bi bi-printer"></i> Cetak</button>
            <div class="dropdown">
              <button class="btn btn-ghost d-inline-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown"><i class="bi bi-download"></i> Unduh <i class="bi bi-chevron-down small"></i></button>
              <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="{{ route('wilayah.ekspor', ['format' => 'excel'] + $eksporQ) }}"><i class="bi bi-file-earmark-excel text-success"></i> Excel</a></li>
                <li><a class="dropdown-item" href="{{ route('wilayah.ekspor', ['format' => 'csv'] + $eksporQ) }}"><i class="bi bi-filetype-csv text-primary"></i> CSV</a></li>
                <li><a class="dropdown-item" href="{{ route('wilayah.ekspor', ['format' => 'pdf'] + $eksporQ) }}"><i class="bi bi-file-earmark-pdf text-danger"></i> PDF</a></li>
              </ul>
            </div>
            <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="button" data-bs-toggle="modal" data-bs-target="#{{ $modalId }}"><i class="bi bi-plus-lg"></i> Tambah {{ $L }}</button>
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}
          </div>
        @endif

        @php
          $chips = match ($level) {
              'dusun' => [['tint-green', 'bi-signpost-2-fill', $jumlahAnak, 'Total Dusun'], ['tint-blue', 'bi-diagram-3-fill', $total['rw'], 'Total RW'],
                          ['tint-amber', 'bi-diagram-2-fill', $total['rt'], 'Total RT'], ['tint-rose', 'bi-people-fill', $total['jiwa'], 'Total Jiwa']],
              'rw' => [['tint-green', 'bi-diagram-3-fill', $jumlahAnak, 'Total RW'], ['tint-blue', 'bi-diagram-2-fill', $total['rt'], 'Total RT'],
                       ['tint-amber', 'bi-house-heart-fill', $total['kk'], 'Total KK'], ['tint-rose', 'bi-people-fill', $total['jiwa'], 'Total Jiwa']],
              'rt' => [['tint-green', 'bi-diagram-2-fill', $jumlahAnak, 'Total RT'], ['tint-amber', 'bi-house-heart-fill', $total['kk'], 'Total KK'],
                       ['tint-cyan', 'bi-gender-male', $total['l'], 'Laki-laki'], ['tint-rose', 'bi-gender-female', $total['p'], 'Perempuan']],
          };
        @endphp
        <div class="row g-3 mb-4">
          @foreach ($chips as [$tint, $ikon, $nilai, $label])
            <div class="col-6 col-lg-3"><div class="stat-chip"><span class="stat-chip__icon {{ $tint }}"><i class="bi {{ $ikon }}"></i></span><div><div class="stat-chip__value">{{ number_format($nilai, 0, ',', '.') }}</div><div class="stat-chip__label">{{ $label }}</div></div></div></div>
          @endforeach
        </div>

        <div class="card">
          <div class="card-header flex-column align-items-stretch">
            <div class="table-toolbar">
              <form class="search-inline" method="get" action="{{ $urlIni }}" role="search"><i class="bi bi-search" aria-hidden="true"></i><input type="search" class="form-control" name="q" value="{{ request('q') }}" placeholder="{{ $cfg['cari'] }}" aria-label="{{ $cfg['cari'] }}" /></form>
              <div class="d-flex align-items-center gap-2"><span class="text-muted-2 small d-none d-md-inline">{{ $items->total() }} Total Data</span><a class="btn btn-ghost btn-sm d-inline-flex align-items-center gap-1" href="{{ $urlIni }}" title="Bersihkan filter & pencarian"><i class="bi bi-arrow-clockwise"></i> <span class="d-none d-sm-inline">Bersihkan</span></a></div>
            </div>
          </div>
          <div class="table-wrap">
            <table class="table align-middle mb-0" id="{{ $cfg['tabel'] }}">
              <thead><tr>
                <th scope="col">No</th><th scope="col">Aksi</th><th scope="col">{{ $L }}</th><th scope="col">{{ $cfg['ketua'] }}</th>
                @if ($level === 'dusun')<th scope="col" class="num-cell">RW</th>@endif
                @if ($level !== 'rt')<th scope="col" class="num-cell">RT</th>@endif
                <th scope="col" class="num-cell">KK</th><th scope="col" class="num-cell">L+P</th><th scope="col" class="num-cell">L</th><th scope="col" class="num-cell">P</th>
              </tr></thead>
              <tbody id="tableBody">
                @forelse ($items as $w)
                  @php
                    $r = $rekap[$w->id] ?? $kosong;
                    $alamat = $w->filterAlamat();
                    $jiwaQ = $alamat + ['status_dasar' => 'hidup'];
                    $rincian = $level === 'rt' ? route('penduduk.index', $jiwaQ) : route('wilayah.show', $w);
                    $atas = $w->locked || $w->id === $idPertama;
                    $bawah = $w->locked || $w->id === $idTerakhir;
                    $nama = $level === 'dusun' ? mb_strtoupper($w->nama) : $w->label;
                    $unduh = $level === 'rt' ? route('penduduk.ekspor.excel', $alamat) : route('wilayah.ekspor', ['format' => 'excel', 'induk' => $w->id]);
                    $dataEdit = ['id' => $w->id, 'nama' => $w->nama, 'nik_ketua' => $w->ketua?->nik,
                                 'ketua_text' => $w->ketua ? $w->ketua->nama.' - '.$w->ketua->nik : null];
                  @endphp
                  <tr>
                    <td class="text-muted-2">{{ $items->firstItem() + $loop->index }}</td>
                    <td><div class="row-actions">
                      @if ($w->locked)
                        <button type="button" class="btn btn-ghost is-disabled" title="Turunkan urutan" aria-label="Turunkan urutan"><i class="bi bi-arrow-down text-success"></i></button><button type="button" class="btn btn-ghost is-disabled" title="Naikkan urutan" aria-label="Naikkan urutan"><i class="bi bi-arrow-up text-success"></i></button><button type="button" class="btn btn-ghost is-disabled" title="Rincian {{ \App\Models\Wilayah::LABEL[$w->levelAnak() ?? 'rt'] }}" aria-label="Rincian"><i class="bi bi-list-ul text-purple"></i></button><button type="button" class="btn btn-ghost is-disabled" title="Edit" aria-label="Edit"><i class="bi bi-pencil text-warning"></i></button><button type="button" class="btn btn-ghost is-disabled" title="Hapus" aria-label="Hapus"><i class="bi bi-trash text-danger"></i></button>
                      @else
                        <form method="post" action="{{ route('wilayah.urutan', $w) }}" class="d-inline">@csrf @method('PUT')<input type="hidden" name="arah" value="turun" /><button type="submit" class="btn btn-ghost @if($bawah) is-disabled @endif" @if($bawah) tabindex="-1" aria-disabled="true" @endif title="Turunkan urutan" aria-label="Turunkan urutan {{ $w->label }}"><i class="bi bi-arrow-down text-success"></i></button></form><form method="post" action="{{ route('wilayah.urutan', $w) }}" class="d-inline">@csrf @method('PUT')<input type="hidden" name="arah" value="naik" /><button type="submit" class="btn btn-ghost @if($atas) is-disabled @endif" @if($atas) tabindex="-1" aria-disabled="true" @endif title="Naikkan urutan" aria-label="Naikkan urutan {{ $w->label }}"><i class="bi bi-arrow-up text-success"></i></button></form>@if ($level === 'rt')<a href="{{ $rincian }}" class="btn btn-ghost" title="Lihat penduduk RT" aria-label="Lihat penduduk {{ $w->label }}"><i class="bi bi-people text-purple"></i></a>@else<a href="{{ $rincian }}" class="btn btn-ghost" title="Rincian wilayah ({{ \App\Models\Wilayah::LABEL[$w->levelAnak()] }})" aria-label="Rincian {{ $w->label }}"><i class="bi bi-list-ul text-purple"></i></a>@endif<button type="button" class="btn btn-ghost" data-bs-toggle="modal" data-bs-target="#{{ $modalId }}" data-action="{{ route('wilayah.update', $w) }}" data-wilayah="{{ json_encode($dataEdit) }}" title="Edit {{ $L }}" aria-label="Edit {{ $w->label }}"><i class="bi bi-pencil text-warning"></i></button><button type="button" class="btn btn-ghost" data-bs-toggle="modal" data-bs-target="#deleteModal" data-action="{{ route('wilayah.destroy', $w) }}" data-nama="{{ $w->label }}" title="Hapus {{ $L }}" aria-label="Hapus {{ $w->label }}"><i class="bi bi-trash text-danger"></i></button><a href="{{ $unduh }}" class="btn btn-ghost" title="Unduh data {{ $L }}" aria-label="Unduh data {{ $w->label }}"><i class="bi bi-download text-muted-2"></i></a><button type="button" class="btn btn-ghost" data-bs-toggle="modal" data-bs-target="#petaModal" title="Peta wilayah" aria-label="Peta wilayah {{ $w->label }}"><i class="bi bi-geo-alt text-info"></i></button>
                      @endif
                    </div></td>
                    <td class="dusun-name">{{ $nama }}</td>
                    <td>
                      @if ($w->ketua)
                        <span style="font-weight:600">{{ $w->ketua->nama }}</span> <span class="kadus-nik mono">- {{ $w->ketua->nik }}</span>
                      @else
                        <span class="text-soft">-</span>
                      @endif
                    </td>
                    @if ($w->locked)
                      @foreach (array_merge($level === 'dusun' ? ['rw', 'rt'] : ($level === 'rw' ? ['rt'] : []), ['kk', 'jiwa', 'l', 'p']) as $k)
                        <td class="num-cell"><span class="text-soft">{{ $r[$k] }}</span></td>
                      @endforeach
                    @else
                      @if ($level === 'dusun')<td class="num-cell"><a class="stat-link" href="{{ route('wilayah.show', $w) }}">{{ $r['rw'] }}</a></td>@endif
                      @if ($level === 'dusun')<td class="num-cell">{{ $r['rt'] }}</td>@elseif ($level === 'rw')<td class="num-cell"><a class="stat-link" href="{{ route('wilayah.show', $w) }}">{{ $r['rt'] }}</a></td>@endif
                      <td class="num-cell"><a class="stat-link" href="{{ route('kartu-keluarga.index', $alamat) }}">{{ $r['kk'] }}</a></td>
                      <td class="num-cell"><a class="stat-link" href="{{ route('penduduk.index', $jiwaQ) }}">{{ $r['jiwa'] }}</a></td>
                      <td class="num-cell"><a class="stat-link" href="{{ route('penduduk.index', $jiwaQ + ['jenis_kelamin' => 'L']) }}">{{ $r['l'] }}</a></td>
                      <td class="num-cell"><a class="stat-link" href="{{ route('penduduk.index', $jiwaQ + ['jenis_kelamin' => 'P']) }}">{{ $r['p'] }}</a></td>
                    @endif
                  </tr>
                @empty
                  <tr><td colspan="{{ ['dusun' => 10, 'rw' => 9, 'rt' => 8][$level] }}">
                    <div class="empty-state"><i class="bi bi-signpost-2"></i><p>{{ request('q') ? 'Tidak ada '.$L.' yang cocok dengan pencarian.' : 'Belum ada '.$L.'. Klik "Tambah '.$L.'" untuk menambahkan.' }}</p></div>
                  </td></tr>
                @endforelse
              </tbody>
              <tfoot>
                <tr><td colspan="4" class="text-end">TOTAL</td>
                  @if ($level === 'dusun')<td class="num-cell">{{ $total['rw'] }}</td>@endif
                  @if ($level !== 'rt')<td class="num-cell">{{ $total['rt'] }}</td>@endif
                  <td class="num-cell">{{ $total['kk'] }}</td><td class="num-cell">{{ $total['jiwa'] }}</td><td class="num-cell">{{ $total['l'] }}</td><td class="num-cell">{{ $total['p'] }}</td></tr>
              </tfoot>
            </table>
          </div>
          <div class="table-foot">
            <form class="per-page" method="get" action="{{ $urlIni }}">
              @foreach (request()->except(['per_page', 'page']) as $k => $nilai)
                <input type="hidden" name="{{ $k }}" value="{{ $nilai }}" />
              @endforeach
              <span>Tampilkan</span>
              <select class="form-select" name="per_page" aria-label="Data per halaman" onchange="this.form.submit()">
                @foreach ([10, 15, 25, 50] as $n)
                  <option @selected((int) request('per_page', 15) === $n)>{{ $n }}</option>
                @endforeach
              </select>
              <span class="d-none d-sm-inline">dari {{ $items->firstItem() ?? 0 }}–{{ $items->lastItem() ?? 0 }} · {{ $items->total() }} data</span>
            </form>
            <nav aria-label="Navigasi halaman">{{ $items->onEachSide(1)->links('pagination::bootstrap-5') }}</nav>
          </div>
        </div>
@endsection

@push('modals')
  @php
    $isEdit = $modalError === 'edit' && old('_id');
    $nikLama = $o('nik_ketua');
    $ketuaLama = $nikLama ? \App\Models\Penduduk::where('nik', $nikLama)->first(['nik', 'nama']) : null;
  @endphp
  <div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-labelledby="{{ $level }}Label" aria-hidden="true"
       @if ($modalError) data-auto-open @endif>
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
      <div class="modal-header"><h5 class="modal-title d-flex align-items-center gap-2" id="{{ $level }}Label"><i class="bi {{ $cfg['ikon'] }} text-success"></i> <span class="js-modal-judul" data-tambah="Tambah {{ $L }}" data-ubah="Ubah {{ $L }}">{{ $isEdit ? 'Ubah' : 'Tambah' }} {{ $L }}</span></h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
      <form method="post" action="{{ $isEdit ? route('wilayah.update', old('_id')) : route('wilayah.store') }}" novalidate class="js-wilayah-form" data-store="{{ route('wilayah.store') }}" data-label="{{ $L }}">
        @csrf
        <input type="hidden" name="_method" value="PUT" @disabled(! $isEdit) />
        <input type="hidden" name="_modal" value="{{ $isEdit ? 'edit' : 'add' }}" />
        <input type="hidden" name="_id" value="{{ $isEdit ? old('_id') : '' }}" />
        <input type="hidden" name="parent_id" value="{{ $induk?->id }}" />
        <div class="modal-body"><div class="row g-3">
          @if ($level === 'dusun')
            <div class="col-12"><label class="form-label req" for="fmDusun">Nama Dusun</label><input type="text" class="form-control @if($modalError) @error('dusun') is-invalid @enderror @endif" id="fmDusun" name="dusun" value="{{ $o('dusun') }}" placeholder="mis. Dusun Melati" maxlength="100" required /><x-ferr for="dusun" pesan="Nama dusun wajib diisi." /></div>
          @elseif ($level === 'rw')
            <div class="col-md-5"><label class="form-label" for="fmDusunRw">Dusun</label><input type="text" class="form-control" id="fmDusunRw" value="{{ $induk->nama }}" readonly /></div>
            <div class="col-md-7"><label class="form-label req" for="fmNoRw">Nomor RW</label><input type="text" class="form-control mono @if($modalError) @error('rw') is-invalid @enderror @endif" id="fmNoRw" name="rw" value="{{ $o('rw') }}" placeholder="mis. 004" maxlength="3" inputmode="numeric" pattern="[0-9]{1,3}" required /><x-ferr for="rw" pesan="Nomor RW wajib diisi (angka 1–3 digit)." /></div>
          @else
            <div class="col-md-6"><label class="form-label" for="fmDusunRt">Dusun</label><input type="text" class="form-control" id="fmDusunRt" value="{{ $dusunInduk?->nama }}" readonly /></div>
            <div class="col-md-3"><label class="form-label" for="fmRwRt">RW</label><input type="text" class="form-control mono" id="fmRwRt" value="{{ $induk->nama }}" readonly /></div>
            <div class="col-md-3"><label class="form-label req" for="fmNoRt">No. RT</label><input type="text" class="form-control mono @if($modalError) @error('rt') is-invalid @enderror @endif" id="fmNoRt" name="rt" value="{{ $o('rt') }}" placeholder="004" maxlength="3" inputmode="numeric" pattern="[0-9]{1,3}" required /><x-ferr for="rt" pesan="Nomor RT wajib diisi (angka 1–3 digit)." /></div>
          @endif
              <div class="col-12">
                <label class="form-label" for="fmKetua">{{ $cfg['ketua'] }}</label>
                <select class="form-select js-penduduk-select @if($modalError) @error('nik_ketua') is-invalid @enderror @endif" id="fmKetua" name="nik_ketua" data-url="{{ route('penduduk.cari') }}" data-placeholder="Cari &amp; pilih penduduk…">
                  <option value=""></option>
                  @if ($ketuaLama)
                    <option value="{{ $ketuaLama->nik }}" selected>{{ $ketuaLama->nama }} - {{ $ketuaLama->nik }}</option>
                  @endif
                </select>
                <x-ferr for="nik_ketua" pesan="Pilih penduduk dari daftar." />
                <div class="form-hint">Diambil dari data penduduk — ketik untuk mencari nama / NIK.</div>
              </div>
        </div></div>
        <div class="modal-footer"><button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button></div>
      </form>
    </div></div>
  </div>

  <div class="modal fade" id="petaModal" tabindex="-1" aria-labelledby="petaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content">
      <div class="modal-header"><h5 class="modal-title d-flex align-items-center gap-2" id="petaLabel"><i class="bi bi-geo-alt text-info"></i> Peta Wilayah {{ $L }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
      <div class="modal-body"><div class="peta-box"><div class="text-center"><i class="bi bi-map" style="font-size:2rem"></i><p class="mb-0 mt-2">Peta wilayah belum tersedia.</p></div></div></div>
    </div></div>
  </div>

  <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
      <div class="modal-body text-center p-4">
        <div class="stat-card__icon tint-rose mx-auto mb-3" style="width:60px;height:60px;font-size:1.8rem;"><i class="bi bi-exclamation-triangle"></i></div>
        <h5 class="mb-1" id="deleteLabel">Hapus {{ $level === 'dusun' ? 'dusun' : $L }} ini?</h5>
        <p class="text-muted-2 mb-4" id="deleteNama">{{ $cfg['hapus'] }}</p>
        <form method="post" action="#" id="deleteForm" class="d-flex gap-2 justify-content-center">
          @csrf @method('DELETE')
          <button type="button" class="btn btn-ghost px-4" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-danger px-4"><i class="bi bi-trash"></i> Hapus</button>
        </form>
      </div>
    </div></div>
  </div>
@endpush

@push('scripts')
  <script src="{{ asset('assets/js/penduduk-select.js') }}"></script>
  <script src="{{ asset('assets/js/wilayah.js') }}"></script>
@endpush

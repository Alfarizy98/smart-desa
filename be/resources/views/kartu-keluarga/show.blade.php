@extends('layouts.app')

@section('title', 'Rincian KK '.$keluarga->no_kk.' — Smart Desa')

@php
  $kk = $keluarga;
  $kepala = $kk->kepala;
  $badgeKelas = ['Prasejahtera' => 'is-dead', 'Sejahtera I' => 'is-pending', 'Sejahtera II' => 'is-moved', 'Mampu' => 'is-active'];
  $anggota = $kk->anggota->sortByDesc(fn ($a) => $a->shdk === 'Kepala Keluarga');
@endphp

@section('content')

        <div class="page-head">
          <div>
            <h1>Rincian <span>Kartu Keluarga</span></h1>
            <p>No. KK <strong class="mono">{{ $kk->no_kk }}</strong> · Kepala <strong>{{ $kepala?->nama ?? '—' }}</strong>.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('kartu-keluarga.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2">
              <i class="bi bi-arrow-left"></i> Kembali
            </a>
            <a href="{{ route('kartu-keluarga.edit', $kk) }}" class="btn btn-soft d-inline-flex align-items-center gap-2">
              <i class="bi bi-pencil"></i> Ubah Data
            </a>
            <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="button" onclick="window.print()">
              <i class="bi bi-printer"></i> Cetak KK
            </button>
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}
          </div>
        @endif
        @if ($errors->any())
          <div class="alert alert-danger" role="alert">
            <i class="bi bi-exclamation-triangle-fill"></i> {{ $errors->first() }}
          </div>
        @endif
        @if ($kk->terkunci)
          <div class="alert alert-warning d-flex align-items-start gap-2" role="alert">
            <i class="bi bi-lock-fill mt-1"></i>
            <div>KK ini berstatus <strong>Arsip</strong> dan dikunci: anggota tidak bisa ditambah, dikeluarkan, atau diubah hubungannya.
              @if ($kk->jumlahHidup() > 0)
                Untuk membukanya, <a href="{{ route('kartu-keluarga.edit', $kk) }}">ubah status KK menjadi Aktif</a>.
              @else
                Tidak ada anggota yang masih hidup, sehingga KK tidak bisa diaktifkan kembali.
              @endif
            </div>
          </div>
        @endif

        <!-- ===== RINCIAN KELUARGA ===== -->
        <section class="card form-section mb-4">
          <div class="card-header">
            <span class="form-section__icon tint-amber"><i class="bi bi-house-heart"></i></span>
            <div class="form-section__meta">
              <strong>Rincian Keluarga</strong>
              <small>Data pokok Kartu Keluarga</small>
            </div>
            <span class="badge-soft {{ $kk->status === 'Aktif' ? 'is-active' : 'is-inactive' }} ms-auto">{{ $kk->status }}</span>
          </div>
          <div class="card-body">
            <div class="bio-grid">
              <div class="bio-item">
                <div class="bio-item__label">Nomor Kartu Keluarga (KK)</div>
                <div class="bio-item__value mono">{{ $kk->no_kk }}</div>
              </div>
              <div class="bio-item bio-item--wide">
                <div class="bio-item__label">Kepala Keluarga</div>
                <div class="bio-item__value">
                  @if ($kepala)
                    <a href="{{ route('penduduk.show', $kepala) }}">{{ $kepala->nama }}</a>
                    <span class="gender-pill {{ strtolower($kepala->jenis_kelamin) }} ms-1">{{ $kepala->jenis_kelamin }}</span>
                    <span class="text-muted-2 small mono fw-normal ms-1">{{ $kepala->nik }}</span>
                  @else — @endif
                </div>
              </div>
              <div class="bio-item bio-item--wide">
                <div class="bio-item__label">Alamat</div>
                <div class="bio-item__value">{{ $kk->alamat }} RT {{ $kk->rt }} / RW {{ $kk->rw }} - {{ $kk->dusun }}</div>
              </div>
              <div class="bio-item">
                <div class="bio-item__label">Kelas Sosial</div>
                <div class="bio-item__value"><span class="badge-soft {{ $badgeKelas[$kk->kelas_sosial] ?? 'is-inactive' }}">{{ $kk->kelas_sosial }}</span></div>
              </div>
              <div class="bio-item">
                <div class="bio-item__label">Tanggal Terbit</div>
                <div class="bio-item__value">{{ $kk->tanggal_terbit?->translatedFormat('d F Y') ?? '-' }}</div>
              </div>
            </div>
          </div>
        </section>

        <!-- ===== DAFTAR ANGGOTA KELUARGA ===== -->
        <div class="card" id="tambah-anggota">
          <div class="card-header d-flex align-items-center justify-content-between">
            <h2 class="card-title"><i class="bi bi-people text-success me-1"></i> Daftar Anggota Keluarga ({{ $anggota->count() }})</h2>
            @unless ($kk->terkunci)
            <button class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1" type="button" data-bs-toggle="modal" data-bs-target="#addAnggotaModal">
              <i class="bi bi-person-plus"></i> Tambah Anggota
            </button>
            @endunless
          </div>

          <div class="table-responsive">
            <table class="table align-middle mb-0">
              <thead>
                <tr>
                  <th scope="col">No</th>
                  <th scope="col">Aksi</th>
                  <th scope="col">NIK</th>
                  <th scope="col">Nama</th>
                  <th scope="col">Tanggal Lahir</th>
                  <th scope="col">Jenis Kelamin</th>
                  <th scope="col">Hubungan</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($anggota as $a)
                  @php $isKepala = $a->shdk === 'Kepala Keluarga'; @endphp
                <tr>
                  <td class="text-muted-2">{{ $loop->iteration }}</td>
                  <td>
                    <div class="row-actions">
                      <a href="{{ route('penduduk.show', $a) }}" class="btn btn-ghost" title="Lihat biodata penduduk" aria-label="Lihat biodata {{ $a->nama }}"><i class="bi bi-person-vcard text-primary"></i></a>
                      <a href="{{ route('penduduk.edit', $a) }}" class="btn btn-ghost" title="Ubah biodata penduduk" aria-label="Ubah biodata {{ $a->nama }}"><i class="bi bi-pencil text-warning"></i></a>
                      @unless ($isKepala || $kk->terkunci)
                      <button type="button" class="btn btn-ghost js-anggota-aksi" data-bs-toggle="modal" data-bs-target="#gantiKepalaModal"
                              data-action="{{ route('kartu-keluarga.anggota.jadikan-kepala', [$kk, $a->nik]) }}" data-nama="{{ $a->nama }}" title="Jadikan kepala keluarga"><i class="bi bi-star text-success"></i></button>
                      <button type="button" class="btn btn-ghost js-anggota-aksi" data-bs-toggle="modal" data-bs-target="#pecahKkModal"
                              data-action="{{ route('kartu-keluarga.anggota.pecah', [$kk, $a->nik]) }}" data-nama="{{ $a->nama }}" title="Pecah menjadi KK baru"><i class="bi bi-scissors text-purple"></i></button>
                      <button type="button" class="btn btn-ghost js-anggota-aksi" data-bs-toggle="modal" data-bs-target="#ubahShdkModal"
                              data-action="{{ route('kartu-keluarga.anggota.shdk', [$kk, $a->nik]) }}" data-nama="{{ $a->nama }}" data-shdk="{{ $a->shdk }}" title="Ubah hubungan (SHDK)"><i class="bi bi-link-45deg text-info"></i></button>
                      <button type="button" class="btn btn-ghost js-anggota-aksi" data-bs-toggle="modal" data-bs-target="#deleteAnggotaModal"
                              data-action="{{ route('kartu-keluarga.anggota.destroy', [$kk, $a->nik]) }}" data-nama="{{ $a->nama }}" title="Keluarkan dari KK"><i class="bi bi-trash text-danger"></i></button>
                      @endunless
                    </div>
                  </td>
                  <td class="mono">{{ $a->nik }}</td>
                  <td>
                    <div class="person">
                      <img class="person__avatar" src="data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='80' height='80'><defs><linearGradient id='g' x1='0' y1='0' x2='1' y2='1'><stop offset='0' stop-color='%23198754'/><stop offset='1' stop-color='%2334b877'/></linearGradient></defs><rect width='80' height='80' rx='18' fill='url(%23g)'/><text x='50%' y='54%' font-family='Arial' font-size='30' fill='white' text-anchor='middle' dominant-baseline='middle'>{{ $a->inisial }}</text></svg>" alt="Foto {{ $a->nama }}" />
                      <div class="person__name">{{ $a->nama }}</div>
                    </div>
                  </td>
                  <td class="text-nowrap text-muted-2">{{ $a->tanggal_lahir?->translatedFormat('d F Y') }}</td>
                  <td>{{ $a->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</td>
                  <td><span class="badge-soft {{ $isKepala ? 'is-active' : 'is-pending' }}">{{ $a->shdk }}</span></td>
                </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
@endsection

@push('modals')
  <!-- Tambah Anggota -->
  <div class="modal fade" id="addAnggotaModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form method="post" action="{{ route('kartu-keluarga.anggota.store', $kk) }}" novalidate>
          @csrf
          <div class="modal-header">
            <h5 class="modal-title d-flex align-items-center gap-2"><i class="bi bi-person-plus text-success"></i> Tambah Anggota</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3">
              <label class="form-label req" for="amNik">Penduduk</label>
              <select class="form-select js-penduduk-select" id="amNik" name="nik"
                      data-url="{{ route('penduduk.cari', ['exclude_kk' => $kk->id]) }}" data-placeholder="Ketik nama atau NIK…" required>
                <option value=""></option>
              </select>
            </div>
            <div class="mb-1">
              <label class="form-label req" for="amShdk">Status Hubungan (SHDK)</label>
              <select class="form-select" id="amShdk" name="shdk" required>
                <option value="" selected disabled>- Pilih SHDK -</option>
                @foreach (($referensi['shdk'] ?? []) as $s)
                  @if ($s !== 'Kepala Keluarga')<option>{{ $s }}</option>@endif
                @endforeach
              </select>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-person-plus"></i> Tambah Anggota</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Keluarkan Anggota -->
  <div class="modal fade" id="deleteAnggotaModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-body text-center p-4">
          <div class="stat-card__icon tint-rose mx-auto mb-3" style="width:60px;height:60px;font-size:1.8rem;"><i class="bi bi-person-dash"></i></div>
          <h5 class="mb-1">Keluarkan Anggota dari KK?</h5>
          <p class="text-muted-2 mb-4" data-nama-target>Data penduduk tetap ada, hanya dilepas dari KK ini.</p>
          <form method="post" action="#" data-action-form class="d-flex gap-2 justify-content-center">
            @csrf @method('DELETE')
            <button type="button" class="btn btn-ghost px-4" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-danger px-4"><i class="bi bi-person-dash"></i> Keluarkan</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <!-- Jadikan Kepala -->
  <div class="modal fade" id="gantiKepalaModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-body text-center p-4">
          <div class="stat-card__icon tint-green mx-auto mb-3" style="width:60px;height:60px;font-size:1.8rem;"><i class="bi bi-star"></i></div>
          <h5 class="mb-1">Jadikan Kepala Keluarga?</h5>
          <p class="text-muted-2 mb-4" data-nama-target>Kepala keluarga saat ini otomatis menjadi anggota biasa.</p>
          <form method="post" action="#" data-action-form class="d-flex gap-2 justify-content-center">
            @csrf @method('PUT')
            <button type="button" class="btn btn-ghost px-4" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary px-4"><i class="bi bi-star"></i> Jadikan Kepala</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <!-- Pecah KK -->
  <div class="modal fade" id="pecahKkModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form method="post" action="#" data-action-form novalidate>
          @csrf
          <div class="modal-header">
            <h5 class="modal-title d-flex align-items-center gap-2"><i class="bi bi-scissors text-purple"></i> Pecah Menjadi KK Baru</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <p class="text-muted-2" data-nama-target>Anggota ini akan keluar dari KK ini dan menjadi kepala KK baru.</p>
            <label class="form-label req" for="pkNoKk">Nomor KK Baru</label>
            <input type="text" class="form-control mono" id="pkNoKk" name="no_kk_baru" placeholder="16 digit angka" inputmode="numeric" maxlength="16" required />
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-scissors"></i> Pecah KK</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Ubah SHDK -->
  <div class="modal fade" id="ubahShdkModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form method="post" action="#" data-action-form novalidate>
          @csrf @method('PUT')
          <div class="modal-header">
            <h5 class="modal-title d-flex align-items-center gap-2"><i class="bi bi-link-45deg text-info"></i> Ubah Hubungan Keluarga</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <p class="text-muted-2" data-nama-target></p>
            <label class="form-label req" for="usShdk">Status Hubungan (SHDK)</label>
            <select class="form-select" id="usShdk" name="shdk" required>
              @foreach (($referensi['shdk'] ?? []) as $s)
                <option>{{ $s }}</option>
              @endforeach
            </select>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Simpan</button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endpush

@push('scripts')
  <script src="{{ asset('assets/js/penduduk-select.js') }}"></script>
  <script>
    // Simpan teks dasar tiap modal sebelum dimodifikasi
    document.querySelectorAll('[data-nama-target]').forEach(function (el) { el.dataset.base = el.textContent.trim(); });

    // Arahkan modal aksi anggota ke route baris yang diklik (nik ada di data-action)
    document.querySelectorAll('.js-anggota-aksi').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var modal = document.querySelector(btn.dataset.bsTarget);
        if (!modal) return;
        var form = modal.querySelector('[data-action-form]');
        if (form) form.action = btn.dataset.action;
        var teks = modal.querySelector('[data-nama-target]');
        if (teks && btn.dataset.nama) teks.textContent = btn.dataset.nama + ' — ' + teks.dataset.base;
        var shdkSel = modal.querySelector('#usShdk');
        if (shdkSel && btn.dataset.shdk) {
          // <select> memakai dropdown kustom (select.js) → set lewat Tom Select bila aktif
          if (shdkSel.tomselect) shdkSel.tomselect.setValue(btn.dataset.shdk, true);
          else shdkSel.value = btn.dataset.shdk;
        }
      });
    });
  </script>
@endpush

@extends('layouts.app')

@section('title', 'Biodata '.$penduduk->nama.' — Smart Desa')

@php
  $badgeStatus = ['hidup' => 'is-active', 'mati' => 'is-dead', 'pindah' => 'is-moved', 'hilang' => 'is-inactive'];
  $p = $penduduk;
  // Pasfoto e-KTP: foto unggahan atau SVG inisial (meniru FE)
  $pasfoto = $p->foto
      ? asset('storage/'.$p->foto)
      : "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='240' height='320'><defs><linearGradient id='g' x1='0' y1='0' x2='1' y2='1'><stop offset='0' stop-color='%23198754'/><stop offset='1' stop-color='%2334b877'/></linearGradient></defs><rect width='240' height='320' fill='url(%23g)'/><text x='50%' y='54%' font-family='Arial' font-size='84' fill='white' text-anchor='middle' dominant-baseline='middle'>{$p->inisial}</text></svg>";
@endphp

@section('content')

        <!-- Header -->
        <div class="page-head">
          <div>
            <h1>Biodata <span>Penduduk</span></h1>
            <p>NIK <strong class="mono">{{ $p->nik ?: '-' }}</strong> · <strong>{{ $p->nama }}</strong>.
              @if ($p->isNonWarga())
                <span class="badge-soft is-inactive" title="Orang luar desa — tidak dihitung di statistik">Non-warga · Luar Desa</span>
              @endif
            </p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('penduduk.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2">
              <i class="bi bi-arrow-left"></i> Kembali
            </a>
            @if ($penduduk->keluarga_id)
            <a href="{{ route('kartu-keluarga.show', $penduduk->keluarga_id) }}" class="btn btn-ghost d-inline-flex align-items-center gap-2">
              <i class="bi bi-house-heart"></i> Kartu Keluarga
            </a>
            @endif
            <a href="{{ route('penduduk.edit', $p) }}" class="btn btn-soft d-inline-flex align-items-center gap-2">
              <i class="bi bi-pencil"></i> Ubah Data
            </a>
            @if ($p->isNonWarga())
              {{-- Jadikan Warga = form ubah dgn jenis "Warga" terpilih; simpan → Mutasi Pindah Masuk --}}
              <a href="{{ route('penduduk.edit', [$p, 'jadikan_warga' => 1]) }}" class="btn btn-soft d-inline-flex align-items-center gap-2">
                <i class="bi bi-house-check"></i> Jadikan Warga
              </a>
            @endif
            <button class="btn btn-primary d-inline-flex align-items-center gap-2 js-print-ektp" type="button">
              <i class="bi bi-printer"></i> Cetak e-KTP
            </button>
          </div>
        </div>

        <!-- ===== PRATINJAU e-KTP (paling atas, area cetak) ===== -->
        <div class="card mb-4">
          <div class="card-header">
            <h2 class="card-title"><i class="bi bi-person-vcard text-success me-1"></i> Pratinjau e-KTP</h2>
            <button class="btn btn-soft btn-sm d-inline-flex align-items-center gap-1 js-print-ektp" type="button">
              <i class="bi bi-printer"></i> Cetak Kartu
            </button>
          </div>
          <div class="card-body">
            <!-- Kartu ukuran ID-1; saat dicetak hanya elemen .ektp yang tampil -->
            <article class="ektp" aria-label="Pratinjau kartu e-KTP {{ $p->nama }}">
              <header class="ektp__header">
                <strong>Provinsi {{ $identitas['nama_provinsi'] }}</strong>
                <strong>Kabupaten {{ $identitas['nama_kabupaten'] }}</strong>
              </header>

              <div class="ektp__nik">
                <span class="ektp__nik-label">NIK</span>
                <span class="ektp__nik-value">: {{ $p->nik }}</span>
              </div>

              <div class="ektp__body">
                <dl class="ektp__fields">
                  <dt>Nama</dt><dd>{{ $p->nama }}</dd>
                  <dt>Tempat/Tgl Lahir</dt><dd>{{ $p->tempat_lahir }}, {{ $p->tanggal_lahir?->format('d-m-Y') }}</dd>
                  <dt>Jenis Kelamin</dt><dd>{{ $p->jenis_kelamin_label }}</dd>
                  <dt>Gol. Darah</dt><dd>{{ $p->golongan_darah ?: '-' }}</dd>
                  <dt>Alamat</dt><dd>{{ $p->alamat }}</dd>
                  <dt class="indent">RT/RW</dt><dd>{{ $p->rt }}/{{ $p->rw }}</dd>
                  <dt class="indent">Kel/Desa</dt><dd>{{ $identitas['nama_desa'] }}</dd>
                  <dt class="indent">Kecamatan</dt><dd>{{ $identitas['nama_kecamatan'] }}</dd>
                  <dt>Agama</dt><dd>{{ $p->agama }}</dd>
                  <dt>Status Perkawinan</dt><dd>{{ $p->status_kawin }}</dd>
                  <dt>Pekerjaan</dt><dd>{{ $p->pekerjaan }}</dd>
                  <dt>Kewarganegaraan</dt><dd>{{ $p->kewarganegaraan }}</dd>
                  <dt>Berlaku Hingga</dt><dd>Seumur Hidup</dd>
                </dl>

                <div class="ektp__side">
                  <img class="ektp__photo" src="{{ $pasfoto }}" alt="Pasfoto {{ $p->nama }}" />
                  <div class="ektp__issue">{{ $identitas['nama_kabupaten'] }}<br />{{ ($p->created_at ?? now())->format('d-m-Y') }}</div>
                  <div class="ektp__sign">{{ $p->nama }}</div>
                </div>
              </div>
            </article>
          </div>
        </div>

        <!-- ===== BIODATA LENGKAP (satu kolom penuh, header section berikon) ===== -->
        <div class="row g-3">
          <div class="col-12">
            <!-- Identitas diri -->
            <section class="card form-section mb-3">
              <div class="card-header">
                <span class="form-section__icon tint-green"><i class="bi bi-person-badge"></i></span>
                <div class="form-section__meta">
                  <strong>Identitas Diri</strong>
                  <small>Data pokok sesuai KTP &amp; Kartu Keluarga</small>
                </div>
                <span class="badge-soft {{ $badgeStatus[$p->status_dasar] ?? 'is-inactive' }} ms-auto">{{ ucfirst($p->status_dasar) }}</span>
              </div>
              <div class="card-body">
                <div class="bio-grid">
                  <div class="bio-item">
                    <div class="bio-item__label">NIK</div>
                    <div class="bio-item__value mono">{{ $p->nik }}</div>
                  </div>
                  <div class="bio-item">
                    <div class="bio-item__label">No. Kartu Keluarga</div>
                    <div class="bio-item__value mono">{{ $p->no_kk ?: '-' }}</div>
                  </div>
                  <div class="bio-item">
                    <div class="bio-item__label">Nama Lengkap</div>
                    <div class="bio-item__value">{{ $p->nama }}</div>
                  </div>
                  <div class="bio-item">
                    <div class="bio-item__label">Jenis Kelamin</div>
                    <div class="bio-item__value">@if ($p->jenis_kelamin)<span class="gender-pill {{ strtolower($p->jenis_kelamin) }}">{{ $p->jenis_kelamin }}</span> @endif{{ $p->jenis_kelamin_label }}</div>
                  </div>
                  <div class="bio-item">
                    <div class="bio-item__label">Tempat, Tanggal Lahir</div>
                    <div class="bio-item__value">{{ $p->tempat_lahir }}, {{ $p->tanggal_lahir?->translatedFormat('d F Y') }} <span class="text-muted-2 fw-normal">({{ $p->umur }} th)</span></div>
                  </div>
                  <div class="bio-item">
                    <div class="bio-item__label">Golongan Darah</div>
                    <div class="bio-item__value">{{ $p->golongan_darah ?: '-' }}</div>
                  </div>
                  <div class="bio-item">
                    <div class="bio-item__label">Agama</div>
                    <div class="bio-item__value">{{ $p->agama }}</div>
                  </div>
                  <div class="bio-item">
                    <div class="bio-item__label">Status Perkawinan</div>
                    <div class="bio-item__value">{{ $p->status_kawin }}</div>
                  </div>
                  <div class="bio-item">
                    <div class="bio-item__label">SHDK</div>
                    <div class="bio-item__value">{{ $p->shdk }}</div>
                  </div>
                  <div class="bio-item">
                    <div class="bio-item__label">Kewarganegaraan</div>
                    <div class="bio-item__value">{{ $p->kewarganegaraan }}</div>
                  </div>
                  <div class="bio-item">
                    <div class="bio-item__label">Status Penduduk</div>
                    <div class="bio-item__value"><span class="badge-soft {{ $p->status_penduduk === 'Tetap' ? 'is-active' : 'is-pending' }}">{{ $p->status_penduduk }}</span></div>
                  </div>
                </div>
              </div>
            </section>

            <!-- Alamat & domisili -->
            <section class="card form-section mb-3">
              <div class="card-header">
                <span class="form-section__icon tint-blue"><i class="bi bi-geo-alt"></i></span>
                <div class="form-section__meta">
                  <strong>Alamat &amp; Domisili</strong>
                  <small>Tempat tinggal terdaftar saat ini</small>
                </div>
              </div>
              <div class="card-body">
                <div class="bio-grid">
                  <div class="bio-item bio-item--wide">
                    <div class="bio-item__label">Alamat</div>
                    <div class="bio-item__value">{{ $p->alamat }}</div>
                  </div>
                  <div class="bio-item">
                    <div class="bio-item__label">Dusun</div>
                    <div class="bio-item__value">{{ $p->dusun ?: '-' }}</div>
                  </div>
                  <div class="bio-item">
                    <div class="bio-item__label">RT/RW</div>
                    <div class="bio-item__value">{{ $p->rt }}/{{ $p->rw }}</div>
                  </div>
                  <div class="bio-item">
                    <div class="bio-item__label">Desa/Kelurahan</div>
                    <div class="bio-item__value">{{ $identitas['nama_desa'] }}</div>
                  </div>
                  <div class="bio-item">
                    <div class="bio-item__label">Kecamatan</div>
                    <div class="bio-item__value">{{ $identitas['nama_kecamatan'] }}</div>
                  </div>
                  <div class="bio-item">
                    <div class="bio-item__label">Kabupaten</div>
                    <div class="bio-item__value">{{ $identitas['nama_kabupaten'] }}</div>
                  </div>
                  <div class="bio-item">
                    <div class="bio-item__label">Provinsi</div>
                    <div class="bio-item__value">{{ $identitas['nama_provinsi'] }}</div>
                  </div>
                </div>
              </div>
            </section>

            <!-- Orang tua -->
            <section class="card form-section mb-3">
              <div class="card-header">
                <span class="form-section__icon tint-purple"><i class="bi bi-people"></i></span>
                <div class="form-section__meta">
                  <strong>Orang Tua</strong>
                  <small>Data ayah dan ibu kandung</small>
                </div>
              </div>
              <div class="card-body">
                <div class="bio-grid">
                  <div class="bio-item">
                    <div class="bio-item__label">Nama Ayah</div>
                    <div class="bio-item__value">
                      @if ($p->ayah)
                        <a href="{{ route('penduduk.show', $p->ayah) }}">{{ $p->nama_ayah ?: $p->ayah->nama }}</a>
                      @else
                        {{ $p->nama_ayah ?: '-' }}
                      @endif
                    </div>
                  </div>
                  <div class="bio-item">
                    <div class="bio-item__label">Nama Ibu</div>
                    <div class="bio-item__value">
                      @if ($p->ibu)
                        <a href="{{ route('penduduk.show', $p->ibu) }}">{{ $p->nama_ibu ?: $p->ibu->nama }}</a>
                      @else
                        {{ $p->nama_ibu ?: '-' }}
                      @endif
                    </div>
                  </div>
                </div>
              </div>
            </section>

            <!-- Pendidikan, pekerjaan & kontak -->
            <section class="card form-section mb-3">
              <div class="card-header">
                <span class="form-section__icon tint-amber"><i class="bi bi-mortarboard"></i></span>
                <div class="form-section__meta">
                  <strong>Pendidikan, Pekerjaan &amp; Kontak</strong>
                  <small>Latar belakang dan informasi kontak</small>
                </div>
              </div>
              <div class="card-body">
                <div class="bio-grid">
                  <div class="bio-item">
                    <div class="bio-item__label">Pendidikan (dlm KK)</div>
                    <div class="bio-item__value">{{ $p->pendidikan_kk ?: '-' }}</div>
                  </div>
                  <div class="bio-item">
                    <div class="bio-item__label">Pekerjaan</div>
                    <div class="bio-item__value">{{ $p->pekerjaan ?: '-' }}</div>
                  </div>
                  <div class="bio-item">
                    <div class="bio-item__label">Telepon</div>
                    <div class="bio-item__value mono">{{ $p->telepon ?: '-' }}</div>
                  </div>
                  <div class="bio-item">
                    <div class="bio-item__label">Email</div>
                    <div class="bio-item__value">{{ $p->email ?: '-' }}</div>
                  </div>
                  <div class="bio-item">
                    <div class="bio-item__label">No. BPJS</div>
                    <div class="bio-item__value mono">{{ $p->no_asuransi ?: '-' }}</div>
                  </div>
                </div>
              </div>
            </section>
          </div>
        </div>
@endsection

@push('scripts')
  <script src="{{ asset('assets/js/penduduk-detail.js') }}"></script>
@endpush

@extends('layouts.app')

@section('title', 'Smart Desa — Detail Pengaduan '.$p->kode_tiket)

@php
  // Warna titik linimasa: entri perubahan status memakai warna status; tanggapan biasa = hijau utama.
  $warnaDot = ['Baru' => 'var(--sd-accent-cyan)', 'Diproses' => 'var(--sd-accent-amber)', 'Selesai' => 'var(--sd-primary)', 'Ditolak' => 'var(--sd-accent-rose)'];
  $ikonDot = ['Baru' => 'bi-inbox', 'Diproses' => 'bi-hourglass-split', 'Selesai' => 'bi-check2', 'Ditolak' => 'bi-x-lg'];
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>Detail <span>Pengaduan</span></h1>
            <p>Tiket <strong class="mono">{{ $p->kode_tiket }}</strong> · Dilaporkan {{ $p->tanggal_lapor->translatedFormat('d F Y') }}.</p>
          </div>
          <a href="{{ route('pengaduan.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2">
            <i class="bi bi-arrow-left-circle"></i> Kembali ke Daftar Pengaduan
          </a>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}
          </div>
        @endif

        <section class="card form-section mb-4">
          <div class="card-header">
            <span class="form-section__icon tint-amber"><i class="bi bi-megaphone"></i></span>
            <div class="form-section__meta">
              <strong>Rincian Pengaduan</strong>
              <small>Data pokok tiket pengaduan</small>
            </div>
            <span class="badge-soft {{ $p->badge }} ms-auto" id="statusBadgeTop">{{ $p->status }}</span>
          </div>
          <div class="card-body">
            <div class="bio-grid">
              <div class="bio-item">
                <div class="bio-item__label">Kode Tiket</div>
                <div class="bio-item__value mono">{{ $p->kode_tiket }}</div>
              </div>
              <div class="bio-item">
                <div class="bio-item__label">Kategori</div>
                <div class="bio-item__value"><i class="bi {{ $p->ikon_kategori }} text-muted-2 me-1"></i>{{ $p->kategori }}</div>
              </div>
              <div class="bio-item">
                <div class="bio-item__label">Tanggal Lapor</div>
                <div class="bio-item__value">{{ $p->tanggal_lapor->translatedFormat('d F Y') }}</div>
              </div>
              <div class="bio-item bio-item--wide">
                <div class="bio-item__label">Pelapor</div>
                <div class="bio-item__value">
                  @if ($p->anonim)
                    <span class="fst-italic text-muted-2"><i class="bi bi-incognito me-1"></i>Pelapor Anonim</span>
                  @else
                    {{ $p->nama_pelapor }}
                    @if ($p->penduduk_id)
                      <a class="small fw-normal ms-1" href="{{ route('penduduk.show', $p->penduduk_id) }}" title="Lihat data penduduk"><i class="bi bi-box-arrow-up-right"></i></a>
                    @endif
                  @endif
                  @if ($p->kontak)
                    <span class="text-muted-2 small fw-normal ms-1">· {{ $p->kontak }}</span>
                  @endif
                </div>
              </div>
              <div class="bio-item bio-item--wide">
                <div class="bio-item__label">Lokasi</div>
                <div class="bio-item__value">{{ $p->lokasi ?: '-' }}</div>
              </div>
              <div class="bio-item bio-item--wide">
                <div class="bio-item__label">Judul Pengaduan</div>
                <div class="bio-item__value">{{ $p->judul }}</div>
              </div>
              <div class="bio-item bio-item--wide">
                <div class="bio-item__label">Isi Pengaduan</div>
                <div class="bio-item__value fw-normal" style="white-space: pre-line">{{ $p->isi }}</div>
              </div>
              <div class="bio-item bio-item--wide">
                <div class="bio-item__label">Lampiran Foto</div>
                <div class="bio-item__value">
                  @if ($p->adaLampiran())
                    <a href="{{ route('pengaduan.lampiran', $p) }}" target="_blank" rel="noopener" class="d-inline-flex align-items-center gap-2 text-decoration-none">
                      <img src="{{ route('pengaduan.lampiran', $p) }}" alt="Lampiran {{ $p->kode_tiket }}" class="rounded object-fit-cover" style="width:64px;height:64px;" />
                      <span class="text-decoration-underline">{{ $p->lampiran_nama }}</span>
                    </a>
                  @elseif ($p->lampiran)
                    <span class="d-inline-flex align-items-center gap-2">
                      <span class="d-inline-flex align-items-center justify-content-center bg-body-secondary rounded" style="width:64px;height:64px;"><i class="bi bi-image text-muted-2 fs-4"></i></span>
                      <span>{{ $p->lampiran_nama }} <span class="text-muted-2 small fw-normal">· berkas tidak tersedia</span></span>
                    </span>
                  @else
                    <span class="text-muted-2 fw-normal">Tidak ada lampiran</span>
                  @endif
                </div>
              </div>
            </div>
          </div>
        </section>

        <div class="row g-3">
          <div class="col-12 col-xl-8">
            <div class="card mb-3">
              <div class="card-header">
                <h2 class="card-title"><i class="bi bi-clock-history text-success me-1"></i> Riwayat Tanggapan</h2>
              </div>
              <div class="card-body">
                @if ($p->tanggapan->isEmpty())
                  <div class="empty-state py-3">
                    <i class="bi bi-chat-left"></i>
                    <p>Belum ada tanggapan untuk pengaduan ini.</p>
                  </div>
                @else
                  <ul class="timeline">
                    @foreach ($p->tanggapan as $t)
                      <li class="timeline__item">
                        <span class="timeline__dot" style="background: {{ $t->status ? $warnaDot[$t->status] ?? 'var(--sd-primary)' : 'var(--sd-primary)' }};"><i class="bi {{ $t->status ? $ikonDot[$t->status] ?? 'bi-chat-left-text' : 'bi-chat-left-text' }}"></i></span>
                        <p class="timeline__title">{{ $t->oleh }}
                          @if ($t->status)
                            <span class="badge-soft {{ \App\Models\Pengaduan::STATUS[$t->status][0] ?? 'is-inactive' }} ms-1">{{ $t->status }}</span>
                          @endif
                        </p>
                        <p class="timeline__desc" style="white-space: pre-line">{{ $t->isi }}</p>
                        <p class="timeline__meta">{{ $t->tanggal->translatedFormat('d F Y') }}</p>
                      </li>
                    @endforeach
                  </ul>
                @endif
              </div>
            </div>

            <div class="card">
              <div class="card-header">
                <h2 class="card-title"><i class="bi bi-reply text-success me-1"></i> Tambah Tanggapan</h2>
              </div>
              <div class="card-body">
                <form method="post" action="{{ route('pengaduan.tanggapan.store', $p) }}" id="tanggapanForm" novalidate>
                  @csrf
                  <div class="mb-3">
                    <label class="form-label" for="tanggapanIsi">Isi Tanggapan</label>
                    <textarea class="form-control @error('isi') is-invalid @enderror" id="tanggapanIsi" name="isi" rows="3" maxlength="2000" placeholder="Tulis tanggapan untuk pelapor…" required>{{ old('isi') }}</textarea>
                    <x-ferr for="isi" pesan="Isi tanggapan wajib diisi." />
                    @if ($p->status === 'Baru')
                      <div class="form-text"><i class="bi bi-info-circle"></i> Tanggapan pertama otomatis mengubah status menjadi <strong>Diproses</strong>.</div>
                    @endif
                  </div>
                  <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2">
                    <i class="bi bi-send"></i> Kirim Tanggapan
                  </button>
                </form>
              </div>
            </div>
          </div>

          <div class="col-12 col-xl-4">
            <div class="card mb-3">
              <div class="card-header">
                <h2 class="card-title">Status Pengaduan</h2>
              </div>
              <div class="card-body">
                <p class="text-muted-2 small mb-2">Status saat ini</p>
                <span class="badge-soft {{ $p->badge }} mb-3">{{ $p->status }}</span>
                <form method="post" action="{{ route('pengaduan.status', $p) }}" id="statusForm" data-status="{{ $p->status }}" novalidate>
                  @csrf @method('PUT')
                  <div class="mb-3">
                    <label class="form-label" for="ubahStatus">Ubah Status</label>
                    <select class="form-select @error('status') is-invalid @enderror" id="ubahStatus" name="status" required>
                      @foreach (array_keys(\App\Models\Pengaduan::STATUS) as $s)
                        <option @selected(old('status', $p->status) === $s)>{{ $s }}</option>
                      @endforeach
                    </select>
                    <x-ferr for="status" pesan="Pilih status yang berbeda dari status saat ini." />
                  </div>
                  <div class="mb-3">
                    <label class="form-label" for="statusCatatan">Catatan <span class="text-muted-2 fw-normal">(opsional)</span></label>
                    <textarea class="form-control @error('catatan') is-invalid @enderror" id="statusCatatan" name="catatan" rows="2" maxlength="500" placeholder="Mis. alasan penolakan / hasil tindak lanjut">{{ old('catatan') }}</textarea>
                    <x-ferr for="catatan" pesan="Catatan maksimal 500 karakter." />
                    <div class="form-text"><i class="bi bi-eye"></i> Catatan dan tanggapan terlihat oleh pelapor di halaman cek status.</div>
                  </div>
                  <button type="submit" class="btn btn-soft w-100 d-inline-flex align-items-center justify-content-center gap-2">
                    <i class="bi bi-check2"></i> Simpan Status
                  </button>
                </form>
              </div>
            </div>

            <div class="card">
              <div class="card-header">
                <h2 class="card-title">Info Tiket</h2>
              </div>
              <div class="card-body py-1">
                <div class="info-row">
                  <span class="info-row__icon tint-amber"><i class="bi {{ $p->ikon_kategori }}"></i></span>
                  <div>
                    <div class="info-row__label">Kategori</div>
                    <div class="info-row__value">{{ $p->kategori }}</div>
                  </div>
                </div>
                <div class="info-row">
                  <span class="info-row__icon tint-blue"><i class="bi bi-signpost-split-fill"></i></span>
                  <div>
                    <div class="info-row__label">Dusun</div>
                    <div class="info-row__value">{{ $p->dusun?->nama ?? '-' }}</div>
                  </div>
                </div>
                <div class="info-row">
                  <span class="info-row__icon tint-green"><i class="bi bi-calendar3"></i></span>
                  <div>
                    <div class="info-row__label">Tanggal Lapor</div>
                    <div class="info-row__value">{{ $p->tanggal_lapor->translatedFormat('d F Y') }}</div>
                  </div>
                </div>
                <div class="info-row">
                  <span class="info-row__icon tint-purple"><i class="bi bi-chat-left-dots-fill"></i></span>
                  <div>
                    <div class="info-row__label">Jumlah Tanggapan</div>
                    <div class="info-row__value">{{ $p->tanggapan->count() }}</div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
@endsection

@push('scripts')
  <script src="{{ asset('assets/js/pengaduan.js') }}"></script>
@endpush

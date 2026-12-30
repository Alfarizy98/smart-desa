@extends('layouts.app')

@section('title', 'SOTK Pemerintah Desa — Smart Desa')

@push('styles')
  <link href="{{ asset('assets/css/sotk.css') }}?v={{ filemtime(public_path('assets/css/sotk.css')) }}" rel="stylesheet" />
@endpush

@php
  $err = fn (string $f) => $errors->has($f) ? 'is-invalid' : '';
@endphp

@section('content')

        <div class="page-head">
          <div>
            <h1 id="pageTitle">SOTK <span>Pemerintah Desa</span></h1>
            <p id="pageSubtitle">Isi bagan Struktur Organisasi &amp; Tata Kerja yang tampil di situs publik desa.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('web.sotk') }}" target="_blank" rel="noopener" class="btn btn-soft d-inline-flex align-items-center gap-2"><i class="bi bi-box-arrow-up-right"></i> Lihat di Situs Publik</a>
            <a href="{{ route('beranda') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali</a>
          </div>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}
          </div>
        @endif

        @if ($errors->any())
          <div class="alert alert-danger" role="alert">
            <strong><i class="bi bi-exclamation-triangle-fill"></i> Periksa kembali isian Anda:</strong>
            <ul class="mb-0 mt-1">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
          </div>
        @endif

        <ul class="nav nav-pills sd-pill-tabs gap-2 mb-3" role="tablist">
          <li class="nav-item" role="presentation">
            <button class="nav-link active" id="tab-form" data-bs-toggle="pill" data-bs-target="#pane-form" type="button" role="tab" aria-controls="pane-form" aria-selected="true"><i class="bi bi-pencil-square"></i> Isian Data</button>
          </li>
          <li class="nav-item" role="presentation">
            <button class="nav-link" id="tab-bagan" data-bs-toggle="pill" data-bs-target="#pane-bagan" type="button" role="tab" aria-controls="pane-bagan" aria-selected="false"><i class="bi bi-diagram-3"></i> Pratinjau Bagan</button>
          </li>
        </ul>

        <div class="tab-content">
          {{-- ======================= ISIAN DATA ======================= --}}
          <div class="tab-pane fade show active" id="pane-form" role="tabpanel" aria-labelledby="tab-form">
            <form id="dataForm" method="post" enctype="multipart/form-data" novalidate data-mode="edit" data-entity="SOTK" data-title-html="Pemerintah Desa"
                  action="{{ route('sotk.update') }}">
              @csrf
              @method('PUT')
              <div class="form-layout">
                <nav class="form-nav" aria-label="Navigasi bagian form">
                  <div class="form-nav__title">Bagian</div>
                  @foreach ($kelompokSotk as $kunci => [$judul, $ikon])
                    <a href="#sec-{{ $kunci }}" data-nav @class(['active' => $loop->first])><i class="bi {{ $ikon }}"></i> {{ $judul }}</a>
                  @endforeach
                </nav>
                <div>
                  <div class="form-hint mb-3"><i class="bi bi-info-circle"></i>
                    Kepala desa, sekretaris, kaur, kasi, dan kepala dusun diambil <b>otomatis</b> dari modul
                    <a href="{{ route('pemerintah-desa.index') }}">Pemerintah Desa</a> (status Aktif). Jumlah kepala dusun pada bagan mengikuti data di sana;
                    di sini Anda hanya bisa menambahkan No. HP/WhatsApp dan foto khusus bagan.
                    <b>Staf Kasi</b> juga otomatis bila di Pemerintah Desa ada perangkat berjabatan Staf Kasi (boleh lebih dari satu).
                    Ketua BPD, cleaning service, dan staf yang belum punya perangkat diisi di sini.
                    Staf yang <b>lowong tidak ditampilkan</b> di bagan.
                  </div>

                  @foreach ($kelompokSotk as $kunci => [$judul, $ikon, $daftarSlot])
                    <section class="card form-section mb-3" id="sec-{{ $kunci }}">
                      <div class="card-header"><span class="form-section__icon tint-{{ ['pimpinan' => 'amber', 'teknis' => 'blue', 'sekretariat' => 'green', 'kewilayahan' => 'purple'][$kunci] }}"><i class="bi {{ $ikon }}"></i></span><div class="form-section__meta"><strong>{{ $judul }}</strong><small>{{ count($daftarSlot) }} kotak bagan</small></div></div>
                      <div class="card-body"><div class="row g-3">
                        @if (! $daftarSlot)
                          <div class="col-12 text-muted-2 small">Belum ada jabatan kepala dusun. Tambahkan di <a href="{{ route('jabatan.index') }}">master Jabatan</a>, lalu isi pemegangnya di <a href="{{ route('pemerintah-desa.index') }}">Pemerintah Desa</a>.</div>
                        @endif
                        @foreach ($daftarSlot as $kode)
                          @php
                            $s = $slot[$kode];
                            $o = fn (string $f, $d = null) => old("slot.$kode.$f", $d);
                            $otomatis = $s->isOtomatis();
                            $lowong = $otomatis ? $s->isLowong() : (bool) $o('kosong', $s->kosong);
                            $tertaut = ! $otomatis && $o('pemerintah_desa_id', $s->pemerintah_desa_id);
                            $idp = 'sl-'.$kode;
                          @endphp
                          <div class="col-md-6 col-xxl-4">
                            <div class="sotk-slot @if ($lowong) is-lowong @endif" data-slot-form="{{ $kode }}">
                              <div class="sotk-slot__kepala">
                                <div class="text-truncate"><span class="sotk-slot__judul" data-judul>{{ $o('jabatan', $s->jabatan) }}</span></div>
                                @if ($otomatis)
                                  <span class="badge-soft {{ $lowong ? 'is-inactive' : 'is-active' }} flex-shrink-0">{{ $lowong ? 'Lowong' : 'Otomatis' }}</span>
                                @else
                                <div class="form-check form-switch m-0 flex-shrink-0">
                                  <input type="hidden" name="slot[{{ $kode }}][kosong]" value="0" />
                                  <input class="form-check-input js-lowong" type="checkbox" role="switch" id="{{ $idp }}-kosong" name="slot[{{ $kode }}][kosong]" value="1" @checked($lowong) />
                                  <label class="form-check-label small" for="{{ $idp }}-kosong">Lowong</label>
                                </div>
                                @endif
                              </div>
                              @if ($otomatis && $lowong)
                                <p class="small text-muted-2 mb-2">Belum ada perangkat aktif dengan jabatan ini. Bagan menampilkan (LOWONG).</p>
                                <a class="btn btn-soft btn-sm" href="{{ route('pemerintah-desa.create') }}"><i class="bi bi-person-plus"></i> Tambah Perangkat</a>
                              @else
                              <div class="sotk-slot__isi row g-2">
                                @if ($otomatis)
                                <div class="col-12">
                                  <input type="hidden" name="slot[{{ $kode }}][pemerintah_desa_id]" value="{{ $s->pemerintah_desa_id }}" />
                                  <input type="hidden" value="{{ $s->jabatan }}" data-f="jabatan" />
                                  <input type="hidden" value="{{ $s->nama }}" data-f="nama" />
                                  <input type="hidden" value="{{ $s->nipd }}" data-f="nipd" />
                                  <div class="fw-semibold">{{ $s->nama }}</div>
                                  <div class="small text-muted-2">NIPD {{ $s->nipd ?: '-' }} · <a href="{{ route('pemerintah-desa.edit', $s->pemerintah_desa_id) }}">Ubah di Pemerintah Desa</a></div>
                                </div>
                                @else
                                <div class="col-12">
                                  <label class="form-label req" for="{{ $idp }}-jabatan">Jabatan</label>
                                  <input type="text" class="form-control form-control-sm {{ $err("slot.$kode.jabatan") }}" id="{{ $idp }}-jabatan" name="slot[{{ $kode }}][jabatan]" value="{{ $o('jabatan', $s->jabatan) }}" maxlength="100" required data-f="jabatan" />
                                  <x-ferr for="slot.{{ $kode }}.jabatan" pesan="Jabatan wajib diisi." />
                                </div>
                                <div class="col-12">
                                  <label class="form-label" for="{{ $idp }}-pd">Ambil dari Perangkat Desa</label>
                                  <select class="form-select form-select-sm js-perangkat {{ $err("slot.$kode.pemerintah_desa_id") }}" id="{{ $idp }}-pd" name="slot[{{ $kode }}][pemerintah_desa_id]">
                                    <option value="">— Tidak ditautkan —</option>
                                    @foreach ($perangkat as $p)
                                      <option value="{{ $p->id }}" data-nama="{{ $p->nama_lengkap }}" data-nipd="{{ $p->nipd }}" data-foto="{{ $p->foto ? $p->foto_url : '' }}" @selected((string) $o('pemerintah_desa_id', $s->pemerintah_desa_id) === (string) $p->id)>{{ $p->nama_lengkap }} — {{ $p->jabatan?->nama }}</option>
                                    @endforeach
                                  </select>
                                  <x-ferr for="slot.{{ $kode }}.pemerintah_desa_id" />
                                </div>
                                <div class="col-12">
                                  <label class="form-label req" for="{{ $idp }}-nama">Nama Lengkap &amp; Gelar</label>
                                  <input type="text" class="form-control form-control-sm {{ $err("slot.$kode.nama") }}" id="{{ $idp }}-nama" name="slot[{{ $kode }}][nama]" value="{{ $o('nama', $s->nama) }}" maxlength="150" placeholder="mis. Irvandy L. Bonggalotong, S.T." @required(! $lowong) @readonly($tertaut) data-f="nama" />
                                  <x-ferr for="slot.{{ $kode }}.nama" pesan="Nama wajib diisi, atau centang Lowong." />
                                </div>
                                <div class="col-6">
                                  <label class="form-label" for="{{ $idp }}-nipd">NIPD</label>
                                  <input type="text" class="form-control form-control-sm mono {{ $err("slot.$kode.nipd") }}" id="{{ $idp }}-nipd" name="slot[{{ $kode }}][nipd]" value="{{ $o('nipd', $s->nipd) }}" maxlength="30" @readonly($tertaut) data-f="nipd" />
                                  <x-ferr for="slot.{{ $kode }}.nipd" />
                                </div>
                                @endif
                                <div class="{{ $otomatis ? 'col-12' : 'col-6' }}">
                                  <label class="form-label" for="{{ $idp }}-hp">No. HP / WA</label>
                                  <input type="tel" class="form-control form-control-sm mono {{ $err("slot.$kode.hp") }}" id="{{ $idp }}-hp" name="slot[{{ $kode }}][hp]" value="{{ $o('hp', $s->hp) }}" maxlength="20" pattern="\+?[0-9 ().\-]{8,20}" placeholder="0852-xxxx-xxxx" data-f="hp" />
                                  <x-ferr for="slot.{{ $kode }}.hp" pesan="Nomor HP 8–20 digit angka." />
                                </div>
                                <div class="col-12">
                                  <div class="sotk-slot__foto">
                                    <img id="{{ $idp }}-pratinjau" src="{{ $s->foto_url }}" alt="Pratinjau foto {{ mb_strtolower($s->jabatan) }}" data-asli="{{ $s->foto_url }}" />
                                    <div class="min-w-0">
                                      <label class="btn btn-soft btn-sm mb-1" for="{{ $idp }}-foto"><i class="bi bi-upload"></i> {{ $s->punya_foto ? 'Ganti Foto' : 'Unggah Foto' }}</label>
                                      <input type="file" id="{{ $idp }}-foto" name="foto[{{ $kode }}]" accept="image/*" class="d-none js-photo {{ $err("foto.$kode") }}" data-preview="#{{ $idp }}-pratinjau" />
                                      @if ($s->punya_foto)
                                        <div class="form-check small mb-0">
                                          <input class="form-check-input" type="checkbox" id="{{ $idp }}-hapus" name="slot[{{ $kode }}][hapus_foto]" value="1" />
                                          <label class="form-check-label" for="{{ $idp }}-hapus">Hapus foto</label>
                                        </div>
                                      @else
                                        <div class="photo-upload__hint">JPG/PNG potret, maks. 2 MB.</div>
                                      @endif
                                      <x-ferr for="foto.{{ $kode }}" />
                                    </div>
                                  </div>
                                </div>
                              </div>
                              @endif
                            </div>
                          </div>
                        @endforeach
                      </div></div>
                    </section>
                  @endforeach

                  <div class="form-actionbar">
                    <span class="status-msg" id="statusMsg"><i class="bi bi-info-circle"></i> Tanda <span class="text-danger fw-bold">*</span> wajib diisi. Maks. 20 foto baru per simpan.</span>
                    <div class="d-flex gap-2">
                      <button type="reset" class="btn btn-ghost">Batalkan Perubahan</button>
                      <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-save"></i> <span id="submitText">Simpan Perubahan</span></button>
                    </div>
                  </div>
                </div>
              </div>
            </form>
          </div>

          {{-- ======================= PRATINJAU BAGAN ======================= --}}
          <div class="tab-pane fade" id="pane-bagan" role="tabpanel" aria-labelledby="tab-bagan">
            <div class="card sotk-pratinjau">
              <div class="card-body">
                <div class="form-hint mb-3"><i class="bi bi-eye"></i> Pratinjau mengikuti isian yang sedang diketik (belum tersimpan). Tampilan ini sama dengan halaman publik.</div>
                @include('sotk._bagan', ['slot' => $slot])
              </div>
            </div>
          </div>
        </div>
@endsection

@push('scripts')
  <script src="{{ asset('assets/js/form-ux.js') }}"></script>
  <script src="{{ asset('assets/js/sotk-bagan.js') }}?v={{ filemtime(public_path('assets/js/sotk-bagan.js')) }}"></script>
  <script src="{{ asset('assets/js/sotk-form.js') }}?v={{ filemtime(public_path('assets/js/sotk-form.js')) }}"></script>
@endpush

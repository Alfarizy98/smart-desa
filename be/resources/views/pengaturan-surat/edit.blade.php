@extends('layouts.app')

@section('title', 'Smart Desa — Pengaturan Umum Surat')

@php
  $desa = \App\Models\IdentitasDesa::ambil();
  // Tab aktif: setelah simpan (?tab=) atau setelah error validasi (old bagian)
  // error validasi modal kode isian (_modal) → kembali ke tab Kode Isian
  $t = old('_modal') ? 'kode-isian' : old('bagian', request('tab'));
  $tab = in_array($t, ['footer', 'kode-isian', 'tte'], true) ? $t : 'header';
  $bagian = [
      'header' => ['Header', 'bi-layout-text-window', 'tinggi_header_cm', 'template_header', 'tplHeader', 'hTinggi',
          'Kop surat. Dipakai template lewat kode <code>[kop_surat]</code> — kode isian di dalamnya (mis. <code>[nama_desa]</code>) diisi otomatis saat surat dicetak.'],
      'footer' => ['Footer', 'bi-layout-text-window-reverse', 'tinggi_footer_cm', 'template_footer', 'tplFooter', 'fTinggi',
          'Footer di bagian bawah surat. Dipakai template lewat kode <code>[footer_surat]</code>.'],
  ];
@endphp

@section('content')

            <div class="page-head">
                <div>
                    <h1>Pengaturan Umum <span>Surat</span></h1>
                    <p>Atur template header, footer, kode isian, tanda tangan elektronik, dan spesifikasi surat {{ $desa->sebutan_desa }} {{ $desa->nama_desa }}.</p>
                </div>
                <a href="{{ route('jenis-surat.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2">
                    <i class="bi bi-arrow-left"></i> Kembali ke Daftar Surat
                </a>
            </div>

            @if (session('sukses'))
              <div class="alert alert-success d-flex align-items-center gap-2" role="alert">
                <i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}
              </div>
            @endif

            <script type="application/json" id="kodeIsianData">@json($kodeIsian)</script>

            <div class="card">
                <div class="card-header p-0 border-0">
                    <ul class="nav nav-tabs sd-tabs w-100 px-3" id="pengaturanTab" role="tablist">
                        @foreach ($bagian as $key => [$label, $ikon])
                            <li class="nav-item" role="presentation">
                                <button class="nav-link @if ($tab === $key) active @endif" id="tab-{{ $key }}" data-bs-toggle="tab"
                                        data-bs-target="#pane-{{ $key }}" type="button" role="tab" aria-controls="pane-{{ $key }}"
                                        aria-selected="{{ $tab === $key ? 'true' : 'false' }}">
                                    <i class="bi {{ $ikon }} me-1"></i> {{ $label }}
                                </button>
                            </li>
                        @endforeach
                        <li class="nav-item" role="presentation">
                            <button class="nav-link @if ($tab === 'kode-isian') active @endif" id="tab-kode-isian" data-bs-toggle="tab"
                                    data-bs-target="#pane-kode-isian" type="button" role="tab" aria-controls="pane-kode-isian"
                                    aria-selected="{{ $tab === 'kode-isian' ? 'true' : 'false' }}">
                                <i class="bi bi-braces me-1"></i> Kode Isian
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link @if ($tab === 'tte') active @endif" id="tab-tte" data-bs-toggle="tab"
                                    data-bs-target="#pane-tte" type="button" role="tab" aria-controls="pane-tte"
                                    aria-selected="{{ $tab === 'tte' ? 'true' : 'false' }}">
                                <i class="bi bi-qr-code me-1"></i> Tanda Tangan Elektronik
                            </button>
                        </li>
                    </ul>
                </div>
                <div class="tab-content">
                    @foreach ($bagian as $key => [$label, $ikon, $fTinggi, $fTemplate, $editorId, $tinggiId, $hint])
                    <div class="tab-pane fade @if ($tab === $key) show active @endif" id="pane-{{ $key }}" role="tabpanel" aria-labelledby="tab-{{ $key }}">
                        <form method="post" action="{{ route('pengaturan-surat.update') }}" novalidate class="js-pengaturan-form" data-label="{{ $label }}">
                            @csrf @method('PUT')
                            <input type="hidden" name="bagian" value="{{ $key }}" />
                            <div class="card-body">
                                <div class="row g-3 mb-3">
                                    <div class="col-12 col-md-4 col-lg-3">
                                        <label class="form-label req" for="{{ $tinggiId }}">Tinggi {{ $label }} Surat</label>
                                        <div class="input-group">
                                            <input type="number" class="form-control @error($fTinggi) is-invalid @enderror" id="{{ $tinggiId }}" name="{{ $fTinggi }}"
                                                   value="{{ old($fTinggi, $pengaturan->{$fTinggi}) }}" min="0.5" max="10" step="0.5" required />
                                            <span class="input-group-text">cm</span>
                                            <x-ferr for="{{ $fTinggi }}" pesan="Tinggi 0,5–10 cm." />
                                        </div>
                                    </div>
                                </div>
                                <label class="form-label" for="{{ $editorId }}">Template {{ $label }} Surat</label>
                                <textarea id="{{ $editorId }}" name="{{ $fTemplate }}" class="js-tpl-editor"
                                          data-standar="{{ $standar[$key] }}">{{ old($fTemplate, $pengaturan->{$fTemplate}) }}</textarea>
                                <div class="form-hint mt-2">{!! $hint !!} Gunakan tombol <strong>Kode Isian</strong> pada toolbar untuk menyisipkan data dinamis.</div>
                            </div>
                            <div class="card-body border-top d-flex flex-wrap justify-content-between gap-2">
                                <button class="btn btn-ghost d-inline-flex align-items-center gap-2" type="button" data-reset-editor="#{{ $editorId }}">
                                    <i class="bi bi-arrow-counterclockwise"></i> Kembalikan Standar
                                </button>
                                <div class="d-flex gap-2">
                                    <a href="{{ route('jenis-surat.index') }}" class="btn btn-ghost">Batal</a>
                                    <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="submit">
                                        <i class="bi bi-save"></i> Simpan {{ $label }}
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                    @endforeach
                    <div class="tab-pane fade @if ($tab === 'kode-isian') show active @endif" id="pane-kode-isian" role="tabpanel" aria-labelledby="tab-kode-isian">
                        @include('pengaturan-surat._kode-isian')
                    </div>
                    <div class="tab-pane fade @if ($tab === 'tte') show active @endif" id="pane-tte" role="tabpanel" aria-labelledby="tab-tte">
                        @include('pengaturan-surat._tte')
                    </div>
                </div>
            </div>
@endsection

@push('modals')
  @include('pengaturan-surat._kode-isian-modal')
  @include('pengaturan-surat._tte-modal')
@endpush

@push('scripts')
  <script src="https://cdn.jsdelivr.net/npm/tinymce@6.8.5/tinymce.min.js"></script>
  <script src="{{ asset('assets/js/surat-kode-isian.js') }}?v={{ filemtime(public_path('assets/js/surat-kode-isian.js')) }}"></script>
  <script src="{{ asset('assets/js/surat-pengaturan-umum.js') }}?v={{ filemtime(public_path('assets/js/surat-pengaturan-umum.js')) }}"></script>
@endpush

@extends('layouts.app')

@section('title', 'Template '.$jenis->nama.' — Smart Desa')

@section('content')

        <div class="page-head">
          <div>
            <h1>Template <span>Surat</span></h1>
            <p><strong>{{ $jenis->nama }}</strong> · <span class="mono">{{ $jenis->kode_klasifikasi }}</span>
              · <span class="badge-soft {{ $jenis->isSistem() ? 'is-inactive' : 'is-pending' }}">{{ $jenis->sumber }}</span>
              <span class="badge-soft {{ $jenis->aktif ? 'is-active' : 'is-inactive' }}">{{ $jenis->aktif ? 'Aktif' : 'Nonaktif' }}</span></p>
          </div>
          <a href="{{ route('jenis-surat.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali</a>
        </div>

        @if (session('sukses'))
          <div class="alert alert-success d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-check-circle-fill"></i> {{ session('sukses') }}
          </div>
        @endif

        @if ($jenis->isSistem())
          <div class="alert alert-info d-flex flex-wrap align-items-center gap-2" role="alert">
            <i class="bi bi-lock-fill"></i> Template bawaan <strong>Sistem</strong> hanya bisa dilihat. Duplikat untuk membuat versi yang bisa diubah.
            <form method="post" action="{{ route('jenis-surat.duplikat', $jenis) }}" class="ms-auto">
              @csrf
              <button class="btn btn-soft btn-sm d-inline-flex align-items-center gap-1" type="submit"><i class="bi bi-copy"></i> Duplikat</button>
            </form>
          </div>
        @endif

        {{-- Daftar kode isian sistem (App\Support\KodeIsian) → menu "Kode Isian" TinyMCE + panel samping --}}
        <script type="application/json" id="kodeIsianData">@json($kodeIsian)</script>

        <form id="templateForm" method="post" action="{{ route('jenis-surat.template.update', $jenis) }}" data-nama="{{ $jenis->nama }}">
          @csrf
          @method('PUT')
          <div class="row g-3">
            <div class="col-xl-9">
              <div class="card">
                <div class="card-header">
                  <h2 class="card-title"><i class="bi bi-file-earmark-code text-success me-1"></i> Isi Template</h2>
                  <span class="text-muted-2 small">Sisipkan data otomatis lewat menu <strong>Kode Isian</strong></span>
                </div>
                <div class="card-body">
                  <textarea id="templateEditor" name="template_html" @if ($jenis->isSistem()) data-readonly @endif>{{ old('template_html', $jenis->template_html) }}</textarea>
                  <x-ferr for="template_html" />
                </div>
              </div>
            </div>

            <div class="col-xl-3">
              <div class="card mb-3">
                <div class="card-header"><h2 class="card-title"><i class="bi bi-braces text-success me-1"></i> Kode di Template</h2></div>
                <div class="card-body">
                  <div id="kodeTerpakai" class="d-flex flex-wrap gap-1 small text-muted-2">Memuat…</div>
                  <div class="form-hint mt-2"><span class="badge-soft is-pending">kuning</span> = kode di luar daftar sistem — tetap tampil apa adanya saat cetak sampai didaftarkan sebagai kode isian kustom.</div>
                </div>
              </div>
              <div class="card">
                <div class="card-header"><h2 class="card-title"><i class="bi bi-list-ul text-success me-1"></i> Daftar Kode Isian</h2></div>
                <div class="card-body p-2" id="kodeDaftar" style="max-height:520px; overflow:auto;">
                  {{-- diisi surat-template.js; klik kode = sisipkan ke editor --}}
                </div>
              </div>
            </div>
          </div>

          <div class="form-actionbar">
            <span class="status-msg" id="statusMsg"><i class="bi bi-info-circle"></i> Kode <span class="mono">[kode]</span> diganti data nyata saat surat dicetak.</span>
            <div class="d-flex gap-2">
              <a href="{{ route('jenis-surat.index') }}" class="btn btn-ghost">{{ $jenis->isSistem() ? 'Kembali' : 'Batal' }}</a>
              <button class="btn btn-soft d-inline-flex align-items-center gap-2 js-print-surat" type="button"><i class="bi bi-printer"></i> Pratinjau</button>
              @unless ($jenis->isSistem())
                <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2"><i class="bi bi-save"></i> Simpan Template</button>
              @endunless
            </div>
          </div>
        </form>

        <!-- Lembar cetak: tampil hanya saat print; isinya disalin dari editor -->
        <article class="letter-sheet print-sheet" id="printSheet" aria-hidden="true"></article>
@endsection

@push('scripts')
  <script src="https://cdn.jsdelivr.net/npm/tinymce@6.8.5/tinymce.min.js"></script>
  <script src="{{ asset('assets/js/surat-template.js') }}"></script>
@endpush

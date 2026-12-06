@extends('layouts.app')

@section('title', 'Editor '.$jenis->nama.' — Smart Desa')

@section('content')

        <div class="page-head">
          <div>
            <h1>Editor <span>Surat</span></h1>
            <p>Langkah 3 dari 3 — <strong>{{ $jenis->nama }}</strong> · <span class="mono">{{ $noSurat }}</span>
              · {{ $pemohon?->nama ?? 'Pemohon tidak ditemukan' }}</p>
          </div>
          <a href="{{ route('cetak-surat.form', $jenis) }}" class="btn btn-ghost d-inline-flex align-items-center gap-2">
            <i class="bi bi-arrow-left"></i> Kembali ke Data Surat
          </a>
        </div>

        <form id="editorForm" method="post" action="{{ route('cetak-surat.terbit', $jenis) }}" data-mode="add"
              data-ringkas="{{ $noSurat }} — {{ $pemohon?->nama }}">
          @csrf
          <div class="card">
            <div class="card-header">
              <h2 class="card-title"><i class="bi bi-file-earmark-text text-success me-1"></i> Dokumen Surat</h2>
              <span class="text-muted-2 small">Kode isian sudah diganti data — sunting akhir sebelum dicetak / diarsipkan</span>
            </div>
            <div class="card-body">
              {{-- Hasil SuratMerge (sudah di-escape per nilai); disunting lalu disimpan apa adanya --}}
              <textarea id="suratEditor" name="isi_html">{{ $isi }}</textarea>
              <x-ferr for="isi_html" />
            </div>
          </div>

          <div class="form-actionbar">
            <span class="status-msg" id="statusMsg"><i class="bi bi-info-circle"></i> Periksa kembali isi surat sebelum dicetak / diarsipkan.</span>
            <div class="d-flex gap-2">
              <a href="{{ route('cetak-surat.form', $jenis) }}" class="btn btn-ghost">Kembali</a>
              <button class="btn btn-soft d-inline-flex align-items-center gap-2 js-print-surat" type="button">
                <i class="bi bi-printer"></i> Pratinjau &amp; Cetak
              </button>
              <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2">
                <i class="bi bi-save"></i> Simpan ke Arsip
              </button>
            </div>
          </div>
        </form>

        <!-- Lembar cetak: tampil hanya saat print; isinya disalin dari editor -->
        <article class="letter-sheet print-sheet" id="printSheet" aria-hidden="true"></article>
@endsection

@push('scripts')
  <script src="https://cdn.jsdelivr.net/npm/tinymce@6.8.5/tinymce.min.js"></script>
  <script src="{{ asset('assets/js/surat-cetak-editor.js') }}"></script>
@endpush

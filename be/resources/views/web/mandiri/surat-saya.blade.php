{{-- Menu Surat: tab Permohonan (semua pengajuan) & Arsip (surat yang sudah terbit). Hanya data akun ini. --}}
@extends('web.mandiri._tata', ['lebar' => 'dasbor'])

@use('App\Models\PermohonanSurat', 'PS')

@section('title', 'Surat — Layanan Mandiri')

@php
  $atasNama = fn ($r) => $r->penduduk_id !== $akun->penduduk_id ? 'a.n. '.$r->nama_pemohon : null;
  $lencana = fn ($r) => 'ws-status is-'.\Illuminate\Support\Str::slug($r->status_warga);
@endphp

@section('isi')
  <div class="ws-surat-kepala">
    <h1 class="ws-judul-panel mb-0">Surat</h1>
    <a class="ws-btn ws-btn--primary" href="{{ route('web.mandiri.surat.ajukan') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i> Ajukan</a>
  </div>

  <nav class="ws-segmen" aria-label="Jenis daftar surat">
    <a href="{{ route('web.mandiri.surat.saya') }}" @class(['is-kini' => $tab === 'permohonan']) @if ($tab === 'permohonan') aria-current="page"@endif>Permohonan</a>
    <a href="{{ route('web.mandiri.surat.saya', ['tab' => 'arsip']) }}" @class(['is-kini' => $tab === 'arsip']) @if ($tab === 'arsip') aria-current="page"@endif>Arsip</a>
  </nav>

  @if ($data->isEmpty())
    <div class="ws-surat-item ws-surat-item--kosong">
      @if ($tab === 'arsip')
        Belum ada surat yang bisa diunduh. Surat muncul di sini setelah ditandatangani dan diunggah petugas desa.
      @else
        Belum ada permohonan. <a class="ws-tautan" href="{{ route('web.mandiri.surat.ajukan') }}">Ajukan surat</a>
      @endif
    </div>
  @endif

  @foreach ($data as $r)
    @if ($tab === 'arsip')
      {{-- Arsip: surat terbit yang PDF bertanda tangannya sudah tersedia --}}
      <div class="ws-surat-item">
        <div class="ws-surat-item__baris">
          <div>
            <strong>{{ $r->nama_surat }}</strong>
            <span class="ws-surat-item__waktu">{{ $r->tanggal->translatedFormat('d F Y') }} {{ $r->created_at?->format('H:i:s') }}@if ($r->no_surat) · No. {{ $r->no_surat }}@endif @if ($atasNama($r)) · {{ $atasNama($r) }}@endif</span>
            @if ($r->penandatangan)<span class="ws-surat-item__waktu">Ditandatangani {{ mb_strtoupper($r->penandatangan) }}</span>@endif
          </div>
          <span class="ws-status is-selesai">Selesai</span>
        </div>
        <div class="ws-surat-item__aksi">
          <a class="ws-surat-item__lihat" href="{{ route('web.mandiri.surat.arsip', [$r->id, 'lihat']) }}" target="_blank" rel="noopener"
             data-pratinjau="{{ $r->nama_surat }}{{ $r->no_surat ? ' · No. '.$r->no_surat : '' }}" data-unduh-url="{{ route('web.mandiri.surat.arsip', [$r->id, 'unduh']) }}"><i class="bi bi-eye-fill" aria-hidden="true"></i> Lihat</a>
          <a class="ws-surat-item__unduh" href="{{ route('web.mandiri.surat.arsip', [$r->id, 'unduh']) }}" data-unduh><i class="bi bi-download" aria-hidden="true"></i> Unduh PDF</a>
        </div>
      </div>
    @else
      {{-- Permohonan: ketuk untuk melihat tahap, catatan petugas, dan aksi --}}
      <details class="ws-surat-item" id="permohonan-{{ $r->id }}">
        <summary class="ws-surat-item__baris">
          <div>
            <strong>{{ $r->nama_surat }}</strong>
            <span class="ws-surat-item__waktu">Diajukan {{ $r->tanggal_kirim->translatedFormat('d F Y H:i:s') }}@if ($atasNama($r)) · {{ $atasNama($r) }}@endif</span>
          </div>
          <span class="{{ $lencana($r) }}">{{ $r->status_warga }}</span>
        </summary>
        <div class="ws-surat-item__rinci">
          <div class="ws-meta">
            @if ($r->no_antrean)<span>No. pengajuan {{ $r->no_antrean }}</span>@endif
            @if ($r->keperluan)<span>Keperluan: {{ $r->keperluan }}</span>@endif
          </div>
          @if ($r->status !== PS::DIBATALKAN)
            @include('web.mandiri._progres')
          @endif
          @if ($r->status === PS::BELUM_LENGKAP)
            <div class="ws-perbaiki"><strong>Perlu diperbaiki:</strong> {{ $r->catatan ?: 'Hubungi kantor desa.' }}</div>
          @elseif ($r->catatan)
            <p class="ws-teks mb-0">{{ $r->catatan }}</p>
          @endif
          @if ($r->lampiran->isNotEmpty())
            <div class="ws-lampiran">
              <strong>Lampiran terkirim ke petugas</strong>
              <ul>@foreach ($r->lampiran as $l)<li><i class="bi bi-paperclip" aria-hidden="true"></i> {{ $l->nama }} <span>· {{ $l->jenis }}</span></li>@endforeach</ul>
            </div>
          @endif
          @if ($r->warga_akun_id === $akun->id && $r->bisaDilampiri())
            @php $bisaPilih = $dokumen->whereNotIn('id', $r->lampiran->pluck('id')); @endphp
            <div class="ws-lampiran ws-lampiran--form">
              <strong>Petugas meminta dokumen?</strong>
              @if ($bisaPilih->isEmpty())
                <p class="mb-0">{{ $dokumen->isEmpty() ? 'Belum ada dokumen tersimpan.' : 'Semua dokumen Anda sudah dilampirkan.' }} <a class="ws-tautan" href="{{ route('web.mandiri.dokumen.tambah') }}">Tambah dokumen</a></p>
              @else
                <form method="post" action="{{ route('web.mandiri.dokumen.lampirkan', $r->id) }}" data-layanan-form>
                  @csrf
                  <p class="mb-1">Pilih dari menu Dokumen untuk dilampirkan ke permohonan ini:</p>
                  @foreach ($bisaPilih as $dk)
                    <div class="form-check">
                      <input class="form-check-input" type="checkbox" name="dokumen[]" value="{{ $dk->id }}" id="lp{{ $r->id }}-{{ $dk->id }}" />
                      <label class="form-check-label" for="lp{{ $r->id }}-{{ $dk->id }}">{{ $dk->nama }} <span>· {{ $dk->jenis }}</span></label>
                    </div>
                  @endforeach
                  <div class="d-flex flex-wrap gap-2 align-items-center mt-2">
                    <button type="submit" class="ws-btn ws-btn--primary ws-btn--kecil"><i class="bi bi-paperclip" aria-hidden="true"></i> Lampirkan</button>
                    <a class="ws-tautan" href="{{ route('web.mandiri.dokumen.tambah') }}">Tambah dokumen baru</a>
                  </div>
                </form>
              @endif
            </div>
          @endif
          @if ($r->bisaDiunduh())
            <a class="ws-btn ws-btn--primary ws-btn--kecil" href="{{ route('web.mandiri.surat.unduh', $r->id) }}" data-unduh><i class="bi bi-download" aria-hidden="true"></i> Unduh Surat</a>
          @elseif ($r->status === PS::SIAP_DIAMBIL)
            <p class="ws-teks mb-0">Surat sudah siap. Ambil di kantor desa dengan membawa KTP.</p>
          @endif
          @if ($r->warga_akun_id === $akun->id && in_array($r->status, [PS::BELUM_LENGKAP, PS::DIPERIKSA, PS::MENUNGGU_TTD], true))
            @if ($r->bisaDibatalkanWarga())
              <form method="post" action="{{ route('web.mandiri.surat.batal', $r->id) }}" data-layanan-form data-konfirmasi="Batalkan pengajuan {{ $r->nama_surat }}?">
                @csrf @method('PUT')
                <button type="submit" class="ws-tautan-tombol">Batalkan pengajuan</button>
              </form>
            @else
              <button type="button" class="ws-tautan-tombol" disabled>Batalkan pengajuan (sudah diproses)</button>
            @endif
          @endif
        </div>
      </details>
    @endif
  @endforeach

  @if ($tab === 'arsip' && $data->isNotEmpty())
    {{-- Pratinjau surat di halaman yang sama (diisi web-layanan.js; tanpa JS tautan Lihat membuka tab baru) --}}
    <div class="modal fade ws-lihat-surat" id="wmPratinjau" tabindex="-1" aria-labelledby="wmPratinjauJudul" aria-hidden="true">
      <div class="modal-dialog modal-xl modal-dialog-centered modal-fullscreen-md-down">
        <div class="modal-content">
          <div class="modal-header">
            <h2 class="modal-title" id="wmPratinjauJudul">Pratinjau surat</h2>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body p-0">
            <iframe title="Pratinjau surat" class="ws-lihat-surat__bingkai"></iframe>
          </div>
          <div class="modal-footer">
            <span class="ws-lihat-surat__ket">Pratinjau tidak tampil di perangkat Anda? Unduh PDF-nya.</span>
            <a class="ws-surat-item__unduh" href="#" data-unduh><i class="bi bi-download" aria-hidden="true"></i> Unduh PDF</a>
          </div>
        </div>
      </div>
    </div>
  @endif

  @if ($data->hasPages())
    <div class="mt-3">{{ $data->onEachSide(1)->links('pagination::bootstrap-5') }}</div>
  @endif
@endsection

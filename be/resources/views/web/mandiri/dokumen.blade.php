{{-- Semua pengajuan surat: siap diunduh → sedang diproses → riwayat. --}}
@extends('web.mandiri._tata', ['lebar' => 'dasbor'])

@use('App\Models\PermohonanSurat', 'PS')

@section('title', 'Dokumen — Layanan Mandiri')

@php
  $siap = $permohonan->where('status', PS::SIAP_DIAMBIL);
  $jalan = $permohonan->whereIn('status', [PS::BELUM_LENGKAP, PS::DIPERIKSA, PS::MENUNGGU_TTD]);
  $selesai = $permohonan->whereIn('status', [PS::SUDAH_DIAMBIL, PS::DIBATALKAN]);
  $atasNama = fn ($r) => $r->penduduk_id !== $akun->penduduk_id ? 'a.n. '.$r->nama_pemohon : null;
@endphp

@section('isi')
  <h1 class="ws-judul-panel">Dokumen</h1>
  <p class="ws-akun__ket">Surat yang sudah ditandatangani bisa diunduh di sini tanpa datang ke kantor desa.</p>

  @if ($permohonan->isEmpty())
    <div class="ws-daftar"><p class="ws-daftar__kosong">Belum ada pengajuan. <a class="ws-tautan" href="{{ route('web.mandiri.surat') }}">Ajukan surat</a></p></div>
  @endif

  @if ($siap->isNotEmpty())
    <section class="ws-blok mt-0" aria-labelledby="dkSiap">
      <h2 id="dkSiap">Surat sudah terbit</h2>
      @foreach ($siap as $r)
        <div class="ws-terbit">
          <div>
            <strong>{{ $r->nama_surat }}</strong>
            <div class="ws-meta">@if ($atasNama($r))<span>{{ $atasNama($r) }}</span>@endif<span>{{ $r->surat?->no_surat ? 'No. '.$r->surat->no_surat : 'No. pengajuan '.$r->no_antrean }}</span></div>
          </div>
          @if ($r->bisaDiunduh())
            <a class="ws-btn ws-btn--primary" href="{{ route('web.mandiri.surat.unduh', $r->id) }}" data-unduh><i class="bi bi-download" aria-hidden="true"></i> Unduh Surat</a>
          @else
            <p class="mb-0">Surat ini diambil di kantor desa. Bawa KTP.</p>
          @endif
        </div>
      @endforeach
    </section>
  @endif

  @if ($jalan->isNotEmpty())
    <section class="ws-blok" aria-labelledby="dkJalan">
      <h2 id="dkJalan">Sedang diproses</h2>
      <div class="ws-daftar">
        @foreach ($jalan as $r)
          <div class="ws-proses">
            <div class="ws-sambut__baris">
              <strong>{{ $r->nama_surat }}</strong>
              <span class="ws-status is-{{ \Illuminate\Support\Str::slug($r->status_warga) }}">{{ $r->status_warga }}</span>
            </div>
            <div class="ws-meta">@if ($atasNama($r))<span>{{ $atasNama($r) }}</span>@endif<span>{{ $r->tanggal_kirim->translatedFormat('d F Y') }}</span>@if ($r->no_antrean)<span>No. {{ $r->no_antrean }}</span>@endif</div>
            @include('web.mandiri._progres')
            @if ($r->status === PS::BELUM_LENGKAP)
              <div class="ws-perbaiki"><strong>Perlu diperbaiki:</strong> {{ $r->catatan ?: 'Hubungi kantor desa.' }}</div>
              @if ($r->bisaDibatalkanWarga() && $r->warga_akun_id === $akun->id)<p class="ws-teks">Batalkan pengajuan ini, lalu ajukan lagi dengan data yang benar.</p>@endif
            @else
              <p class="ws-teks text-muted">{{ $r->status === PS::MENUNGGU_TTD ? 'Surat sudah dibuat dan menunggu tanda tangan.' : 'Petugas memeriksa pengajuan Anda.'.($r->jenisSurat?->estimasi ? ' Estimasi '.$r->jenisSurat->estimasi.'.' : '') }}</p>
            @endif
            @if ($r->warga_akun_id === $akun->id)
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
        @endforeach
      </div>
    </section>
  @endif

  @if ($selesai->isNotEmpty())
    <section class="ws-blok" aria-labelledby="dkRiwayat">
      <h2 id="dkRiwayat">Riwayat</h2>
      <div class="ws-daftar">
        @foreach ($selesai as $r)
          <div class="ws-pesan">
            <span class="ws-ikon-kotak" aria-hidden="true"><i class="bi {{ $r->status === PS::DIBATALKAN ? 'bi-x-circle' : 'bi-file-earmark-check' }}"></i></span>
            <span class="ws-pesan__isi">
              <strong>{{ $r->nama_surat }}</strong>
              <span><span class="ws-status is-{{ \Illuminate\Support\Str::slug($r->status_warga) }}">{{ $r->status_warga }}</span> {{ $atasNama($r) }} · {{ $r->tanggal_kirim->translatedFormat('d F Y') }}</span>
              @if ($r->catatan)<span>{{ $r->catatan }}</span>@endif
            </span>
            @if ($r->bisaDiunduh())<a class="ws-tautan" href="{{ route('web.mandiri.surat.unduh', $r->id) }}">Unduh lagi</a>@endif
          </div>
        @endforeach
      </div>
    </section>
  @endif
@endsection

{{-- Beranda akun warga: sapaan + pengajuan terakhir, menu layanan, pesan terbaru. --}}
@extends('web.mandiri._tata', ['lebar' => 'dasbor'])

@use('App\Models\PermohonanSurat', 'PS')

@section('title', 'Beranda — Layanan Mandiri')

@php
  $jam = now()->hour;
  $salam = $jam < 11 ? 'pagi' : ($jam < 15 ? 'siang' : ($jam < 18 ? 'sore' : 'malam'));
  $layanan = [
      ['web.mandiri.surat', 'bi-plus-lg', 'Ajukan Surat'],
      ['web.mandiri.dokumen', 'bi-folder2-open', 'Dokumen'],
      ['web.mandiri.biodata', 'bi-person-vcard', 'Biodata'],
      ['web.mandiri.pesan', 'bi-envelope-open', 'Pesan'],
      ['web.pengaduan', 'bi-megaphone', 'Pengaduan'],
      ['web.mandiri.koreksi', 'bi-pencil-square', 'Koreksi Data'],
  ];
@endphp

@section('isi')
  <section class="ws-sambut" aria-labelledby="dbNama">
    <div class="ws-sambut__pita">
      <p>Selamat {{ $salam }},</p>
      <h1 id="dbNama">{{ \Illuminate\Support\Str::title(mb_strtolower($akun->nama)) }}</h1>
    </div>
    <div class="ws-sambut__kartu">
      @if ($terakhir)
        <div class="ws-sambut__baris">
          <span class="ws-sambut__label">Permohonan terakhir</span>
          <span class="ws-status is-{{ \Illuminate\Support\Str::slug($terakhir->status_warga) }}">{{ $terakhir->status_warga }}</span>
        </div>
        <h2>{{ $terakhir->nama_surat }}@if ($terakhir->penduduk_id !== $akun->penduduk_id)<small> a.n. {{ $terakhir->nama_pemohon }}</small>@endif</h2>
        <p class="ws-sambut__waktu">Diperbarui {{ $terakhir->updated_at->translatedFormat('d F Y H.i') }}</p>
        @if ($terakhir->status === PS::DIBATALKAN)
          <p class="ws-teks">{{ $terakhir->catatan ?: 'Pengajuan ini dibatalkan.' }}</p>
        @else
          @include('web.mandiri._progres', ['r' => $terakhir])
        @endif
        @if ($terakhir->status === PS::BELUM_LENGKAP)
          <div class="ws-perbaiki"><strong>Perlu diperbaiki:</strong> {{ $terakhir->catatan ?: 'Hubungi kantor desa.' }}</div>
        @endif
        <div class="ws-sambut__aksi">
          @if ($terakhir->bisaDiunduh())
            <a class="ws-btn ws-btn--primary" href="{{ route('web.mandiri.surat.unduh', $terakhir->id) }}" data-unduh><i class="bi bi-download" aria-hidden="true"></i> Unduh Surat</a>
          @endif
          <a class="ws-tautan" href="{{ route('web.mandiri.dokumen') }}">{{ $siapLain > ($terakhir->bisaDiunduh() && $terakhir->status === PS::SIAP_DIAMBIL ? 1 : 0) ? 'Ada surat lain yang siap diunduh' : 'Lihat semua pengajuan' }}</a>
        </div>
      @else
        <span class="ws-sambut__label">Permohonan terakhir</span>
        <h2>Belum ada pengajuan</h2>
        <p class="ws-sambut__waktu">Ajukan surat dari sini, lalu unduh setelah ditandatangani.</p>
        <div class="ws-sambut__aksi"><a class="ws-btn ws-btn--primary" href="{{ route('web.mandiri.surat') }}">Ajukan Surat</a></div>
      @endif
    </div>
  </section>

  <section class="ws-blok" aria-labelledby="dbLayanan">
    <h2 id="dbLayanan">Layanan</h2>
    <ul class="ws-ubin">
      @foreach ($layanan as [$rute, $ikon, $label])
        <li><a href="{{ route($rute) }}"><span class="ws-ikon-kotak" aria-hidden="true"><i class="bi {{ $ikon }}"></i></span>{{ $label }}</a></li>
      @endforeach
    </ul>
  </section>

  @if ($draf->isNotEmpty())
    <section class="ws-blok" aria-labelledby="dbDraf">
      <h2 id="dbDraf">Belum dikirim</h2>
      <div class="ws-daftar">
        @foreach ($draf as $d)
          <div class="ws-pesan">
            <span class="ws-ikon-kotak" aria-hidden="true"><i class="bi bi-file-earmark-text"></i></span>
            <span class="ws-pesan__isi"><strong>{{ $d->jenisSurat->nama }}</strong><span>Draf{{ $d->pemohon ? ' a.n. '.$d->pemohon->nama : '' }} · {{ $d->updated_at->translatedFormat('d F Y H.i') }}</span></span>
            <span class="ws-aksi">
              <a class="ws-tautan" href="{{ route('web.mandiri.surat.isi', [$d->jenis_surat_id, $d->keperluan ? 2 : 1]) }}">Lanjutkan</a>
              <form method="post" action="{{ route('web.mandiri.surat.draf.hapus', $d->jenis_surat_id) }}" data-layanan-form data-konfirmasi="Hapus draf {{ $d->jenisSurat->nama }}?">
                @csrf @method('DELETE')
                <button type="submit" class="ws-tautan-tombol">Hapus</button>
              </form>
            </span>
          </div>
        @endforeach
      </div>
    </section>
  @endif

  <section class="ws-blok" aria-labelledby="dbPesan">
    <div class="ws-blok__kepala">
      <h2 id="dbPesan">Pesan terbaru</h2>
      <a href="{{ route('web.mandiri.pesan') }}">Lihat semua</a>
    </div>
    <div class="ws-daftar">
      @forelse ($pesan as $m)
        @include('web.mandiri._pesan-item', ['ringkas' => true])
      @empty
        <p class="ws-daftar__kosong">Belum ada pesan. Kabar dari petugas tentang surat dan pengaduan Anda muncul di sini.</p>
      @endforelse
    </div>
  </section>
@endsection

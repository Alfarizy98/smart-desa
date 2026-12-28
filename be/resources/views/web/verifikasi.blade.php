@extends('layouts.web')

@section('title', $tte ? 'Verifikasi '.$tte->kode : 'Verifikasi Keaslian Surat')
@push('meta')<meta name="robots" content="noindex, nofollow" />@endpush

@php
  use App\Models\TteDokumen;
  $utuh = $tte?->integritasCatatan();          // true/false untuk TTE Web, null untuk BSrE
  $keadaan = match (true) {
      ! $tte => 'kosong',
      $utuh === false => 'rusak',
      ! $tte->isSah() => 'dicabut',
      default => 'sah',
  };
  $wib = fn ($t) => $t?->timezone(config('app.timezone'))->translatedFormat('d F Y, H:i').' '.(config('app.timezone') === 'Asia/Jakarta' ? 'WIB' : '');
@endphp

@section('content')
  <section class="ws-band ws-band--rata">
    <div class="container">
      <ol class="ws-crumb" aria-label="Breadcrumb">
        <li><a href="{{ route('web.beranda') }}">Beranda</a></li>
        <li>Verifikasi Surat</li>
      </ol>
      <h1>Verifikasi Keaslian Surat</h1>
      <p>Periksa surat yang ditandatangani secara elektronik oleh pemerintah desa melalui kode atau QR pada surat.</p>
    </div>
  </section>

  <div class="container pt-4 pb-5"><div class="ws-sempit">
    @if ($kode)
      <div @class(['ws-verif', 'is-'.$keadaan]) role="status">
        <div class="ws-verif__kepala">
          @switch ($keadaan)
            @case('sah')
              <i class="bi bi-patch-check-fill" aria-hidden="true"></i>
              <div><strong>Tanda tangan elektronik SAH</strong><span>Surat ini benar diterbitkan dan ditandatangani oleh pemerintah desa.</span></div>
              @break
            @case('dicabut')
              <i class="bi bi-shield-x" aria-hidden="true"></i>
              <div><strong>Tanda tangan elektronik DICABUT</strong><span>Surat dengan kode ini tidak berlaku lagi sejak {{ $wib($tte->dicabut_pada) }}.</span></div>
              @break
            @case('rusak')
              <i class="bi bi-exclamation-octagon-fill" aria-hidden="true"></i>
              <div><strong>Data TTE TIDAK VALID</strong><span>Catatan tanda tangan ini tidak cocok dengan tanda tangan digital desa. Jangan terima surat ini; hubungi kantor desa.</span></div>
              @break
            @default
              <i class="bi bi-question-lg" aria-hidden="true"></i>
              <div><strong>Kode tidak ditemukan</strong><span>Kode <span class="ws-verif__mono">{{ $kode }}</span> tidak terdaftar. Periksa kembali penulisannya, atau surat ini bukan surat ber-TTE dari desa.</span></div>
          @endswitch
        </div>

        @if ($tte)
          <dl class="ws-verif__data">
            <dt>Kode TTE</dt><dd class="ws-verif__mono fw-bold">{{ $tte->kode }}</dd>
            <dt>Jenis surat</dt><dd>{{ $tte->nama_surat }}</dd>
            <dt>Nomor surat</dt><dd class="ws-verif__mono">{{ $tte->no_surat ?? '—' }}</dd>
            <dt>Tanggal surat</dt><dd>{{ $tte->tanggal_surat?->translatedFormat('d F Y') ?? '—' }}</dd>
            <dt>Atas nama</dt><dd>{{ $tte->pemohon_samar }}</dd>
            <dt>Ditandatangani oleh</dt>
            <dd>{{ $tte->penandatangan }}@if($tte->jabatan)<br><small class="text-muted">{{ $tte->jabatan }}</small>@endif</dd>
            <dt>Waktu tanda tangan</dt><dd>{{ $wib($tte->ditandatangani_pada) }}</dd>
            <dt>Jenis TTE</dt>
            <dd>
              {{ TteDokumen::JENIS[$tte->jenis] ?? $tte->jenis }}
              <small class="d-block text-muted">
                @if ($tte->jenis === TteDokumen::BSRE)
                  Sertifikat elektronik BSrE-BSSN. Keabsahan sertifikat juga dapat diperiksa dengan membuka berkas PDF-nya di Adobe Acrobat Reader (panel Signatures).
                @else
                  Tanda tangan digital ECDSA milik desa{{ $utuh ? ' — catatan utuh, tidak diubah sejak ditandatangani' : '' }}.
                @endif
              </small>
            </dd>
            @unless ($tte->isSah())
              <dt>Alasan pencabutan</dt><dd>{{ $tte->alasan_cabut ?? '—' }}</dd>
            @endunless
            <dt>Sidik berkas (SHA-256)</dt><dd class="ws-verif__mono small">{{ $tte->hash_dokumen }}</dd>
          </dl>
        @endif
      </div>

      @if ($tte)
        <h2 class="ws-sidebar-title mt-5">Cocokkan berkas surat</h2>
        <p class="text-muted">Pastikan isi surat yang Anda terima tidak diubah: unggah berkas PDF-nya, sistem membandingkan sidik berkasnya dengan yang tercatat saat ditandatangani. Berkas tidak disimpan.</p>
        @if (session()->has('hasil_cocok'))
          @if (session('hasil_cocok'))
            <div class="ws-verif__hasil is-ok" role="status"><i class="bi bi-check-circle-fill"></i><div><strong>Berkas cocok.</strong> “{{ session('nama_berkas') }}” identik dengan dokumen yang ditandatangani.</div></div>
          @else
            <div class="ws-verif__hasil is-beda" role="status"><i class="bi bi-x-circle-fill"></i><div><strong>Berkas tidak cocok.</strong> “{{ session('nama_berkas') }}” berbeda dari dokumen yang ditandatangani — mungkin sudah diubah, atau bukan berkas aslinya (mis. hasil pindai/cetak ulang).</div></div>
          @endif
        @endif
        <form method="post" action="{{ route('web.verifikasi.cocokkan', $tte->kode) }}" enctype="multipart/form-data" class="ws-form" data-layanan-form>
          @csrf
          <label class="form-label" for="wvBerkas">Berkas PDF surat</label>
          <input type="file" class="form-control @error('berkas') is-invalid @enderror" id="wvBerkas" name="berkas" accept="application/pdf,.pdf" required />
          <x-ferr for="berkas" />
          <button type="submit" class="ws-btn ws-btn--primary mt-3"><i class="bi bi-file-earmark-check"></i> Cocokkan</button>
        </form>
      @endif

      <p class="mt-4 mb-0"><a href="{{ route('web.verifikasi') }}"><i class="bi bi-arrow-left"></i> Periksa kode lain</a></p>
    @else
      <form method="get" action="{{ route('web.verifikasi') }}" class="ws-form">
        <label class="form-label" for="wvKode">Kode verifikasi</label>
        <input type="text" class="form-control text-uppercase" id="wvKode" name="kode" maxlength="30" placeholder="TTE-XXXX-XXXX" autocomplete="off" required />
        <div class="form-text">Kode tercetak di samping QR pada bagian bawah surat. Memindai QR akan langsung membuka hasil verifikasi.</div>
        <button type="submit" class="ws-btn ws-btn--primary mt-3"><i class="bi bi-search"></i> Periksa</button>
      </form>
    @endif
  </div></div>
@endsection

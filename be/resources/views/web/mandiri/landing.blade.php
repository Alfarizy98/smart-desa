@extends('layouts.web')

@section('title', 'Layanan Mandiri')
@section('meta_description', 'Ajukan surat desa dari HP: lihat jenis surat dan syaratnya, daftar akun, lalu kirim pengajuan.')

@section('content')
  <section class="ws-band ws-band--rata">
    <div class="container">
      <h1>Ajukan surat desa dari HP</h1>
      <p>Isi pengajuan dan unduh suratnya dari rumah.</p>
      <div class="d-flex flex-wrap gap-2 mt-3">
        @if ($akun)
          <a class="ws-btn ws-btn--primary" href="{{ route('web.mandiri.beranda') }}">Buka Dashboard</a>
        @else
          <a class="ws-btn ws-btn--primary" href="{{ route('web.mandiri.daftar') }}">Daftar</a>
          <a class="ws-btn ws-btn--terang" href="{{ route('web.mandiri.masuk') }}">Masuk</a>
        @endif
      </div>
    </div>
  </section>

  <div class="container ws-sempit ws-mandiri">
    <section aria-labelledby="lmSurat">
      <h2 id="lmSurat">Surat yang bisa diajukan</h2>
      @if ($jenisList->isEmpty())
        <p class="text-muted">Belum ada surat yang bisa diajukan online. Silakan datang ke kantor desa.</p>
      @else
        @foreach ($jenisList as $j)
          <details class="ws-lipat">
            <summary><strong>{{ $j->nama }}</strong><small>{{ $j->estimasi ? 'Estimasi '.$j->estimasi : 'Estimasi ditanyakan ke petugas' }}</small></summary>
            @if ($j->syarat->isNotEmpty())
              <p class="mb-1">Dokumen yang perlu disiapkan:</p>
              <ul>@foreach ($j->syarat as $s)<li>{{ $s->nama }}@if (! $s->wajib) (opsional)@endif</li>@endforeach</ul>
            @else
              <p>Tidak ada syarat dokumen tambahan.</p>
            @endif
            @if ($j->biaya)<p>Biaya Rp{{ number_format($j->biaya, 0, ',', '.') }}</p>@endif
            <a class="ws-tautan" href="{{ route('web.mandiri.surat.detail', $j->id) }}">Ajukan surat ini</a>
          </details>
        @endforeach
      @endif
    </section>

    <section aria-labelledby="lmCara">
      <h2 id="lmCara">Cara mengajukan</h2>
      <ol class="ws-cara">
        @foreach ([
            ['bi-person-vcard', 'Daftar akun', 'Siapkan KTP. Isi NIK, data diri, dan kata sandi.'],
            ['bi-chat-dots', 'Masukkan kode OTP', 'Kode dikirim ke no. HP atau email Anda.'],
            ['bi-pencil-square', 'Isi pengajuan', 'Pilih surat, isi keperluannya, tinjau, lalu kirim.'],
            ['bi-download', 'Unduh surat', 'Surat yang sudah ditandatangani muncul di dashboard Anda.'],
        ] as [$ikon, $judul, $ket])
          <li><i class="bi {{ $ikon }}" aria-hidden="true"></i><div><strong>{{ $loop->iteration }}. {{ $judul }}</strong><span>{{ $ket }}</span></div></li>
        @endforeach
      </ol>
    </section>

    <section aria-labelledby="lmBantuan">
      <h2 id="lmBantuan">Bantuan</h2>
      <p>
        @if ($wa)<a class="ws-tautan" href="{{ $wa }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> WhatsApp petugas</a><br />
        @elseif ($desa->telepon)Telepon kantor desa: <a class="ws-tautan" href="tel:{{ preg_replace('/[^0-9+]/', '', $desa->telepon) }}">{{ $desa->telepon }}</a><br />@endif
        Jam layanan: Senin–Jumat, 08.00–15.00
      </p>
      @foreach ([
          ['Mengapa akun saya "Menunggu Verifikasi"?', 'NIK atau tanggal lahir Anda belum cocok dengan data desa. Datang ke kantor desa membawa KTP dan KK agar petugas memeriksanya.'],
          ['Kode OTP belum masuk?', 'Tunggu sebentar, lalu tekan "Minta kode baru". Pastikan no. HP atau email yang didaftarkan benar.'],
          ['Bisakah mengajukan untuk anggota keluarga?', 'Bisa, untuk anggota yang tercatat di Kartu Keluarga yang sama dengan Anda.'],
          ['Apakah dokumen perlu diunggah?', 'Tidak. Siapkan saja; petugas menghubungi Anda bila perlu melihatnya.'],
          ['Apakah saya harus ke kantor desa?', 'Tidak, setelah akun aktif. Surat yang sudah ditandatangani diunduh sebagai PDF dari dashboard. Bila surat perlu diambil langsung, dashboard akan memberi tahu.'],
      ] as [$t, $j])
        <details class="ws-lipat"><summary><strong>{{ $t }}</strong></summary><p>{{ $j }}</p></details>
      @endforeach
    </section>
  </div>
@endsection

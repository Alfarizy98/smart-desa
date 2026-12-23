@extends('layouts.app')

@section('title', 'Bantuan — Smart Desa')

@php
  $sistem = \App\Models\PengaturanSistem::ambil();
  $saya = auth()->user();
  // [modul izin, route, ikon, tint, judul, penjelasan] — hanya modul yang boleh dilihat pengguna yang tampil.
  $panduan = [
      ['penduduk', 'penduduk.index', 'bi-people-fill', 'tint-green', 'Data Penduduk', 'Tambah, ubah, dan cari warga. Non-warga (pemohon surat dari luar desa) juga dicatat di sini dan bisa dijadikan warga.'],
      ['kk', 'kartu-keluarga.index', 'bi-house-heart-fill', 'tint-blue', 'Kartu Keluarga', 'Kelola anggota KK: tambah/keluarkan anggota, ganti kepala keluarga, ubah SHDK, atau pecah KK.'],
      ['peristiwa', 'kelahiran.index', 'bi-heart-pulse-fill', 'tint-rose', 'Kelahiran & Kematian', 'Catat peristiwa; status penduduk berubah otomatis tanpa menghapus data.'],
      ['mutasi', 'mutasi.index', 'bi-arrow-left-right', 'tint-amber', 'Mutasi Penduduk', 'Catat pindah masuk dan pindah keluar beserta alamat asal/tujuan.'],
      ['surat_cetak', 'cetak-surat.index', 'bi-printer-fill', 'tint-purple', 'Cetak Surat', 'Pilih jenis surat → isi data pemohon → periksa di editor → terbitkan. Surat tersimpan di Arsip Layanan.'],
      ['surat_permohonan', 'permohonan-surat.index', 'bi-envelope-paper-fill', 'tint-amber', 'Permohonan Surat', 'Periksa permohonan warga (tanda Online = diajukan sendiri lewat Layanan Mandiri), lalu proses lewat Cetak Surat. Setelah ditandatangani, unggah PDF-nya di sini agar warga bisa mengunduh sendiri.'],
      ['warga_akun', 'warga-akun.index', 'bi-person-badge-fill', 'tint-green', 'Akun Warga', 'Setujui atau tolak pendaftar Layanan Mandiri yang datanya tidak cocok, teruskan kode OTP, atau blokir akun.'],
      ['pengaduan', 'pengaduan.index', 'bi-megaphone-fill', 'tint-cyan', 'Pengaduan Warga', 'Baca pengaduan, beri tanggapan, dan ubah statusnya (Diproses/Selesai/Ditolak).'],
      ['laporan', 'laporan.index', 'bi-file-earmark-bar-graph-fill', 'tint-green', 'Laporan', 'Rekap kependudukan per periode, dapat diekspor ke Excel/PDF.'],
      ['pengguna', 'pengguna.index', 'bi-person-gear', 'tint-gray', 'Pengguna & Hak Akses', 'Super Admin membuat akun, mengatur hak akses, dan mereset kata sandi.'],
  ];
  $tampil = array_filter($panduan, fn ($p) => $saya?->boleh($p[0]));
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>Pusat <span>Bantuan</span></h1>
            <p>Panduan singkat memakai {{ $sistem->nama_aplikasi }} dan cara mendapatkan bantuan.</p>
          </div>
          <a href="{{ url()->previous() }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali</a>
        </div>

        @if ($sistem->kontak_bantuan || $sistem->tautan_bantuan)
          <div class="alert alert-success d-flex flex-wrap align-items-center gap-2" role="note">
            <i class="bi bi-headset"></i>
            <span>Butuh bantuan langsung?</span>
            @if ($sistem->kontak_bantuan)<strong>{{ $sistem->kontak_bantuan }}</strong>@endif
            @if ($sistem->tautan_bantuan)
              <a href="{{ $sistem->tautan_bantuan }}" target="_blank" rel="noopener" class="ms-md-auto">Buka panduan lengkap <i class="bi bi-box-arrow-up-right small"></i></a>
            @endif
          </div>
        @endif

        @if ($tampil)
          <h2 class="h6 mb-3">Modul yang dapat Anda akses</h2>
          <div class="row g-3 mb-4">
            @foreach ($tampil as [$modul, $rute, $ikon, $tint, $judul, $teks])
              <div class="col-12 col-md-6 col-xl-4">
                <a href="{{ route($rute) }}" class="card h-100 text-reset text-decoration-none">
                  <div class="card-body d-flex gap-3">
                    <span class="notif__icon {{ $tint }}"><i class="bi {{ $ikon }}"></i></span>
                    <div>
                      <strong class="d-block mb-1">{{ $judul }}</strong>
                      <small class="text-muted-2">{{ $teks }}</small>
                    </div>
                  </div>
                </a>
              </div>
            @endforeach
          </div>
        @endif

        <h2 class="h6 mb-3">Pertanyaan umum</h2>
        <div class="accordion mb-3" id="faqBantuan">
          @php
            $faq = [
                ['Bagaimana cara mengganti kata sandi?', 'Buka menu pengguna di pojok kanan atas → <a href="'.e(route('akun.edit')).'#sandiForm">Ganti Kata Sandi</a>. Masukkan kata sandi lama lalu kata sandi baru.'],
                ['Saya lupa kata sandi.', 'Hubungi Super Admin. Super Admin dapat mereset kata sandi Anda dari menu Pengguna.'],
                ['Mengapa ada menu bertanda "Segera"?', 'Halaman tersebut masih dalam pengembangan dan akan aktif pada pembaruan berikutnya.'],
                ['Mengapa saya mendapat pesan "tidak diizinkan" (403)?', 'Hak akses Anda tidak mencakup modul atau aksi tersebut. Minta Super Admin menambahkan izinnya bila memang diperlukan.'],
                ['Apa arti angka pada ikon lonceng?', 'Jumlah pekerjaan baru yang menunggu: permohonan surat yang perlu diperiksa atau ditandatangani, dan pengaduan warga yang belum ditangani. Notifikasi hilang sendiri setelah statusnya diproses. Lihat semuanya di halaman <a href="'.e(route('notifikasi.index')).'">Notifikasi</a>.'],
                ['Data penduduk yang meninggal/pindah hilang dari daftar?', 'Data tidak dihapus. Penduduk tersebut berubah status dasarnya; gunakan filter status pada halaman Data Penduduk untuk menampilkannya.'],
            ];
          @endphp
          @foreach ($faq as $i => [$tanya, $jawab])
            <div class="accordion-item">
              <h3 class="accordion-header">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq{{ $i }}" aria-expanded="false" aria-controls="faq{{ $i }}">{{ $tanya }}</button>
              </h3>
              <div id="faq{{ $i }}" class="accordion-collapse collapse" data-bs-parent="#faqBantuan">
                <div class="accordion-body">{!! $jawab !!}</div>
              </div>
            </div>
          @endforeach
        </div>

        <p class="small text-muted-2">
          Baca juga <a href="{{ route('info.privasi') }}">Kebijakan Privasi</a> dan <a href="{{ route('info.ketentuan') }}">Ketentuan Penggunaan</a>.
        </p>
@endsection

@extends('layouts.app')

@section('title', 'Ketentuan Penggunaan — Smart Desa')

@php
  $sistem = \App\Models\PengaturanSistem::ambil();
  $desa = \App\Models\IdentitasDesa::ambil();
  $pengelola = $desa->nama_desa ? trim(($desa->jenis ?: 'Desa').' '.$desa->nama_desa) : 'Pemerintah Desa';
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>Ketentuan <span>Penggunaan</span></h1>
            <p>Aturan yang berlaku bagi setiap pengguna {{ $sistem->nama_aplikasi }}.</p>
          </div>
          <a href="{{ url()->previous() }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali</a>
        </div>

        <div class="card">
          <div class="card-body" style="max-width: 860px; line-height: 1.7">
            <p>Dengan masuk ke aplikasi ini, Anda menyetujui ketentuan berikut yang ditetapkan oleh <strong>{{ $pengelola }}</strong>.</p>

            <h2 class="h6 mt-4">1. Akun</h2>
            <ul>
              <li>Akun dibuat oleh Super Admin dan bersifat pribadi; satu akun untuk satu orang.</li>
              <li>Semua tindakan yang dilakukan melalui akun Anda menjadi tanggung jawab Anda.</li>
              <li>Akun dapat dinonaktifkan sewaktu-waktu bila tidak lagi bertugas atau terjadi penyalahgunaan; sesi yang sedang berjalan akan langsung diakhiri.</li>
            </ul>

            <h2 class="h6 mt-4">2. Kebenaran data</h2>
            <ul>
              <li>Masukkan data sesuai dokumen resmi (KTP, KK, akta, surat keterangan).</li>
              <li>Peristiwa kependudukan (kelahiran, kematian, mutasi) dicatat sebagai riwayat; jangan menghapus data untuk "memperbaiki" peristiwa, gunakan fitur ubah.</li>
              <li>Surat yang sudah diterbitkan bernomor resmi dan tersimpan di arsip; penerbitan ulang harus melalui alur cetak surat.</li>
            </ul>

            <h2 class="h6 mt-4">3. Larangan</h2>
            <ul>
              <li>Menggunakan data warga untuk kepentingan pribadi, politik praktis, atau komersial.</li>
              <li>Membagikan hasil ekspor data di luar keperluan dinas.</li>
              <li>Mencoba mengakses modul di luar hak akses yang diberikan.</li>
            </ul>

            <h2 class="h6 mt-4">4. Ketersediaan layanan</h2>
            <p>Aplikasi dapat sewaktu-waktu masuk mode pemeliharaan. Pemberitahuan akan tampil di bagian atas halaman.</p>

            <h2 class="h6 mt-4">5. Perubahan ketentuan</h2>
            <p>Ketentuan ini dapat diperbarui oleh pengelola. Versi terbaru selalu tersedia di halaman ini. Lihat juga <a href="{{ route('info.privasi') }}">Kebijakan Privasi</a>.</p>
          </div>
        </div>
@endsection

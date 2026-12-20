@extends('layouts.app')

@section('title', 'Kebijakan Privasi — Smart Desa')

@php
  $sistem = \App\Models\PengaturanSistem::ambil();
  $desa = \App\Models\IdentitasDesa::ambil();
  $pengelola = $desa->nama_desa ? trim(($desa->jenis ?: 'Desa').' '.$desa->nama_desa) : 'Pemerintah Desa';
@endphp

@section('content')
        <div class="page-head">
          <div>
            <h1>Kebijakan <span>Privasi</span></h1>
            <p>Cara {{ $sistem->nama_aplikasi }} mengelola dan melindungi data pribadi warga.</p>
          </div>
          <a href="{{ url()->previous() }}" class="btn btn-ghost d-inline-flex align-items-center gap-2"><i class="bi bi-arrow-left"></i> Kembali</a>
        </div>

        <div class="card">
          <div class="card-body" style="max-width: 860px; line-height: 1.7">
            <p>
              {{ $sistem->nama_aplikasi }} adalah sistem administrasi yang dikelola oleh <strong>{{ $pengelola }}</strong>.
              Data di dalamnya merupakan data pribadi warga dan wajib diperlakukan sesuai
              Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi serta peraturan
              administrasi kependudukan yang berlaku.
            </p>

            <h2 class="h6 mt-4">1. Data yang dikelola</h2>
            <ul>
              <li>Data kependudukan: NIK, nomor KK, nama, tempat/tanggal lahir, alamat, agama, pendidikan, pekerjaan, hubungan keluarga, dan status kependudukan.</li>
              <li>Peristiwa kependudukan: kelahiran, kematian, dan mutasi (pindah masuk/keluar).</li>
              <li>Layanan: permohonan dan arsip surat, serta pengaduan warga beserta lampirannya.</li>
              <li>Akun pengguna aplikasi: nama, username, email, hak akses, dan waktu login terakhir.</li>
            </ul>

            <h2 class="h6 mt-4">2. Tujuan penggunaan</h2>
            <p>Data hanya dipakai untuk pelayanan administrasi desa: pencatatan penduduk, penerbitan surat, penanganan pengaduan, serta penyusunan laporan dan statistik desa. Data tidak dijual dan tidak dibagikan kepada pihak lain di luar kewenangan pemerintahan.</p>

            <h2 class="h6 mt-4">3. Siapa yang dapat mengakses</h2>
            <p>Akses dibatasi menurut <strong>hak akses</strong> setiap pengguna. Setiap halaman diperiksa oleh server, sehingga pengguna hanya dapat melihat atau mengubah modul yang diizinkan Super Admin. Identitas pelapor pengaduan anonim tidak ditampilkan dan tidak dapat dicari.</p>

            <h2 class="h6 mt-4">4. Kewajiban pengguna</h2>
            <ul>
              <li>Jaga kerahasiaan kata sandi dan jangan meminjamkan akun.</li>
              <li>Hanya buka, ekspor, atau cetak data yang diperlukan untuk tugas Anda.</li>
              <li>Simpan dan musnahkan berkas hasil ekspor (Excel/PDF) dengan aman.</li>
              <li>Segera laporkan kepada Super Admin bila menduga terjadi kebocoran data atau akun Anda disalahgunakan.</li>
            </ul>

            <h2 class="h6 mt-4">5. Hak warga</h2>
            <p>Warga berhak meminta informasi tentang data dirinya dan meminta perbaikan bila data tidak akurat, melalui kantor {{ $pengelola }}@if ($desa->telepon || $desa->email) ({{ collect([$desa->telepon, $desa->email])->filter()->implode(' · ') }})@endif.</p>
          </div>
        </div>
@endsection

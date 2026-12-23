@extends('web.mandiri._tata')

@section('title', 'Status Akun — Layanan Mandiri')

@section('isi')
  <h1>Halo, {{ $akun->nama }}</h1>
  <p class="mb-3"><span class="ws-status is-{{ \Illuminate\Support\Str::slug($akun->status) }}">{{ $akun->status }}</span></p>
  @if ($akun->status === \App\Models\WargaAkun::DITOLAK)
    <p>Pendaftaran Anda ditolak petugas dengan alasan:</p>
    <blockquote class="ws-syarat">{{ $akun->alasan_tolak }}</blockquote>
    <p>Cara memperbaiki: siapkan KTP, lalu daftar ulang dengan data yang benar. Jika data Anda di desa yang keliru, datang dulu ke kantor desa membawa KTP dan KK.</p>
    <a class="ws-btn ws-btn--primary w-100" href="{{ route('web.mandiri.daftar') }}">Daftar Ulang</a>
  @else
    <p>NIK dan tanggal lahir Anda belum cocok dengan data desa, jadi akun perlu diperiksa petugas.</p>
    <p><strong>Datang ke kantor desa membawa KTP dan KK asli.</strong> Setelah disetujui, Anda bisa langsung mengajukan surat dari akun ini.</p>
    @if ($desa->alamat_kantor)<p class="text-muted">{{ $desa->alamat_kantor }}<br />Senin–Jumat, 08.00–15.00</p>@endif
  @endif
  <div class="ws-akun__lain d-flex flex-wrap gap-2">
    <a class="ws-btn ws-btn--outline" href="{{ route('web.mandiri.surat') }}">Lihat Jenis Surat</a>
    @include('web.mandiri._keluar')
  </div>
@endsection

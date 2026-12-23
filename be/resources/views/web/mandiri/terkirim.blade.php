@extends('web.mandiri._tata')

@section('title', 'Pengajuan Terkirim')

@section('isi')
  <h1>Pengajuan terkirim</h1>
  <p class="ws-akun__ket">{{ $p->nama_surat }} atas nama {{ $p->nama_pemohon }}</p>
  <div class="ws-tiket mb-4">
    <div><small>Nomor pengajuan</small><strong>{{ $p->no_antrean }}</strong></div>
    <div><small>Status</small><span class="ws-status is-{{ \Illuminate\Support\Str::slug($p->status_warga) }}">{{ $p->status_warga }}</span></div>
  </div>
  <p>Setelah surat ditandatangani, unduh PDF-nya di menu Surat → Arsip. Anda tidak perlu datang ke kantor desa, kecuali diminta petugas.</p>
  @include('web.mandiri._syarat', ['syarat' => $p->jenisSurat?->syarat()->where('aktif', true)->get() ?? collect()])
  <a class="ws-btn ws-btn--primary w-100" href="{{ route('web.mandiri.surat.saya') }}">Lihat di Surat</a>
@endsection

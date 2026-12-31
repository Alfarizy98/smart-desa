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
    <p>NIK, nama, tempat atau tanggal lahir Anda belum cocok dengan data desa, jadi akun perlu diperiksa petugas.</p>
    @if ($akun->verifikasi_diajukan_at)
      <p>Pengajuan verifikasi dikirim {{ $akun->verifikasi_diajukan_at->translatedFormat('j F Y H:i') }}.</p>
    @else
      <button type="button" class="ws-btn ws-btn--primary w-100 mb-3" data-bs-toggle="modal" data-bs-target="#wmVerifikasi">Ajukan Verifikasi ke Petugas</button>
    @endif
    <p><strong>Datang ke kantor desa membawa KTP dan KK asli.</strong> Setelah disetujui, Anda bisa langsung mengajukan surat dari akun ini.</p>
    @if ($desa->alamat_kantor)<p class="text-muted">{{ $desa->alamat_kantor }}<br />Senin–Jumat, 08.00–15.00</p>@endif
  @endif
  <div class="ws-akun__lain d-flex flex-wrap gap-2">
    <a class="ws-btn ws-btn--outline" href="{{ route('web.mandiri.surat') }}">Lihat Jenis Surat</a>
    @include('web.mandiri._keluar')
  </div>

  @if ($akun->status === \App\Models\WargaAkun::MENUNGGU && ! $akun->verifikasi_diajukan_at)
    <div class="modal fade" id="wmVerifikasi" tabindex="-1" aria-labelledby="wmVerifikasiJudul" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h2 class="modal-title h5" id="wmVerifikasiJudul">Data Anda belum cocok</h2>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <p class="mb-0">Data yang Anda isi tidak sama dengan data di desa. Ajukan verifikasi agar petugas memeriksa akun Anda.</p>
          </div>
          <div class="modal-footer">
            <button type="button" class="ws-btn ws-btn--outline" data-bs-dismiss="modal">Nanti</button>
            <form method="post" action="{{ route('web.mandiri.verifikasi') }}">
              @csrf
              <button type="submit" class="ws-btn ws-btn--primary">Ajukan Verifikasi</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  @endif
@endsection

@push('scripts')
  <script @nonce>
    document.addEventListener('DOMContentLoaded', () => {
      const el = document.getElementById('wmVerifikasi');
      if (el && window.bootstrap) bootstrap.Modal.getOrCreateInstance(el).show();
    });
  </script>
@endpush

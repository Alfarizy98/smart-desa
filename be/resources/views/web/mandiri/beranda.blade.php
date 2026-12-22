@extends('web.mandiri._tata')

@section('title', 'Layanan Mandiri')

@section('isi')
  <h1>Halo, {{ $penduduk->nama }}</h1>
  <p class="ws-akun__ket">NIK {{ \App\Models\Penduduk::samarkanNik($penduduk->nik) }} · No. HP {{ $akun->no_hp }}</p>

  <h2 class="ws-sidebar-title">Permohonan surat Anda</h2>
  @forelse ($permohonan as $p)
    <div class="ws-tanggapan">
      <strong>{{ $p->nama_surat }}</strong>
      <div class="ws-meta mt-1">
        <span class="ws-status is-{{ \Illuminate\Support\Str::slug($p->status) }}">{{ $p->status }}</span>
        <span>{{ $p->tanggal_kirim->translatedFormat('d F Y') }}</span>
        @if ($p->no_antrean)<span>No. antrean {{ $p->no_antrean }}</span>@endif
      </div>
      @if ($p->catatan)<p class="ws-teks">{{ $p->catatan }}</p>@endif
    </div>
  @empty
    <p class="text-muted">Belum ada permohonan surat. Untuk saat ini, surat diajukan di kantor desa dan statusnya bisa dipantau di sini.</p>
  @endforelse

  <div class="d-flex flex-wrap gap-2 mt-4">
    <a href="{{ route('web.pengaduan') }}" class="ws-btn ws-btn--outline">Kirim Pengaduan</a>
    <form method="post" action="{{ route('web.mandiri.keluar') }}">
      @csrf
      <button type="submit" class="ws-btn ws-btn--outline">Keluar</button>
    </form>
  </div>
@endsection

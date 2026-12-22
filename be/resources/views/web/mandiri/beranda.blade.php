@extends('web.mandiri._tata')

@section('title', 'Layanan Mandiri')

@section('isi')
  <h1>Halo, {{ $penduduk->nama }}</h1>
  <p class="ws-akun__ket">NIK {{ \App\Models\Penduduk::samarkanNik($penduduk->nik) }} · No. HP {{ $akun->no_hp }}</p>

  <a href="{{ route('web.mandiri.surat') }}" class="ws-btn ws-btn--primary w-100 mb-4">Ajukan Surat</a>

  <h2 class="ws-sidebar-title">Permohonan surat Anda</h2>
  @forelse ($permohonan as $p)
    <div class="ws-tanggapan">
      <strong>{{ $p->nama_surat }}</strong>
      <div class="ws-meta mt-1">
        <span class="ws-status is-{{ \Illuminate\Support\Str::slug($p->status) }}">{{ $p->status }}</span>
        <span>{{ $p->tanggal_kirim->translatedFormat('d F Y') }}</span>
        @if ($p->no_antrean)<span>No. antrean {{ $p->no_antrean }}</span>@endif
      </div>
      <p class="ws-teks">Keperluan: {{ $p->keperluan }}</p>
      @if ($p->catatan)<p class="ws-teks"><strong>Catatan:</strong> {{ $p->catatan }}</p>@endif
      @if ($p->status === \App\Models\PermohonanSurat::SIAP_DIAMBIL)<p class="ws-teks">Ambil di kantor desa dengan membawa KTP.</p>@endif
      @if ($p->bisaDibatalkanWarga())
        <form method="post" action="{{ route('web.mandiri.surat.batal', $p->id) }}" data-layanan-form data-konfirmasi="Batalkan permohonan {{ $p->nama_surat }}?">
          @csrf
          @method('PUT')
          <button type="submit" class="ws-tautan-tombol">Batalkan permohonan</button>
        </form>
      @endif
    </div>
  @empty
    <p class="text-muted">Belum ada permohonan surat.</p>
  @endforelse

  <div class="d-flex flex-wrap gap-2 mt-4">
    <a href="{{ route('web.pengaduan') }}" class="ws-btn ws-btn--outline">Kirim Pengaduan</a>
    <form method="post" action="{{ route('web.mandiri.keluar') }}">
      @csrf
      <button type="submit" class="ws-btn ws-btn--outline">Keluar</button>
    </form>
  </div>
@endsection

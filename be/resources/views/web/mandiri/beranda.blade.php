@extends('web.mandiri._tata', ['lebar' => true])

@section('title', 'Dashboard — Layanan Mandiri')

@section('isi')
  <h1 class="visually-hidden">Dashboard Layanan Mandiri</h1>
  @include('web.mandiri._kartu-warga')
  <p class="small text-muted mt-2 mb-4">Data diambil dari data desa dan bukan pengganti KTP. Ada yang salah? <a class="ws-tautan" href="{{ route('web.mandiri.koreksi') }}">Ajukan Koreksi</a></p>

  <a href="{{ route('web.mandiri.surat') }}" class="ws-btn ws-btn--primary w-100 mb-4">Ajukan Surat</a>

  @if ($draf->isNotEmpty())
    <h2 class="ws-sidebar-title">Draf tersimpan</h2>
    @foreach ($draf as $d)
      <div class="ws-tanggapan">
        <strong>{{ $d->jenisSurat->nama }}</strong>
        <div class="ws-meta mt-1"><span class="ws-status is-draf">Draf</span>@if ($d->pemohon)<span>{{ $d->pemohon->nama }}</span>@endif<span>{{ $d->updated_at->translatedFormat('d F Y H.i') }}</span></div>
        <div class="ws-aksi">
          <a class="ws-tautan" href="{{ route('web.mandiri.surat.isi', [$d->jenis_surat_id, $d->keperluan ? 2 : 1]) }}">Lanjutkan</a>
          <form method="post" action="{{ route('web.mandiri.surat.draf.hapus', $d->jenis_surat_id) }}" data-layanan-form data-konfirmasi="Hapus draf {{ $d->jenisSurat->nama }}?">
            @csrf @method('DELETE')
            <button type="submit" class="ws-tautan-tombol">Hapus draf</button>
          </form>
        </div>
      </div>
    @endforeach
  @endif

  <h2 class="ws-sidebar-title mt-4">Riwayat pengajuan</h2>
  @forelse ($permohonan as $r)
    <div class="ws-tanggapan">
      <strong>{{ $r->nama_surat }}</strong>
      <div class="ws-meta mt-1">
        <span class="ws-status is-{{ \Illuminate\Support\Str::slug($r->status_warga) }}">{{ $r->status_warga }}</span>
        @if ($r->penduduk_id !== $akun->penduduk_id)<span>a.n. {{ $r->nama_pemohon }}</span>@endif
        <span>{{ $r->tanggal_kirim->translatedFormat('d F Y') }}</span>
        @if ($r->no_antrean)<span>No. {{ $r->no_antrean }}</span>@endif
      </div>
      <p class="ws-teks">Keperluan: {{ $r->keperluan }}</p>
      @if ($r->catatan)<p class="ws-teks"><strong>Catatan:</strong> {{ $r->catatan }}</p>@endif
      @if ($r->status === \App\Models\PermohonanSurat::SIAP_DIAMBIL)<p class="ws-teks">Ambil di kantor desa dengan membawa KTP.</p>@endif
      @if ($r->warga_akun_id === $akun->id && ! in_array($r->status, [\App\Models\PermohonanSurat::SUDAH_DIAMBIL, \App\Models\PermohonanSurat::DIBATALKAN], true))
        @if ($r->bisaDibatalkanWarga())
          <form method="post" action="{{ route('web.mandiri.surat.batal', $r->id) }}" data-layanan-form data-konfirmasi="Batalkan pengajuan {{ $r->nama_surat }}?">
            @csrf @method('PUT')
            <button type="submit" class="ws-tautan-tombol">Batalkan pengajuan</button>
          </form>
        @else
          <button type="button" class="ws-tautan-tombol" disabled>Batalkan pengajuan (sudah diproses)</button>
        @endif
      @endif
    </div>
  @empty
    <p class="text-muted">Belum ada pengajuan.</p>
  @endforelse

  <div class="d-flex flex-wrap gap-2 mt-4">
    <a href="{{ route('web.pengaduan') }}" class="ws-btn ws-btn--outline">Kirim Pengaduan</a>
    @include('web.mandiri._keluar')
  </div>
@endsection

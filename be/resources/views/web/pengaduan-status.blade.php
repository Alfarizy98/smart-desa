@extends('layouts.web')

@section('title', 'Cek Status Pengaduan')
@push('meta')<meta name="robots" content="noindex" />@endpush

@section('content')
  @include('web._layanan-kepala', ['status' => true, 'judul' => 'Cek Status Pengaduan',
      'ket' => 'Lihat perkembangan dan tanggapan atas pengaduan Anda.'])

  <div class="container pt-4 pb-5"><div class="ws-sempit">
    @if ($p)
      @if (session('terkirim'))
        <div class="alert alert-success" role="status">Pengaduan terkirim. Simpan nomor tiket dan kode lacak di bawah ini; keduanya diperlukan untuk membuka halaman ini lagi.</div>
      @endif

      <div class="ws-tiket">
        <div><small>Nomor tiket</small><strong>{{ $p->kode_tiket }}</strong></div>
        <div><small>Kode lacak</small><strong>{{ $p->kode_lacak }}</strong></div>
        <button type="button" class="ws-btn ws-btn--outline" data-salin="Tiket {{ $p->kode_tiket }}, kode lacak {{ $p->kode_lacak }}"><i class="bi bi-copy"></i> Salin</button>
      </div>

      <h2 class="h5 fw-bold mt-4 mb-1">{{ $p->judul }}</h2>
      <div class="ws-meta mb-3">
        <span class="ws-status is-{{ \Illuminate\Support\Str::slug($p->status) }}">{{ $p->status }}</span>
        <span>{{ $p->kategori }}</span>
        @if ($p->dusun)<span>{{ $p->dusun->nama }}</span>@endif
        <span>Dikirim {{ $p->tanggal_lapor->translatedFormat('d F Y') }}</span>
      </div>
      <p class="ws-teks">{{ $p->isi }}</p>
      @if ($p->adaLampiran())
        <a href="{{ route('web.pengaduan.foto') }}" target="_blank" rel="noopener"><img class="ws-lampiran" src="{{ route('web.pengaduan.foto') }}" alt="Foto yang Anda lampirkan" /></a>
      @endif

      <h2 class="ws-sidebar-title mt-5">Tanggapan</h2>
      @forelse ($p->tanggapan as $t)
        <div class="ws-tanggapan">
          <div class="ws-meta">
            <strong>Petugas desa</strong>
            <span>{{ $t->tanggal->translatedFormat('d F Y') }}</span>
            @if ($t->status)<span class="ws-status is-{{ \Illuminate\Support\Str::slug($t->status) }}">{{ $t->status }}</span>@endif
          </div>
          <p class="ws-teks">{{ $t->isi }}</p>
        </div>
      @empty
        <p class="text-muted">Belum ada tanggapan. Pengaduan Anda sudah masuk ke daftar petugas.</p>
      @endforelse

      <form method="post" action="{{ route('web.pengaduan.tutup') }}" class="mt-4">
        @csrf
        <button type="submit" class="ws-btn ws-btn--outline">Tutup dan cek tiket lain</button>
      </form>
    @else
      @include('web._layanan-pesan')
      <form method="post" action="{{ route('web.pengaduan.cek') }}" class="ws-form" data-layanan-form>
        @csrf
        <div class="row g-3">
          <div class="col-sm-6">
            <label class="form-label" for="wcTiket">Nomor tiket</label>
            <input type="text" class="form-control text-uppercase @error('kode_tiket') is-invalid @enderror" id="wcTiket" name="kode_tiket" value="{{ old('kode_tiket') }}" maxlength="20" placeholder="PGD-{{ now()->year }}-001" autocomplete="off" required />
            <x-ferr for="kode_tiket" />
          </div>
          <div class="col-sm-6">
            <label class="form-label" for="wcLacak">Kode lacak</label>
            <input type="text" class="form-control text-uppercase @error('kode_lacak') is-invalid @enderror" id="wcLacak" name="kode_lacak" maxlength="12" placeholder="8 huruf/angka" autocomplete="off" required />
            <x-ferr for="kode_lacak" />
          </div>
        </div>
        <button type="submit" class="ws-btn ws-btn--primary mt-4">Cek Status</button>
        <p class="form-text mt-3 mb-0">Kedua kode ditampilkan setelah pengaduan dikirim. Kode lacak yang hilang tidak bisa dipulihkan dari halaman ini.</p>
      </form>
    @endif
  </div></div>
@endsection

@push('scripts')
  <script src="{{ asset('assets/js/web-layanan.js') }}?v={{ filemtime(public_path('assets/js/web-layanan.js')) }}"></script>
@endpush

{{-- Kepala + tab halaman pengaduan. $judul, $ket, $status (bool: halaman cek status) --}}
<section class="ws-band ws-band--rata">
  <div class="container">
    <ol class="ws-crumb" aria-label="Breadcrumb">
      <li><a href="{{ route('web.beranda') }}">Beranda</a></li>
      @if ($status)
        <li><a href="{{ route('web.pengaduan') }}">Pengaduan</a></li>
        <li>Cek Status</li>
      @else
        <li>Pengaduan</li>
      @endif
    </ol>
    <h1>{{ $judul }}</h1>
    <p>{{ $ket }}</p>
  </div>
</section>
<div class="container pt-4">
  <nav class="ws-chips" aria-label="Pengaduan">
    <a href="{{ route('web.pengaduan') }}" @class(['active' => ! $status]) @if (! $status) aria-current="page" @endif>Kirim Pengaduan</a>
    <a href="{{ route('web.pengaduan.status') }}" @class(['active' => $status]) @if ($status) aria-current="page" @endif>Cek Status</a>
  </nav>
</div>

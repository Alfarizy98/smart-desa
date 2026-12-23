{{-- Pesan warga ↔ petugas: kotak Masuk (balasan petugas) & Terkirim (pesan warga). Hanya pesan akun ini. --}}
@extends('web.mandiri._tata', ['lebar' => 'dasbor'])

@section('title', 'Pesan — Layanan Mandiri')

@section('isi')
  <div class="ws-surat-kepala">
    <h1 class="ws-judul-panel mb-0">Pesan</h1>
    <a class="ws-btn ws-btn--primary" href="{{ route('web.mandiri.pesan.tulis') }}"><i class="bi bi-pencil-square" aria-hidden="true"></i> Tulis</a>
  </div>

  <nav class="ws-segmen" aria-label="Kotak pesan">
    <a href="{{ route('web.mandiri.pesan') }}" @class(['is-kini' => $tab === 'masuk']) @if ($tab === 'masuk') aria-current="page"@endif>Masuk</a>
    <a href="{{ route('web.mandiri.pesan', ['tab' => 'terkirim']) }}" @class(['is-kini' => $tab === 'terkirim']) @if ($tab === 'terkirim') aria-current="page"@endif>Terkirim</a>
  </nav>

  @if ($data->isEmpty())
    <div class="ws-surat-item ws-surat-item--kosong">
      @if ($tab === 'masuk')
        Belum ada pesan dari petugas. Balasan atas pesan Anda akan muncul di sini.
      @else
        Belum ada pesan terkirim. <a class="ws-tautan" href="{{ route('web.mandiri.pesan.tulis') }}">Tulis pesan</a>
      @endif
    </div>
  @endif

  <div class="ws-kotak-pesan">
    @foreach ($data as $m)
      @php $baru = $tab === 'masuk' && ! $m->dibaca_at; @endphp
      <a @class(['ws-kotak-pesan__item', 'is-baru' => $baru]) href="{{ route('web.mandiri.pesan.lihat', $m->id) }}#pesan-{{ $m->id }}">
        <span class="ws-kotak-pesan__ikon" aria-hidden="true"><i class="bi {{ $baru ? 'bi-envelope-fill' : 'bi-envelope' }}"></i></span>
        <span class="ws-kotak-pesan__isi">
          <strong>{{ $m->utas_id ? 'Re: ' : '' }}{{ $m->subjek }}</strong>
          <span class="ws-kotak-pesan__ringkas">{{ \Illuminate\Support\Str::limit($m->isi, 90) }}</span>
          <time datetime="{{ $m->created_at->toIso8601String() }}">{{ $m->created_at->translatedFormat('d F Y H:i:s') }}</time>
        </span>
        <span class="ws-kotak-pesan__status">
          @if ($tab === 'masuk')
            {{ $baru ? 'Baru' : 'Dibaca' }}
          @else
            {{ $m->dibaca_at ? 'Dibaca petugas' : 'Terkirim' }}
          @endif
        </span>
      </a>
    @endforeach
  </div>

  {{ $data->links() }}

  @if ($kabar->isNotEmpty())
    <h2 class="ws-pesan-judul">Kabar status surat &amp; pengaduan</h2>
    <div class="ws-daftar">
      @foreach ($kabar as $m)
        @include('web.mandiri._pesan-item')
      @endforeach
    </div>
  @endif
@endsection

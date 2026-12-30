{{-- Layanan Mandiri → Cuaca & Peringatan Dini. --}}
@extends('web.mandiri._tata', ['lebar' => 'dasbor'])

@use('App\Models\PeringatanWarga', 'PW')

@section('title', 'Cuaca & Peringatan Dini — Layanan Mandiri')

@section('isi')
  <header class="bm-kepala">
    <h1>Cuaca & Peringatan Dini</h1>
    <p>Desa {{ $lokasi['desa'] }}, Kec. {{ $lokasi['kecamatan'] }} · Sumber data: BMKG</p>
  </header>

  <section aria-label="Peringatan yang berlaku">
    @forelse ($peringatan as $p)
      <article class="bm-item bm-item--warga bm-tk--{{ $p->tingkat }}">
        <div class="bm-item__ikon" aria-hidden="true"><i class="bi {{ PW::JENIS[$p->jenis]['ikon'] ?? 'bi-megaphone' }}"></i></div>
        <div class="bm-item__isi">
          <h2>{{ $p->judul }}</h2>
          <p class="bm-item__tanda"><span class="bm-lencana bm-tk--{{ $p->tingkat }}">{{ PW::TINGKAT[$p->tingkat] ?? '' }}</span>
            <small>{{ $p->mulai_pada->translatedFormat('d F H.i') }} – {{ $p->berakhir_pada->translatedFormat('d F H.i') }} WIB</small></p>
          <p class="bm-item__teks">{{ $p->pesan }}</p>
          @if ($p->anjuran)
            <p class="bm-item__anjuran-judul">Yang perlu dilakukan</p>
            <ul class="bm-item__anjuran">
              @foreach (array_filter(array_map('trim', explode("\n", $p->anjuran))) as $baris)<li>{{ $baris }}</li>@endforeach
            </ul>
          @endif
          @if (! empty($p->data_sumber['poligon']) || ! empty($p->data_sumber['titik']))
            <button type="button" class="bm-tombol" data-fokus="p{{ $p->id }}"><i class="bi bi-geo" aria-hidden="true"></i> Lihat di peta</button>
          @endif
        </div>
      </article>
    @empty
      <div class="bm-aman"><i class="bi bi-shield-check" aria-hidden="true"></i><span><strong>Tidak ada peringatan untuk desa saat ini.</strong><small>Tetap perhatikan prakiraan cuaca di bawah.</small></span></div>
    @endforelse
  </section>

  <section class="bm-blok" aria-labelledby="bmPetaJudul">
    <h2 id="bmPetaJudul">Peta</h2>
    <div class="bm-peta" id="bmPeta" role="region" aria-label="Peta peringatan"><span class="bm-peta__muat">Memuat peta…</span></div>
  </section>

  <section class="bm-blok" aria-labelledby="bmCuacaJudul">
    <h2 id="bmCuacaJudul">Prakiraan Cuaca</h2>
    @include('bmkg._prakiraan')
  </section>

  @if ($gempa)
    <section class="bm-blok" aria-labelledby="bmGempaJudul">
      <h2 id="bmGempaJudul">Gempa Terbaru</h2>
      <article class="bm-item bm-tk--{{ $gempa['tingkat'] }}">
        <div class="bm-item__ikon" aria-hidden="true"><i class="bi bi-activity"></i></div>
        <div class="bm-item__isi">
          <h3>{{ $gempa['judul'] }}</h3>
          <p class="bm-item__teks">{{ $gempa['isi'] }}</p>
          <p class="bm-item__rinci">@foreach ($gempa['rincian'] as $l => $v)<span>{{ $l }}: <strong>{{ $v }}</strong></span>@endforeach</p>
        </div>
      </article>
    </section>
  @endif

  <script type="application/json" id="bmData">{!! json_encode([
      'desa' => $lokasi['lat'] === null ? null : ['lat' => $lokasi['lat'], 'lng' => $lokasi['lng'], 'nama' => 'Desa '.$lokasi['desa']],
      'kejadian' => $peringatan->map(fn ($p) => [
          'kunci' => 'p'.$p->id, 'jenis' => $p->jenis, 'tingkat' => $p->tingkat, 'judul' => $p->judul,
          'poligon' => $p->data_sumber['poligon'] ?? [], 'titik' => $p->data_sumber['titik'] ?? null, 'terdampak' => true,
      ])->when($gempa, fn ($c) => $c->push(collect($gempa)->only(['kunci', 'jenis', 'tingkat', 'judul', 'poligon', 'titik'])->all() + ['terdampak' => false]))->values(),
  ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) !!}</script>
@endsection

@push('scripts')
  <script type="module" src="{{ asset('assets/js/bmkg.js') }}?v={{ filemtime(public_path('assets/js/bmkg.js')) }}"></script>
@endpush

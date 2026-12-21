{{-- Slider sorotan: $sorotan = koleksi Artikel, $id = id carousel --}}
<div id="{{ $id }}" class="carousel slide ws-slider" data-bs-ride="carousel" data-bs-interval="6000">
  @if ($sorotan->count() > 1)
    <div class="carousel-indicators">
      @foreach ($sorotan as $i => $a)
        <button type="button" data-bs-target="#{{ $id }}" data-bs-slide-to="{{ $i }}" @class(['active' => $i === 0]) @if ($i === 0) aria-current="true" @endif aria-label="Berita {{ $i + 1 }}"></button>
      @endforeach
    </div>
  @endif
  <div class="carousel-inner">
    @foreach ($sorotan as $i => $a)
      <div @class(['carousel-item', 'active' => $i === 0])>
        {{-- Tanpa foto: slide polos (latar warna tema), bukan gambar pengganti di bawah gradasi gelap --}}
        <a @class(['ws-slide', 'is-polos' => ! $a->punya_sampul]) href="{{ $a->url }}">
          @if ($a->punya_sampul)<img src="{{ $a->sampul_url }}" alt="" @if ($i > 0) loading="lazy" @endif />@endif
          <div class="ws-slide__isi">
            <span class="ws-chip ws-chip--solid">{{ $a->kategori->nama }}</span>
            <h3 class="ws-clamp-2">{{ $a->judul }}</h3>
            <div class="ws-meta">
              <span><i class="bi bi-calendar3"></i>{{ $a->tanggal_terbit?->translatedFormat('d F Y') }}</span>
              <span><i class="bi bi-person"></i>{{ $a->penulis }}</span>
            </div>
          </div>
        </a>
      </div>
    @endforeach
  </div>
  @if ($sorotan->count() > 1)
    <button class="carousel-control-prev" type="button" data-bs-target="#{{ $id }}" data-bs-slide="prev"><span class="carousel-control-prev-icon" aria-hidden="true"></span><span class="visually-hidden">Sebelumnya</span></button>
    <button class="carousel-control-next" type="button" data-bs-target="#{{ $id }}" data-bs-slide="next"><span class="carousel-control-next-icon" aria-hidden="true"></span><span class="visually-hidden">Berikutnya</span></button>
  @endif
</div>

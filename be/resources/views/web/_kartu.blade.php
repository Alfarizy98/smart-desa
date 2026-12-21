{{-- Kartu berita grid: $a = Artikel (kategori di-eager-load) --}}
<a class="ws-card" href="{{ $a->url }}">
  @if ($a->punya_sampul)
    <div class="ws-card__img">
      <img src="{{ $a->sampul_url }}" alt="" loading="lazy" />
      <span class="ws-chip" style="{{ $a->kategori->gaya_badge }}">{{ $a->kategori->nama }}</span>
    </div>
  @endif
  <div class="ws-card__body">
    @unless ($a->punya_sampul)<span class="ws-chip align-self-start mb-2" style="{{ $a->kategori->gaya_badge }}">{{ $a->kategori->nama }}</span>@endunless
    <div class="ws-meta">
      <span><i class="bi bi-calendar3"></i>{{ $a->tanggal_terbit?->translatedFormat('d M Y') }}</span>
      <span><i class="bi bi-person"></i>{{ $a->penulis }}</span>
    </div>
    <h3 class="ws-clamp-2">{{ $a->judul }}</h3>
    <p class="ws-clamp-3">{{ $a->cuplikan }}</p>
    <span class="ws-card__lanjut">Selengkapnya <i class="bi bi-arrow-right"></i></span>
  </div>
</a>

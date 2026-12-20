{{-- Daftar bernomor 01–05: $daftar = koleksi Artikel, $kosong = teks saat kosong --}}
@if ($daftar->isEmpty())
  <p class="text-muted small py-3 mb-0">{{ $kosong ?? 'Belum ada berita.' }}</p>
@else
  <ol class="ws-nomor">
    @foreach ($daftar as $i => $a)
      <li>
        <a href="{{ $a->url }}">
          <span class="ws-nomor__no">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
          <span>
            <strong class="ws-clamp-2">{{ $a->judul }}</strong>
            <small><b>{{ $a->kategori->nama }}</b> | {{ $a->tanggal_terbit?->translatedFormat('d M Y') }}</small>
          </span>
        </a>
      </li>
    @endforeach
  </ol>
@endif

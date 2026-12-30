{{-- Satu kartu bagan SOTK. $s = App\Models\Sotk; $node = true → diberi data-node-id (titik garis SVG). --}}
@php $kades = $s->slot === 'kades'; @endphp
<button type="button" class="org-card {{ $kades ? 'org-card--kades' : '' }} {{ $s->isLowong() ? 'is-lowong' : '' }}"
        @if ($node ?? true) data-node-id="{{ $s->slot }}" @endif
        @if ($s->isStaf()) data-sembunyi-lowong @endif @if ($s->isTersembunyi()) hidden @endif
        data-slot="{{ $s->slot }}" data-detail='@json($s->dataDetail())'
        aria-label="Lihat detail {{ mb_strtolower($s->jabatan) }}: {{ $s->nama_tampil }}">
  <img class="org-card__foto" src="{{ $s->foto_url }}" alt="" loading="lazy" />
  <span class="org-card__info">
    <span class="org-card__jabatan" data-f="jabatan">{{ $s->jabatan }}</span>
    <span class="org-card__isi">
      <span class="org-card__nama" data-f="nama">{{ $s->nama_tampil }}</span>
      <span class="org-card__nipd" data-f="nipd" @if ($s->isLowong() || ! $s->nipd) hidden @endif>NIPD. {{ $s->nipd }}</span>
      <span class="org-card__hp" data-f="hp" @if ($s->isLowong() || ! $s->hp) hidden @endif><i class="bi bi-whatsapp" aria-hidden="true"></i> <span>{{ $s->hp }}</span></span>
    </span>
  </span>
</button>

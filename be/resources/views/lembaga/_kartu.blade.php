{{-- Satu kartu bagan lembaga (gaya kartu SOTK). $a = LembagaAnggota|null, $jabatan, $induk = id kartu atasan. --}}
@php
  $nama = $a?->penduduk?->nama ?? 'Belum diisi';
  $jab = $jabatan ?? $a->jabatan;
  $inisial = $a ? mb_strtoupper(mb_substr($nama, 0, 1)) : '?';
  $foto = $foto ?? "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='160' height='200'><rect width='160' height='200' fill='%231e3a5f'/><text x='50%' y='52%' font-family='Inter,Arial,sans-serif' font-size='64' font-weight='700' fill='%23fbbf24' text-anchor='middle' dominant-baseline='middle'>{$inisial}</text></svg>";
@endphp
<button type="button" class="org-card {{ ($utama ?? false) ? 'org-card--kades' : '' }} {{ $a || isset($namaTampil) ? '' : 'is-lowong' }}"
        @isset($id) data-node-id="{{ $id }}" @endisset @isset($induk) data-induk="{{ $induk }}" @endisset
        data-detail="{{ json_encode(['jabatan' => mb_strtoupper($jab), 'nama' => $namaTampil ?? $nama, 'kategori' => $kategori, 'foto' => $foto]) }}"
        aria-label="Lihat detail {{ mb_strtolower($jab) }}: {{ $namaTampil ?? $nama }}">
  <img class="org-card__foto" src="{{ $foto }}" alt="" />
  <span class="org-card__info">
    <span class="org-card__jabatan">{{ $jab }}</span>
    <span class="org-card__isi">
      <span class="org-card__nama">{{ $namaTampil ?? $nama }}</span>
      @if ($a?->no_anggota)<span class="org-card__nipd">No. {{ $a->no_anggota }}</span>@endif
    </span>
  </span>
</button>

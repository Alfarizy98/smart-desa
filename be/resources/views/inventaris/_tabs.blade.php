{{-- Navigasi modul Buku Inventaris Desa: daftar aset · rekap ($tab: aset|rekap) --}}
<ul class="nav nav-pills sd-pill-tabs gap-2 mb-3" aria-label="Bagian inventaris">
  @foreach ([
    'aset' => [route('inventaris.index'), 'bi-box-seam', 'Daftar Aset Desa'],
    'rekap' => [route('inventaris.rekap'), 'bi-clipboard-data', 'Rekapitulasi'],
  ] as $k => [$url, $ikon, $label])
    <li class="nav-item"><a class="nav-link d-inline-flex align-items-center gap-2 @if($tab === $k) active @endif" href="{{ $url }}" @if($tab === $k) aria-current="page" @endif><i class="bi {{ $ikon }}"></i> {{ $label }}</a></li>
  @endforeach
</ul>

{{-- Navigasi bawah untuk HP (< 992px). Isinya mengikuti menu navbar (web_menu):
     maksimal 5 slot; bila menunya lebih banyak → 4 slot + tombol "Menu" berisi semuanya.
     Submenu dibuka sebagai lembar dari bawah. Butuh $menuNav & $aktifMenu dari layouts.web. --}}
@php
  use App\Models\WebMenu;

  $ikon = function (WebMenu $m): string {
      $judul = mb_strtolower($m->judul);

      return match (true) {
          $m->isTetap() => 'bi-house-door',
          $m->tipe_tautan === WebMenu::MANDIRI => 'bi-person-badge',
          $m->tipe_tautan === WebMenu::PENGADUAN => 'bi-megaphone',
          str_contains($judul, 'profil') => 'bi-bank',
          str_contains($judul, 'layanan') => 'bi-file-earmark-text',
          str_contains($judul, 'informasi') => 'bi-info-circle',
          str_contains($judul, 'berita') => 'bi-newspaper',
          str_contains($judul, 'kontak') => 'bi-telephone',
          default => 'bi-grid',
      };
  };
  $menuAktif = fn (WebMenu $m): bool => $aktifMenu($m) || $m->anak->contains(fn ($a) => $aktifMenu($a));

  if ($menuNav->count() <= 5) {
      $diBar = $menuNav;
  } else {
      // Beranda & Layanan Mandiri selalu dapat tempat; sisanya menurut urutan. Urutan tampil tetap.
      $pilih = $menuNav->sortBy(fn (WebMenu $m) => $m->isTetap() ? 0 : ($m->tipe_tautan === WebMenu::MANDIRI ? 1 : 2))
          ->take(4)->pluck('id');
      $diBar = $menuNav->whereIn('id', $pilih);
  }
  $adaLainnya = $menuNav->count() > $diBar->count();
  $lainnyaAktif = $adaLainnya && $menuNav->whereNotIn('id', $diBar->pluck('id'))->contains($menuAktif);
@endphp

<nav class="ws-bawah d-lg-none" aria-label="Navigasi bawah">
  <ul>
    @foreach ($diBar as $m)
      <li>
        @if ($m->anak->isNotEmpty())
          <button type="button" class="ws-bawah__item {{ $menuAktif($m) ? 'active' : '' }}" data-bs-toggle="offcanvas" data-bs-target="#wsLembar{{ $m->id }}" aria-controls="wsLembar{{ $m->id }}">
            <i class="bi {{ $ikon($m) }}" aria-hidden="true"></i><span>{{ $m->judul }}</span>
          </button>
        @else
          <a class="ws-bawah__item {{ $aktifMenu($m) ? 'active' : '' }}" href="{{ $m->href }}" @if ($m->di_tab_baru) target="_blank" rel="noopener" @endif @if ($aktifMenu($m)) aria-current="page" @endif>
            <i class="bi {{ $ikon($m) }}" aria-hidden="true"></i><span>{{ $m->judul }}</span>
          </a>
        @endif
      </li>
    @endforeach
    @if ($adaLainnya)
      <li>
        <button type="button" class="ws-bawah__item {{ $lainnyaAktif ? 'active' : '' }}" data-bs-toggle="offcanvas" data-bs-target="#wsLembarMenu" aria-controls="wsLembarMenu">
          <i class="bi bi-list" aria-hidden="true"></i><span>Menu</span>
        </button>
      </li>
    @endif
  </ul>
</nav>

{{-- Lembar submenu per menu induk, lalu lembar "Menu" (seluruh menu) --}}
@php
  $lembar = $diBar->filter(fn ($m) => $m->anak->isNotEmpty())->map(fn ($m) => ['wsLembar'.$m->id, $m->judul, collect([$m])])->values();
  if ($adaLainnya) {
      $lembar->push(['wsLembarMenu', 'Menu', $menuNav]);
  }
@endphp
@foreach ($lembar as [$idLembar, $judulLembar, $isi])
  <div class="offcanvas offcanvas-bottom ws-lembar d-lg-none" tabindex="-1" id="{{ $idLembar }}" aria-labelledby="{{ $idLembar }}Judul">
    <div class="offcanvas-header">
      <h2 class="offcanvas-title" id="{{ $idLembar }}Judul">{{ $judulLembar }}</h2>
      <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
    </div>
    <div class="offcanvas-body">
      <ul class="ws-lembar__daftar">
        @foreach ($isi as $m)
          @if ($m->anak->isNotEmpty() && $isi->count() > 1)
            <li class="ws-lembar__grup">{{ $m->judul }}</li>
          @endif
          {{-- Menu tanpa submenu sesudah sebuah grup diberi garis agar tidak terlihat bagian grup itu --}}
          @if ($m->anak->isEmpty() && ! $loop->first && $isi->values()[$loop->index - 1]->anak->isNotEmpty())
            <li class="ws-lembar__sela" role="separator"></li>
          @endif
          {{-- Induk bertujuan "#" hanya wadah submenu → tidak jadi tautan --}}
          @foreach (collect($m->tipe_tautan === WebMenu::TANPA ? [] : [$m])->merge($m->anak) as $t)
            <li>
              <a class="{{ $aktifMenu($t) ? 'active' : '' }}" href="{{ $t->href }}" @if ($t->di_tab_baru) target="_blank" rel="noopener" @endif @if ($aktifMenu($t)) aria-current="page" @endif>
                <span>{{ $t->judul }}</span>
                <i class="bi {{ $t->di_tab_baru ? 'bi-box-arrow-up-right' : 'bi-chevron-right' }}" aria-hidden="true"></i>
              </a>
            </li>
          @endforeach
        @endforeach
      </ul>
    </div>
  </div>
@endforeach

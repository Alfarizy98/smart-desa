{{-- Isian modal menu. $p = prefix id ("am" tambah / "em" ubah), $induk = menu induk (null = menu utama). --}}
<div class="modal-body">
  <input type="hidden" name="induk_id" value="{{ $induk?->id }}" />
  @if ($induk)
    <div class="alert alert-light border small py-2 mb-3"><i class="bi bi-diagram-2 text-success"></i> Submenu dari <strong>{{ $induk->judul }}</strong> — tampil di dropdown menu tersebut.</div>
  @endif
  <div class="mb-3">
    <label class="form-label req" for="{{ $p }}Judul">Nama {{ $induk ? 'Submenu' : 'Menu' }}</label>
    <input type="text" class="form-control" id="{{ $p }}Judul" name="judul" maxlength="60" placeholder="{{ $induk ? 'mis. Sejarah Desa' : 'mis. Profil Desa' }}" required />
    <div class="invalid-feedback">Nama menu wajib diisi.</div>
  </div>
  <div class="mb-3" id="{{ $p }}TipeWrap">
    <label class="form-label req d-block">Tautan</label>
    @php
      $tipeOpsi = [['Halaman', 'Halaman Statis', 'bi-file-earmark-text'], ['Kategori', 'Kategori Artikel', 'bi-tags'], ['Jdih', 'JDIH', 'bi-bank2'], ['Luar', 'Tautan Luar', 'bi-box-arrow-up-right'], ['Beranda', 'Beranda', 'bi-house-door']];
      if (! $induk) {
          array_unshift($tipeOpsi, ['Tanpa', 'Tanpa Tautan', 'bi-hash']);
      }
    @endphp
    <div class="segmented flex-wrap" role="radiogroup" aria-label="Tipe tautan menu" id="{{ $p }}TipeGroup">
      @foreach ($tipeOpsi as [$id, $tipe, $ikon])
        <input type="radio" name="tipe_tautan" id="{{ $p }}Tipe{{ $id }}" value="{{ $tipe }}" @checked($tipe === ($induk ? 'Halaman Statis' : 'Tanpa Tautan')) />
        <label for="{{ $p }}Tipe{{ $id }}"><i class="bi {{ $ikon }}"></i> {{ $tipe }}</label>
      @endforeach
    </div>
    @unless ($induk)
      <div class="form-hint">"Tanpa Tautan" (#) = menu pembungkus dropdown; tetap tampil di navbar walau belum punya submenu.</div>
    @endunless
  </div>
  <div class="cond-group mb-3" id="{{ $p }}GrpHalaman">
    <label class="form-label req" for="{{ $p }}Halaman">Halaman Statis</label>
    <select class="form-select" id="{{ $p }}Halaman" name="halaman_id">
      @forelse ($halaman as $h)
        <option value="{{ $h->id }}">{{ $h->judul }}{{ $h->isTerbit() ? '' : ' (draf)' }}</option>
      @empty
        <option value="">— Belum ada halaman statis —</option>
      @endforelse
    </select>
    <div class="form-hint">Kelola isinya di <a href="{{ route('halaman-statis.index') }}">Halaman Statis</a>.</div>
  </div>
  <div class="cond-group mb-3" id="{{ $p }}GrpKategori">
    <label class="form-label req" for="{{ $p }}Kategori">Kategori Artikel</label>
    <select class="form-select" id="{{ $p }}Kategori" name="kategori_id">
      @foreach ($kategori as $k)
        <option value="{{ $k->id }}">{{ $k->nama }}{{ $k->isAktif() ? '' : ' (nonaktif)' }}</option>
      @endforeach
    </select>
  </div>
  <div class="cond-group mb-3" id="{{ $p }}GrpLuar">
    <label class="form-label req" for="{{ $p }}Url">URL Tautan Luar</label>
    <input type="url" class="form-control" id="{{ $p }}Url" name="url_luar" maxlength="255" placeholder="https://…" />
    <div class="form-check mt-2">
      <input class="form-check-input" type="checkbox" id="{{ $p }}TabBaru" name="buka_tab_baru" value="1" checked />
      <label class="form-check-label" for="{{ $p }}TabBaru">Buka di tab baru</label>
    </div>
  </div>
  <div class="mb-1">
    <label class="form-label req d-block">Status</label>
    <div class="segmented" role="radiogroup" aria-label="Status menu">
      <input type="radio" name="status" id="{{ $p }}StAktif" value="Aktif" checked />
      <label for="{{ $p }}StAktif"><i class="bi bi-check-circle"></i> Aktif</label>
      <input type="radio" name="status" id="{{ $p }}StNonaktif" value="Nonaktif" />
      <label for="{{ $p }}StNonaktif"><i class="bi bi-slash-circle"></i> Nonaktif</label>
    </div>
  </div>
</div>

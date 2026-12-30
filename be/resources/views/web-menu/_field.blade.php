{{-- Isian modal menu. $p = prefix id ("am" tambah / "em" ubah), $induk = menu induk (null = menu utama). --}}
<div class="modal-body wm-modal-body">
  <input type="hidden" name="induk_id" value="{{ $induk?->id }}" />

  @if ($induk)
    <div class="wm-parent-info mb-3">
      <i class="bi bi-diagram-2 text-success"></i>
      <span>Submenu dari <strong>{{ $induk->judul }}</strong> &mdash; tampil di dropdown menu tersebut.</span>
    </div>
  @endif

  <div class="mb-3">
    <label class="form-label req" for="{{ $p }}Judul">Nama {{ $induk ? 'Submenu' : 'Menu' }}</label>
    <input type="text" class="form-control" id="{{ $p }}Judul" name="judul" maxlength="60" placeholder="{{ $induk ? 'mis. Sejarah Desa' : 'mis. Profil Desa' }}" required />
    <div class="invalid-feedback">Nama menu wajib diisi.</div>
  </div>

  <div class="mb-3" id="{{ $p }}TipeWrap">
    <label class="form-label req" for="{{ $p }}Tipe">Tautan</label>
    @php
      $tipeOpsi = ['Halaman Statis', 'Kategori Artikel', 'UMKM', 'JDIH', 'Perpustakaan', 'SOTK', 'Pembangunan', 'Peta Desa', 'Keuangan Desa', 'Lembaga Desa', 'Data Kesehatan', 'Pengaduan', 'Layanan Mandiri', 'Tautan Luar', 'Beranda'];
      if (! $induk) {
          array_unshift($tipeOpsi, 'Tanpa Tautan');
      }
    @endphp
    <select class="form-select" id="{{ $p }}Tipe" name="tipe_tautan" data-search="false" required>
      @foreach ($tipeOpsi as $tipe)
        <option value="{{ $tipe }}" @selected($loop->first)>{{ $tipe }}</option>
      @endforeach
    </select>
    <div class="form-hint mt-2 d-none" id="{{ $p }}HintUmkm"><i class="bi bi-info-circle me-1"></i>Membuka halaman <strong>/umkm</strong> di tab baru. Produknya diisi di <a href="{{ route('section-beranda.edit', 'umkm') }}">Section Beranda → Produk UMKM</a>.</div>
    <div class="form-hint mt-2 d-none" id="{{ $p }}HintPerpustakaan"><i class="bi bi-info-circle me-1"></i>Membuka halaman <strong>/perpustakaan</strong> di tab baru. Bukunya diisi di menu Perpustakaan.</div>
    @unless ($induk)
      <div class="form-hint mt-2" id="{{ $p }}HintTanpa"><i class="bi bi-info-circle me-1"></i><strong>Tanpa Tautan</strong> (#) digunakan sebagai menu pembungkus dropdown; tetap tampil di navbar walau belum punya submenu.</div>
    @endunless
  </div>

  <div class="cond-group wm-cond mb-3" id="{{ $p }}GrpHalaman">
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

  <div class="cond-group wm-cond mb-3" id="{{ $p }}GrpKategori">
    <label class="form-label req" for="{{ $p }}Kategori">Kategori Artikel</label>
    <select class="form-select" id="{{ $p }}Kategori" name="kategori_id">
      @forelse ($kategori as $k)
        <option value="{{ $k->id }}">{{ $k->nama }}{{ $k->isAktif() ? '' : ' (nonaktif)' }}</option>
      @empty
        <option value="">— Belum ada kategori artikel —</option>
      @endforelse
    </select>
    <div class="form-hint">Kelola isinya di <a href="{{ route('kategori-artikel.index') }}">Kategori Artikel</a>. Di situs publik dibuka di tab baru.</div>
  </div>

  <div class="cond-group wm-cond mb-3" id="{{ $p }}GrpLuar">
    <label class="form-label req" for="{{ $p }}Url">URL Tautan Luar</label>
    <input type="url" class="form-control" id="{{ $p }}Url" name="url_luar" maxlength="255" placeholder="https://contoh.desa.id" />
    <div class="form-check mt-2">
      <input class="form-check-input" type="checkbox" id="{{ $p }}TabBaru" name="buka_tab_baru" value="1" checked />
      <label class="form-check-label" for="{{ $p }}TabBaru">Buka di tab baru</label>
    </div>
  </div>

  <div class="wm-status-row pt-2 border-top">
    <label class="form-label req m-0">Status</label>
    <div class="segmented" role="radiogroup" aria-label="Status menu">
      <input type="radio" name="status" id="{{ $p }}StAktif" value="Aktif" checked />
      <label for="{{ $p }}StAktif"><i class="bi bi-check-circle"></i> Aktif</label>
      <input type="radio" name="status" id="{{ $p }}StNonaktif" value="Nonaktif" />
      <label for="{{ $p }}StNonaktif"><i class="bi bi-slash-circle"></i> Nonaktif</label>
    </div>
  </div>
</div>

{{-- Isian modal kategori. $p = prefix id ("am" tambah / "em" ubah). --}}
<div class="modal-body">
  <div class="mb-3">
    <label class="form-label req" for="{{ $p }}Nama">Nama Kategori</label>
    <input type="text" class="form-control" id="{{ $p }}Nama" name="nama" maxlength="80" placeholder="mis. Berita" required />
    <div class="invalid-feedback">Nama kategori wajib diisi.</div>
  </div>
  <div class="mb-3">
    <label class="form-label req" for="{{ $p }}Slug">Slug (URL)</label>
    <div class="input-group has-validation">
      <span class="input-group-text">/kategori/</span>
      <input type="text" class="form-control mono" id="{{ $p }}Slug" name="slug" maxlength="100" pattern="[a-z0-9]+(-[a-z0-9]+)*" placeholder="terisi-otomatis" required />
      <div class="invalid-feedback">Slug wajib diisi (huruf kecil, angka, tanda hubung).</div>
    </div>
    <div class="form-hint">Terisi otomatis dari nama; boleh diubah manual. Harus unik.@if ($p === 'em') Tautan Menu Navbar ke kategori ini ikut diperbarui.@endif</div>
  </div>
  <div class="mb-3">
    <label class="form-label" for="{{ $p }}Warna">Warna Label</label>
    <input type="color" class="form-control form-control-color" id="{{ $p }}Warna" name="warna" value="#198754" title="Pilih warna label kategori" />
  </div>
  <div class="mb-3">
    <label class="form-label req d-block">Status</label>
    <div class="segmented" role="radiogroup" aria-label="Status kategori">
      <input type="radio" name="status" id="{{ $p }}StAktif" value="Aktif" checked />
      <label for="{{ $p }}StAktif"><i class="bi bi-check-circle"></i> Aktif</label>
      <input type="radio" name="status" id="{{ $p }}StNonaktif" value="Nonaktif" />
      <label for="{{ $p }}StNonaktif"><i class="bi bi-slash-circle"></i> Nonaktif</label>
    </div>
    <div class="form-hint">Kategori nonaktif — beserta artikelnya — disembunyikan dari web publik.</div>
  </div>
  <div class="mb-1">
    <label class="form-label" for="{{ $p }}Deskripsi">Deskripsi</label>
    <textarea class="form-control" id="{{ $p }}Deskripsi" name="deskripsi" rows="2" maxlength="255" placeholder="Deskripsi singkat kategori (opsional)."></textarea>
  </div>
</div>

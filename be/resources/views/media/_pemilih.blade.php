{{--
  Modal pemilih Media Library (dipakai form artikel, halaman statis, pengaturan web).
  JS: assets/js/media-pemilih.js → SD.pilihMedia({ folder }) → Promise<item|null>,
  atau tombol [data-pilih-media] data-input="#idHidden" data-preview="#img".
--}}
{{-- Bawaan memakai izin Artikel; modul lain bisa memberi $urlPilih, $urlUnggah, $bisaUnggah, $maksPdfKb, $maksGambarKb. --}}
@php $bisaUnggah ??= auth()->user()?->can('artikel.tambah'); @endphp
<div class="modal fade" id="mediaPemilih" tabindex="-1" aria-labelledby="mediaPemilihLabel" aria-hidden="true"
     data-url="{{ $urlPilih ?? route('media.pilih') }}" data-unggah="{{ $bisaUnggah ? ($urlUnggah ?? route('media.store')) : '' }}"
     data-maks-pdf-kb="{{ $maksPdfKb ?? '' }}" data-maks-gambar-kb="{{ $maksGambarKb ?? '' }}" data-csrf="{{ csrf_token() }}">
  <div class="modal-dialog modal-dialog-centered modal-xl">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title d-flex align-items-center gap-2" id="mediaPemilihLabel"><i class="bi bi-images text-success"></i> Pilih dari Media &amp; Library</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <div class="mp-toolbar">
          <div class="mp-toolbar__filter">
            <div class="search-inline">
              <i class="bi bi-search" aria-hidden="true"></i>
              <input type="search" class="form-control" id="mpCari" placeholder="Cari gambar…" aria-label="Cari gambar" />
            </div>
            <div class="mp-toolbar__folder">
              <select class="form-select" id="mpFolder" aria-label="Folder" data-search="false">
                <option value="">Semua folder</option>
                @foreach (\App\Models\Media::FOLDER as $f)<option>{{ $f }}</option>@endforeach
              </select>
            </div>
          </div>
          @if ($bisaUnggah)
            <label class="btn btn-soft btn-sm mb-0 d-inline-flex align-items-center gap-1" id="mpBerkasLabel" for="mpBerkas"><i class="bi bi-cloud-arrow-up"></i> Unggah Gambar Baru</label>
            <input type="file" id="mpBerkas" accept="image/jpeg,image/png,image/webp,image/gif" multiple class="d-none" />
          @endif
        </div>
        <div class="mp-grid" id="mpGrid" role="listbox" aria-label="Daftar gambar"></div>
        <div class="mp-status" id="mpStatus">Memuat…</div>
        <div class="text-center mt-2"><button type="button" class="btn btn-ghost btn-sm" id="mpLagi" hidden>Muat lebih banyak</button></div>
      </div>
      <div class="modal-footer justify-content-between">
        <span class="small text-muted-2" id="mpTerpilih">Belum ada gambar dipilih.</span>
        <div class="d-flex gap-2">
          @can('artikel.lihat')
            <a class="btn btn-ghost" href="{{ route('media.index') }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Kelola Media</a>
          @endcan
          <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn btn-primary" id="mpPakai" disabled><i class="bi bi-check2-circle"></i> Gunakan Gambar</button>
        </div>
      </div>
    </div>
  </div>
</div>

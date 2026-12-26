{{-- Pilihan foto: unggah (masuk Media Library) atau pilih dari Media & Library. $id = awalan id, $foto = URL foto saat ini, $punya = ada foto tersimpan, $field = nama input (bawaan "foto" → foto, foto_media, hapus_foto). --}}
@php $field = $field ?? 'foto'; $kosong = 'data:image/svg+xml,'.rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 160 100"><rect width="160" height="100" fill="#eef2ee"/><path d="M60 64l14-16 10 11 8-8 14 13z" fill="#c5d0c8"/><circle cx="66" cy="38" r="6" fill="#c5d0c8"/></svg>'); @endphp
<div class="row g-3 align-items-start">
  <div class="col-sm-5">
    <img id="{{ $id }}FotoPratinjau" class="pb-foto" alt="Pratinjau foto" data-kosong="{{ $kosong }}" src="{{ $foto ?: $kosong }}" />
  </div>
  <div class="col-sm-7">
    <div class="d-grid gap-2">
      @can('artikel.lihat')
        <button type="button" class="btn btn-soft btn-sm" data-pilih-media data-input="#{{ $id }}FotoMedia" data-preview="#{{ $id }}FotoPratinjau" data-folder="Gambar"><i class="bi bi-images"></i> Pilih dari Media &amp; Library</button>
      @endcan
      <label class="btn btn-ghost btn-sm mb-0" for="{{ $id }}Foto"><i class="bi bi-upload"></i> {{ $punya ? 'Unggah Foto Lain' : 'Unggah dari Komputer' }}</label>
    </div>
    <input type="file" id="{{ $id }}Foto" name="{{ $field }}" accept="image/jpeg,image/png,image/webp" class="d-none" data-foto-input data-preview="#{{ $id }}FotoPratinjau" data-media="#{{ $id }}FotoMedia" />
    <input type="hidden" id="{{ $id }}FotoMedia" name="{{ $field }}_media" value="{{ old($field.'_media') }}" />
    @if ($punya)
      <div class="form-check mt-2">
        <input class="form-check-input" type="checkbox" id="{{ $id }}HapusFoto" name="hapus_{{ $field }}" value="1" @checked(old('hapus_'.$field)) />
        <label class="form-check-label small text-danger" for="{{ $id }}HapusFoto">Hapus {{ $field === 'foto' ? 'foto' : $field }}</label>
      </div>
    @endif
    <div class="form-hint mt-2">JPG/PNG/WEBP maks. 2 MB. Unggahan otomatis masuk Media &amp; Library.</div>
    @error($field)<div class="text-danger small mt-1">{{ $message }}</div>@enderror
    @error($field.'_media')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
  </div>
</div>

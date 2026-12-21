{{--
  Modal editor gambar Media Library (crop, putar, filter, watermark, kompresi).
  JS: assets/js/media-editor.js → SD.editorGambar.buka({ sumber, judul, mode }) → Promise<hasil|null>.
--}}
@php
  $desaWm = \App\Models\IdentitasDesa::ambil();
  $teksWm = '© '.($desaWm->nama_desa ? $desaWm->sebutan_desa.' '.$desaWm->nama_desa : 'Smart Desa');
@endphp
<div class="modal fade" id="editorGambar" tabindex="-1" aria-labelledby="editorGambarLabel" aria-hidden="true" data-bs-backdrop="static" data-watermark="{{ $teksWm }}">
  <div class="modal-dialog modal-dialog-centered modal-fullscreen-lg-down" style="max-width:1320px">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title d-flex align-items-center gap-2" id="editorGambarLabel"><i class="bi bi-crop text-success"></i> Edit Gambar <small class="text-muted-2 fw-normal" id="edAntrean"></small></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body p-0">
        <div class="ed-layout">
          {{-- Panggung crop --}}
          <div class="ed-panggung">
            <div class="ed-kanvas" id="edKanvas">
              <canvas id="edStage" aria-label="Pratinjau gambar"></canvas>
              <div class="ed-crop" id="edCrop" tabindex="0" aria-label="Area potong — geser untuk memindahkan">
                <span class="ed-wm" id="edWm" hidden></span>
                <span class="ed-handle" data-h="nw"></span><span class="ed-handle" data-h="ne"></span>
                <span class="ed-handle" data-h="sw"></span><span class="ed-handle" data-h="se"></span>
              </div>
            </div>
            <p class="ed-petunjuk"><i class="bi bi-arrows-move"></i> Geser kotak untuk memindahkan area potong, tarik sudut untuk mengubah ukuran.</p>
          </div>

          {{-- Panel pengaturan --}}
          <div class="ed-panel">
            <div class="ed-seksi">
              <div class="ed-judul">1. Opsi Simpan</div>
              <label class="form-label req" for="edNama">Nama Media</label>
              <input type="text" class="form-control" id="edNama" maxlength="150" />
              <div class="mt-2" id="edModeWrap" hidden>
                <div class="form-check">
                  <input class="form-check-input" type="radio" name="edMode" id="edModeTimpa" value="timpa" checked />
                  <label class="form-check-label" for="edModeTimpa">Timpa file media ini <small class="text-muted-2">(tautan di artikel/halaman ikut diperbarui)</small></label>
                </div>
                <div class="form-check">
                  <input class="form-check-input" type="radio" name="edMode" id="edModeBaru" value="baru" />
                  <label class="form-check-label" for="edModeBaru">Simpan sebagai media baru</label>
                </div>
              </div>
            </div>

            <div class="ed-seksi">
              <div class="ed-judul">2. Rasio Crop</div>
              <div class="segmented ed-seg" role="radiogroup" aria-label="Rasio crop">
                @foreach (['bebas' => 'Bebas', '16:9' => '16:9', '4:3' => '4:3', '1:1' => '1:1', '3:4' => '3:4'] as $v => $l)
                  <input type="radio" name="edRasio" id="edRasio{{ $loop->index }}" value="{{ $v }}" @checked($v === 'bebas') />
                  <label for="edRasio{{ $loop->index }}">{{ $l }}</label>
                @endforeach
              </div>
              <div class="d-flex gap-2 mt-2">
                <button type="button" class="btn btn-ghost btn-sm flex-fill" id="edPutar"><i class="bi bi-arrow-clockwise"></i> Putar 90°</button>
                <button type="button" class="btn btn-ghost btn-sm flex-fill" id="edReset"><i class="bi bi-bounding-box"></i> Reset Crop</button>
              </div>
            </div>

            <div class="ed-seksi">
              <div class="ed-judul">3. Filter Foto</div>
              <div class="segmented ed-seg" role="radiogroup" aria-label="Filter foto">
                @foreach (['normal' => 'Normal', 'bw' => 'B&W', 'vintage' => 'Vintage', 'kontras' => 'Kontras', 'hangat' => 'Hangat'] as $v => $l)
                  <input type="radio" name="edFilter" id="edFilter{{ $loop->index }}" value="{{ $v }}" @checked($v === 'normal') />
                  <label for="edFilter{{ $loop->index }}">{{ $l }}</label>
                @endforeach
              </div>
            </div>

            <div class="ed-seksi">
              <div class="ed-judul">4. Watermark Desa</div>
              <div class="segmented ed-seg" role="radiogroup" aria-label="Watermark">
                @foreach (['tanpa' => ['Tanpa', ''], 'putih' => ['Putih', 'bi-square'], 'hitam' => ['Hitam', 'bi-square-fill']] as $v => [$l, $ikon])
                  <input type="radio" name="edWatermark" id="edWm{{ $loop->index }}" value="{{ $v }}" @checked($v === 'tanpa') />
                  <label for="edWm{{ $loop->index }}">@if ($ikon)<i class="bi {{ $ikon }}"></i> @endif{{ $l }}</label>
                @endforeach
              </div>
              <div class="form-hint">Teks: <span class="mono">{{ $teksWm }}</span> di pojok kanan bawah.</div>
            </div>

            <div class="ed-seksi">
              <div class="ed-judul">5. Kompresi &amp; Ukuran</div>
              <div class="row g-2">
                <div class="col-6">
                  <label class="form-label" for="edFormat">Format Output</label>
                  <select class="form-select" id="edFormat">
                    <option value="image/webp" selected>WebP (paling ringan)</option>
                    <option value="image/jpeg">JPEG</option>
                    <option value="image/png">PNG (tanpa kompresi)</option>
                  </select>
                </div>
                <div class="col-6">
                  <label class="form-label" for="edLebar">Lebar Maksimal</label>
                  <select class="form-select" id="edLebar">
                    <option value="1920">1920 px (HD)</option>
                    <option value="1280" selected>1280 px (Web)</option>
                    <option value="800">800 px (Ringan)</option>
                    <option value="0">Ukuran asli</option>
                  </select>
                </div>
              </div>
              <div class="d-flex justify-content-between align-items-center mt-2">
                <label class="form-label mb-0" for="edKualitas">Kualitas Kompresi</label>
                <strong id="edKualitasNilai">80%</strong>
              </div>
              <input type="range" class="form-range" id="edKualitas" min="40" max="100" step="5" value="80" />
              <div class="ed-info">
                <div><span>Dimensi output</span><strong id="edDimensi">-</strong></div>
                <div><span>Estimasi ukuran</span><strong id="edUkuran" class="text-success">-</strong></div>
                <div><span>Ukuran asli</span><strong id="edAsli">-</strong></div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer justify-content-between">
        <button type="button" class="btn btn-ghost" id="edLewati" hidden><i class="bi bi-skip-forward"></i> Pakai Gambar Asli</button>
        <div class="d-flex gap-2 ms-auto">
          <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn btn-primary" id="edSimpan"><i class="bi bi-check2-circle"></i> Simpan Hasil</button>
        </div>
      </div>
    </div>
  </div>
</div>

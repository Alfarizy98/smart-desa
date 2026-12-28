{{-- Modal Tambah/Ubah/Hapus Kode Isian (tab Kode Isian di Pengaturan Umum Surat) --}}
@php
  // Modal yang dibuka ulang setelah error validasi server (isian dipertahankan)
  $modalError = $errors->any() ? old('_modal') : null;
  $sumber = ['penduduk' => \App\Models\KodeIsian::SUMBER_PENDUDUK, 'desa' => \App\Models\KodeIsian::SUMBER_DESA];
@endphp
  @foreach (['add' => ['addKodeModal', 'ak', 'Tambah Kode Isian', 'bi-plus-square', 'Simpan Kode', route('kode-isian.store')],
             'edit' => ['editKodeModal', 'ek', 'Ubah Kode Isian', 'bi-pencil', 'Perbarui Kode', old('_id') ? route('kode-isian.update', old('_id')) : '#']] as $mode => [$mid, $p, $judul, $ikon, $tombol, $aksi])
    @php
      // Isian lama hanya untuk modal yang memicu error
      $o = fn (string $f, $d = '') => $modalError === $mode ? old($f, $d) : $d;
      $tipeAktif = $o('tipe', 'manual');
    @endphp
    <div class="modal fade" id="{{ $mid }}" tabindex="-1" aria-labelledby="{{ $mid }}Label" aria-hidden="true"
         @if ($modalError === $mode) data-auto-open @endif>
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title d-flex align-items-center gap-2" id="{{ $mid }}Label"><i class="bi {{ $ikon }} text-success"></i> {{ $judul }}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <form method="post" action="{{ $aksi }}" novalidate class="js-kode-form" data-mode="{{ $mode }}">
            @csrf
            @if ($mode === 'edit') @method('PUT') @endif
            <input type="hidden" name="_modal" value="{{ $mode }}" />
            <input type="hidden" name="_id" value="{{ $o('_id') }}" />
            <div class="modal-body">
              <div class="mb-3">
                <label class="form-label req" for="{{ $p }}Kode">Kode</label>
                <div class="input-group">
                  <span class="input-group-text mono">[</span>
                  <input type="text" class="form-control mono @if($modalError === $mode) @error('kode') is-invalid @enderror @endif" id="{{ $p }}Kode" name="kode" value="{{ $o('kode') }}"
                         placeholder="nama_usaha" required maxlength="50" pattern="[a-zA-Z][a-zA-Z0-9_ ]*" autocomplete="off" />
                  <span class="input-group-text mono">]</span>
                  <x-ferr for="kode" pesan="Kode wajib diisi: huruf, angka, garis bawah, diawali huruf." />
                </div>
                <div class="form-hint">Ditulis di template sebagai <span class="mono">[kode]</span>. Huruf kecil, spasi otomatis jadi garis bawah.</div>
              </div>
              <div class="mb-3">
                <label class="form-label req" for="{{ $p }}Ket">Keterangan</label>
                <input type="text" class="form-control @if($modalError === $mode) @error('keterangan') is-invalid @enderror @endif" id="{{ $p }}Ket" name="keterangan" value="{{ $o('keterangan') }}"
                       placeholder="mis. Nama usaha" required maxlength="100" />
                <x-ferr for="keterangan" pesan="Keterangan wajib diisi." />
              </div>
              <div class="mb-3">
                <label class="form-label req d-block">Tipe</label>
                <div class="segmented" role="radiogroup" aria-label="Tipe kode isian">
                  @foreach (['manual' => 'bi-keyboard', 'penduduk' => 'bi-person', 'desa' => 'bi-bank'] as $t => $ik)
                    <input type="radio" name="tipe" id="{{ $p }}Tipe{{ $t }}" value="{{ $t }}" class="js-tipe" @checked($tipeAktif === $t) />
                    <label for="{{ $p }}Tipe{{ $t }}"><i class="bi {{ $ik }}"></i> {{ $tipeKode[$t] }}</label>
                  @endforeach
                </div>
                <div class="form-hint js-tipe-hint" data-tipe="manual" @if($tipeAktif !== 'manual') hidden @endif>Diisi warga saat mengajukan surat, atau operator di form cetak (mis. nama usaha).</div>
                <div class="form-hint js-tipe-hint" data-tipe="penduduk" @if($tipeAktif !== 'penduduk') hidden @endif>Diambil otomatis dari data pemohon (warga maupun non-warga).</div>
                <div class="form-hint js-tipe-hint" data-tipe="desa" @if($tipeAktif !== 'desa') hidden @endif>Diambil otomatis dari Identitas Desa.</div>
              </div>
              @php $bentuk = $o('jenis_input', 'teks'); @endphp
              <div class="js-manual" @if($tipeAktif !== 'manual') hidden @endif>
                <div class="mb-3">
                  <label class="form-label req" for="{{ $p }}Bentuk">Bentuk isian</label>
                  <select class="form-select js-bentuk" id="{{ $p }}Bentuk" name="jenis_input" data-search="false" @if($tipeAktif !== 'manual') disabled @endif>
                    @foreach (\App\Models\KodeIsian::INPUT as $b => $label)<option value="{{ $b }}" @selected($bentuk === $b)>{{ $label }}</option>@endforeach
                  </select>
                </div>
                <div class="mb-3 js-pilihan" @if($bentuk !== 'pilihan') hidden @endif>
                  <label class="form-label req" for="{{ $p }}Pilihan">Daftar pilihan</label>
                  <textarea class="form-control @if($modalError === $mode) @error('pilihan') is-invalid @enderror @endif" id="{{ $p }}Pilihan" name="pilihan" rows="4" maxlength="2000" placeholder="Satu pilihan per baris, mis.&#10;Darat&#10;Sawah&#10;Pekarangan" @if($bentuk === 'pilihan' && $tipeAktif === 'manual') required @else disabled @endif>{{ $o('pilihan') }}</textarea>
                  <x-ferr for="pilihan" pesan="Tulis daftar pilihannya, satu pilihan per baris." />
                </div>
                <div class="mb-3">
                  <label class="form-label" for="{{ $p }}Petunjuk">Contoh isian</label>
                  <input type="text" class="form-control" id="{{ $p }}Petunjuk" name="petunjuk" value="{{ $o('petunjuk') }}" maxlength="150" placeholder="mis. 250 m²" @if($tipeAktif !== 'manual') disabled @endif />
                  <div class="form-hint">Tampil samar di dalam kolom sebagai contoh untuk warga.</div>
                </div>
              </div>
              @foreach ($sumber as $t => $opsi)
                <div class="mb-3 js-sumber" data-tipe="{{ $t }}" @if($tipeAktif !== $t) hidden @endif>
                  <label class="form-label req" for="{{ $p }}Sumber{{ $t }}">Data yang diambil</label>
                  <select class="form-select @if($modalError === $mode && $tipeAktif === $t) @error('sumber_field') is-invalid @enderror @endif" id="{{ $p }}Sumber{{ $t }}" name="sumber_{{ $t }}" @if($tipeAktif === $t) required @else disabled @endif>
                    <option value="">Pilih kolom…</option>
                    @foreach ($opsi as $kol => $label)
                      <option value="{{ $kol }}" @selected($tipeAktif === $t && $o('sumber_'.$t) === $kol)>{{ $label }}</option>
                    @endforeach
                  </select>
                  <x-ferr for="sumber_field" pesan="Pilih data yang diambil." />
                </div>
              @endforeach
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> {{ $tombol }}</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endforeach

  <!-- Konfirmasi Hapus -->
  <div class="modal fade" id="deleteKodeModal" tabindex="-1" aria-labelledby="deleteKodeLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-body text-center p-4">
          <div class="stat-card__icon tint-rose mx-auto mb-3" style="width:60px;height:60px;font-size:1.8rem;"><i class="bi bi-exclamation-triangle"></i></div>
          <h5 class="mb-1" id="deleteKodeLabel">Hapus Kode Isian?</h5>
          <p class="text-muted-2 mb-4" id="deleteKodeNama">Kode akan dihapus.</p>
          <form method="post" action="#" id="deleteKodeForm" class="d-flex gap-2 justify-content-center">
            @csrf @method('DELETE')
            <button type="button" class="btn btn-ghost px-4" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-danger px-4"><i class="bi bi-trash"></i> Hapus</button>
          </form>
        </div>
      </div>
    </div>
  </div>

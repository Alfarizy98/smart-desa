{{-- Isian rincian anggaran. $px prefix id; $aktif = form terakhir dikirim; $tetap = kelompok (ubah) atau null (tambah). --}}
@php
  use App\Models\KeuanganAnggaran;
  $nilai = fn (string $k, $bawaan = null) => $aktif ? old($k, $bawaan) : $bawaan;
  $err = fn (string $k) => $aktif && $errors->has($k) ? 'is-invalid' : '';
  $pesan = fn (string $k, string $bawaan) => $aktif && $errors->has($k) ? $errors->first($k) : $bawaan;
  $kel = $tetap ?? $nilai('kelompok', $kelompokAwal ?? 'pendapatan');
@endphp
<div class="row g-3" data-rincian-form>
  @if ($tetap)
    <input type="hidden" data-kelompok value="{{ $tetap }}" />
    <div class="col-12">
      <label class="form-label">Kelompok</label>
      <input type="text" class="form-control" readonly data-f="kelompok_label" value="{{ KeuanganAnggaran::KELOMPOK[$tetap][0] ?? '' }}" />
    </div>
  @else
    <div class="col-12">
      <label class="form-label req" for="{{ $px }}Kelompok">Kelompok</label>
      <select class="form-select {{ $err('kelompok') }}" id="{{ $px }}Kelompok" name="kelompok" data-native data-kelompok required>
        @foreach (KeuanganAnggaran::KELOMPOK as $k => [$lbl])
          <option value="{{ $k }}" @selected($kel === $k)>{{ $lbl }}</option>
        @endforeach
      </select>
      <div class="invalid-feedback">{{ $pesan('kelompok', 'Pilih kelompok.') }}</div>
    </div>
  @endif
  <div class="col-12">
    <label class="form-label req" for="{{ $px }}Rekening" data-label-rekening>Kode Rekening</label>
    <select class="form-select {{ $err('rekening') }}" id="{{ $px }}Rekening" name="rekening" data-native data-f="rekening" required>
      @foreach (KeuanganAnggaran::REKENING as $k => $daftar)
        @foreach ($daftar as $kode => $nama)
          <option value="{{ $kode }}" data-k="{{ $k }}" @selected($kel === $k && (string) $nilai('rekening') === (string) $kode)>{{ $k === 'belanja' ? $kode.'. ' : $kode.' ' }}{{ $nama }}</option>
        @endforeach
      @endforeach
    </select>
    <div class="invalid-feedback">{{ $pesan('rekening', 'Pilih kode rekening.') }}</div>
  </div>
  <div class="col-sm-4">
    <label class="form-label" for="{{ $px }}Kode">Kode Kegiatan</label>
    <input type="text" class="form-control mono {{ $err('kode') }}" id="{{ $px }}Kode" name="kode" maxlength="30" value="{{ $nilai('kode') }}" data-f="kode" placeholder="mis. 2.2.01" />
    <div class="invalid-feedback">{{ $pesan('kode', 'Kode tidak valid.') }}</div>
  </div>
  <div class="col-sm-8">
    <label class="form-label req" for="{{ $px }}Uraian">Uraian</label>
    <input type="text" class="form-control {{ $err('uraian') }}" id="{{ $px }}Uraian" name="uraian" maxlength="200" value="{{ $nilai('uraian') }}" data-f="uraian" required placeholder="mis. Pembangunan Jalan Usaha Tani Dusun I" />
    <div class="invalid-feedback">{{ $pesan('uraian', 'Uraian wajib diisi.') }}</div>
  </div>
  <div class="col-sm-6" data-hanya-belanja>
    <label class="form-label req" for="{{ $px }}Sumber">Sumber Dana</label>
    <select class="form-select {{ $err('sumber_dana') }}" id="{{ $px }}Sumber" name="sumber_dana" data-native data-f="sumber_dana">
      @foreach (KeuanganAnggaran::SUMBER_DANA as $k => $lbl)
        <option value="{{ $k }}" @selected($nilai('sumber_dana', 'DDS') === $k)>{{ $k }} — {{ $lbl }}</option>
      @endforeach
    </select>
    <div class="invalid-feedback">{{ $pesan('sumber_dana', 'Pilih sumber dana.') }}</div>
  </div>
  <div class="col-sm-6">
    <label class="form-label req" for="{{ $px }}Anggaran">Nilai Anggaran (Rp)</label>
    <input type="text" inputmode="numeric" class="form-control mono text-end {{ $err('anggaran') }}" id="{{ $px }}Anggaran" name="anggaran" value="{{ $nilai('anggaran') }}" data-f="anggaran" data-rupiah required placeholder="0" />
    <div class="invalid-feedback">{{ $pesan('anggaran', 'Nilai anggaran wajib diisi.') }}</div>
  </div>
  <div class="col-12">
    <label class="form-label" for="{{ $px }}Ket">Keterangan</label>
    <input type="text" class="form-control" id="{{ $px }}Ket" name="keterangan" maxlength="255" value="{{ $nilai('keterangan') }}" data-f="keterangan" />
  </div>
</div>

{{-- Field keanggotaan, dipakai modal tambah ($px = ag) & ubah ($px = ub).
     $aktif: form ini yang terakhir dikirim → tampilkan old() & error. --}}
@php
  $v = fn (string $f) => $aktif ? old($f, '') : '';
  $e = fn (string $f) => $aktif && $errors->has($f) ? 'is-invalid' : '';
@endphp
<div class="col-md-6">
  <label class="form-label req" for="{{ $px }}Jabatan">Jabatan</label>
  <input type="text" class="form-control {{ $e('jabatan') }}" id="{{ $px }}Jabatan" name="jabatan" list="daftarJabatan" maxlength="60" required data-f="jabatan"
         value="{{ $v('jabatan') ?: ($px === 'ag' ? 'Anggota' : '') }}" />
  @if ($aktif)<x-ferr for="jabatan" pesan="Jabatan wajib diisi." />@else<div class="invalid-feedback">Jabatan wajib diisi.</div>@endif
</div>
<div class="col-md-6">
  <label class="form-label" for="{{ $px }}NoAnggota">Nomor Anggota</label>
  <input type="text" class="form-control mono {{ $e('no_anggota') }}" id="{{ $px }}NoAnggota" name="no_anggota" maxlength="30" data-f="no_anggota" value="{{ $v('no_anggota') }}" />
  @if ($aktif)<x-ferr for="no_anggota" />@endif
</div>
<div class="col-md-6">
  <label class="form-label" for="{{ $px }}NoSk">Nomor SK Pengangkatan</label>
  <input type="text" class="form-control {{ $e('no_sk') }}" id="{{ $px }}NoSk" name="no_sk" maxlength="100" data-f="no_sk" value="{{ $v('no_sk') }}" />
  @if ($aktif)<x-ferr for="no_sk" />@endif
</div>
<div class="col-md-6">
  <label class="form-label" for="{{ $px }}Tgl">Tanggal Bergabung</label>
  <x-datepicker :id="$px . 'Tgl'" name="tanggal_bergabung" :value="$v('tanggal_bergabung')" pesan="Tanggal tidak boleh melewati hari ini." />
</div>
<div class="col-12">
  <label class="form-label" for="{{ $px }}Ket">Keterangan</label>
  <textarea class="form-control {{ $e('keterangan') }}" id="{{ $px }}Ket" name="keterangan" rows="2" maxlength="255" data-f="keterangan">{{ $v('keterangan') }}</textarea>
  @if ($aktif)<x-ferr for="keterangan" />@endif
</div>

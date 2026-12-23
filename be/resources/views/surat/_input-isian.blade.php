{{-- Satu isian manual sesuai bentuk yang diatur petugas di Kode Isian.
     $k = KodeIsian, $nama = name input, $id, $nilai, $galat = kunci error, $kelas = kelas tambahan (opsional) --}}
@php
  $kelas = trim('form-control '.($kelas ?? '').($errors->has($galat) ? ' is-invalid' : ''));
  $contoh = $k->petunjuk ?: ($k->jenis_input === \App\Models\KodeIsian::INPUT_PILIHAN ? null : 'Masukkan '.mb_strtolower($k->keterangan));
@endphp
@switch ($k->jenis_input)
  @case (\App\Models\KodeIsian::INPUT_PILIHAN)
    <select class="{{ str_replace('form-control', 'form-select', $kelas) }}" id="{{ $id }}" name="{{ $nama }}" required>
      <option value="">-- Pilih {{ $k->keterangan }} --</option>
      @foreach ($k->daftarPilihan() as $opsi)<option @selected((string) $nilai === $opsi)>{{ $opsi }}</option>@endforeach
    </select>
    @break
  @case (\App\Models\KodeIsian::INPUT_PARAGRAF)
    <textarea class="{{ $kelas }}" id="{{ $id }}" name="{{ $nama }}" rows="3" maxlength="500" placeholder="{{ $contoh }}" required>{{ $nilai }}</textarea>
    @break
  @case (\App\Models\KodeIsian::INPUT_TANGGAL)
    <input type="date" class="{{ $kelas }}" id="{{ $id }}" name="{{ $nama }}" value="{{ $nilai }}" required />
    @break
  @case (\App\Models\KodeIsian::INPUT_ANGKA)
    <input type="text" class="{{ $kelas }}" id="{{ $id }}" name="{{ $nama }}" value="{{ $nilai }}" inputmode="decimal" maxlength="30" pattern="[0-9][0-9.,]*" placeholder="{{ $contoh }}" required />
    @break
  @default
    <input type="text" class="{{ $kelas }}" id="{{ $id }}" name="{{ $nama }}" value="{{ $nilai }}" maxlength="255" placeholder="{{ $contoh }}" required />
@endswitch

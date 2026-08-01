{{-- Field waktu/jam Tempus Dominus (pola input-group resmi TD, mode jam saja).
     Pakai: <x-timepicker id="fmWaktuLahir" name="waktu_lahir" :value="$val" />
     - value format HH:mm (cocok dgn TD format HH:mm + validasi date_format:H:i).
     - has-validation + <x-ferr> setelah grup (sama seperti <x-datepicker>). --}}
@props(['id', 'name', 'value' => '', 'required' => false, 'pesan' => 'Waktu tidak valid.'])
{{-- has-validation + <x-ferr> di dalam grup (anak terakhir) = pola resmi Bootstrap. --}}
<div class="input-group js-timepicker has-validation" id="dp-{{ $id }}" data-td-target-input="nearest" data-td-target-toggle="nearest">
  <input type="text" class="form-control @error($name) is-invalid @enderror" id="{{ $id }}" name="{{ $name }}"
         value="{{ $value }}" data-td-target="#dp-{{ $id }}" autocomplete="off" placeholder="--:--" @required($required) />
  <span class="input-group-text" data-td-target="#dp-{{ $id }}" data-td-toggle="datetimepicker" role="button"><i class="bi bi-clock"></i></span>
  <x-ferr :for="$name" :pesan="$pesan" />
</div>

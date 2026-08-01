{{-- Field tanggal Tempus Dominus (pola input-group resmi TD).
     Pakai: <x-datepicker id="fmDob" name="tanggal_lahir" :value="$tgl('tanggal_lahir')" />
     - value format Y-m-d (cocok dgn TD format yyyy-MM-dd + validasi Laravel).
     - has-validation: WAJIB agar .invalid-feedback tampil untuk input di input-group.
     - <x-ferr> ditaruh SETELAH grup (sibling), bukan di dalam. --}}
@props(['id', 'name', 'value' => '', 'required' => false, 'pesan' => 'Tanggal tidak valid.'])
{{-- has-validation + <x-ferr> sebagai anak TERAKHIR di dalam grup = pola resmi
     Bootstrap: input & ikon menyatu (sudut kanan input rata), feedback tampil. --}}
<div class="input-group js-datepicker has-validation" id="dp-{{ $id }}" data-td-target-input="nearest" data-td-target-toggle="nearest">
  <input type="text" class="form-control @error($name) is-invalid @enderror" id="{{ $id }}" name="{{ $name }}"
         value="{{ $value }}" data-td-target="#dp-{{ $id }}" autocomplete="off" placeholder="yyyy-mm-dd" @required($required) />
  <span class="input-group-text" data-td-target="#dp-{{ $id }}" data-td-toggle="datetimepicker" role="button"><i class="bi bi-calendar3"></i></span>
  <x-ferr :for="$name" :pesan="$pesan" />
</div>

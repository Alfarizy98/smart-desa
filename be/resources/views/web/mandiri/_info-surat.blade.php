{{-- Estimasi, biaya, dan dokumen satu jenis surat. $jenis (relasi syarat aktif sudah dimuat) --}}
<dl class="ws-ringkas mt-3">
  <dt>Estimasi proses</dt><dd>{{ $jenis->estimasi ?: 'Tanyakan ke petugas' }}</dd>
  @if ($jenis->biaya)<dt>Biaya</dt><dd>Rp{{ number_format($jenis->biaya, 0, ',', '.') }}</dd>@endif
  @if ($jenis->masa_berlaku)<dt>Masa berlaku</dt><dd>{{ $jenis->masa_berlaku }}</dd>@endif
</dl>
@include('web.mandiri._syarat', ['syarat' => $jenis->syarat])

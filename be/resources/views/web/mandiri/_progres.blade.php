{{-- Tahap pengajuan surat. $r = PermohonanSurat --}}
@php
  $tahap = match ($r->status) {
      \App\Models\PermohonanSurat::MENUNGGU_TTD => 2,
      \App\Models\PermohonanSurat::SIAP_DIAMBIL, \App\Models\PermohonanSurat::SUDAH_DIAMBIL => 3,
      default => 1,
  };
@endphp
<ol class="ws-progres" aria-label="Perkembangan surat">
  @foreach (['Diajukan', 'Diproses', $r->bisaDiunduh() || $tahap < 3 ? 'Terbit' : 'Siap diambil'] as $i => $nama)
    <li @class(['is-lewat' => $i + 1 <= $tahap]) @if ($i + 1 === $tahap) aria-current="step" @endif>{{ $nama }}</li>
  @endforeach
</ol>

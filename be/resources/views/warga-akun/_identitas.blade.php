{{-- Identitas pendaftar + peringatan bila isiannya berbeda dari data penduduk. $a = WargaAkun --}}
@php
  $samaNama = mb_strtolower(trim($a->nama_pendaftar)) === mb_strtolower(trim($a->penduduk->nama));
  $hp = $a->hpCocok();
@endphp
<div>
  <div class="fw-semibold">{{ $a->penduduk->nama }}@if ($a->status === \App\Models\WargaAkun::AKTIF && $a->otp) <span class="badge-soft is-info ms-1">Reset PIN</span>@endif</div>
  <div class="text-muted-2 small"><span class="mono">{{ $a->penduduk->nik }}</span> · {{ $a->no_hp }} · {{ $a->diminta_at->translatedFormat('d M Y H:i') }}</div>
  @unless ($samaNama)
    <div class="text-danger small"><i class="bi bi-exclamation-triangle"></i> Mengisi nama "{{ $a->nama_pendaftar }}"</div>
  @endunless
  @if ($hp === false)
    <div class="text-danger small"><i class="bi bi-exclamation-triangle"></i> No. HP berbeda dari data penduduk ({{ $a->penduduk->telepon }}). Cocokkan KTP dulu.</div>
  @elseif ($hp === null)
    <div class="text-muted-2 small"><i class="bi bi-info-circle"></i> Data penduduk belum punya no. HP. Cocokkan KTP dulu.</div>
  @endif
</div>

{{-- Identitas pendaftar + peringatan bila isiannya berbeda dari data penduduk. $a = WargaAkun --}}
@php
  $p = $a->penduduk ?? $a->cariPenduduk(tepat: false);
  $hp = $a->hpCocok($p);
@endphp
<div>
  <div class="fw-semibold">{{ $a->nama }}@if ($a->otp_tujuan === \App\Models\WargaAkun::OTP_SANDI) <span class="badge-soft is-info ms-1">Lupa kata sandi</span>@endif</div>
  <div class="text-muted-2 small"><span class="mono">{{ $a->nik }}</span> · {{ $a->no_hp }}@if ($a->email) · {{ $a->email }}@endif · {{ $a->diminta_at->translatedFormat('d M Y H:i') }}</div>
  @if (! $p)
    <div class="text-danger small"><i class="bi bi-exclamation-triangle"></i> NIK tidak ditemukan pada penduduk berstatus hidup.</div>
  @else
    @if (! \App\Models\WargaAkun::samaTeks($a->nama_pendaftar, $p->nama))
      <div class="text-danger small"><i class="bi bi-exclamation-triangle"></i> Mengisi nama "{{ $a->nama_pendaftar }}", di data desa "{{ $p->nama }}"</div>
    @endif
    @if ($a->no_kk && $a->no_kk !== $p->no_kk)
      <div class="text-danger small"><i class="bi bi-exclamation-triangle"></i> No. KK diisi {{ $a->no_kk }}, di data desa {{ $p->no_kk ?: 'kosong' }}</div>
    @endif
    @if ($a->tempat_lahir && ! \App\Models\WargaAkun::samaTeks($a->tempat_lahir, $p->tempat_lahir))
      <div class="text-danger small"><i class="bi bi-exclamation-triangle"></i> Tempat lahir diisi "{{ $a->tempat_lahir }}", di data desa {{ $p->tempat_lahir ? '"'.$p->tempat_lahir.'"' : 'kosong' }}</div>
    @endif
    @if ($a->tanggal_lahir && $a->tanggal_lahir->toDateString() !== $p->tanggal_lahir?->toDateString())
      <div class="text-danger small"><i class="bi bi-exclamation-triangle"></i> Tanggal lahir diisi {{ $a->tanggal_lahir->format('d-m-Y') }}, di data desa {{ $p->tanggal_lahir?->format('d-m-Y') ?? 'kosong' }}</div>
    @endif
    @if ($hp === false)
      <div class="text-danger small"><i class="bi bi-exclamation-triangle"></i> No. HP berbeda dari data penduduk ({{ $p->telepon }}). Cocokkan KTP dulu.</div>
    @elseif ($hp === null)
      <div class="text-muted-2 small"><i class="bi bi-info-circle"></i> Data penduduk belum punya no. HP. Cocokkan KTP dulu.</div>
    @endif
  @endif
</div>

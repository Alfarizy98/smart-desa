{{-- Kode OTP + aksi kirim/buat baru. Hanya untuk petugas dengan izin ubah. $a = WargaAkun --}}
<div class="d-flex flex-wrap align-items-center gap-2">
  @if ($a->otpBerlaku())
    <div class="me-2">
      <div class="mono fw-bold fs-5" style="letter-spacing:.15em">{{ $a->otp }}</div>
      <div class="text-muted-2 small">s.d. {{ $a->otp_kedaluwarsa->translatedFormat('d M H:i') }}</div>
    </div>
    <a class="btn btn-primary btn-sm" href="{{ $a->url_kirim }}" target="_blank" rel="noopener noreferrer"><i class="bi {{ $a->kanal === 'email' ? 'bi-envelope' : 'bi-whatsapp' }}"></i> Kirim lewat {{ $a->kanal === 'email' ? 'email' : 'WhatsApp' }}</a>
  @elseif ($a->otp)
    <span class="badge-soft is-inactive">{{ $a->otp_gagal >= \App\Models\WargaAkun::MAKS_OTP_GAGAL ? 'Kode hangus (5× salah)' : 'Kode kedaluwarsa' }}</span>
  @endif
  @if ($a->status !== \App\Models\WargaAkun::DIBLOKIR && ! $a->otpBerlaku() && ($a->terverifikasi() || ! $a->terdaftar()))
    <form method="post" action="{{ route('warga-akun.kode', $a) }}">@csrf @method('PUT')
      <button type="submit" class="btn btn-ghost btn-sm">{{ $a->terverifikasi() ? 'Buat kode ganti kata sandi' : 'Buat kode baru' }}</button>
    </form>
  @endif
</div>

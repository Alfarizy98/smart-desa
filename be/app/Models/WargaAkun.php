<?php

namespace App\Models;

use App\Models\Scopes\WargaScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Hash;

/** Akun warga Layanan Mandiri (guard "warga"): masuk dengan NIK + PIN 6 angka. */
class WargaAkun extends Authenticatable
{
    protected $table = 'warga_akun';

    protected $guarded = ['id'];

    protected $hidden = ['pin', 'otp'];

    protected $authPasswordName = 'pin';

    protected $casts = [
        'otp' => 'encrypted',
        'otp_kedaluwarsa' => 'datetime',
        'diminta_at' => 'datetime',
        'login_terakhir' => 'datetime',
    ];

    public const MENUNGGU = 'Menunggu';

    public const AKTIF = 'Aktif';

    public const DITOLAK = 'Ditolak';

    public const DIBLOKIR = 'Diblokir';

    /** status => [kelas badge, ikon chip, tint chip] */
    public const STATUS = [
        self::MENUNGGU => ['is-pending', 'bi-hourglass-split', 'tint-amber'],
        self::AKTIF => ['is-active', 'bi-check-circle-fill', 'tint-green'],
        self::DITOLAK => ['is-dead', 'bi-x-circle-fill', 'tint-rose'],
        self::DIBLOKIR => ['is-inactive', 'bi-slash-circle', 'tint-gray'],
    ];

    public const OTP_JAM = 24;

    public const MAKS_OTP_GAGAL = 5;

    /** Salah PIN sebanyak ini (tanpa pernah berhasil) → harus minta kode baru ke petugas. */
    public const MAKS_PIN_GAGAL = 10;

    public function penduduk(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class)->withoutGlobalScope(WargaScope::class);
    }

    public static function cariNik(string $nik): ?self
    {
        return static::whereHas('penduduk', fn ($q) => $q->withoutGlobalScope(WargaScope::class)->where('nik', $nik))->first();
    }

    /** Akun aktif milik penduduk yang masih hidup & berdomisili (bukan mati/pindah/hilang). */
    public function bisaMasuk(): bool
    {
        return $this->status === self::AKTIF && $this->penduduk?->status_dasar === 'hidup';
    }

    public function pinTerkunci(): bool
    {
        return $this->pin_gagal >= self::MAKS_PIN_GAGAL;
    }

    public function otpBerlaku(): bool
    {
        return $this->otp !== null && $this->otp_kedaluwarsa?->isFuture() && $this->otp_gagal < self::MAKS_OTP_GAGAL;
    }

    public function buatOtp(): void
    {
        $this->forceFill([
            'otp' => sprintf('%06d', random_int(0, 999999)),
            'otp_kedaluwarsa' => now()->addHours(self::OTP_JAM),
            'otp_gagal' => 0,
            'diminta_at' => now(),
        ])->save();
    }

    /** Cocokkan OTP. Jatah percobaan dipotong dulu di database agar kiriman serentak tidak lolos batas. */
    public function cocokkanOtp(string $kode): bool
    {
        $dapatJatah = static::whereKey($this->id)->where('otp_gagal', '<', self::MAKS_OTP_GAGAL)->increment('otp_gagal');

        return $dapatJatah && $this->otpBerlaku() && hash_equals($this->otp, $kode);
    }

    public function aktifkan(string $pin): void
    {
        $this->forceFill([
            'pin' => Hash::make($pin), 'status' => self::AKTIF, 'pin_gagal' => 0,
            'otp' => null, 'otp_kedaluwarsa' => null, 'otp_gagal' => 0,
        ])->save();
    }

    /** Penanda PIN untuk session: berubah saat PIN diganti, sehingga perangkat lain ikut keluar. */
    public function sidikPin(): string
    {
        return hash('sha256', (string) $this->pin);
    }

    /** Menunggu petugas: pendaftar baru, atau akun aktif yang sedang dibuatkan kode reset PIN. */
    public function scopePerluKode(Builder $q): Builder
    {
        return $q->where(fn ($q) => $q->where('status', self::MENUNGGU)
            ->orWhere(fn ($q) => $q->where('status', self::AKTIF)->whereNotNull('otp')));
    }

    /** No. HP pendaftar sama dengan telepon di data penduduk? null = data penduduk kosong. */
    public function hpCocok(): ?bool
    {
        $data = self::hpBaku($this->penduduk?->telepon);

        return $data === '' ? null : $data === self::hpBaku($this->no_hp);
    }

    /** "0812-3…" / "+62812…" → "62812…" (format wa.me). */
    public static function hpBaku(?string $hp): string
    {
        return preg_replace('/^0/', '62', preg_replace('/\D/', '', (string) $hp));
    }

    /** Tautan WhatsApp ke pendaftar dengan pesan berisi kode (petugas sendiri yang menekan kirim). */
    public function getUrlWaAttribute(): string
    {
        $pesan = "Kode OTP Layanan Mandiri Anda: {$this->otp}. Berlaku sampai "
            .$this->otp_kedaluwarsa?->translatedFormat('j F Y H:i').'. Buka '.route('web.mandiri.aktivasi')
            .' untuk memasukkan kode dan membuat PIN. Jangan berikan kode ini kepada siapa pun.';

        return 'https://wa.me/'.self::hpBaku($this->no_hp).'?text='.rawurlencode($pesan);
    }

    /** @return array<string,int> */
    public static function stats(): array
    {
        $n = static::selectRaw('status, count(*) as jumlah')->groupBy('status')->pluck('jumlah', 'status');

        return collect(array_keys(self::STATUS))->mapWithKeys(fn ($s) => [$s => (int) ($n[$s] ?? 0)])->all();
    }
}

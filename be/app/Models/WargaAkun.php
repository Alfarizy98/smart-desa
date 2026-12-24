<?php

namespace App\Models;

use App\Contracts\PengirimPesan;
use App\Models\Scopes\WargaScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Hash;

/**
 * Akun warga Layanan Mandiri (guard "warga"): masuk dengan NIK + PIN 6 digit (kolom sandi, di-hash).
 *
 * NIK, nama, tempat dan tanggal lahir dicocokkan SEBELUM OTP dibuat. Cocok → OTP → Aktif.
 * Tidak cocok → tanpa OTP; warga bisa mengajukan verifikasi (Menunggu Verifikasi, diperiksa petugas).
 *
 * terverifikasi_at = kontak terbukti lewat OTP, atau identitas disetujui petugas. Selama kosong,
 * baris itu belum "memiliki" no. HP-nya. Baris yang belum OTP dan belum diajukan boleh ditimpa.
 */
class WargaAkun extends Authenticatable
{
    protected $table = 'warga_akun';

    protected $guarded = ['id'];

    protected $hidden = ['sandi', 'otp'];

    protected $authPasswordName = 'sandi';

    protected $casts = [
        'otp' => 'encrypted',
        'otp_kedaluwarsa' => 'datetime',
        'diminta_at' => 'datetime',
        'login_terakhir' => 'datetime',
        'terverifikasi_at' => 'datetime',
        'verifikasi_diajukan_at' => 'datetime',
        'setuju_pada' => 'datetime',
        'tanggal_lahir' => 'date',
    ];

    public const MENUNGGU = 'Menunggu Verifikasi';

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

    public const OTP_DAFTAR = 'daftar';

    public const OTP_SANDI = 'sandi';

    public const OTP_JAM = 24;

    public const MAKS_OTP_GAGAL = 5;

    /** Detik sebelum kode boleh diminta ulang. */
    public const JEDA_OTP = 60;

    public function penduduk(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class)->withoutGlobalScope(WargaScope::class);
    }

    public function draf(): HasMany
    {
        return $this->hasMany(PermohonanDraf::class);
    }

    /** NIK (16 angka) atau no. HP. No. HP hanya dikenali bila sudah dibuktikan lewat OTP. */
    public static function cari(string $nikAtauHp): ?self
    {
        $angka = preg_replace('/\D/', '', $nikAtauHp);

        return strlen($angka) === 16
            ? static::where('nik', $angka)->first()
            : static::whereNotNull('terverifikasi_at')->where('no_hp', self::hpBaku($angka))
                ->orderByRaw('case when status = ? then 1 else 0 end', [self::DITOLAK])->first();
    }

    /* --------------------------------------------------------------- status */

    public function terverifikasi(): bool
    {
        return $this->terverifikasi_at !== null;
    }

    /** Pendaftarannya sudah masuk: OTP benar, atau diajukan ke petugas. */
    public function terdaftar(): bool
    {
        return $this->terverifikasi() || $this->verifikasi_diajukan_at !== null;
    }

    /** NIK ini masih bebas didaftarkan? (pendaftaran belum selesai, atau sudah ditolak) */
    public function bolehDitimpa(): bool
    {
        return $this->status !== self::DIBLOKIR && (! $this->terdaftar() || $this->status === self::DITOLAK);
    }

    public function isAktif(): bool
    {
        return $this->status === self::AKTIF && $this->terverifikasi() && $this->penduduk?->status_dasar === 'hidup';
    }

    /** Menunggu/Ditolak tetap boleh masuk untuk melihat status akunnya. */
    public function bisaMasuk(): bool
    {
        return match ($this->status) {
            self::AKTIF => $this->isAktif(),
            self::MENUNGGU, self::DITOLAK => $this->terdaftar(),
            default => false,
        };
    }

    /** Penduduk hidup dengan NIK akun ini; $tepat = No. KK, nama, tempat & tanggal lahirnya juga harus sama. */
    public function cariPenduduk(bool $tepat = true): ?Penduduk
    {
        $p = Penduduk::semua()->where('nik', $this->nik)->where('status_dasar', 'hidup')
            ->when($tepat, fn ($q) => $q->whereDate('tanggal_lahir', $this->tanggal_lahir?->toDateString()))
            ->when($tepat && $this->no_kk, fn ($q) => $q->where('no_kk', $this->no_kk))->first();

        return ! $tepat || ($p && self::samaTeks($this->nama_pendaftar, $p->nama) && self::samaTeks($this->tempat_lahir, $p->tempat_lahir))
            ? $p : null;
    }

    /** Sama tanpa memandang huruf besar/kecil, spasi, dan tanda baca. Isian kosong tidak pernah cocok. */
    public static function samaTeks(?string $a, ?string $b): bool
    {
        $baku = fn (?string $s) => preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower((string) $s));

        return $baku($a) !== '' && $baku($a) === $baku($b);
    }

    /** OTP pendaftaran benar: cocokkan dengan data desa, lalu Aktif atau Menunggu Verifikasi. */
    public function selesaikanPendaftaran(): void
    {
        $p = $this->cariPenduduk();
        if ($p && static::where('penduduk_id', $p->id)->whereKeyNot($this->id)->exists()) {
            $p = null; // NIK di data penduduk pernah diganti: biar petugas yang memutuskan
        }
        $this->forceFill([
            'terverifikasi_at' => now(), 'penduduk_id' => $p?->id, 'status' => $p ? self::AKTIF : self::MENUNGGU,
            'alasan_tolak' => null, 'otp' => null, 'otp_kedaluwarsa' => null, 'otp_gagal' => 0, 'otp_tujuan' => null,
        ])->save();
    }

    public function gantiSandi(string $sandi): void
    {
        $this->forceFill(['sandi' => Hash::make($sandi), 'otp' => null, 'otp_kedaluwarsa' => null, 'otp_gagal' => 0, 'otp_tujuan' => null])->save();
    }

    /** Aturan validasi PIN baru (daftar, lupa PIN, ganti PIN). */
    public static function aturanPin(): array
    {
        return ['required', 'string', 'digits:6', 'confirmed'];
    }

    /** Alasan PIN ditolak karena mudah ditebak, atau null bila aman. */
    public static function pinLemah(string $pin, string $nik, ?string $hp = null): ?string
    {
        $h = (int) substr($nik, 6, 2);
        $tanggal = array_filter([substr($nik, 6, 6), sprintf('%02d', $h > 40 ? $h - 40 : $h).substr($nik, 8, 4)]);
        $lemah = preg_match('/^(\d)\1{5}$/', $pin)                                    // 111111
            || str_contains('01234567890', $pin) || str_contains('09876543210', $pin)    // 123456, 654321
            || preg_match('/^(\d\d)\1\1$/', $pin) || preg_match('/^(\d{3})\1$/', $pin) // 121212, 123123
            || in_array($pin, $tanggal, true)                                             // tanggal lahir di NIK
            || str_contains($nik, $pin) || ($hp && str_contains($hp, $pin));

        return $lemah ? 'PIN terlalu mudah ditebak. Hindari angka berurutan/berulang, tanggal lahir, atau potongan NIK dan no. HP.' : null;
    }

    /** Penanda kata sandi untuk session: berubah saat diganti, sehingga perangkat lain ikut keluar. */
    public function sidikSandi(): string
    {
        return hash('sha256', (string) $this->sandi);
    }

    /** Diri sendiri + anggota satu KK yang masih hidup (calon pemohon surat). @return Collection<int, Penduduk> */
    public function calonPemohon(): Collection
    {
        $saya = $this->penduduk;

        return Penduduk::semua()->where('status_dasar', 'hidup')
            ->where(fn ($q) => $q->whereKey($saya->id)->when($saya->no_kk, fn ($q, $kk) => $q->orWhere('no_kk', $kk)))
            ->orderByRaw('case when id = ? then 0 else 1 end', [$saya->id])->orderBy('tanggal_lahir')->get();
    }

    /* ------------------------------------------------------------------ OTP */

    public function otpBerlaku(): bool
    {
        return $this->otp !== null && $this->otp_kedaluwarsa?->isFuture() && $this->otp_gagal < self::MAKS_OTP_GAGAL;
    }

    /** Buat kode baru (kode lama hangus) dan serahkan ke pengirim pesan. */
    public function buatOtp(string $tujuan): void
    {
        $this->forceFill([
            'otp' => sprintf('%06d', random_int(0, 999999)),
            'otp_kedaluwarsa' => now()->addHours(self::OTP_JAM),
            'otp_gagal' => 0,
            'otp_tujuan' => $tujuan,
            'diminta_at' => now(),
        ])->save();
        app(PengirimPesan::class)->kirimOtp($this);
    }

    /** Detik tersisa sebelum boleh minta kode lagi (0 = boleh). */
    public function sisaJeda(): int
    {
        return max(0, self::JEDA_OTP - (int) $this->diminta_at->diffInSeconds(now()));
    }

    /** Cocokkan OTP. Jatah percobaan dipotong dulu di database agar kiriman serentak tidak lolos batas. */
    public function cocokkanOtp(string $kode, string $tujuan): bool
    {
        $dapatJatah = static::whereKey($this->id)->where('otp_gagal', '<', self::MAKS_OTP_GAGAL)->increment('otp_gagal');

        return $dapatJatah && $this->otp_tujuan === $tujuan && $this->otpBerlaku() && hash_equals($this->otp, $kode);
    }

    /** Punya kode yang masih berlaku dan perlu diteruskan petugas. */
    public function scopePerluKode(Builder $q): Builder
    {
        return $q->whereNotNull('otp')->where('otp_kedaluwarsa', '>', now())->where('otp_gagal', '<', self::MAKS_OTP_GAGAL);
    }

    /** Data belum cocok dan warga sudah mengajukan verifikasi: menunggu keputusan petugas. */
    public function scopePerluDiperiksa(Builder $q): Builder
    {
        return $q->where('status', self::MENUNGGU)->whereNotNull('verifikasi_diajukan_at');
    }

    /* --------------------------------------------------------------- kontak */

    public function getNamaAttribute(): string
    {
        return $this->penduduk?->nama ?? $this->nama_pendaftar;
    }

    /** "+62 812-3…" / "62812…" / "0812 3…" → "0812…" (bentuk yang disimpan). */
    public static function hpBaku(?string $hp): string
    {
        return preg_replace('/^62/', '0', preg_replace('/\D/', '', (string) $hp));
    }

    public static function samarkanHp(string $hp): string
    {
        return substr($hp, 0, 4).str_repeat('*', max(0, strlen($hp) - 7)).substr($hp, -3);
    }

    /** Tujuan OTP, disamarkan untuk halaman publik. */
    public function getKontakTersamarAttribute(): string
    {
        return $this->kanal === 'email'
            ? preg_replace('/^(.).*(@.*)$/', '$1***$2', (string) $this->email)
            : self::samarkanHp($this->no_hp);
    }

    /** No. HP pendaftar sama dengan telepon di data penduduk? null = data penduduk kosong. */
    public function hpCocok(?Penduduk $p): ?bool
    {
        $data = self::hpBaku($p?->telepon);

        return $data === '' ? null : $data === self::hpBaku($this->no_hp);
    }

    /** Tautan WhatsApp/email berisi kode (petugas sendiri yang menekan kirim). */
    public function getUrlKirimAttribute(): string
    {
        $daftar = $this->otp_tujuan === self::OTP_DAFTAR;
        $pesan = 'Kode OTP Layanan Mandiri Anda untuk '.($daftar ? 'pendaftaran akun' : 'mengganti PIN').": {$this->otp}. Berlaku sampai "
            .$this->otp_kedaluwarsa?->translatedFormat('j F Y H:i').'. Masukkan di '.route($daftar ? 'web.mandiri.kode' : 'web.mandiri.sandi')
            .'. Jangan berikan kode ini kepada siapa pun.';

        return $this->kanal === 'email'
            ? 'mailto:'.$this->email.'?subject='.rawurlencode('Kode OTP Layanan Mandiri').'&body='.rawurlencode($pesan)
            : 'https://wa.me/'.preg_replace('/^0/', '62', $this->no_hp).'?text='.rawurlencode($pesan);
    }

    /** @return array<string,int> */
    public static function stats(): array
    {
        $n = static::selectRaw('status, count(*) as jumlah')->groupBy('status')->pluck('jumlah', 'status');

        return collect(array_keys(self::STATUS))->mapWithKeys(fn ($s) => [$s => (int) ($n[$s] ?? 0)])->all();
    }
}

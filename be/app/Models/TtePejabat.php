<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Hash;

/**
 * Pengaturan TTE satu pejabat: passphrase TTE (disimpan sebagai hash di pin_hash) yang wajib
 * dimasukkan setiap menandatangani, dan NIK terdaftar BSrE bila pejabat punya sertifikat BSrE.
 * Salah passphrase 5× berturut-turut → terkunci 15 menit.
 */
class TtePejabat extends Model
{
    protected $table = 'tte_pejabat';

    protected $guarded = ['id'];

    protected $hidden = ['pin_hash'];

    protected $casts = [
        'terkunci_sampai' => 'datetime', 'pin_diubah_pada' => 'datetime', 'bsre_aktif' => 'boolean', 'pin_gagal' => 'integer', 'wajib_ganti' => 'boolean',
    ];

    public const MAKS_GAGAL = 5;

    public const MENIT_KUNCI = 15;

    /** Seperti passphrase sertifikat elektronik: huruf besar & kecil, angka, dan karakter khusus. */
    public const POLA = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,64}$/u';

    public const SYARAT = '8–64 karakter, berisi huruf besar, huruf kecil, angka, dan karakter khusus (mis. ! @ # ?).';

    public function pejabat(): BelongsTo
    {
        return $this->belongsTo(PemerintahDesa::class, 'pemerintah_desa_id');
    }

    public static function untuk(PemerintahDesa $p): self
    {
        return static::firstOrNew(['pemerintah_desa_id' => $p->id]);
    }

    public function punyaPin(): bool
    {
        return filled($this->pin_hash);
    }

    public function terkunci(): bool
    {
        return $this->terkunci_sampai?->isFuture() ?? false;
    }

    public function bisaBsre(): bool
    {
        return $this->bsre_aktif && filled($this->bsre_nik);
    }

    public function aturPin(string $pin): void
    {
        $this->forceFill(['pin_hash' => Hash::make($pin), 'pin_gagal' => 0, 'terkunci_sampai' => null, 'pin_diubah_pada' => now(), 'wajib_ganti' => false])->save();
    }

    /** Cocokkan PIN; menghitung salah berturut-turut dan mengunci sementara. */
    public function cocokPin(string $pin): bool
    {
        if (! $this->punyaPin() || $this->terkunci()) {
            return false;
        }
        if (Hash::check($pin, $this->pin_hash)) {
            $this->forceFill(['pin_gagal' => 0, 'terkunci_sampai' => null])->save();

            return true;
        }
        $gagal = $this->pin_gagal + 1;
        $this->forceFill([
            'pin_gagal' => $gagal >= self::MAKS_GAGAL ? 0 : $gagal,
            'terkunci_sampai' => $gagal >= self::MAKS_GAGAL ? now()->addMinutes(self::MENIT_KUNCI) : null,
        ])->save();

        return false;
    }

    public function sisaPercobaan(): int
    {
        return self::MAKS_GAGAL - $this->pin_gagal;
    }
}

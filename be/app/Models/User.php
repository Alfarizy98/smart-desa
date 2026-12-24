<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Akun aplikasi. Kolom `name` = "Nama Lengkap" (input FE: nama).
 * Izin diturunkan dari hak akses; akun/peran Nonaktif tidak bisa masuk.
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'username', 'email', 'password', 'hak_akses_id', 'izin_khusus', 'status', 'login_terakhir'];

    protected $hidden = ['password', 'remember_token'];

    public const SORTABLE = ['nama' => 'name', 'login_terakhir' => 'login_terakhir'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'login_terakhir' => 'datetime',
            'notifikasi_dibaca_at' => 'datetime',
            'password' => 'hashed',
            'izin_khusus' => 'array',
        ];
    }

    public function hakAkses(): BelongsTo
    {
        return $this->belongsTo(HakAkses::class);
    }

    /** Akun & perannya sama-sama Aktif → boleh masuk / tetap masuk. */
    public function bisaMasuk(): bool
    {
        return $this->status === 'Aktif' && $this->hakAkses?->status === 'Aktif';
    }

    public function isSuperAdmin(): bool
    {
        return (bool) $this->hakAkses?->inti;
    }

    public function punyaIzinKhusus(): bool
    {
        return ! $this->isSuperAdmin() && $this->izin_khusus !== null;
    }

    /** Matriks izin efektif: Super Admin = penuh, izin_khusus jika dicustom, selain itu ikut grup hak akses. */
    public function izinEfektif(): array
    {
        if ($this->isSuperAdmin()) {
            return HakAkses::izinPenuh();
        }

        return $this->izin_khusus !== null
            ? $this->izin_khusus
            : ($this->hakAkses?->izin ?? []);
    }

    public function boleh(string $modul, string $aksi = 'lihat'): bool
    {
        if (! $this->bisaMasuk()) {
            return false;
        }
        if ($this->isSuperAdmin()) {
            return true;
        }
        if ($this->izin_khusus !== null) {
            return in_array($aksi, $this->izin_khusus[$modul] ?? [], true);
        }

        return (bool) $this->hakAkses?->boleh($modul, $aksi);
    }

    /** Semua izin di matriks $izin juga dimiliki akun ini. */
    public function mencakupIzin(?array $izin): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }
        $punya = $this->izinEfektif();
        foreach ($izin ?? [] as $modul => $aksi) {
            if (array_diff((array) $aksi, $punya[$modul] ?? [])) {
                return false;
            }
        }

        return true;
    }

    /** Boleh memakai/mengelola peran ini: bukan Super Admin dan izinnya tidak melebihi izin sendiri. */
    public function bolehBerikan(HakAkses $peran): bool
    {
        return $this->isSuperAdmin() || (! $peran->inti && $this->mencakupIzin($peran->izin));
    }

    /** Boleh mengubah/mereset/menghapus akun ini: akun yang izinnya lebih tinggi tidak bisa disentuh. */
    public function bolehKelola(User $target): bool
    {
        return $this->isSuperAdmin() || (! $target->isSuperAdmin() && $this->mencakupIzin($target->izinEfektif()));
    }

    public function getInisialAttribute(): string
    {
        $nama = trim(preg_replace('/^(H|Hj|Dr|Ir)\.\s*/i', '', (string) strtok((string) $this->name, ',')));
        $kata = $nama === '' ? [] : preg_split('/\s+/', $nama);

        return strtoupper(mb_substr($kata[0] ?? '', 0, 1).mb_substr($kata[1] ?? ($kata[0] ?? ''), count($kata) > 1 ? 0 : 1, 1));
    }

    /** Super Admin aktif yang tersisa (penjaga agar sistem tidak terkunci). */
    public static function jumlahSuperAdminAktif(): int
    {
        return static::where('status', 'Aktif')
            ->whereHas('hakAkses', fn ($q) => $q->where('inti', true)->where('status', 'Aktif'))->count();
    }

    public function scopeFilter(Builder $q, array $in): Builder
    {
        return $q
            ->when($in['q'] ?? null, fn ($q, $v) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$v}%")->orWhere('username', 'like', "%{$v}%")->orWhere('email', 'like', "%{$v}%")))
            ->when($in['hak_akses'] ?? null, fn ($q, $v) => $q->whereHas('hakAkses', fn ($q) => $q->where('nama', $v)))
            ->when($in['status'] ?? null, fn ($q, $v) => $q->where('status', $v));
    }

    public function scopeUrut(Builder $q, ?string $sort, ?string $dir): Builder
    {
        $dir = strtolower($dir ?? 'asc') === 'desc' ? 'desc' : 'asc';

        return isset(self::SORTABLE[$sort])
            ? $q->orderBy(self::SORTABLE[$sort], $dir)->orderBy('id')
            : $q->orderBy('id');
    }
}

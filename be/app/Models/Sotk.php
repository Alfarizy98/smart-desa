<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Isi satu kotak (slot) pada bagan SOTK Pemerintah Desa.
 * Slot & posisinya tetap (SLOT); admin hanya mengubah isi tiap kotak.
 * Bagan publik: web/sotk → partial sotk/_bagan (garis digambar sotk-bagan.js).
 */
class Sotk extends Model
{
    protected $table = 'sotk';

    protected $fillable = ['slot', 'jabatan', 'kategori', 'nama', 'nipd', 'hp', 'foto', 'kosong', 'pemerintah_desa_id'];

    protected $casts = ['kosong' => 'boolean'];

    public const KATEGORI = [
        'pimpinan' => 'Pimpinan Pemerintah Desa',
        'bpd' => 'Badan Permusyawaratan Desa',
        'sekretariat' => 'Sekretariat Desa',
        'teknis' => 'Pelaksana Teknis',
        'staf' => 'Staf Pendukung',
        'kewilayahan' => 'Pelaksana Kewilayahan',
    ];

    /** Kelompok bagian pada form admin: kunci => [judul, ikon, slot…]. */
    public const KELOMPOK = [
        'pimpinan' => ['Pimpinan', 'bi-person-badge', ['kades', 'bpd', 'sekdes']],
        'teknis' => ['Kasi & Staf', 'bi-diagram-3', ['kasi_left_1', 'staff_left_1', 'kasi_left_2', 'staff_left_2', 'kasi_left_3', 'staff_left_3']],
        'sekretariat' => ['Kaur & Pendukung', 'bi-briefcase', ['kaur_right_1', 'kaur_right_2', 'kaur_right_3', 'cleaning']],
        'kewilayahan' => ['Kepala Dusun', 'bi-geo-alt', ['kadus_l1', 'kadus_l2', 'kadus_l3', 'kadus_l4', 'kadus_l5', 'kadus_l6', 'kadus_l7', 'kadus_r1', 'kadus_r2', 'kadus_r3', 'kadus_r4', 'kadus_r5', 'kadus_r6', 'kadus_r7']],
    ];

    /** slot => [jabatan bawaan, kunci KATEGORI]. Urutan = urutan tampil mode daftar. */
    public const SLOT = [
        'kades' => ['KEPALA DESA', 'pimpinan'],
        'bpd' => ['KETUA BPD', 'bpd'],
        'sekdes' => ['SEKRETARIS DESA', 'sekretariat'],
        'kaur_right_1' => ['KAUR TATA USAHA & UMUM', 'sekretariat'],
        'kaur_right_2' => ['KAUR KEUANGAN', 'sekretariat'],
        'kaur_right_3' => ['KAUR PERENCANAAN', 'sekretariat'],
        'kasi_left_1' => ['KASI PEMERINTAHAN', 'teknis'],
        'kasi_left_2' => ['KASI KESEJAHTERAAN', 'teknis'],
        'kasi_left_3' => ['KASI PELAYANAN', 'teknis'],
        'staff_left_1' => ['STAF KASI PEMERINTAHAN', 'staf'],
        'staff_left_2' => ['STAF KASI KESEJAHTERAAN', 'staf'],
        'staff_left_3' => ['STAF KASI PELAYANAN', 'staf'],
        'cleaning' => ['CLEANING SERVICE', 'staf'],
        'kadus_l1' => ['KEPALA DUSUN I', 'kewilayahan'],
        'kadus_l2' => ['KEPALA DUSUN II', 'kewilayahan'],
        'kadus_l3' => ['KEPALA DUSUN III', 'kewilayahan'],
        'kadus_l4' => ['KEPALA DUSUN IV', 'kewilayahan'],
        'kadus_l5' => ['KEPALA DUSUN V', 'kewilayahan'],
        'kadus_l6' => ['KEPALA DUSUN VI', 'kewilayahan'],
        'kadus_l7' => ['KEPALA DUSUN VII', 'kewilayahan'],
        'kadus_r1' => ['KEPALA DUSUN VIII', 'kewilayahan'],
        'kadus_r2' => ['KEPALA DUSUN IX', 'kewilayahan'],
        'kadus_r3' => ['KEPALA DUSUN X', 'kewilayahan'],
        'kadus_r4' => ['KEPALA DUSUN XI', 'kewilayahan'],
        'kadus_r5' => ['KEPALA DUSUN XII', 'kewilayahan'],
        'kadus_r6' => ['KEPALA DUSUN XIII', 'kewilayahan'],
        'kadus_r7' => ['KEPALA DUSUN XIV', 'kewilayahan'],
    ];

    public function perangkat(): BelongsTo
    {
        return $this->belongsTo(PemerintahDesa::class, 'pemerintah_desa_id');
    }

    /**
     * Semua slot (keyed by slot, urut SLOT). Slot yang belum ada di DB dibuat
     * dengan jabatan bawaan, jadi bagan selalu utuh walau tabel masih kosong.
     *
     * @return Collection<string, self>
     */
    public static function semua(): Collection
    {
        $ada = static::with('perangkat')->get()->keyBy('slot');

        foreach (self::SLOT as $slot => [$jabatan, $kat]) {
            if (! $ada->has($slot)) {
                $ada[$slot] = static::create([
                    'slot' => $slot, 'jabatan' => $jabatan,
                    'kategori' => self::KATEGORI[$kat], 'kosong' => true,
                ]);
            }
        }

        return new Collection(collect(self::SLOT)->keys()->mapWithKeys(fn ($s) => [$s => $ada[$s]])->all());
    }

    /** Lowong = ditandai kosong ATAU belum ada nama. */
    public function isLowong(): bool
    {
        return $this->kosong || trim((string) $this->nama) === '';
    }

    public function getNamaTampilAttribute(): string
    {
        return $this->isLowong() ? '(LOWONG)' : mb_strtoupper(trim($this->nama));
    }

    /** "IRVANDY L. BONGGALOTONG, S.T." → "IB" (kata pertama & terakhir sebelum koma). */
    public function getInisialAttribute(): string
    {
        if ($this->isLowong()) {
            return '?';
        }
        $kata = collect(preg_split('/\s+/', trim(explode(',', $this->nama)[0])))
            ->map(fn ($k) => preg_replace('/[^\pL]/u', '', $k))->filter()->values();
        if ($kata->isEmpty()) {
            return '?';
        }

        return mb_strtoupper(mb_substr($kata->first(), 0, 1).($kata->count() > 1 ? mb_substr($kata->last(), 0, 1) : ''));
    }

    /** Foto slot → foto perangkat tertaut → avatar inisial (navy + emas). */
    public function getFotoUrlAttribute(): string
    {
        foreach ([$this->foto, $this->perangkat?->foto] as $path) {
            if ($path && Storage::disk('public')->exists($path)) {
                return Storage::disk('public')->url($path);
            }
        }

        return "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='160' height='200'><rect width='160' height='200' fill='%231e3a5f'/><text x='50%' y='52%' font-family='Inter,Arial,sans-serif' font-size='54' font-weight='700' fill='%23fbbf24' text-anchor='middle' dominant-baseline='middle'>"
            .e($this->inisial).'</text></svg>';
    }

    public function getPunyaFotoAttribute(): bool
    {
        return (bool) ($this->foto && Storage::disk('public')->exists($this->foto));
    }

    /** Nomor WhatsApp internasional: "0852-2105-0953" → "6285221050953". */
    public function getNomorWaAttribute(): ?string
    {
        $d = preg_replace('/\D/', '', (string) $this->hp);
        if ($d === '') {
            return null;
        }
        if (str_starts_with($d, '0')) {
            $d = '62'.substr($d, 1);
        } elseif (str_starts_with($d, '8')) {
            $d = '62'.$d;
        }

        return $d;
    }

    /** Data ringkas untuk modal detail (JSON di atribut data-*). */
    public function dataDetail(): array
    {
        return [
            'slot' => $this->slot,
            'jabatan' => mb_strtoupper($this->jabatan),
            'nama' => $this->nama_tampil,
            'nipd' => $this->isLowong() ? null : $this->nipd,
            'hp' => $this->isLowong() ? null : $this->hp,
            'wa' => $this->isLowong() ? null : $this->nomor_wa,
            'foto' => $this->foto_url,
            'kategori' => $this->kategori,
        ];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Peringatan dini yang disiarkan petugas ke Layanan Mandiri (dari data BMKG atau dibuat sendiri). */
class PeringatanWarga extends Model
{
    protected $table = 'peringatan_warga';

    protected $guarded = ['id'];

    protected $casts = ['mulai_pada' => 'datetime', 'berakhir_pada' => 'datetime', 'data_sumber' => 'array', 'aktif' => 'boolean'];

    /** Urut dari yang paling genting. */
    public const TINGKAT = ['awas' => 'Awas', 'siaga' => 'Siaga', 'waspada' => 'Waspada', 'info' => 'Informasi'];

    /** Jenis peringatan dini BMKG + anjuran bawaan (bisa diubah sebelum dikirim). */
    public const JENIS = [
        'cuaca' => ['label' => 'Cuaca Ekstrem / Curah Hujan', 'ikon' => 'bi-cloud-lightning-rain',
            'anjuran' => "Hindari berteduh di bawah pohon dan baliho.\nKurangi kegiatan di luar rumah saat hujan petir.\nBersihkan saluran air dan waspadai banjir serta longsor.",
            'tautan' => 'https://www.bmkg.go.id/peringatan-dini/curah-hujan/nowcasting'],
        'tsunami' => ['label' => 'Tsunami', 'ikon' => 'bi-tsunami',
            'anjuran' => "Segera menjauh dari pantai dan muara menuju tempat yang tinggi.\nJangan menunggu air surut atau sirene.\nTetap di tempat aman sampai BMKG menyatakan peringatan berakhir.",
            'tautan' => 'https://www.bmkg.go.id/gempabumi/berpotensi-tsunami'],
        'gempa' => ['label' => 'Gempa Bumi', 'ikon' => 'bi-activity',
            'anjuran' => "Saat guncangan: berlindung di bawah meja yang kuat, lindungi kepala.\nSetelah berhenti, keluar ke tempat terbuka.\nPeriksa kerusakan rumah dan waspadai gempa susulan.",
            'tautan' => 'https://www.bmkg.go.id/gempabumi'],
        'gelombang' => ['label' => 'Gelombang Tinggi', 'ikon' => 'bi-water',
            'anjuran' => "Nelayan dan perahu kecil diminta menunda melaut.\nAmankan perahu dan alat tangkap.\nHindari beraktivitas di tepi pantai.",
            'tautan' => 'https://www.bmkg.go.id/peringatan-dini/gelombang-tinggi'],
        'siklon' => ['label' => 'Siklon Tropis', 'ikon' => 'bi-hurricane',
            'anjuran' => "Waspadai hujan lebat, angin kencang, dan gelombang tinggi.\nPerkuat atap dan pangkas dahan yang rapuh.\nIkuti perkembangan informasi BMKG.",
            'tautan' => 'https://www.bmkg.go.id/cuaca/siklon-tropis'],
        'rob' => ['label' => 'Banjir Pesisir (Rob)', 'ikon' => 'bi-moisture',
            'anjuran' => "Pindahkan barang berharga dan dokumen ke tempat tinggi.\nWaspadai genangan di rumah, jalan, dan tambak pesisir.\nMatikan listrik bila air masuk rumah.",
            'tautan' => 'https://www.bmkg.go.id/peringatan-dini/banjir-pesisir'],
        'kekeringan' => ['label' => 'Kekeringan Meteorologis', 'ikon' => 'bi-sun',
            'anjuran' => "Hemat air bersih.\nJangan membakar sampah atau lahan.\nPetani disarankan menyesuaikan pola tanam.",
            'tautan' => 'https://www.bmkg.go.id/peringatan-dini/kekeringan-meteorologis'],
        'lainnya' => ['label' => 'Pengumuman Lainnya', 'ikon' => 'bi-megaphone', 'anjuran' => '', 'tautan' => 'https://www.bmkg.go.id/peringatan-dini'],
    ];

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Yang sedang tampil di warga (termasuk yang belum mulai: itu inti peringatan dini). */
    public function scopeBerlaku(Builder $q): Builder
    {
        return $q->where('aktif', true)->where('berakhir_pada', '>', now());
    }

    /** Paling genting dulu, lalu terbaru. */
    public static function berlakuUrut()
    {
        $urut = array_flip(array_keys(self::TINGKAT));

        return static::berlaku()->latest('mulai_pada')->get()->sortBy(fn ($p) => $urut[$p->tingkat] ?? 9)->values();
    }

    public function getSedangBerlakuAttribute(): bool
    {
        return $this->aktif && $this->berakhir_pada->isFuture();
    }
}

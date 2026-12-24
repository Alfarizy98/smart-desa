<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** Permintaan input data penduduk dari warga yang datanya belum ada: foto KK + no. HP untuk dikabari. */
class PengajuanData extends Model
{
    public const DISK = 'local';

    public const FOLDER = 'pengajuan-data';

    public const MAKS_KB = 5120;

    protected $table = 'pengajuan_data';

    protected $guarded = ['id'];

    protected $casts = ['selesai_at' => 'datetime'];

    protected static function booted(): void
    {
        static::deleted(fn (PengajuanData $p) => $p->foto_kk && Storage::disk(self::DISK)->delete($p->foto_kk));
    }

    /** Tautan WhatsApp berisi kabar data sudah diinput (petugas sendiri yang menekan kirim). */
    public function getUrlKabarAttribute(): string
    {
        $pesan = "Halo {$this->nama}, data Anda sudah diinput petugas desa. Silakan daftar Layanan Mandiri di ".route('web.mandiri.daftar').'.';

        return 'https://wa.me/'.preg_replace('/^0/', '62', $this->no_hp).'?text='.rawurlencode($pesan);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Referensi extends Model
{
    protected $table = 'referensi';

    protected $fillable = ['kategori', 'kode', 'nama', 'urutan'];

    /**
     * Ambil opsi dropdown per kategori: ['agama' => ['Islam', ...], ...]
     * Tanpa argumen = semua kategori.
     */
    public static function opsi(array $kategori = []): array
    {
        return static::query()
            ->when($kategori, fn ($q) => $q->whereIn('kategori', $kategori))
            ->orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->groupBy('kategori')
            ->map(fn ($rows) => $rows->pluck('nama')->all())
            ->all();
    }
}

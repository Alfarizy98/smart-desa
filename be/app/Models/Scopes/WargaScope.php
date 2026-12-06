<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Default semua query Penduduk hanya melihat WARGA (status_warga = 'warga').
 * Modul lama (KK, statistik, wilayah, peristiwa, autocomplete) otomatis tidak
 * tercemar non-warga tanpa perlu diubah.
 *
 * Butuh non-warga juga? Pakai Penduduk::semua() (= withoutGlobalScope).
 * Catatan: rule validasi `exists:penduduk,…`/`unique:penduduk,…` memakai query
 * builder mentah → TIDAK terkena scope ini (tambahkan ->where bila perlu).
 */
class WargaScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $builder->where($model->qualifyColumn('status_warga'), 'warga');
    }
}

<?php

namespace App\Support\Tema;

use Illuminate\Support\Collection;

/** Daftar tema terpasang: bawaan (resources/themes) + unggahan (storage/app/tema). */
final class KatalogTema
{
    /** @var Collection<string, Tema>|null */
    private static ?Collection $cache = null;

    /** @return Collection<string, Tema> slug → Tema (bawaan dulu, "bawaan" paling awal) */
    public static function semua(): Collection
    {
        if (self::$cache) {
            return self::$cache;
        }

        $hasil = collect();
        foreach (['bawaan' => config('tema.folder_bawaan'), 'unggahan' => config('tema.folder_unggahan')] as $sumber => $akar) {
            foreach (glob(rtrim((string) $akar, '/\\').DIRECTORY_SEPARATOR.'*', GLOB_ONLYDIR) ?: [] as $folder) {
                $t = Tema::dariFolder($folder, $sumber);
                // tema unggahan tidak boleh menimpa tema bawaan
                if ($t && ! $hasil->has($t->slug) && basename($folder) === $t->slug) {
                    $hasil->put($t->slug, $t);
                }
            }
        }

        return self::$cache = $hasil->sortBy(fn (Tema $t) => [$t->slug === 'bawaan' ? 0 : 1, $t->sumber === 'bawaan' ? 0 : 1, $t->premium ? 1 : 0, $t->nama])->collect();
    }

    public static function cari(?string $slug): ?Tema
    {
        return $slug ? self::semua()->get($slug) : null;
    }

    public static function bawaan(): Tema
    {
        return self::cari('bawaan') ?? Tema::dariManifest(['slug' => 'bawaan', 'nama' => 'Hijau Desa'], (string) config('tema.folder_bawaan').'/bawaan', 'bawaan');
    }

    public static function lupakan(): void
    {
        self::$cache = null;
    }
}

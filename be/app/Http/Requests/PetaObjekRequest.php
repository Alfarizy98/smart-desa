<?php

namespace App\Http\Requests;

use App\Models\PetaKategori;
use App\Models\PetaObjek;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Objek peta. Titik: koordinat dari isian latitude/longitude (diisi juga oleh klik di peta).
 * Area/garis: `geometri` = JSON GeoJSON dari editor peta (peta-editor.js).
 */
class PetaObjekRequest extends FormRequest
{
    private ?array $geo = null;

    public function authorize(): bool
    {
        return true;
    }

    private function kategori(): ?PetaKategori
    {
        return PetaKategori::find($this->integer('peta_kategori_id'));
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'hapus_foto' => $this->boolean('hapus_foto'),
            'latitude' => trim((string) $this->input('latitude')) ?: null,
            'longitude' => trim((string) $this->input('longitude')) ?: null,
        ]);
    }

    public function rules(): array
    {
        $jenis = $this->kategori()?->jenis;

        return [
            'peta_kategori_id' => ['required', 'integer', Rule::exists('peta_kategori', 'id')],
            'nama' => ['required', 'string', 'max:150'],
            'latitude' => [Rule::requiredIf($jenis === 'titik'), 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => [Rule::requiredIf($jenis === 'titik'), 'nullable', 'numeric', 'between:-180,180'],
            'geometri' => [Rule::requiredIf(in_array($jenis, ['area', 'garis'], true)), 'nullable', 'string', 'max:200000',
                function (string $a, mixed $v, Closure $fail) use ($jenis) {
                    if (! in_array($jenis, ['area', 'garis'], true) || ! $v) {
                        return;
                    }
                    $this->geo = self::rapikanGeometri(json_decode($v, true), $jenis);
                    if (! $this->geo) {
                        $fail($jenis === 'area'
                            ? 'Gambar area di peta: klik minimal 3 titik sudut.'
                            : 'Gambar garis di peta: klik minimal 2 titik.');
                    }
                }],
            'wilayah_id' => ['nullable', 'integer', Rule::exists('wilayah', 'id')->where('level', 'dusun')],
            'alamat' => ['nullable', 'string', 'max:200'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in(PetaObjek::STATUS)],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'foto_media' => ['nullable', 'integer', Rule::exists('media', 'id')->where(fn ($q) => $q->where('mime', 'like', 'image/%'))],
            'hapus_foto' => ['boolean'],
        ];
    }

    /**
     * Validasi + rapikan GeoJSON dari editor: koordinat angka dalam rentang, minimal simpul,
     * poligon ditutup (simpul pertama = terakhir). Null = tidak sah.
     */
    public static function rapikanGeometri(mixed $g, string $jenis): ?array
    {
        $tipe = PetaKategori::JENIS[$jenis][2] ?? null;
        if (! is_array($g) || ($g['type'] ?? null) !== $tipe || ! is_array($g['coordinates'] ?? null)) {
            return null;
        }
        $simpul = $tipe === 'Polygon' ? ($g['coordinates'][0] ?? null) : $g['coordinates'];
        if (! is_array($simpul) || count($simpul) > 2000) {
            return null;
        }
        $bersih = [];
        foreach ($simpul as $t) {
            if (! is_array($t) || count($t) < 2 || ! is_numeric($t[0]) || ! is_numeric($t[1])
                || abs((float) $t[0]) > 180 || abs((float) $t[1]) > 90) {
                return null;
            }
            $bersih[] = [round((float) $t[0], 7), round((float) $t[1], 7)];
        }
        if ($tipe === 'LineString') {
            return count($bersih) >= 2 ? ['type' => 'LineString', 'coordinates' => $bersih] : null;
        }
        if (count($bersih) > 1 && $bersih[0] === end($bersih)) {
            array_pop($bersih);
        }
        if (count(array_unique(array_map('json_encode', $bersih))) < 3) {
            return null;
        }
        $bersih[] = $bersih[0];

        return ['type' => 'Polygon', 'coordinates' => [$bersih]];
    }

    /** Kolom tabel peta_objek (geometri + titik tengah sudah dihitung). */
    public function dataObjek(): array
    {
        $d = $this->validated();
        $jenis = $this->kategori()->jenis;
        $geometri = $jenis === 'titik'
            ? ['type' => 'Point', 'coordinates' => [round((float) $d['longitude'], 7), round((float) $d['latitude'], 7)]]
            : $this->geo;
        [$lat, $lng] = PetaObjek::titikTengah($geometri);

        return [
            'peta_kategori_id' => (int) $d['peta_kategori_id'],
            'nama' => $d['nama'],
            'geometri' => $geometri,
            'latitude' => $lat,
            'longitude' => $lng,
            'wilayah_id' => $d['wilayah_id'] ?? null,
            'alamat' => ($d['alamat'] ?? null) ?: null,
            'keterangan' => ($d['keterangan'] ?? null) ?: null,
            'status' => $d['status'],
        ];
    }

    public function attributes(): array
    {
        return [
            'peta_kategori_id' => 'kategori', 'nama' => 'nama objek', 'geometri' => 'gambar di peta',
            'wilayah_id' => 'dusun', 'foto' => 'foto', 'foto_media' => 'foto dari Media & Library',
        ];
    }

    public function messages(): array
    {
        return [
            'latitude.required' => 'Tentukan titik lokasi: klik peta atau isi latitude & longitude.',
            'longitude.required' => 'Tentukan titik lokasi: klik peta atau isi latitude & longitude.',
            'geometri.required' => 'Gambar bentuknya di peta terlebih dahulu.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
        ];
    }
}

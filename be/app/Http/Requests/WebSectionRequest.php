<?php

namespace App\Http\Requests;

use App\Models\Media;
use App\Models\WebSection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Ubah satu section beranda: judul/alis/deskripsi/aktif + opsi khusus per jenis. */
class WebSectionRequest extends FormRequest
{
    public const MAKS_BARIS_APBDES = 30;

    public const MAKS_UMKM = 16;

    public function authorize(): bool
    {
        return true;
    }

    private function kunci(): string
    {
        return (string) $this->route('kunci');
    }

    protected function prepareForValidation(): void
    {
        $data = ['aktif' => $this->boolean('aktif')];
        if ($this->kunci() === 'peta') {
            $data['tampil_wilayah'] = $this->boolean('tampil_wilayah');
        }
        // Buang baris repeater yang kosong; angka rupiah "1.250.000" → 1250000
        foreach (['pendapatan', 'belanja'] as $kel) {
            if (is_array($this->input($kel))) {
                $data[$kel] = collect($this->input($kel))
                    ->map(fn ($r) => [
                        'uraian' => trim((string) ($r['uraian'] ?? '')),
                        'anggaran' => self::angka($r['anggaran'] ?? null),
                        'realisasi' => self::angka($r['realisasi'] ?? null),
                    ])
                    ->filter(fn ($r) => $r['uraian'] !== '' || $r['anggaran'] !== null || $r['realisasi'] !== null)
                    ->values()->all();
            }
        }
        if (is_array($this->input('item'))) {
            $data['item'] = collect($this->input('item'))
                ->map(fn ($r) => array_map(fn ($v) => is_string($v) ? trim($v) : $v, (array) $r))
                ->filter(fn ($r) => collect($r)->filter(fn ($v) => filled($v))->isNotEmpty())
                ->values()->all();
        }
        $this->merge($data);
    }

    private static function angka(mixed $v): ?string
    {
        $s = preg_replace('/[^\d]/', '', (string) $v);

        return $s === '' ? null : $s;
    }

    public function rules(): array
    {
        $dasar = [
            'judul' => ['nullable', 'string', 'max:120'],
            'alis' => ['nullable', 'string', 'max:60'],
            'deskripsi' => ['nullable', 'string', 'max:300'],
            'aktif' => ['boolean'],
        ];
        $uang = ['nullable', 'integer', 'min:0', 'max:999999999999999'];

        return $dasar + match ($this->kunci()) {
            'kabar' => ['jumlah' => ['required', 'integer', 'between:3,8']],
            'artikel' => ['jumlah' => ['required', 'integer', Rule::in([6, 8, 10, 12])]],
            'galeri' => [
                'folder' => ['nullable', Rule::in(Media::FOLDER)],
                'jumlah' => ['required', 'integer', Rule::in([4, 6, 8, 12])],
            ],
            'peta' => [
                'zoom' => ['required', Rule::in(array_keys(WebSection::ZOOM))],
                'tampil_wilayah' => ['boolean'],
            ],
            'apbdes' => [
                'tahun' => ['nullable', 'integer', 'between:2000,2100'],
                'sumber' => ['nullable', 'string', 'max:150'],
                'pendapatan' => ['array', 'max:'.self::MAKS_BARIS_APBDES],
                'pendapatan.*.uraian' => ['required', 'string', 'max:120'],
                'pendapatan.*.anggaran' => ['required', ...array_slice($uang, 1)],
                'pendapatan.*.realisasi' => $uang,
                'belanja' => ['array', 'max:'.self::MAKS_BARIS_APBDES],
                'belanja.*.uraian' => ['required', 'string', 'max:120'],
                'belanja.*.anggaran' => ['required', ...array_slice($uang, 1)],
                'belanja.*.realisasi' => $uang,
            ],
            'umkm' => [
                'item' => ['array', 'max:'.self::MAKS_UMKM],
                'item.*.nama' => ['required', 'string', 'max:80'],
                'item.*.pemilik' => ['nullable', 'string', 'max:80'],
                'item.*.kategori' => ['nullable', 'string', 'max:40'],
                'item.*.harga' => ['nullable', 'string', 'max:40'],
                'item.*.deskripsi' => ['nullable', 'string', 'max:200'],
                'item.*.wa' => ['nullable', 'string', 'regex:/^[\d\s+\-()]{8,20}$/'],
                'item.*.gambar' => ['nullable', 'string', 'max:255'],
            ],
            default => [],
        };
    }

    public function withValidator(Validator $v): void
    {
        $v->after(function (Validator $v) {
            // Gambar produk wajib dari Media Library (bukan URL bebas)
            foreach ((array) $this->input('item', []) as $i => $p) {
                if (filled($p['gambar'] ?? null) && ! Media::milikPustaka($p['gambar'])) {
                    $v->errors()->add("item.{$i}.gambar", 'Gambar produk ke-'.($i + 1).' harus dipilih dari Media Library.');
                }
            }
        });
    }

    public function attributes(): array
    {
        return [
            'pendapatan.*.uraian' => 'uraian pendapatan', 'pendapatan.*.anggaran' => 'anggaran pendapatan', 'pendapatan.*.realisasi' => 'realisasi pendapatan',
            'belanja.*.uraian' => 'uraian belanja', 'belanja.*.anggaran' => 'anggaran belanja', 'belanja.*.realisasi' => 'realisasi belanja',
            'item.*.nama' => 'nama produk', 'item.*.wa' => 'nomor WhatsApp', 'item.*.harga' => 'harga', 'item.*.deskripsi' => 'deskripsi produk',
            'jumlah' => 'jumlah', 'zoom' => 'jarak peta', 'tahun' => 'tahun anggaran',
        ];
    }

    /** Opsi yang disimpan untuk jenis ini. */
    public function opsi(): ?array
    {
        $d = $this->validated();

        return match ($this->kunci()) {
            'kabar', 'artikel' => ['jumlah' => (int) $d['jumlah']],
            'galeri' => ['folder' => $d['folder'] ?? '', 'jumlah' => (int) $d['jumlah']],
            'peta' => ['zoom' => $d['zoom'], 'tampil_wilayah' => (bool) ($d['tampil_wilayah'] ?? false)],
            'apbdes' => [
                'tahun' => isset($d['tahun']) ? (int) $d['tahun'] : null,
                'sumber' => $d['sumber'] ?? null,
                'pendapatan' => self::baris($d['pendapatan'] ?? []),
                'belanja' => self::baris($d['belanja'] ?? []),
            ],
            'umkm' => ['item' => array_map(fn ($p) => [
                'nama' => $p['nama'], 'pemilik' => $p['pemilik'] ?? null, 'kategori' => $p['kategori'] ?? null,
                'harga' => $p['harga'] ?? null, 'deskripsi' => $p['deskripsi'] ?? null,
                'wa' => $p['wa'] ?? null, 'gambar' => $p['gambar'] ?? null,
            ], $d['item'] ?? [])],
            default => null,
        };
    }

    private static function baris(array $rows): array
    {
        return array_map(fn ($r) => [
            'uraian' => $r['uraian'], 'anggaran' => (int) $r['anggaran'], 'realisasi' => isset($r['realisasi']) ? (int) $r['realisasi'] : null,
        ], $rows);
    }
}

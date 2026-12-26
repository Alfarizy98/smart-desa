<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Modul Peta Desa (pola OpenSID "Pemetaan"): kategori (titik/area/garis + warna + ikon)
 * dan objek peta. `geometri` = GeoJSON geometry (Point | Polygon | LineString, urutan [lng, lat]);
 * latitude/longitude = titik objek atau titik tengah area/garis (untuk popup & daftar).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peta_kategori', function (Blueprint $t) {
            $t->id();
            $t->string('nama', 60);
            $t->string('jenis', 10)->index();      // titik | area | garis
            $t->string('warna', 7)->default('#198754');
            $t->string('ikon', 40)->default('geo-alt-fill'); // nama Bootstrap Icons tanpa awalan "bi-"
            $t->unsignedSmallInteger('urutan')->default(0);
            $t->timestamps();
            $t->unique(['nama', 'jenis']);
        });

        Schema::create('peta_objek', function (Blueprint $t) {
            $t->id();
            $t->foreignId('peta_kategori_id')->constrained('peta_kategori')->restrictOnDelete();
            $t->string('nama', 150);
            $t->json('geometri');
            $t->decimal('latitude', 10, 7);
            $t->decimal('longitude', 10, 7);
            $t->foreignId('wilayah_id')->nullable()->constrained('wilayah')->nullOnDelete();
            $t->string('alamat', 200)->nullable();
            $t->text('keterangan')->nullable();
            $t->string('foto', 255)->nullable();
            $t->string('status', 20)->default('Aktif')->index(); // Aktif = tampil di peta publik
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        // Kategori bawaan (data tetap, juga untuk instalasi yang sudah berjalan)
        $now = now();
        $bawaan = [
            ['Kantor Pemerintahan', 'titik', '#198754', 'bank2'],
            ['Pendidikan', 'titik', '#0d6efd', 'mortarboard-fill'],
            ['Tempat Ibadah', 'titik', '#6f42c1', 'moon-stars-fill'],
            ['Kesehatan', 'titik', '#dc3545', 'heart-pulse-fill'],
            ['Ekonomi & Pasar', 'titik', '#fd7e14', 'shop'],
            ['Wisata', 'titik', '#20c997', 'camera-fill'],
            ['Olahraga', 'titik', '#0dcaf0', 'trophy-fill'],
            ['Fasilitas Umum', 'titik', '#6c757d', 'pin-map-fill'],
            ['Batas Dusun', 'area', '#198754', 'bounding-box'],
            ['Lahan Pertanian', 'area', '#84cc16', 'tree-fill'],
            ['Permukiman', 'area', '#f59e0b', 'houses-fill'],
            ['Jalan', 'garis', '#475569', 'signpost-split-fill'],
            ['Sungai & Irigasi', 'garis', '#0ea5e9', 'water'],
        ];
        DB::table('peta_kategori')->insert(array_map(fn ($k, $i) => [
            'nama' => $k[0], 'jenis' => $k[1], 'warna' => $k[2], 'ikon' => $k[3],
            'urutan' => $i + 1, 'created_at' => $now, 'updated_at' => $now,
        ], $bawaan, array_keys($bawaan)));
    }

    public function down(): void
    {
        Schema::dropIfExists('peta_objek');
        Schema::dropIfExists('peta_kategori');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tanah Kas Desa adalah aset desa (Permendagri 1/2016, golongan Tanah) → dicatat di
 * inventaris_desa dengan kolom rincian bidang. tanah_desa kini hanya "Tanah di Desa"
 * (bidang milik perorangan/badan hukum — bukan kekayaan desa).
 */
return new class extends Migration
{
    private const PETA_ASAL = ['Pembelian' => 'Dibeli Sendiri', 'Hibah' => 'Sumbangan/Hibah'];

    public function up(): void
    {
        Schema::table('inventaris_desa', function (Blueprint $t) {
            $t->decimal('luas', 12, 2)->nullable()->after('lokasi');
            $t->string('status_hak', 60)->nullable()->after('luas');
            $t->string('nomor_sertifikat', 100)->nullable()->after('status_hak');
            $t->string('kelas', 20)->nullable()->after('nomor_sertifikat');
            $t->string('penggunaan', 60)->nullable()->after('kelas');
            $t->date('tanggal_perolehan')->nullable()->after('penggunaan');
            $t->boolean('patok_batas')->default(false)->after('tanggal_perolehan');
            $t->boolean('papan_nama')->default(false)->after('patok_batas');
            $t->string('mutasi', 200)->nullable()->after('papan_nama');
        });

        DB::transaction(function () {
            $kas = DB::table('tanah_desa')->where('kategori', 'Tanah Kas Desa')->orderBy('id')->get();
            foreach ($kas as $t) {
                $tahun = $t->tanggal_perolehan ? (int) substr((string) $t->tanggal_perolehan, 0, 4)
                    : (int) substr((string) ($t->created_at ?: now()), 0, 4);
                DB::table('inventaris_desa')->insert([
                    'kode_barang' => $this->kodeBerikutnya($tahun),
                    'nama_barang' => 'Tanah Kas Desa — '.$t->penggunaan,
                    'golongan' => 'Tanah',
                    'jumlah' => 1, 'satuan' => 'Bidang',
                    'tahun_perolehan' => $tahun,
                    'asal' => self::PETA_ASAL[$t->asal_perolehan] ?? ($t->asal_perolehan ?: 'Asli Milik Desa'),
                    'harga' => 0, 'kondisi' => 'Baik',
                    'lokasi' => $t->lokasi ? mb_substr($t->lokasi, 0, 150) : null,
                    'luas' => $t->luas, 'status_hak' => $t->status_hak, 'nomor_sertifikat' => $t->nomor_sertifikat,
                    'kelas' => $t->kelas, 'penggunaan' => $t->penggunaan, 'tanggal_perolehan' => $t->tanggal_perolehan,
                    'patok_batas' => $t->patok_batas, 'papan_nama' => $t->papan_nama, 'mutasi' => $t->mutasi,
                    'keterangan' => $t->keterangan,
                    'created_at' => $t->created_at ?: now(), 'updated_at' => now(),
                ]);
            }
            DB::table('tanah_desa')->where('kategori', 'Tanah Kas Desa')->delete();
        });
    }

    public function down(): void
    {
        DB::transaction(function () {
            $balik = array_flip(self::PETA_ASAL);
            foreach (DB::table('inventaris_desa')->where('golongan', 'Tanah')->get() as $i) {
                DB::table('tanah_desa')->insert([
                    'kategori' => 'Tanah Kas Desa', 'pemilik' => 'Pemerintah Desa',
                    'status_hak' => $i->status_hak ?: 'Belum Bersertifikat', 'nomor_sertifikat' => $i->nomor_sertifikat,
                    'luas' => $i->luas ?: 0, 'kelas' => $i->kelas, 'asal_perolehan' => $balik[$i->asal] ?? $i->asal,
                    'tanggal_perolehan' => $i->tanggal_perolehan, 'penggunaan' => $i->penggunaan ?: 'Lainnya',
                    'patok_batas' => $i->patok_batas, 'papan_nama' => $i->papan_nama, 'lokasi' => $i->lokasi,
                    'mutasi' => $i->mutasi, 'keterangan' => $i->keterangan, 'created_at' => $i->created_at, 'updated_at' => now(),
                ]);
            }
            DB::table('inventaris_desa')->where('golongan', 'Tanah')->delete();
        });

        Schema::table('inventaris_desa', function (Blueprint $t) {
            $t->dropColumn(['luas', 'status_hak', 'nomor_sertifikat', 'kelas', 'penggunaan', 'tanggal_perolehan', 'patok_batas', 'papan_nama', 'mutasi']);
        });
    }

    private function kodeBerikutnya(int $tahun): string
    {
        $awal = "INV-{$tahun}-";
        $akhir = DB::table('inventaris_desa')->where('kode_barang', 'like', $awal.'%')->pluck('kode_barang')
            ->map(fn ($k) => (int) substr($k, strlen($awal)))->max() ?? 0;

        return $awal.str_pad((string) ($akhir + 1), 3, '0', STR_PAD_LEFT);
    }
};

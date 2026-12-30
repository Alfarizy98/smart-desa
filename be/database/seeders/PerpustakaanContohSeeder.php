<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\PerpustakaanBuku;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Buku CONTOH (data dummy) untuk Perpustakaan Digital. PDF & sampulnya dibuat di sini lalu dicatat
 * di Media & Library, sama seperti unggahan petugas. Jalankan sendiri bila dibutuhkan:
 *   php artisan db:seed --class=PerpustakaanContohSeeder
 */
class PerpustakaanContohSeeder extends Seeder
{
    private const PENULIS = 'Tim Contoh Perpustakaan Desa';

    public function run(): void
    {
        $userId = User::query()->value('id');

        foreach ($this->buku() as [$judul, $kategori, $status, $warna, $deskripsi, $bab]) {
            if (PerpustakaanBuku::where('judul', $judul)->exists()) {
                continue;
            }

            $slug = PerpustakaanBuku::buatSlugUnik($judul);
            $pdf = $this->unggah($this->pdf($judul, $kategori, $bab), "{$slug}.pdf", 'application/pdf', 'PDF', $userId, $judul);
            $gambar = $this->sampul($judul, $kategori, $warna);
            $sampul = $gambar ? $this->unggah($gambar, "sampul-{$slug}.png", 'image/png', 'Gambar', $userId, "Sampul {$judul}") : null;

            PerpustakaanBuku::create([
                'judul' => $judul,
                'slug' => $slug,
                'penulis' => self::PENULIS,
                'penerbit' => 'Data Contoh',
                'tahun' => 2026,
                'kategori' => $kategori,
                'deskripsi' => $deskripsi."\n\nIni buku contoh (data dummy). Ganti dengan buku asli sebelum dipakai warga.",
                'sampul' => $sampul?->path,
                'file_pdf' => $pdf->path,
                'file_nama_asli' => $pdf->nama_file,
                'file_ukuran' => $pdf->ukuran,
                'status' => $status,
                'user_id' => $userId,
            ]);
        }
    }

    private function unggah(string $isi, string $nama, string $mime, string $folder, ?int $userId, string $judul): Media
    {
        $tmp = tempnam(sys_get_temp_dir(), 'pp');
        file_put_contents($tmp, $isi);
        try {
            return Media::simpanUnggahan(new UploadedFile($tmp, $nama, $mime, null, true), $folder, $userId, $judul);
        } finally {
            @unlink($tmp);
        }
    }

    /** PDF sederhana: halaman judul + satu halaman per bab. */
    private function pdf(string $judul, string $kategori, array $bab): string
    {
        $teks = function (string $isi, int $ukuran, int $x, int $y, bool $tebal = false): string {
            $isi = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], Str::ascii($isi));

            return 'BT /F'.($tebal ? 2 : 1)." {$ukuran} Tf {$x} {$y} Td ({$isi}) Tj ET\n";
        };

        $halaman = [];
        $sampul = '';
        $y = 620;
        foreach (explode("\n", wordwrap($judul, 28, "\n")) as $baris) {
            $sampul .= $teks($baris, 28, 70, $y, true);
            $y -= 36;
        }
        $halaman[] = $sampul.$teks($kategori, 14, 70, $y - 20).$teks(self::PENULIS, 12, 70, 140).$teks('Buku contoh (data dummy)', 11, 70, 120);

        foreach (array_values($bab) as $i => [$subjudul, $paragraf]) {
            $isi = $teks('Bab '.($i + 1), 12, 70, 770).$teks($subjudul, 18, 70, 744, true);
            $y = 704;
            foreach ($paragraf as $p) {
                foreach (explode("\n", wordwrap($p, 76, "\n")) as $baris) {
                    $isi .= $teks($baris, 12, 70, $y);
                    $y -= 19;
                }
                $y -= 12;
            }
            $halaman[] = $isi.$teks((string) ($i + 2), 10, 295, 40);
        }

        $n = count($halaman);
        $obj = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids ['.implode(' ', array_map(fn ($i) => (5 + $i * 2).' 0 R', range(0, $n - 1)))."] /Count {$n} >>",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        ];
        foreach ($halaman as $i => $isi) {
            $obj[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents '.(6 + $i * 2).' 0 R >>';
            $obj[] = '<< /Length '.strlen($isi)." >>\nstream\n{$isi}endstream";
        }

        $pdf = "%PDF-1.4\n";
        $posisi = [];
        foreach ($obj as $k => $o) {
            $posisi[] = strlen($pdf);
            $pdf .= ($k + 1)." 0 obj\n{$o}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($obj) + 1)."\n0000000000 65535 f \n";
        foreach ($posisi as $p) {
            $pdf .= sprintf("%010d 00000 n \n", $p);
        }

        return $pdf.'trailer << /Size '.(count($obj) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
    }

    /** Sampul PNG; null bila GD/huruf tidak tersedia (katalog lalu memakai sampul berjudul bawaan). */
    private function sampul(string $judul, string $kategori, string $warna): ?string
    {
        $huruf = collect([
            'C:/Windows/Fonts/arialbd.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
        ])->first(fn ($f) => is_file($f));
        if (! $huruf || ! function_exists('imagettftext')) {
            return null;
        }

        $img = imagecreatetruecolor(600, 800);
        $rgb = sscanf($warna, '#%02x%02x%02x');
        imagefill($img, 0, 0, imagecolorallocate($img, ...$rgb));
        $putih = imagecolorallocate($img, 255, 255, 255);
        $pudar = imagecolorallocatealpha($img, 255, 255, 255, 100);
        imagefilledellipse($img, 520, 90, 340, 340, $pudar);
        imagefilledellipse($img, 60, 760, 260, 260, $pudar);
        imagefilledrectangle($img, 0, 0, 22, 800, $pudar);

        imagettftext($img, 17, 0, 62, 250, $putih, $huruf, mb_strtoupper($kategori));
        imagefilledrectangle($img, 62, 272, 162, 279, $putih);
        foreach (explode("\n", wordwrap($judul, 15, "\n")) as $i => $baris) {
            imagettftext($img, 40, 0, 60, 360 + $i * 64, $putih, $huruf, $baris);
        }
        imagettftext($img, 15, 0, 62, 730, $putih, $huruf, 'BUKU CONTOH');

        ob_start();
        imagepng($img, null, 6);

        return ob_get_clean();
    }

    /** [judul, kategori, status, warna sampul, ringkasan, [[subjudul, [paragraf]]]] */
    private function buku(): array
    {
        return [
            ['Budidaya Padi Ramah Lingkungan', 'Pertanian & Peternakan', 'Terbit', '#2f7d32', 'Pengantar menyiapkan lahan, menanam, dan merawat padi dengan bahan yang lebih ramah lingkungan.', [
                ['Menyiapkan Lahan', ['Lahan diolah sampai tanahnya gembur dan rata agar air bisa menyebar merata. Jerami sisa panen dapat dikembalikan ke sawah sebagai bahan organik.', 'Periksa saluran air sebelum musim tanam, lalu bersihkan bersama kelompok tani.']],
                ['Menanam dan Merawat', ['Pilih benih yang sehat dan sesuai dengan kondisi lahan. Atur jarak tanam agar setiap rumpun mendapat cukup sinar matahari.', 'Amati tanaman secara rutin. Hama yang diketahui sejak awal lebih mudah dikendalikan.']],
                ['Panen', ['Panen dilakukan saat sebagian besar bulir sudah menguning. Jemur gabah di tempat yang bersih dan simpan di tempat kering.']],
            ]],
            ['Beternak Ayam Kampung', 'Pertanian & Peternakan', 'Terbit', '#8d5a2b', 'Dasar membuat kandang, memberi pakan, dan menjaga kebersihan ternak ayam kampung.', [
                ['Kandang', ['Kandang sebaiknya kering, mendapat sinar pagi, dan memiliki aliran udara yang baik. Jangan terlalu padat.']],
                ['Pakan dan Minum', ['Sediakan air bersih setiap hari. Pakan disesuaikan dengan umur ayam dan disimpan agar tidak lembap.']],
                ['Kesehatan Ternak', ['Bersihkan kandang secara teratur. Pisahkan ayam yang tampak sakit dan hubungi petugas peternakan untuk penanganan serta jadwal vaksinasi.']],
            ]],
            ['Budidaya Lele di Kolam Terpal', 'Perikanan & Kelautan', 'Terbit', '#01688c', 'Memulai budidaya lele skala rumah dengan kolam terpal.', [
                ['Membuat Kolam', ['Kolam terpal dapat dibuat di pekarangan dengan rangka bambu atau besi. Pastikan alasnya rata dan bebas benda tajam.']],
                ['Menebar Benih', ['Diamkan air beberapa hari sebelum benih ditebar. Masukkan benih perlahan agar tidak kaget dengan perubahan suhu.']],
                ['Perawatan', ['Beri pakan secukupnya, sisa pakan membuat air cepat kotor. Ganti sebagian air bila sudah berbau.']],
            ]],
            ['Gizi Seimbang untuk Keluarga', 'Kesehatan', 'Terbit', '#c2185b', 'Cara sederhana menyusun menu harian yang beragam dari bahan yang mudah didapat.', [
                ['Isi Piring', ['Usahakan setiap kali makan ada makanan pokok, lauk, sayur, dan buah. Bahan lokal sering lebih segar dan terjangkau.']],
                ['Kebiasaan Baik', ['Minum air putih yang cukup, batasi gula, garam, dan minyak, serta biasakan sarapan.']],
                ['Kebersihan', ['Cuci tangan dengan sabun sebelum memasak dan makan. Simpan makanan dalam keadaan tertutup.']],
            ]],
            ['Tumbuh Kembang Anak di 1000 Hari Pertama', 'Kesehatan', 'Terbit', '#6a1b9a', 'Pengantar untuk orang tua tentang masa sejak kehamilan sampai anak berusia dua tahun.', [
                ['Masa Kehamilan', ['Ibu hamil perlu memeriksakan kehamilan secara rutin di fasilitas kesehatan dan mengikuti anjuran tenaga kesehatan.']],
                ['Bayi dan ASI', ['ASI eksklusif dianjurkan selama enam bulan pertama, lalu dilanjutkan dengan makanan pendamping yang beragam.']],
                ['Posyandu', ['Bawa anak ke posyandu setiap bulan untuk ditimbang, diukur, dan diimunisasi sesuai jadwal. Tanyakan bila pertumbuhannya tidak naik.']],
            ]],
            ['Kumpulan Dongeng Anak Desa', 'Anak & Dongeng', 'Terbit', '#ef6c00', 'Tiga cerita pendek tentang kejujuran, kerja sama, dan kesabaran.', [
                ['Sari dan Timbangan Jujur', ['Sari membantu ibunya berjualan beras. Suatu pagi ia melihat timbangan mereka lebih berat dari seharusnya, lalu segera memberi tahu ibu.', 'Ibu memperbaiki timbangan itu. Sejak hari itu pembeli makin percaya kepada warung mereka.']],
                ['Semut dan Jembatan Daun', ['Hujan membuat parit kecil penuh air. Seekor semut tidak bisa pulang sendirian. Teman-temannya datang, saling bergandengan, dan menjadi jembatan.']],
                ['Pohon Mangga Kakek', ['Damar ingin pohon mangganya cepat berbuah. Kakek mengajaknya menyiram setiap sore. Bertahun kemudian, Damar memetik mangga yang manis.']],
            ]],
            ['Memulai Usaha Rumahan', 'Keterampilan & UMKM', 'Terbit', '#00796b', 'Langkah awal memulai usaha kecil dari rumah dan mencatat keuangannya.', [
                ['Memilih Usaha', ['Mulai dari keterampilan yang sudah dimiliki dan kebutuhan orang di sekitar. Coba dalam jumlah kecil terlebih dahulu.']],
                ['Menghitung Harga', ['Harga jual menutup biaya bahan, tenaga, kemasan, dan penyusutan alat, lalu ditambah keuntungan yang wajar.']],
                ['Mencatat Uang', ['Pisahkan uang usaha dari uang belanja rumah. Catat pemasukan dan pengeluaran setiap hari.']],
            ]],
            ['Pemasaran Daring untuk Produk Desa', 'Teknologi', 'Terbit', '#283593', 'Memotret produk, menulis keterangan, dan melayani pembeli lewat ponsel.', [
                ['Foto Produk', ['Gunakan cahaya dari jendela dan latar yang polos. Tampilkan ukuran atau isi kemasan dengan jelas.']],
                ['Keterangan', ['Tulis nama produk, bahan, harga, cara pemesanan, dan lama pengiriman. Hindari janji yang tidak bisa dipenuhi.']],
                ['Aman Bertransaksi', ['Jangan pernah membagikan kode OTP, PIN, atau kata sandi kepada siapa pun. Periksa bukti pembayaran di rekening sendiri.']],
            ]],
            ['Mengelola Sampah Rumah Tangga', 'Umum', 'Terbit', '#455a64', 'Memilah, mengurangi, dan memanfaatkan sampah dari rumah.', [
                ['Memilah', ['Pisahkan sampah sisa makanan, sampah yang bisa didaur ulang, dan sampah berbahaya seperti baterai.']],
                ['Kompos', ['Sisa sayur dan daun kering dapat diolah menjadi kompos di wadah tertutup yang diberi lubang udara.']],
                ['Bank Sampah', ['Botol, kardus, dan kaleng yang bersih dapat dikumpulkan untuk ditabung di bank sampah.']],
            ]],
            ['Catatan Sejarah Kampung (Draf)', 'Sejarah & Budaya', 'Draf', '#5d4037', 'Contoh naskah yang masih disusun, sehingga belum tampil di web.', [
                ['Menggali Cerita', ['Catat cerita dari para sesepuh, lengkap dengan nama narasumber dan tanggal wawancara.']],
                ['Menyusun Naskah', ['Bandingkan beberapa sumber sebelum menulis. Tandai bagian yang masih perlu dipastikan.']],
            ]],
        ];
    }
}

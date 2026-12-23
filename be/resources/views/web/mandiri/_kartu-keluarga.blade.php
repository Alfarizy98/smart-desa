{{-- Jendela Kartu Keluarga (dibuka dari Biodata). $kk dari WebMandiriController::kartuKeluarga, $p = pemilik akun.
     NIK anggota lain disamarkan, sama seperti di bagian lain Layanan Mandiri. --}}
@php
  $isi = fn ($v) => filled($v) ? mb_strtoupper(trim((string) $v)) : '-';
  $nik = fn ($a) => $a->id === $p->id ? $a->nik : (\App\Models\Penduduk::samarkanNik($a->nik) ?? '-');
@endphp
<div class="modal fade ws-kk" id="wmKk" tabindex="-1" aria-labelledby="wmKkJudul" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-lg-down">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title" id="wmKkJudul">Kartu Keluarga</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <article class="ws-kk__lembar" aria-label="Kartu Keluarga No. {{ $kk['no_kk'] }}">
          <header class="ws-kk__kepala">
            <strong>KARTU KELUARGA</strong>
            <span>No. {{ $kk['no_kk'] }}</span>
          </header>

          <div class="ws-kk__identitas">
            <dl>
              <div><dt>Nama Kepala Keluarga</dt><dd>{{ $isi($kk['kepala']) }}</dd></div>
              <div><dt>Alamat</dt><dd>{{ $isi($kk['alamat']) }}</dd></div>
              <div><dt>RT/RW</dt><dd>{{ $kk['rt'] || $kk['rw'] ? $isi($kk['rt']).'/'.$isi($kk['rw']) : '-' }}</dd></div>
              <div><dt>Dusun</dt><dd>{{ $isi($kk['dusun']) }}</dd></div>
            </dl>
            <dl>
              <div><dt>Desa/Kelurahan</dt><dd>{{ $isi($desa->nama_desa) }}</dd></div>
              <div><dt>Kecamatan</dt><dd>{{ $isi($desa->nama_kecamatan) }}</dd></div>
              <div><dt>Kabupaten/Kota</dt><dd>{{ $isi($desa->nama_kabupaten) }}</dd></div>
              <div><dt>Kode Pos</dt><dd>{{ $isi($desa->kode_pos) }}</dd></div>
              <div><dt>Provinsi</dt><dd>{{ $isi($desa->nama_provinsi) }}</dd></div>
            </dl>
          </div>

          <div class="ws-kk__tabel">
            <table>
              <thead>
                <tr><th>No</th><th>Nama Lengkap</th><th>NIK</th><th>Jenis Kelamin</th><th>Tempat Lahir</th><th>Tanggal Lahir</th><th>Agama</th><th>Pendidikan</th><th>Jenis Pekerjaan</th><th>Gol. Darah</th></tr>
              </thead>
              <tbody>
                @foreach ($kk['anggota'] as $a)
                  <tr @class(['is-saya' => $a->id === $p->id])>
                    <td>{{ $loop->iteration }}</td><td class="text-start">{{ $isi($a->nama) }}</td><td class="ws-kk__nik">{{ $nik($a) }}</td>
                    <td>{{ $isi($a->jenis_kelamin_label) }}</td><td>{{ $isi($a->tempat_lahir) }}</td><td>{{ $a->tanggal_lahir?->format('d-m-Y') ?? '-' }}</td>
                    <td>{{ $isi($a->agama) }}</td><td>{{ $isi($a->pendidikan_kk) }}</td><td>{{ $isi($a->pekerjaan) }}</td><td>{{ $isi($a->golongan_darah) }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>

          <div class="ws-kk__tabel">
            <table>
              <thead>
                <tr><th>No</th><th>Status Perkawinan</th><th>Status Hubungan dalam Keluarga</th><th>Kewarganegaraan</th><th>Nama Ayah</th><th>Nama Ibu</th></tr>
              </thead>
              <tbody>
                @foreach ($kk['anggota'] as $a)
                  <tr @class(['is-saya' => $a->id === $p->id])>
                    <td>{{ $loop->iteration }}</td><td>{{ $isi($a->status_kawin) }}</td><td>{{ $isi($a->shdk) }}</td><td>{{ $isi($a->kewarganegaraan) }}</td>
                    <td class="text-start">{{ $isi($a->nama_ayah) }}</td><td class="text-start">{{ $isi($a->nama_ibu) }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>

          <footer class="ws-kk__kaki">
            <span>{{ $kk['terbit'] ? 'Dikeluarkan tanggal '.$kk['terbit']->format('d-m-Y') : '' }}</span>
            <span>Tampilan data dari desa, bukan pengganti Kartu Keluarga.</span>
          </footer>
        </article>
      </div>
      <div class="modal-footer">
        <a class="ws-tautan" href="{{ route('web.mandiri.koreksi') }}">Ada yang salah? Ajukan Koreksi</a>
        <div class="ws-kk__aksi">
          <button type="button" class="ws-btn ws-btn--outline" data-cetak-kk><i class="bi bi-printer" aria-hidden="true"></i> Cetak</button>
          <a class="ws-btn ws-btn--primary" href="{{ route('web.mandiri.kk.pdf') }}"><i class="bi bi-download" aria-hidden="true"></i> Unduh PDF</a>
        </div>
      </div>
    </div>
  </div>
</div>

{{-- Modal kirim/ubah peringatan warga & modal pengaturan pemantauan. --}}
@use('App\Models\PeringatanWarga', 'PW')

<div class="modal fade" id="siarModal" tabindex="-1" aria-labelledby="siarJudul" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <form class="modal-content" id="siarForm" method="post" action="{{ route('bmkg.siaran.store') }}" data-url-baru="{{ route('bmkg.siaran.store') }}">
      @csrf
      <input type="hidden" name="_method" value="PUT" id="siarMetode" disabled />
      <input type="hidden" name="ubah_id" id="siarUbahId" />
      <input type="hidden" name="kunci_sumber" id="siarKunci" />
      <div class="modal-header">
        <h5 class="modal-title" id="siarJudul">Kirim Peringatan ke Warga</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <p class="small text-muted-2">Teks boleh diubah dengan bahasa yang mudah dipahami warga. Tampil di Layanan Mandiri sampai waktu berakhir.</p>
        <div class="row g-3">
          <div class="col-md-7">
            <label class="form-label req" for="siarJenis">Jenis</label>
            <select class="form-select" id="siarJenis" name="jenis" data-native required>
              @foreach (PW::JENIS as $k => $j)<option value="{{ $k }}">{{ $j['label'] }}</option>@endforeach
            </select>
          </div>
          <div class="col-md-5">
            <label class="form-label req" for="siarTingkat">Tingkat</label>
            <select class="form-select" id="siarTingkat" name="tingkat" data-native required>
              @foreach (PW::TINGKAT as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
            </select>
          </div>
          <div class="col-12">
            <label class="form-label req" for="siarJudulIsi">Judul</label>
            <input type="text" class="form-control" id="siarJudulIsi" name="judul" maxlength="150" required />
          </div>
          <div class="col-12">
            <label class="form-label req" for="siarPesan">Isi pesan</label>
            <textarea class="form-control" id="siarPesan" name="pesan" rows="5" maxlength="3000" required></textarea>
          </div>
          <div class="col-12">
            <label class="form-label" for="siarAnjuran">Anjuran untuk warga <small class="text-muted-2">(satu baris satu anjuran)</small></label>
            <textarea class="form-control" id="siarAnjuran" name="anjuran" rows="4" maxlength="2000"></textarea>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="siarMulai">Mulai (WIB)</label>
            <input type="datetime-local" class="form-control" id="siarMulai" name="mulai_pada" />
          </div>
          <div class="col-md-6">
            <label class="form-label req" for="siarAkhir">Berakhir (WIB)</label>
            <input type="datetime-local" class="form-control" id="siarAkhir" name="berakhir_pada" required />
          </div>
          <div class="col-12" id="siarAktifBaris" hidden>
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" role="switch" id="siarAktif" name="aktif" value="1" />
              <label class="form-check-label" for="siarAktif">Tampilkan di Layanan Mandiri (matikan untuk menarik peringatan)</label>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary" id="siarTombol"><i class="bi bi-send"></i> Kirim ke Warga</button>
      </div>
    </form>
  </div>
</div>

@can('bmkg.ubah')
<div class="modal fade" id="aturModal" tabindex="-1" aria-labelledby="aturJudul" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <form class="modal-content" method="post" action="{{ route('bmkg.pengaturan.update') }}">
      @csrf @method('PUT')
      <div class="modal-header">
        <h5 class="modal-title" id="aturJudul">Pengaturan Pemantauan BMKG</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-md-8">
            <label class="form-label" for="aturKode">Kode wilayah desa (Kemendagri, 10 digit)</label>
            <input type="text" class="form-control mono" id="aturKode" name="kode_wilayah" value="{{ old('kode_wilayah', $atur->kode_wilayah) }}" placeholder="{{ \App\Services\BmkgService::formatKode(\App\Models\IdentitasDesa::ambil()->kode_desa) ?: '32.03.07.2008' }}" maxlength="13" />
            <div class="form-text">Kosongkan untuk mengikuti Identitas Desa. Cek nama desa yang muncul di judul halaman setelah disimpan.</div>
          </div>
          <div class="col-md-4">
            <label class="form-label req" for="aturRadius">Radius gempa "dekat" (km)</label>
            <input type="number" class="form-control" id="aturRadius" name="radius_gempa" min="10" max="2000" value="{{ old('radius_gempa', $atur->radius_gempa ?: 300) }}" required />
          </div>
          <div class="col-md-6">
            <label class="form-label" for="aturLat">Lintang titik desa</label>
            <input type="number" step="any" class="form-control mono" id="aturLat" name="latitude" value="{{ old('latitude', $atur->latitude) }}" />
          </div>
          <div class="col-md-6">
            <label class="form-label" for="aturLng">Bujur titik desa</label>
            <input type="number" step="any" class="form-control mono" id="aturLng" name="longitude" value="{{ old('longitude', $atur->longitude) }}" />
          </div>
          <div class="col-12">
            <button type="button" class="btn btn-ghost btn-sm" id="aturPilih"><i class="bi bi-cursor"></i> Pilih titik di peta</button>
          </div>
          <div class="col-12">
            <label class="form-label" for="aturCari">Perairan yang dipantau (untuk desa pesisir, maks. 6)</label>
            <input type="search" class="form-control mb-2" id="aturCari" placeholder="Cari nama perairan atau provinsi…" />
            <div class="bm-perairan">
              @forelse ($perairan as $p)
                <label data-cari="{{ mb_strtolower($p['name'].' '.($p['province'] ?? '')) }}"><input class="form-check-input" type="checkbox" name="perairan[]" value="{{ $p['code'] }}" @checked(in_array($p['code'], (array) $atur->perairan, true)) /> {{ $p['name'] }} <small>{{ $p['province'] ?? '' }}</small></label>
              @empty
                @foreach ((array) $atur->perairan as $kode)<label><input class="form-check-input" type="checkbox" name="perairan[]" value="{{ $kode }}" checked /> {{ $kode }}</label>@endforeach
                <p class="bm-kosong">Daftar perairan belum bisa diambil dari BMKG.</p>
              @endforelse
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
      </div>
    </form>
  </div>
</div>
@endcan

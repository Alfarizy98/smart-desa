{{-- Modal catat/ubah pengukuran. $anak = Penduduk|null (null → pilih balita di modal). $posyandu = koleksi posyandu. --}}
@php
  use App\Support\Antropometri;
  $ubahId = old('_ubah');
  $umurAnak = $anak?->tanggal_lahir ? $anak->tanggal_lahir->diffInDays(today()) : null;
  $caraAwal = old('cara_ukur', $umurAnak !== null && $umurAnak >= 731 ? 'Berdiri' : 'Telentang');
  $e = fn (string $f) => $errors->has($f) ? 'is-invalid' : '';
@endphp
<div class="modal fade" id="ukurModal" tabindex="-1" aria-labelledby="ukurModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <form class="modal-content" id="dataForm" method="post" novalidate data-entity="Pengukuran Balita" data-title-html="Pengukuran Balita"
          action="{{ $ubahId ? route('kesehatan.pengukuran.update', $ubahId) : route('kesehatan.pengukuran.store') }}"
          data-action-tambah="{{ route('kesehatan.pengukuran.store') }}">
      @csrf
      <input type="hidden" name="_method" value="PUT" @disabled(! $ubahId) data-ukur-method />
      <input type="hidden" name="_ubah" value="{{ $ubahId }}" data-ukur="id" />
      @if ($anak)<input type="hidden" name="penduduk_id" value="{{ $anak->id }}" />@endif
      <div class="modal-header">
        <h5 class="modal-title" id="ukurModalLabel"><i class="bi bi-rulers text-success me-1"></i> <span data-ukur-judul>{{ $ubahId ? 'Ubah' : 'Catat' }} Pengukuran</span>@if($anak) — {{ $anak->nama }}@endif</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3">
          @unless ($anak)
            <div class="col-12">
              <label class="form-label req" for="ukPenduduk">Balita</label>
              <select class="form-select js-penduduk-select {{ $e('penduduk_id') }}" id="ukPenduduk" name="penduduk_id" required
                      data-value-field="id" data-url="{{ route('penduduk.cari', ['balita' => 1]) }}" data-placeholder="-- Cari NIK / Nama Balita --">
                <option value=""></option>
                @if (old('penduduk_id') && ($lama = \App\Models\Penduduk::find(old('penduduk_id'))))
                  <option value="{{ $lama->id }}" selected>{{ $lama->nama }} - {{ $lama->nik }}</option>
                @endif
              </select>
              <x-ferr for="penduduk_id" pesan="Pilih balita." />
              <div class="form-hint">Hanya warga hidup berumur 0–60 bulan. Pastikan tanggal lahir di data penduduk benar — umur menentukan status gizi.</div>
            </div>
          @endunless
          <div class="col-md-6">
            <label class="form-label req" for="ukTgl">Tanggal Ukur</label>
            <x-datepicker id="ukTgl" name="tanggal_ukur" :value="old('tanggal_ukur', today()->format('Y-m-d'))" required />
          </div>
          <div class="col-md-6">
            <label class="form-label" for="ukPosyandu">Posyandu</label>
            <select class="form-select {{ $e('posyandu_id') }}" id="ukPosyandu" name="posyandu_id" data-search="false" data-ukur="posyandu_id">
              <option value="">- Tidak dicatat -</option>
              @foreach ($posyandu as $py)<option value="{{ $py->id }}" @selected((int) old('posyandu_id') === $py->id)>{{ $py->nama }}</option>@endforeach
            </select>
            <x-ferr for="posyandu_id" />
            @if ($posyandu->isEmpty())<div class="form-hint">Belum ada lembaga berkategori Posyandu — tambahkan di menu Lembaga.</div>@endif
          </div>
          <div class="col-6 col-md-4">
            <label class="form-label req" for="ukBb">Berat Badan</label>
            <div class="input-group has-validation">
              <input type="text" inputmode="decimal" class="form-control mono {{ $e('berat_badan') }}" id="ukBb" name="berat_badan" value="{{ old('berat_badan') }}" required data-ukur="berat_badan" placeholder="8,4" />
              <span class="input-group-text">kg</span>
              <x-ferr for="berat_badan" pesan="Isi berat badan." />
            </div>
          </div>
          <div class="col-6 col-md-4">
            <label class="form-label" for="ukTb">Panjang/Tinggi Badan</label>
            <div class="input-group has-validation">
              <input type="text" inputmode="decimal" class="form-control mono {{ $e('tinggi_badan') }}" id="ukTb" name="tinggi_badan" value="{{ old('tinggi_badan') }}" data-ukur="tinggi_badan" placeholder="72,5" />
              <span class="input-group-text">cm</span>
              <x-ferr for="tinggi_badan" />
            </div>
          </div>
          <div class="col-md-4">
            <label class="form-label d-block">Cara Ukur</label>
            <div class="segmented" role="radiogroup" aria-label="Cara ukur">
              @foreach (Antropometri::CARA_UKUR as $n => $c)
                <input type="radio" name="cara_ukur" id="ukCara{{ $n }}" value="{{ $c }}" @checked($caraAwal === $c) data-ukur-cara />
                <label for="ukCara{{ $n }}">{{ $c }}</label>
              @endforeach
            </div>
          </div>
          <div class="col-12"><div class="form-hint mt-n2"><i class="bi bi-info-circle"></i> Standar: umur &lt; 24 bulan diukur <strong>telentang</strong> (panjang badan), ≥ 24 bulan <strong>berdiri</strong> (tinggi badan). Bila berbeda, sistem mengoreksi ±0,7 cm sesuai Permenkes 2/2020.</div></div>
          <div class="col-6 col-md-4">
            <label class="form-label" for="ukLk">Lingkar Kepala</label>
            <div class="input-group has-validation">
              <input type="text" inputmode="decimal" class="form-control mono {{ $e('lingkar_kepala') }}" id="ukLk" name="lingkar_kepala" value="{{ old('lingkar_kepala') }}" data-ukur="lingkar_kepala" />
              <span class="input-group-text">cm</span>
              <x-ferr for="lingkar_kepala" />
            </div>
          </div>
          <div class="col-6 col-md-4">
            <label class="form-label" for="ukLila">LiLA</label>
            <div class="input-group has-validation">
              <input type="text" inputmode="decimal" class="form-control mono {{ $e('lila') }}" id="ukLila" name="lila" value="{{ old('lila') }}" data-ukur="lila" />
              <span class="input-group-text">cm</span>
              <x-ferr for="lila" />
            </div>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="ukAsi">ASI Eksklusif</label>
            <select class="form-select" id="ukAsi" name="asi_eksklusif" data-search="false" data-ukur="asi_eksklusif">
              <option value="">- Tidak dicatat -</option>
              <option value="1" @selected(old('asi_eksklusif') === '1')>Ya</option>
              <option value="0" @selected(old('asi_eksklusif') === '0')>Tidak</option>
            </select>
          </div>
          <div class="col-md-8">
            <label class="form-label" for="ukKet">Keterangan</label>
            <input type="text" class="form-control {{ $e('keterangan') }}" id="ukKet" name="keterangan" value="{{ old('keterangan') }}" maxlength="255" data-ukur="keterangan" placeholder="mis. Imunisasi campak, PMT" />
            <x-ferr for="keterangan" />
          </div>
          <div class="col-md-4 d-flex align-items-end">
            <div class="form-check form-switch mb-2">
              <input class="form-check-input" type="checkbox" role="switch" id="ukVitA" name="vitamin_a" value="1" @checked(old('vitamin_a')) data-ukur-cek="vitamin_a" />
              <label class="form-check-label" for="ukVitA">Diberi vitamin A</label>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan &amp; Hitung Status Gizi</button>
      </div>
    </form>
  </div>
</div>

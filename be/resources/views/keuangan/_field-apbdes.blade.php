{{-- Isian APBDes (modal buat / ubah). $px = prefix id, $aktif = form ini yang terakhir dikirim (tampilkan error/old). --}}
@php
  use App\Models\KeuanganApbdes;
  $nilai = fn (string $k, $bawaan = null) => $aktif ? old($k, $bawaan) : $bawaan;
  $err = fn (string $k) => $aktif && $errors->has($k) ? 'is-invalid' : '';
@endphp
<div class="row g-3">
  <div class="col-sm-4">
    <label class="form-label req" for="{{ $px }}Tahun">Tahun Anggaran</label>
    <input type="number" class="form-control mono {{ $err('tahun') }}" id="{{ $px }}Tahun" name="tahun" min="2000" max="{{ now()->year + 1 }}" value="{{ $nilai('tahun', $apb?->tahun ?? $tahunBaru ?? now()->year) }}" required />
    <div class="invalid-feedback">@if($aktif)@error('tahun'){{ $message }}@else Tahun wajib diisi.@enderror @else Tahun wajib diisi.@endif</div>
  </div>
  <div class="col-sm-8">
    <label class="form-label req" for="{{ $px }}Status">Status</label>
    <select class="form-select {{ $err('status') }}" id="{{ $px }}Status" name="status" data-search="false" data-status-apbdes required>
      @foreach (KeuanganApbdes::STATUS as $st)
        <option value="{{ $st }}" @selected($nilai('status', $apb?->status ?? 'Rancangan') === $st)>{{ $st }}{{ $st === 'Perubahan' ? ' (APBDes Perubahan)' : '' }}</option>
      @endforeach
    </select>
    <div class="form-hint">Realisasi baru bisa dicatat setelah APBDes <strong>Ditetapkan</strong>.</div>
  </div>
  <div class="col-sm-7" data-hanya-tetap>
    <label class="form-label" for="{{ $px }}Perdes">Nomor Perdes APBDes</label>
    <input type="text" class="form-control {{ $err('nomor_perdes') }}" id="{{ $px }}Perdes" name="nomor_perdes" maxlength="100" value="{{ $nilai('nomor_perdes', $apb?->nomor_perdes) }}" placeholder="mis. 5 Tahun {{ now()->year }}" />
    <div class="invalid-feedback">@if($aktif)@error('nomor_perdes'){{ $message }}@enderror @endif</div>
  </div>
  <div class="col-sm-5" data-hanya-tetap>
    <label class="form-label" for="{{ $px }}Tgl">Tanggal Penetapan</label>
    <div class="input-group js-datepicker has-validation" id="dp-{{ $px }}Tgl" data-td-target-input="nearest" data-td-target-toggle="nearest">
      <input type="text" class="form-control {{ $err('tanggal_penetapan') }}" id="{{ $px }}Tgl" name="tanggal_penetapan" value="{{ $nilai('tanggal_penetapan', $apb?->tanggal_penetapan?->format('Y-m-d')) }}" data-td-target="#dp-{{ $px }}Tgl" autocomplete="off" placeholder="yyyy-mm-dd" />
      <span class="input-group-text" data-td-target="#dp-{{ $px }}Tgl" data-td-toggle="datetimepicker" role="button"><i class="bi bi-calendar3"></i></span>
      <div class="invalid-feedback">@if($aktif)@error('tanggal_penetapan'){{ $message }}@enderror @endif</div>
    </div>
  </div>
  @isset($sumberSalin)
    @if ($sumberSalin->isNotEmpty())
      <div class="col-12">
        <label class="form-label" for="{{ $px }}Salin">Salin Rincian dari</label>
        <select class="form-select" id="{{ $px }}Salin" name="salin_dari" data-search="false">
          <option value="">— Mulai dari kosong —</option>
          @foreach ($sumberSalin as $s)
            <option value="{{ $s->id }}" @selected((string) $nilai('salin_dari') === (string) $s->id)>APBDes {{ $s->tahun }} ({{ $s->anggaran->count() }} rincian)</option>
          @endforeach
        </select>
        <div class="form-hint">Uraian dan nilai anggaran disalin; realisasi tidak ikut.</div>
      </div>
    @endif
  @endisset
  <div class="col-12">
    <label class="form-label" for="{{ $px }}Ket">Keterangan</label>
    <textarea class="form-control" id="{{ $px }}Ket" name="keterangan" rows="2" maxlength="1000">{{ $nilai('keterangan', $apb?->keterangan) }}</textarea>
  </div>
  <div class="col-12">
    <input type="hidden" name="terbit" value="0" />
    <div class="form-check form-switch">
      <input class="form-check-input" type="checkbox" role="switch" id="{{ $px }}Terbit" name="terbit" value="1" @checked($nilai('terbit', $apb?->terbit ?? false)) />
      <label class="form-check-label" for="{{ $px }}Terbit">Tampilkan di situs publik (halaman <span class="mono">/keuangan</span> &amp; section APBDes beranda)</label>
    </div>
  </div>
</div>

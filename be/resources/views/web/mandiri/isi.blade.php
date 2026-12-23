{{-- Form pengajuan satu halaman. Isian khusus mengikuti kode isian manual di template jenis surat ini
     (bentuknya diatur petugas di Pengaturan Surat → Kode Isian). --}}
@extends('web.mandiri._tata', ['lebar' => 'dasbor'])

@section('title', $jenis->nama.' — Layanan Mandiri')

@php
  // Pemohon yang tidak bisa dipilih: non-warga untuk jenis khusus warga, atau jenis ini masih diproses
  $tertutup = fn ($c) => ($c->isNonWarga() && ! $jenis->boleh_non_warga) || in_array($c->id, $diproses, true);
  $dipilih = (int) old('penduduk_id', $draf->penduduk_id ?? $calon->first()?->id);
  if ($c = $calon->firstWhere('id', $dipilih) and $tertutup($c)) {
      $dipilih = $calon->first(fn ($c) => ! $tertutup($c))?->id ?? $dipilih;
  }
  $awal = $info[$dipilih] ?? array_fill_keys(['tempat', 'tanggal', 'umur', 'alamat', 'pendidikan', 'wn', 'agama'], '-');
  $baca = fn (string $kunci, string $label) => '<input type="text" class="form-control ws-baca" value="'.e($awal[$kunci]).'" data-info="'.$kunci.'" aria-label="'.e($label).'" readonly tabindex="-1" />';
@endphp

@section('isi')
  <a class="ws-kembali" href="{{ route('web.mandiri.surat.ajukan', ['jenis' => $jenis->id]) }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali</a>
  <form method="post" action="{{ route('web.mandiri.surat.kirim', $jenis->id) }}" class="ws-formulir" id="wmForm" novalidate
        data-layanan-form data-draf="{{ route('web.mandiri.surat.draf', $jenis->id) }}">
    @csrf
    <div class="ws-formulir__badan">
      <h1>{{ $jenis->nama }}</h1>
      <details class="ws-formulir__info">
        <summary>Estimasi proses &amp; dokumen yang perlu disiapkan</summary>
        @include('web.mandiri._info-surat')
      </details>
      @error('batas')<div class="alert alert-danger" role="alert">{{ $message }}</div>@enderror

      <div class="ws-isian">
        <label class="ws-isian__label" for="wmPemohon">NIK / Nama</label>
        <div class="ws-isian__kolom ws-isian__kolom--satu">
          <select class="form-select @error('penduduk_id') is-invalid @enderror" id="wmPemohon" name="penduduk_id" data-pemohon="{{ json_encode($info) }}" required>
            @foreach ($calon as $c)
              @php $sudah = in_array($c->id, $diproses, true); $tutup = $tertutup($c); @endphp
              <option value="{{ $c->id }}" @selected($dipilih === $c->id) @disabled($tutup)>{{ $loop->first ? $c->nik : \App\Models\Penduduk::samarkanNik($c->nik) }} - {{ mb_strtoupper($c->nama) }}{{ $loop->first ? ' (saya)' : '' }}{{ $sudah ? ' · sudah diajukan' : ($tutup ? ' · khusus warga desa' : '') }}</option>
            @endforeach
          </select>
          <x-ferr for="penduduk_id" />
        </div>
      </div>
      <div class="ws-isian">
        <span class="ws-isian__label">Tempat / Tanggal Lahir / Umur</span>
        <div class="ws-isian__kolom ws-isian__kolom--tiga">{!! $baca('tempat', 'Tempat lahir') !!}{!! $baca('tanggal', 'Tanggal lahir') !!}{!! $baca('umur', 'Umur') !!}</div>
      </div>
      <div class="ws-isian">
        <span class="ws-isian__label">Alamat</span>
        <div class="ws-isian__kolom">{!! $baca('alamat', 'Alamat') !!}</div>
      </div>
      <div class="ws-isian">
        <span class="ws-isian__label">Pendidikan / Warga Negara / Agama</span>
        <div class="ws-isian__kolom ws-isian__kolom--tiga">{!! $baca('pendidikan', 'Pendidikan') !!}{!! $baca('wn', 'Warga negara') !!}{!! $baca('agama', 'Agama') !!}</div>
      </div>
      <p class="ws-isian__catatan">Data pemohon diambil dari data desa. Ada yang salah? <a class="ws-tautan" href="{{ route('web.mandiri.koreksi') }}">Ajukan koreksi</a></p>

      @foreach ($manual as $k)
        <div class="ws-isian">
          <label class="ws-isian__label" for="wmIsian{{ $loop->index }}">{{ $k->keterangan }}</label>
          <div @class(['ws-isian__kolom', 'ws-isian__kolom--satu' => in_array($k->jenis_input, ['pilihan', 'tanggal'], true)])>
            @include('surat._input-isian', ['nama' => 'isian['.$k->kode.']', 'id' => 'wmIsian'.$loop->index, 'galat' => 'isian.'.$k->kode, 'nilai' => old('isian.'.$k->kode, $draf->isian[$k->kode] ?? '')])
            <x-ferr :for="'isian.'.$k->kode" :pesan="$k->keterangan.' wajib diisi.'" />
          </div>
        </div>
      @endforeach

      <div class="ws-isian">
        <label class="ws-isian__label" for="wmPerlu">Keperluan</label>
        <div class="ws-isian__kolom">
          <input type="text" class="form-control @error('keperluan') is-invalid @enderror" id="wmPerlu" name="keperluan" value="{{ old('keperluan', $draf->keperluan) }}" minlength="5" maxlength="255" placeholder="Masukkan keperluan, mis. persyaratan melamar kerja" required />
          <x-ferr for="keperluan" pesan="Keperluan wajib diisi, minimal 5 huruf." />
        </div>
      </div>

      @if ($berlaku)
        <div class="ws-isian">
          <span class="ws-isian__label">Berlaku Dari - Sampai</span>
          <div class="ws-isian__kolom ws-isian__kolom--dua">
            @foreach ($berlaku as $i => $tgl)
              <div class="input-group ws-baca-tanggal">
                <span class="input-group-text"><i class="bi bi-calendar3" aria-hidden="true"></i></span>
                <input type="text" class="form-control ws-baca" value="{{ $tgl->format('d-m-Y') }}" aria-label="Berlaku {{ $i ? 'sampai' : 'dari' }}" readonly tabindex="-1" />
              </div>
            @endforeach
            <p class="ws-isian__catatan mb-0">Perkiraan {{ mb_strtolower($jenis->masa_berlaku) }} sejak hari ini; tanggal pastinya mengikuti tanggal surat terbit.</p>
          </div>
        </div>
      @endif

      <div class="form-check ws-formulir__nyata">
        <input class="form-check-input @error('pernyataan') is-invalid @enderror" type="checkbox" name="pernyataan" id="wmNyata" value="1" required />
        <label class="form-check-label" for="wmNyata">Saya menyatakan data di atas benar dan dapat dipertanggungjawabkan.</label>
        <x-ferr for="pernyataan" pesan="Centang pernyataan ini untuk mengirim." />
      </div>
      <p class="ws-isian__catatan mb-0" data-draf-status role="status">{{ $draf->exists ? 'Draf tersimpan '.$draf->updated_at->translatedFormat('d M H.i') : 'Isian tersimpan otomatis sebagai draf.' }}</p>
    </div>

    <div class="ws-formulir__kaki">
      <button type="submit" class="ws-formulir__batal" form="wmBatal"><i class="bi bi-x-lg" aria-hidden="true"></i> Batal</button>
      <button type="submit" class="ws-formulir__kirim"><i class="bi bi-file-earmark-text-fill" aria-hidden="true"></i> Kirim</button>
    </div>
  </form>
  <form method="post" action="{{ route('web.mandiri.surat.draf.hapus', $jenis->id) }}" id="wmBatal" data-layanan-form data-konfirmasi="Batalkan pengajuan {{ $jenis->nama }}? Isian yang sudah diketik dihapus.">
    @csrf @method('DELETE')
  </form>
@endsection

@extends('layouts.app')

@section('title', 'Buat '.$jenis->nama.' — Smart Desa')

@php
  // Nilai: old() (setelah error) → draf di session (kembali dari editor) → default
  $val = fn (string $f, $d = null) => old($f, $draf[$f] ?? $d);
@endphp

@section('content')

        <div class="page-head">
          <div>
            <h1>{{ $jenis->nama }}</h1>
            <p>Langkah 2 dari 3 — isi data surat, lalu lanjut ke editor untuk pratinjau &amp; cetak.</p>
          </div>
          <a href="{{ route('cetak-surat.index') }}" class="btn btn-ghost d-inline-flex align-items-center gap-2">
            <i class="bi bi-arrow-left"></i> Kembali ke Daftar Cetak Surat
          </a>
        </div>

        <form id="buatSuratForm" method="post" action="{{ route('cetak-surat.draf', $jenis) }}" novalidate data-mode="edit">
          @csrf

          @if ($permohonan)
            <input type="hidden" name="permohonan_id" value="{{ $permohonan->id }}" />
            <div class="alert alert-info d-flex align-items-start gap-2" role="status">
              <i class="bi bi-inbox-fill mt-1"></i>
              <div>
                Memproses permohonan <strong class="mono">{{ $permohonan->no_antrean ?? '#'.$permohonan->id }}</strong>
                a.n. <strong>{{ $permohonan->nama_pemohon }}</strong> (dikirim {{ $permohonan->tanggal_kirim->translatedFormat('d M Y H:i') }}).
                Setelah surat diterbitkan, permohonan berpindah ke status <em>Menunggu Tandatangan</em>.
              </div>
            </div>
          @endif
          @error('permohonan_id')
            <div class="alert alert-danger d-flex align-items-center gap-2" role="alert"><i class="bi bi-exclamation-triangle-fill"></i> {{ $message }}</div>
          @enderror

          <!-- 1. NOMOR SURAT -->
          <section class="card form-section mb-3" id="sec-nomor">
            <div class="card-header">
              <span class="form-section__icon tint-green"><i class="bi bi-123"></i></span>
              <div class="form-section__meta">
                <strong>Nomor Surat</strong>
                <small>Urut otomatis per tahun (semua jenis surat)</small>
              </div>
            </div>
            <div class="card-body">
              <div class="row g-3 align-items-start">
                <div class="col-12 col-md-3">
                  <label class="form-label req" for="fmNomor">Nomor Urut</label>
                  <input type="number" class="form-control mono @error('nomor_urut') is-invalid @enderror" id="fmNomor" name="nomor_urut"
                         value="{{ $val('nomor_urut', $nomorBerikutnya) }}" min="1" required />
                  <x-ferr for="nomor_urut" pesan="Nomor urut wajib diisi." />
                </div>
                <div class="col-12 col-md-4">
                  <label class="form-label req" for="fmTanggal">Tanggal Surat</label>
                  <x-datepicker id="fmTanggal" name="tanggal_surat" :value="$val('tanggal_surat', now()->toDateString())" :required="true" pesan="Tanggal surat wajib diisi." />
                </div>
              </div>
              <div class="form-hint mt-2">
                Format nomor surat: <code class="mono">{{ $contohNomor }}</code> ·
                Nomor berikutnya tahun {{ now()->year }}: <strong>{{ sprintf('%03d', $nomorBerikutnya) }}</strong>
              </div>
            </div>
          </section>

          <!-- 2. KETERANGAN PEMOHON -->
          <section class="card form-section mb-3" id="sec-pemohon">
            <div class="card-header">
              <span class="form-section__icon tint-blue"><i class="bi bi-person-badge"></i></span>
              <div class="form-section__meta">
                <strong>Keterangan Pemohon</strong>
                <small>{{ $jenis->boleh_non_warga ? 'Warga desa atau non-warga' : 'Khusus warga desa' }}</small>
              </div>
            </div>
            <div class="card-body">
              <div class="row g-3">
                <div class="col-12 col-lg-6">
                  <label class="form-label req" for="fmPemohon">NIK / Nama</label>
                  {{-- Remote autocomplete; value = penduduk.id (non-warga boleh tanpa NIK) --}}
                  <select class="form-select js-penduduk-select @error('penduduk_id') is-invalid @enderror" id="fmPemohon" name="penduduk_id" required
                          data-value-field="id"
                          data-url="{{ route('penduduk.cari', $jenis->boleh_non_warga ? ['status_warga' => 'semua', 'tanpa_nik' => 1] : []) }}"
                          data-placeholder="-- Cari NIK / Nama Penduduk --">
                    <option value=""></option>
                    @if ($pemohon)
                      <option value="{{ $pemohon->id }}" selected>{{ $pemohon->nama }} - {{ $pemohon->nik ?? 'tanpa NIK' }}{{ $pemohon->isNonWarga() ? ' (non-warga)' : '' }}</option>
                    @endif
                  </select>
                  <x-ferr for="penduduk_id" pesan="Pilih penduduk pemohon." />
                  <div class="form-hint">
                    Data penduduk otomatis mengisi kode isian pada template surat.
                    @if ($jenis->boleh_non_warga)
                      Pemohon dari luar desa? <a href="{{ route('penduduk.create', ['status_warga' => 'non_warga']) }}" target="_blank" rel="noopener">Daftarkan sebagai non-warga</a>.
                    @endif
                  </div>
                </div>
                <div class="col-12 col-lg-6">
                  <label class="form-label req" for="fmKeperluan">Keperluan</label>
                  <input type="text" class="form-control @error('keperluan') is-invalid @enderror" id="fmKeperluan" name="keperluan"
                         value="{{ $val('keperluan') }}" placeholder="mis. Persyaratan pembukaan rekening bank" required maxlength="255" />
                  <x-ferr for="keperluan" pesan="Keperluan wajib diisi." />
                </div>
              </div>
            </div>
          </section>

          @if ($manual->isNotEmpty())
            <!-- 3. ISIAN KHUSUS: kode isian manual yang dipakai template jenis ini -->
            <section class="card form-section mb-3" id="sec-isian">
              <div class="card-header">
                <span class="form-section__icon tint-purple"><i class="bi bi-keyboard"></i></span>
                <div class="form-section__meta">
                  <strong>Isian Khusus {{ $jenis->nama }}</strong>
                  <small>Kode isian manual pada template surat ini</small>
                </div>
              </div>
              <div class="card-body">
                <div class="row g-3">
                  @foreach ($manual as $k)
                    <div class="col-12 col-lg-6">
                      <label class="form-label req" for="fmManual{{ $loop->index }}">{{ $k->keterangan }}</label>
                      <input type="text" class="form-control @error('manual.'.$k->kode) is-invalid @enderror" id="fmManual{{ $loop->index }}"
                             name="manual[{{ $k->kode }}]" value="{{ old('manual.'.$k->kode, $draf['manual'][$k->kode] ?? '') }}" required maxlength="255" />
                      <x-ferr :for="'manual.'.$k->kode" :pesan="$k->keterangan.' wajib diisi.'" />
                      <div class="form-hint mono">[{{ $k->kode }}]</div>
                    </div>
                  @endforeach
                </div>
              </div>
            </section>
          @endif

          <!-- PENANDA TANGAN -->
          <section class="card form-section mb-3" id="sec-ttd">
            <div class="card-header">
              <span class="form-section__icon tint-amber"><i class="bi bi-vector-pen"></i></span>
              <div class="form-section__meta">
                <strong>Penanda Tangan</strong>
                <small>Dari Identitas Desa (kepala &amp; sekretaris)</small>
              </div>
            </div>
            <div class="card-body">
              <div class="row g-3">
                <div class="col-12 col-lg-6">
                  <label class="form-label req" for="fmTtd">Tertanda</label>
                  <select class="form-select @error('ttd') is-invalid @enderror" id="fmTtd" name="ttd" required data-search="false">
                    @foreach ($penandatangan as $kunci => $p)
                      <option value="{{ $kunci }}" @selected($val('ttd', 'kades') === $kunci)>{{ $p['label'] }}</option>
                    @endforeach
                  </select>
                  <x-ferr for="ttd" pesan="Pilih penanda tangan." />
                  @if (! $penandatangan)
                    <div class="form-hint text-danger">Nama kepala desa belum diisi di <a href="{{ route('identitas-desa.edit') }}">Identitas Desa</a>.</div>
                  @endif
                </div>
              </div>
            </div>
          </section>

          <div class="form-actionbar">
            <span class="status-msg" id="statusMsg"><i class="bi bi-info-circle"></i> Tanda <span class="text-danger fw-bold">*</span> wajib diisi.</span>
            <div class="d-flex gap-2">
              <a href="{{ route('cetak-surat.index') }}" class="btn btn-ghost">Batal</a>
              <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2">
                Lanjut <i class="bi bi-arrow-right"></i>
              </button>
            </div>
          </div>
        </form>
@endsection

@push('scripts')
  <script src="{{ asset('assets/js/penduduk-select.js') }}"></script>
  <script src="{{ asset('assets/js/surat-cetak-form.js') }}"></script>
@endpush
